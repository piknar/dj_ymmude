<?php
/**
 * DJ Ymmude System Plugin - Per-User Player with Crates
 * Sources music from y2meta Music Library
 * Each user has their own player state and crates
 *
 * Joomla 6 com_ajax only dispatches onAjax{Name} for 'ajax' group plugins.
 * System plugins must intercept option=com_ajax manually in onAfterInitialise
 * (which runs BEFORE com_ajax processes the request).
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Event\SubscriberInterface;

class PlgSystemDjYmmude extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;
    protected $db;

    private const CRATES_TABLE = '#__dj_ymmude_crates';
    private const CRATE_TRACKS_TABLE = '#__dj_ymmude_crate_tracks';
    private const USER_STATE_TABLE = '#__dj_ymmude_user_state';
    private const Y2META_TABLE = '#__y2meta_music';

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterRoute'  => 'onAfterRoute',
            
        ];
    }

    /**
     * Intercept AJAX requests BEFORE com_ajax processes them.
     * com_ajax only dispatches onAjax events for 'ajax' group plugins,
     * but this runs for ALL plugins regardless of group.
     */
    public function onAfterRoute(): void
    {
        $app = Factory::getApplication();
        
        // Only intercept com_ajax requests
        if ($app->input->get('option', '') !== 'com_ajax') {
            return;
        }

        $plugin = $app->input->get('plugin', '');
        $action = $app->input->get('action', '');
        $task   = $app->input->get('task', '');
        $format = $app->input->get('format', '');

        // Must be our plugin
        if ($plugin !== 'djymmude' && !str_starts_with($task, 'djymmude.')) {
            return;
        }

        // Default format to json
        if (!$format) {
            $app->input->set('format', 'json');
        }

        // Resolve action from 'action' or 'task' param
        if (!$action && str_starts_with($task, 'djymmude.')) {
            $action = substr($task, 9);
        }

        if (!$action) {
            return;
        }

        // Serve the response and exit BEFORE com_ajax renders
        $this->dispatch($action);
        $app->close();
    }

    public function onAfterRender(): void
    {
        $app = Factory::getApplication();
        if (!$app->isClient('site')) return;
        $input = $app->input;
        if ($input->get('format') === 'raw' || $input->get('format') === 'json') return;
        if ($input->get('option') === 'com_ajax') return;

        $user = Factory::getUser();
        if ($user->guest) return;

        $body = $app->getBody();

        // Inject module CSS
        $cssTag = '<link rel="stylesheet" href="/media/mod_dj_ymmude/css/djymmude.css" type="text/css">';
        $body = str_replace('</head>', $cssTag . "
</head>", $body);

        // Inject module HTML
        $moduleId = 122;
        $moduleHtml = $this->renderPlayerHtml($moduleId);        // Inject JS config
        $jsConfig = "<script>window.DJ_YMMUDE_CONFIG = " . json_encode([
            'baseUrl' => '/index.php?option=com_ajax&plugin=djymmude&format=json',
            'moduleId' => $moduleId,
        ]) . ";</script>";

        // Inject JS
        $jsTag = '<script src="/media/mod_dj_ymmude/js/djymmude.js" defer></script>';

        $body = str_replace('</body>', $jsConfig . "
" . $jsTag . "
" . $moduleHtml . "
</body>", $body);
        $app->setBody($body);
    }

    private function renderPlayerHtml(int $moduleId): string
    {
        ob_start();
        ?>
<div id="dj-ymmude-<?php echo $moduleId; ?>" class="dj-ymmude-player" data-module-id="<?php echo $moduleId; ?>">
    <div class="ymmude-popup-overlay" style="display:none;">
        <div class="ymmude-popup-overlay-content">
            <span class="popup-overlay-icon">&#9835;</span>
            <span class="popup-overlay-text">Playing in popup</span>
            <button class="ymmude-popup-focus-btn" title="Focus popup window">Show Player</button>
        </div>
    </div>
    <div class="ymmude-header">
        <span class="ymmude-live-indicator">
            <span class="live-dot"></span>
            <span class="live-text">LIVE</span>
        </span>
    </div>
    <div class="ymmude-player-main">
        <div class="ymmude-crate-area">
            <select class="ymmude-crate-select" data-action="crate-select">
                <option value="0">All Music (Library)</option>
            </select>
            <div class="ymmude-new-crate">
                <input type="text" class="ymmude-crate-name" data-action="new-crate-name" placeholder="New crate..." maxlength="255">
                <button class="ymmude-btn ymmude-btn-sm" data-action="new-crate" title="Create Crate">+</button>
            </div>
        </div>
        <div class="ymmude-visualizer">
            <div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div>
        </div>
        <div class="ymmude-track-info">
            <div class="track-title" data-field="title">Loading your library...</div>
            <div class="track-artist" data-field="artist"></div>
        </div>
        <div class="ymmude-progress-container">
            <div class="ymmude-progress-bar">
                <div class="ymmude-progress-fill" data-field="progress" style="width: 0%"></div>
            </div>
            <div class="ymmude-time">
                <span class="time-current" data-field="position">0:00</span>
                <span class="time-separator">/</span>
                <span class="time-total" data-field="duration">0:00</span>
            </div>
        </div>
        <audio class="ymmude-audio" preload="auto"></audio>
        <div class="ymmude-controls">
            <button class="ymmude-btn ymmude-btn-prev" data-action="prev" aria-label="Previous" title="Previous">&#9664;</button>
            <button class="ymmude-btn ymmude-btn-play" data-action="play" aria-label="Play/Pause">
                <span class="ymmude-icon-play">&#9654;</span>
                <span class="ymmude-icon-stop">&#9209;</span>
            </button>
            <button class="ymmude-btn ymmude-btn-next" data-action="next" aria-label="Next" title="Next">&#9654;</button>
            <button class="ymmude-btn ymmude-btn-loop loop-off" data-action="loop" title="Loop: Off">&#128260;</button>
            <div class="ymmude-volume">
                <span class="volume-icon">&#128266;</span>
                <input type="range" class="volume-slider" min="0" max="100" value="80">
            </div>
            <button class="ymmude-btn ymmude-popout-btn" data-action="popup" aria-label="Pop out player" title="Open in popup window">&#10697;</button>
        </div>
    </div>
    <div class="ymmude-next-track">
        <span class="next-label">UP NEXT</span>
        <span class="next-info" data-field="next">Loading...</span>
    </div>
    <div class="ymmude-connection" data-field="connection">
        <span class="conn-status">&#9679; Connected</span>
    </div>
    <div class="ymmude-playlist-header">
        <span class="playlist-label">&#9776; PLAYLIST</span>
    </div>
    <div class="ymmude-playlist">
        <div class="ymmude-track-item loading">Loading tracks...</div>
    </div>
</div>
        <?php
        return ob_get_clean();
    }

    private function dispatch(string $action): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        switch ($action) {
            case 'getState':    $this->serveUserState(); break;
            case 'getMusic':    $this->serveMusicList(); break;
            case 'getCrateMusic': $this->serveCrateMusicList(); break;
            case 'getCrates':   $this->serveCratesList(); break;
            case 'playTrack':   $this->servePlayTrack(); break;
            case 'pause':       $this->servePause(); break;
            case 'setVolume':   $this->serveSetVolume(); break;
            case 'setCrate':    $this->serveSetCrate(); break;
            case 'createCrate': $this->serveCreateCrate(); break;
            case 'deleteCrate': $this->serveDeleteCrate(); break;
            case 'addToCrate':  $this->serveAddToCrate(); break;
            case 'removeFromCrate': $this->serveRemoveFromCrate(); break;
            case 'nextTrack':   $this->serveNextTrack(); break;
            case 'prevTrack':   $this->servePrevTrack(); break;
            case 'seek':        $this->serveSeek(); break;
            case 'loopMode':    $this->serveLoopMode(); break;
            case 'popup':       $this->servePopupPlayer(); break;
            default:
                echo json_encode(['error' => 'Unknown action: ' . $action]);
        }
    }

    // ============================================================
    //  USER STATE
    // ============================================================

    private function getUserState(): array
    {
        $userId = $this->getUserId();
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select('*')
            ->from(self::USER_STATE_TABLE)
            ->where('user_id = ' . (int)$userId);
        $db->setQuery($query);
        $state = $db->loadAssoc();
        return $state ?: $this->initUserState();
    }

    private function initUserState(): array
    {
        $userId = $this->getUserId();
        $db     = $this->db;
        $now    = Factory::getDate()->toSql();
        // Use raw SQL with literal NULL to avoid $db->quote(null) inserting empty string
        // into INT columns, which causes MariaDB error 1366.
        $db->setQuery(
            "INSERT IGNORE INTO " . self::USER_STATE_TABLE .
            " (user_id, current_crate_id, current_music_id, track_position, is_playing, volume, loop_mode, updated)" .
            " VALUES (" . (int)$userId . ", NULL, NULL, 0, 0, 80, 0, " . $db->quote($now) . ")"
        );
        $db->execute();
        return [
            'user_id'          => $userId,
            'current_crate_id' => null,
            'current_music_id' => null,
            'track_position'   => 0,
            'is_playing'       => 0,
            'volume'           => 80,
            'loop_mode'        => 0,
            'updated'          => $now,
        ];
    }

    private function saveUserState(array $data): void
    {
        $userId = $this->getUserId();
        $db = $this->db;
        $data['updated'] = Factory::getDate()->toSql();
        $pairs = [];
        foreach ($data as $k => $v) {
            if ($k === 'user_id') continue;
            // Use literal NULL for null values — $db->quote(null) returns '' which
            // causes MariaDB error 1366 on INT columns and silently aborts the UPDATE.
            if ($v === null) {
                $pairs[] = $db->quoteName($k) . ' = NULL';
            } else {
                $pairs[] = $db->quoteName($k) . ' = ' . $db->quote($v);
            }
        }
        $db->setQuery(
            $db->getQuery(true)
                ->update(self::USER_STATE_TABLE)
                ->set(implode(', ', $pairs))
                ->where('user_id = ' . (int)$userId)
        );
        $db->execute();
    }

    // ============================================================
    //  MUSIC COLLECTION
    // ============================================================

    private function getUserMusic(): array
    {
        $userId = $this->getUserId();
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select('*')
            ->from(self::Y2META_TABLE)
            ->where('user_id = ' . (int)$userId)
            ->where('state = 1')
            ->order('id ASC');
        $db->setQuery($query);
        return $db->loadAssocList() ?: [];
    }

    private function getCrateMusic(int $crateId): array
    {
        $db = $this->db;
        $y2meta = self::Y2META_TABLE;
        $ct = self::CRATE_TRACKS_TABLE;
        $query = "SELECT m.* FROM $y2meta m
                   INNER JOIN $ct ct ON ct.music_id = m.id
                   WHERE ct.crate_id = " . (int)$crateId . "
                   AND m.state = 1
                   ORDER BY ct.position ASC, m.id ASC";
        $db->setQuery($query);
        return $db->loadAssocList() ?: [];
    }

    private function getMusicForCrate(?int $crateId): array
    {
        if ($crateId === null || $crateId === 0) {
            return $this->getUserMusic();
        }
        $music = $this->getCrateMusic($crateId);
        return empty($music) ? $this->getUserMusic() : $music;
    }

    private function buildAudioUrl(int $userId, string $filePath): string
    {
        // Use ComponentHelper, not $app->getParams(): during a com_ajax raw request
        // there is no active menu item, so $app->getParams() throws
        // 'MenuFactoryInterface has not been registered'. ComponentHelper reads
        // component params straight from the DB without touching the menu/router.
        $downloadPath = ComponentHelper::getParams('com_y2meta')->get('download_path', 'media/com_y2meta/music')
            ?: 'media/com_y2meta/music';
        return Uri::root() . $downloadPath . '/' . $userId . '/' . rawurlencode($filePath);
    }

    // ============================================================
    //  AJAX SERVERS
    // ============================================================

    private function serveUserState(): void
    {
        try {
            $state = $this->getUserState();
            $music = $this->getMusicForCrate(
                $state['current_crate_id'] ? (int)$state['current_crate_id'] : null
            );

            $currentTrack = null;
            $nextTrack = null;

            if ($state['current_music_id'] && !empty($music)) {
                foreach ($music as $i => $track) {
                    if ((int)$track['id'] === (int)$state['current_music_id']) {
                        $currentTrack = $track;
                        $nextTrack = $music[$i + 1] ?? ($music[0] ?? null);
                        break;
                    }
                }
                if (!$currentTrack && !empty($music)) {
                    $currentTrack = $music[0];
                    $nextTrack = $music[1] ?? $music[0];
                }
            } elseif (!empty($music)) {
                $currentTrack = $music[0];
                $nextTrack = $music[1] ?? $music[0];
            }

            $response = [
                'is_playing' => (bool)$state['is_playing'],
                'volume' => (int)$state['volume'],
                'loop_mode' => (int)($state['loop_mode'] ?? 0),
                'current_crate_id' => $state['current_crate_id'],
            ];

            if ($currentTrack) {
                $response['current'] = [
                    'id' => $currentTrack['id'],
                    'file' => $this->buildAudioUrl(
                        $currentTrack['user_id'],
                        $currentTrack['file_path']
                    ),
                    'title' => $currentTrack['title'] ?: 'Unknown Track',
                    'artist' => $currentTrack['artist'] ?: 'Unknown Artist',
                    'duration' => (int)$currentTrack['duration'],
                    'position' => (int)$state['track_position'],
                    'thumbnail' => $currentTrack['thumbnail_url'] ?? null,
                ];
            }

            if ($nextTrack) {
                $response['next'] = [
                    'title' => $nextTrack['title'] ?: 'Unknown',
                    'artist' => $nextTrack['artist'] ?: 'Unknown',
                ];
            }

            echo json_encode($response);
        } catch (\Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    private function serveMusicList(): void
    {
        try {
            $state = $this->getUserState();
            $music = $this->getMusicForCrate(
                $state['current_crate_id'] ? (int)$state['current_crate_id'] : null
            );
            $result = [];
            foreach ($music as $track) {
                $result[] = [
                    'id'       => $track['id'],
                    'title'    => $track['title'],
                    'artist'   => $track['artist'],
                    'duration' => (int)$track['duration'],
                    'file'     => $this->buildAudioUrl($track['user_id'], $track['file_path']),
                    'thumbnail'=> $track['thumbnail_url'] ?? null,
                ];
            }
            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    private function serveCrateMusicList(): void
    {
        try {
            $crateId = (int)Factory::getApplication()->input->get('crate_id', 0, 'INT');
            // Strict: only return tracks actually in the crate; NO fallback to full library
            $music = $crateId > 0 ? $this->getCrateMusic($crateId) : $this->getUserMusic();
            $result = [];
            foreach ($music as $track) {
                $result[] = [
                    'id'        => $track['id'],
                    'title'     => $track['title'],
                    'artist'    => $track['artist'],
                    'duration'  => (int)$track['duration'],
                    'file'      => $this->buildAudioUrl($track['user_id'], $track['file_path']),
                    'thumbnail' => $track['thumbnail_url'] ?? null,
                ];
            }
            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    private function servePlayTrack(): void
    {
        $input = Factory::getApplication()->input;
        $musicId = $input->getInt('id');
        $songIndex = $input->getInt('index', -1);

        if ($songIndex >= 0) {
            $state = $this->getUserState();
            $music = $this->getMusicForCrate(
                $state['current_crate_id'] ? (int)$state['current_crate_id'] : null
            );
            if (isset($music[$songIndex])) {
                $musicId = (int)$music[$songIndex]['id'];
            }
        }

        if ($musicId) {
            $this->saveUserState([
                'current_music_id' => $musicId,
                'track_position' => 0,
                'is_playing' => 1,
            ]);
            echo json_encode(['success' => true, 'music_id' => $musicId]);
        } else {
            echo json_encode(['error' => 'No track specified']);
        }
    }

    private function servePause(): void
    {
        $input = Factory::getApplication()->input;
        $position = $input->getInt('position', 0);
        $this->saveUserState(['track_position' => $position, 'is_playing' => 0]);
        echo json_encode(['success' => true]);
    }

    private function serveSetVolume(): void
    {
        $input = Factory::getApplication()->input;
        $volume = max(0, min(100, $input->getInt('volume', 80)));
        $this->saveUserState(['volume' => $volume]);
        echo json_encode(['success' => true, 'volume' => $volume]);
    }

    private function serveSetCrate(): void
    {
        $input = Factory::getApplication()->input;
        $crateId = $input->getInt('crate_id', 0);
        $this->saveUserState([
            'current_crate_id' => $crateId > 0 ? $crateId : null,
            'current_music_id' => null,
            'track_position' => 0,
            'is_playing' => 0,
        ]);
        echo json_encode(['success' => true, 'crate_id' => $crateId > 0 ? $crateId : null]);
    }

    private function serveCratesList(): void
    {
        $userId = $this->getUserId();
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select('c.*, COUNT(ct.id) as track_count')
            ->from(self::CRATES_TABLE . ' c')
            ->leftJoin(self::CRATE_TRACKS_TABLE . ' ct ON ct.crate_id = c.id')
            ->where('c.user_id = ' . (int)$userId)
            ->group('c.id')
            ->order('c.name ASC');
        $db->setQuery($query);
        $crates = $db->loadAssocList() ?: [];

        $music = $this->getUserMusic();
        $result = [
            ['id' => 0, 'name' => 'All Music (Library)', 'track_count' => count($music), 'is_default' => true]
        ];
        foreach ($crates as $crate) {
            $result[] = [
                'id' => (int)$crate['id'],
                'name' => $crate['name'],
                'track_count' => (int)$crate['track_count'],
                'is_default' => false,
            ];
        }
        echo json_encode($result);
    }

    private function serveCreateCrate(): void
    {
        $input = Factory::getApplication()->input;
        $name = trim($input->getString('name', ''));
        if (empty($name)) {
            echo json_encode(['error' => 'Crate name required']);
            return;
        }
        $userId = $this->getUserId();
        $db = $this->db;
        $now = Factory::getDate()->toSql();
        $db->setQuery(
            $db->getQuery(true)
                ->insert(self::CRATES_TABLE)
                ->columns(['user_id', 'name', 'created'])
                ->values(implode(',', [$db->quote($userId), $db->quote($name), $db->quote($now)]))
        );
        $db->execute();
        echo json_encode(['success' => true, 'id' => $db->insertid(), 'name' => $name]);
    }

    private function serveDeleteCrate(): void
    {
        $input = Factory::getApplication()->input;
        $crateId = $input->getInt('crate_id', 0);
        $db = $this->db;
        $db->setQuery(
            $db->getQuery(true)
                ->delete(self::CRATES_TABLE)
                ->where('id = ' . (int)$crateId)
                ->where('user_id = ' . (int)$this->getUserId())
        );
        $db->execute();
        echo json_encode(['success' => true]);
    }

    private function serveAddToCrate(): void
    {
        $input = Factory::getApplication()->input;
        $crateId = $input->getInt('crate_id', 0);
        $musicId = $input->getInt('music_id', 0);
        if (!$crateId || !$musicId) {
            echo json_encode(['error' => 'crate_id and music_id required']);
            return;
        }
        $db = $this->db;
        // Verify crate belongs to user
        $db->setQuery(
            $db->getQuery(true)
                ->select('id')
                ->from(self::CRATES_TABLE)
                ->where('id = ' . (int)$crateId)
                ->where('user_id = ' . (int)$this->getUserId())
        );
        if (!$db->loadResult()) {
            echo json_encode(['error' => 'Crate not found']);
            return;
        }
        // Check if already in crate
        $db->setQuery(
            $db->getQuery(true)
                ->select('id')
                ->from(self::CRATE_TRACKS_TABLE)
                ->where('crate_id = ' . (int)$crateId)
                ->where('music_id = ' . (int)$musicId)
        );
        if ($db->loadResult()) {
            echo json_encode(['success' => true, 'message' => 'Already in crate']);
            return;
        }
        // Get max position
        $db->setQuery(
            $db->getQuery(true)
                ->select('MAX(position)')
                ->from(self::CRATE_TRACKS_TABLE)
                ->where('crate_id = ' . (int)$crateId)
        );
        $maxPos = (int)$db->loadResult();
        $db->setQuery(
            $db->getQuery(true)
                ->insert(self::CRATE_TRACKS_TABLE)
                ->columns(['crate_id', 'music_id', 'position'])
                ->values(implode(',', [$db->quote($crateId), $db->quote($musicId), $db->quote($maxPos + 1)]))
        );
        $db->execute();
        echo json_encode(['success' => true]);
    }

    private function serveRemoveFromCrate(): void
    {
        $input = Factory::getApplication()->input;
        $crateId = $input->getInt('crate_id', 0);
        $musicId = $input->getInt('music_id', 0);
        $db = $this->db;
        $query = "DELETE ct FROM " . self::CRATE_TRACKS_TABLE . " ct
                   INNER JOIN " . self::CRATES_TABLE . " c ON c.id = ct.crate_id
                   WHERE ct.crate_id = " . (int)$crateId . "
                   AND ct.music_id = " . (int)$musicId . "
                   AND c.user_id = " . (int)$this->getUserId();
        $db->setQuery($query);
        $db->execute();
        echo json_encode(['success' => true]);
    }

    private function serveNextTrack(): void
    {
        $state = $this->getUserState();
        $music = $this->getMusicForCrate(
            $state['current_crate_id'] ? (int)$state['current_crate_id'] : null
        );
        if (empty($music)) {
            echo json_encode(['error' => 'No tracks available']);
            return;
        }
        $currentIndex = -1;
        if ($state['current_music_id']) {
            foreach ($music as $i => $track) {
                if ((int)$track['id'] === (int)$state['current_music_id']) {
                    $currentIndex = $i;
                    break;
                }
            }
        }
        $nextIndex = ($currentIndex + 1) % count($music);
        $nextTrack = $music[$nextIndex];
        $this->saveUserState([
            'current_music_id' => $nextTrack['id'],
            'track_position' => 0,
            'is_playing' => 1,
        ]);
        echo json_encode([
            'success' => true,
            'music_id' => $nextTrack['id'],
            'index' => $nextIndex,
            'title' => $nextTrack['title'],
            'artist' => $nextTrack['artist'],
        ]);
    }

    private function servePrevTrack(): void
    {
        $state = $this->getUserState();
        $music = $this->getMusicForCrate(
            $state['current_crate_id'] ? (int)$state['current_crate_id'] : null
        );
        if (empty($music)) {
            echo json_encode(['error' => 'No tracks available']);
            return;
        }
        $currentIndex = 0;
        if ($state['current_music_id']) {
            foreach ($music as $i => $track) {
                if ((int)$track['id'] === (int)$state['current_music_id']) {
                    $currentIndex = $i;
                    break;
                }
            }
        }
        $prevIndex = ($currentIndex - 1 + count($music)) % count($music);
        $prevTrack = $music[$prevIndex];
        $this->saveUserState([
            'current_music_id' => $prevTrack['id'],
            'track_position' => 0,
            'is_playing' => 1,
        ]);
        echo json_encode([
            'success' => true,
            'music_id' => $prevTrack['id'],
            'index' => $prevIndex,
            'title' => $prevTrack['title'],
            'artist' => $prevTrack['artist'],
        ]);
    }

    private function serveSeek(): void
    {
        $input = Factory::getApplication()->input;
        $position = $input->getInt('position', 0);
        $this->saveUserState(['track_position' => $position]);
        echo json_encode(['success' => true, 'position' => $position]);
    }

    private function serveLoopMode(): void
    {
        $input = Factory::getApplication()->input;
        $mode = $input->getInt('mode', 0) % 3;
        $this->saveUserState(['loop_mode' => $mode]);
        echo json_encode(['success' => true, 'loop_mode' => $mode]);
    }

    // ============================================================
    //  POPUP PLAYER
    // ============================================================

    private function servePopupPlayer(): void
    {
        $ajaxUrl = Uri::root() . 'index.php?option=com_ajax&plugin=djymmude&format=json&action=getState';
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        echo '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DJ Ymmude - Pop-Out Player</title>
<style>
:root{--bg:#131313;--surface:#1e1e1e;--surface-light:#2a2a2a;--text:#d4d4d4;--muted:#808080;--blue:#2b5ab9;--blue-glow:#3d6fd6;--red:#cf6679;--green:#4caf50;--radius:12px}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--bg);color:var(--text);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px;user-select:none}
.ply{background:var(--bg);border:1px solid var(--surface-light);border-radius:var(--radius);padding:24px 20px 20px;width:100%;max-width:390px;position:relative;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.4)}
.ply::before{content:"";position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--blue),var(--red),var(--blue));background-size:200% 100%;animation:flow 4s linear infinite}
@keyframes flow{0%{background-position:0% 50%}100%{background-position:200% 50%}}
.badge{text-align:center;font-size:10px;text-transform:uppercase;letter-spacing:2px;color:var(--muted);margin-bottom:12px}
.badge span{color:var(--blue)}
.hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:11px;text-transform:uppercase;letter-spacing:1px}
.live{display:flex;align-items:center;gap:6px}
.ldot{width:8px;height:8px;background:var(--red);border-radius:50%;animation:pulse 2s ease-in-out infinite;box-shadow:0 0 8px var(--red)}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.6;transform:scale(.9)}}
.ltxt{color:var(--red);font-weight:600}
.viz{display:flex;justify-content:center;align-items:flex-end;gap:4px;height:40px;margin-bottom:16px}
.viz .b{width:6px;background:linear-gradient(to top,var(--blue),var(--blue-glow));border-radius:3px;animation:vb .8s ease infinite;opacity:1}
.playing .viz .b{animation-duration:.4s;opacity:1}
.viz .b:nth-child(1){height:20%;animation-delay:0s}
.viz .b:nth-child(2){height:60%;animation-delay:.1s}
.viz .b:nth-child(3){height:80%;animation-delay:.2s}
.viz .b:nth-child(4){height:50%;animation-delay:.3s}
.viz .b:nth-child(5){height:30%;animation-delay:.4s}
@keyframes vb{0%,100%{transform:scaleY(.5)}50%{transform:scaleY(1)}}
.ti{text-align:center;margin-bottom:16px}
.tt{font-size:18px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ta{font-size:13px;color:var(--muted)}
.pb{height:4px;background:var(--surface-light);border-radius:2px;overflow:hidden;margin-bottom:8px}
.pf{height:100%;background:linear-gradient(90deg,var(--blue),var(--blue-glow));border-radius:2px;transition:width 1s linear;box-shadow:0 0 10px var(--blue)}
.tm{display:flex;justify-content:center;gap:8px;font-size:12px;color:var(--muted);margin-bottom:16px}
.tc{color:var(--text)}
.ctls{display:flex;justify-content:center;align-items:center;gap:8px;margin-bottom:16px}
.btn{background:var(--surface);border:1px solid var(--surface-light);border-radius:50%;width:40px;height:40px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text);font-size:14px}
.btn:hover{background:var(--surface-light);border-color:var(--blue)}
.btn:active{transform:scale(.95)}
.sel{flex:1;max-width:180px;background:var(--surface);border:1px solid var(--surface-light);color:var(--text);padding:8px 12px;border-radius:6px;font-size:12px}
.nxt{background:var(--surface);border-radius:8px;padding:12px;text-align:center;font-size:12px;margin-bottom:8px}
.nl{display:block;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px;font-size:10px}
.ni{color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block}
.conn{text-align:center;font-size:11px}
.cs{color:var(--green)}
audio{display:none}
</style>
</head>
<body>
<div class="ply" id="p">
<div class="badge"><span>&#9835;</span> DJ Ymmude &mdash; Pop-Out Player</div>
<div class="hdr"><span class="live"><span class="ldot"></span><span class="ltxt">LIVE</span></span></div>
<div class="viz"><div class="b"></div><div class="b"></div><div class="b"></div><div class="b"></div><div class="b"></div></div>
<div class="ti"><div class="tt" id="tt">Connecting...</div><div class="ta" id="ta"></div></div>
<div class="ctls">
<button class="btn" id="prev" title="Previous">&#9664;</button>
<button class="btn" id="toggle" title="Play/Pause"><span class="ply">&#9654;</span><span class="stp">&#9209;</span></button>
<button class="btn" id="next" title="Next">&#9654;</button>
</div>
<select class="sel" id="sel"><option value="0">[Loading crates...]</option></select>
<div class="pb"><div class="pf" id="pf" style="width:0%"></div></div>
<div class="tm"><span class="tc" id="tp">0:00</span><span>/</span><span id="td">0:00</span></div>
<div class="nxt"><span class="nl">UP NEXT</span><span class="ni" id="nn">Loading...</span></div>
<div class="conn"><span class="cs" id="conn">&#9679; Connected</span></div>
</div>
<audio id="a" preload="auto"></audio>
<script>
var U="' . json_encode($ajaxUrl) . '";
var A="index.php?option=com_ajax&plugin=djymmude&format=json";
var a=document.getElementById("a"),p=document.getElementById("p"),playing=false,cur=null,loopMode=0,curIdx=-1,queue=[],curCrate=0;
function f(){return fetch(U).then(function(r){return r.json()}).catch(function(){return null})}
function q(u){return fetch(u+"&t="+Date.now()).then(function(r){return r.json()}).catch(function(){return null})}
a.addEventListener("timeupdate",function(){var c=a.currentTime,d=a.duration;if(!d||isNaN(d))return;document.getElementById("tp").textContent=fmt(c);document.getElementById("td").textContent=fmt(d);document.getElementById("pf").style.width=((c/d)*100)+"%"});
a.addEventListener("ended",function(){if(loopMode==2){a.currentTime=0;a.play()}else if(loopMode==1&&cur){curIdx=(curIdx+1)%queue.length;playIdx(curIdx)}else{nextTrack()}});
document.getElementById("toggle").addEventListener("click",function(){if(playing)stop();else start()});
document.getElementById("next").addEventListener("click",nextTrack);
document.getElementById("prev").addEventListener("click",prevTrack);
document.getElementById("sel").addEventListener("change",function(){setCrate(parseInt(this.value))});
a.volume=.8;

function loadPlay(t){cur=t;var tmt=null;var done=false;var r=function(){if(done)return;done=true;if(tmt)clearTimeout(tmt);a.removeEventListener("canplay",r);a.removeEventListener("error",e);if(t.position>0)a.currentTime=t.position;a.play().then(function(){playing=true;p.classList.add("playing")})};var e=function(){if(done)return;done=true;if(tmt)clearTimeout(tmt);a.removeEventListener("canplay",r);a.removeEventListener("error",e);playing=false};tmt=setTimeout(function(){if(done)return;done=true;a.removeEventListener("canplay",r);a.removeEventListener("error",e);playing=false},15000);a.src=t.file;a.load();a.addEventListener("canplay",r);a.addEventListener("error",e)}
function start(){f().then(function(s){if(!s||!s.current)return;cur=s.current;curIdx=queue.findIndex(function(t){return t.id==cur.id});if(curIdx==-1)curIdx=0;loadPlay(cur)})}
function stop(){a.pause();playing=false;p.classList.remove("playing");savePos()}
function nextTrack(){q(A+"&action=nextTrack").then(function(d){if(d&&d.success)f().then(function(s){if(s&&s.current)loadPlay(s.current)})})}
function prevTrack(){q(A+"&action=prevTrack").then(function(d){if(d&&d.success)f().then(function(s){if(s&&s.current)loadPlay(s.current)})})}
function playIdx(i){if(i>=0&&i<queue.length){cur=queue[i];loadPlay(cur)}}
function savePos(){if(cur&&a.currentTime>0){var x=new XMLHttpRequest();x.open("GET",A+"&action=pause&position="+Math.floor(a.currentTime)+"&t="+Date.now());x.send()}}
x=new XMLHttpRequest();x.open("GET",A+"&action=setCrate&crate_id="+curCrate+"&t="+Date.now());x.send();
function loadQueue(){q(A+"&action=getMusic").then(function(d){if(Array.isArray(d))queue=d})}
function loadCrates(){q(A+"&action=getCrates").then(function(d){var s=document.getElementById("sel");if(!s||!Array.isArray(d))return;s.innerHTML="";d.forEach(function(c){var o=document.createElement("option");o.value=c.id;o.textContent=c.name+" ("+c.track_count+")";if(c.id===curCrate)o.selected=true;s.appendChild(o)})})}
function setCrate(id){curCrate=id;q(A+"&action=setCrate&crate_id="+id).then(function(){loadQueue()})}
setInterval(function(){f().then(function(s){if(!s)return;if(s.current){document.getElementById("tt").textContent=s.current.title||"";document.getElementById("ta").textContent=s.current.artist||"";if(!playing){document.getElementById("tp").textContent=fmt(s.current.position||0);document.getElementById("td").textContent=fmt(s.current.duration||0);document.getElementById("pf").style.width=s.current.duration?((s.current.position/s.current.duration)*100)+"%":"0%"}}if(s.next){var n=s.next.title||"";if(s.next.artist)n+=" \u2014 "+s.next.artist;document.getElementById("nn").textContent=n}loopMode=s.loop_mode||0})},10000);
loadQueue();loadCrates();
function fmt(s){if(!s||isNaN(s))return"0:00";var m=Math.floor(s/60),se=Math.floor(s%60);return m+":"+(se<10?"0":"")+se}
</script>
</body>
</html>';
    }

    // ============================================================
    //  HELPERS
    // ============================================================

    private function getUserId(): int
    {
        $user = Factory::getUser();
        return (int)$user->id ?: 0;
    }

    // ============================================================
    //  INSTALL
    // ============================================================

    public function onExtensionAfterInstall($installer, $eid)
    {
        $this->createTables();
    }

    private function createTables(): void
    {
        $db = $this->db;
        $db->setQuery(
            "CREATE TABLE IF NOT EXISTS " . self::CRATES_TABLE . " (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                created DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $db->execute();

        $db->setQuery(
            "CREATE TABLE IF NOT EXISTS " . self::CRATE_TRACKS_TABLE . " (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                crate_id INT NOT NULL,
                music_id INT NOT NULL,
                position INT DEFAULT 0,
                INDEX idx_crate_id (crate_id),
                INDEX idx_music_id (music_id),
                UNIQUE KEY idx_crate_music (crate_id, music_id),
                FOREIGN KEY (crate_id) REFERENCES " . self::CRATES_TABLE . "(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $db->execute();

        $db->setQuery(
            "CREATE TABLE IF NOT EXISTS " . self::USER_STATE_TABLE . " (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                current_crate_id INT DEFAULT NULL,
                current_music_id INT DEFAULT NULL,
                track_position INT DEFAULT 0,
                is_playing TINYINT(1) DEFAULT 0,
                volume INT DEFAULT 80,
                loop_mode TINYINT(1) DEFAULT 0,
                updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY idx_user_id (user_id),
                INDEX idx_updated (updated)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $db->execute();

        // Drop legacy state table if it exists
        $db->setQuery('DROP TABLE IF EXISTS #__dj_ymmude_state');
        try {
            $db->execute();
        } catch (\Throwable $e) {
            // Ignore
        }
    }
}
