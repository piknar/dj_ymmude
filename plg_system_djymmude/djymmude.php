<?php
/**
 * DJ Ymmude System Plugin
 * Broadcast engine - everyone hears the same track
 * With real listener tracking and popup player support
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;

class PlgSystemDjYmmude extends CMSPlugin
{
    protected $autoloadLanguage = true;
    protected $db;

    private const STATE_TABLE = '#__dj_ymmude_state';
    private const LISTENERS_TABLE = '#__dj_ymmude_listeners';
    private const ALLOWED_EXTENSIONS = ['mp3', 'ogg', 'wav', 'm4a', 'flac'];
    private const LISTENER_TIMEOUT = 45; // seconds before considered gone

    public function onAfterInitialise()
    {
        $app = Factory::getApplication();
        $option = $app->input->get('option', '');
        $task = $app->input->get('task', '');

        if ($option === 'com_ajax' && $task === 'djymmude.getstate') {
            $this->serveBroadcastState();
            $app->close();
        }

        if ($option === 'com_ajax' && $task === 'djymmude.popup') {
            $this->servePopupPlayer();
            $app->close();
        }
    }

    /**
     * Serve standalone popup player HTML page
     */
    private function servePopupPlayer(): void
    {
        $ajaxUrl = Uri::root() . 'index.php?option=com_ajax&task=djymmude.getstate';

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        echo '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DJ Ymmude - Pop-Out Player</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
:root {
    --ymmude-bg: #131313;
    --ymmude-surface: #1e1e1e;
    --ymmude-surface-light: #2a2a2a;
    --ymmude-text: #d4d4d4;
    --ymmude-text-muted: #808080;
    --ymmude-blue: #2b5ab9;
    --ymmude-blue-glow: #3d6fd6;
    --ymmude-red: #cf6679;
    --ymmude-red-glow: #e07a8d;
    --ymmude-green: #4caf50;
    --ymmude-radius: 12px;
    --ymmude-transition: all 0.3s ease;
}
body {
    background: var(--ymmude-bg);
    color: var(--ymmude-text);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 16px;
    -webkit-user-select: none;
    user-select: none;
}
.popup-player {
    background: var(--ymmude-bg);
    border: 1px solid var(--ymmude-surface-light);
    border-radius: var(--ymmude-radius);
    padding: 24px 20px 20px;
    width: 100%;
    max-width: 390px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,0.4);
}
.popup-player::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--ymmude-blue), var(--ymmude-red), var(--ymmude-blue));
    background-size: 200% 100%;
    animation: border-flow 4s linear infinite;
}
@keyframes border-flow {
    0%   { background-position: 0% 50%; }
    100% { background-position: 200% 50%; }
}
.popup-badge {
    text-align: center;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: var(--ymmude-text-muted);
    margin-bottom: 12px;
}
.popup-badge span { color: var(--ymmude-blue); }
.pp-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.pp-live { display: flex; align-items: center; gap: 6px; }
.pp-live-dot {
    width: 8px; height: 8px;
    background: var(--ymmude-red);
    border-radius: 50%;
    animation: pulse 2s ease-in-out infinite;
    box-shadow: 0 0 8px var(--ymmude-red-glow);
}
@keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%     { opacity:0.6; transform:scale(0.9); }
}
.pp-live-text { color: var(--ymmude-red); font-weight: 600; }
.pp-listeners { color: var(--ymmude-text-muted); }
.pp-listener-count { color: var(--ymmude-blue); font-weight: 600; }
.pp-visualizer {
    display: flex;
    justify-content: center;
    align-items: flex-end;
    gap: 4px;
    height: 40px;
    margin-bottom: 16px;
}
.pp-visualizer .bar {
    width: 6px;
    background: linear-gradient(to top, var(--ymmude-blue), var(--ymmude-blue-glow));
    border-radius: 3px;
    animation: vbounce 0.8s ease-in-out infinite;
    opacity: 0.6;
}
.pp-visualizer .bar:nth-child(1){height:20%;animation-delay:0s;}
.pp-visualizer .bar:nth-child(2){height:60%;animation-delay:0.1s;}
.pp-visualizer .bar:nth-child(3){height:80%;animation-delay:0.2s;}
.pp-visualizer .bar:nth-child(4){height:50%;animation-delay:0.3s;}
.pp-visualizer .bar:nth-child(5){height:30%;animation-delay:0.4s;}
.popup-player.playing .pp-visualizer .bar {
    opacity: 1;
    animation-duration: 0.4s;
}
.popup-player:not(.playing) .pp-visualizer .bar {
    animation: none;
    height: 10%;
    opacity: 0.3;
}
@keyframes vbounce {
    0%,100% { transform: scaleY(0.5); }
    50%     { transform: scaleY(1); }
}
.pp-track-info {
    text-align: center;
    margin-bottom: 16px;
}
.pp-title {
    font-size: 18px;
    font-weight: 600;
    color: var(--ymmude-text);
    margin-bottom: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pp-artist {
    font-size: 13px;
    color: var(--ymmude-text-muted);
}
.pp-progress-container { margin-bottom: 16px; }
.pp-progress-bar {
    height: 4px;
    background: var(--ymmude-surface-light);
    border-radius: 2px;
    overflow: hidden;
    margin-bottom: 8px;
}
.pp-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--ymmude-blue), var(--ymmude-blue-glow));
    border-radius: 2px;
    transition: width 1s linear;
    box-shadow: 0 0 10px var(--ymmude-blue);
    width: 0%;
}
.pp-time {
    display: flex;
    justify-content: center;
    gap: 8px;
    font-size: 12px;
    color: var(--ymmude-text-muted);
    font-variant-numeric: tabular-nums;
}
.pp-time-current { color: var(--ymmude-text); }
.pp-controls {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 16px;
    margin-bottom: 16px;
}
.pp-btn {
    background: var(--ymmude-surface);
    border: 1px solid var(--ymmude-surface-light);
    border-radius: 50%;
    width: 50px; height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--ymmude-transition);
    color: var(--ymmude-text);
    font-size: 18px;
}
.pp-btn:hover {
    background: var(--ymmude-surface-light);
    border-color: var(--ymmude-blue);
    transform: scale(1.05);
}
.pp-btn:active { transform: scale(0.95); }
.pp-toggle .icon-stop { display: none; }
.pp-toggle .icon-play { display: inline; }
.popup-player.playing .pp-toggle .icon-stop { display: inline; }
.popup-player.playing .pp-toggle .icon-play { display: none; }
.pp-volume {
    display: flex;
    align-items: center;
    gap: 8px;
}
.pp-volume-icon { font-size: 14px; opacity: 0.7; }
.pp-volume-slider {
    -webkit-appearance: none;
    appearance: none;
    width: 80px; height: 4px;
    background: var(--ymmude-surface-light);
    border-radius: 2px;
    outline: none;
}
.pp-volume-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 12px; height: 12px;
    background: var(--ymmude-blue);
    border-radius: 50%;
    cursor: pointer;
}
.pp-next-track {
    background: var(--ymmude-surface);
    border-radius: 8px;
    padding: 12px;
    text-align: center;
    font-size: 12px;
}
.pp-next-label {
    display: block;
    color: var(--ymmude-text-muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 4px;
    font-size: 10px;
}
.pp-next-info {
    color: var(--ymmude-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
}
.pp-connection {
    text-align: center;
    margin-top: 12px;
    font-size: 11px;
}
.pp-conn-status { color: var(--ymmude-green); }
audio { display: none; }
</style>
</head>
<body>
<div class="popup-player" id="popupPlayer">
    <div class="popup-badge"><span>&#9835;</span> DJ Ymmude &mdash; Pop-Out Player</div>
    <div class="pp-header">
        <span class="pp-live">
            <span class="pp-live-dot"></span>
            <span class="pp-live-text">LIVE</span>
        </span>
        <span class="pp-listeners">
            <span class="pp-listener-count" id="ppListeners">0</span> listening
        </span>
    </div>
    <div class="pp-visualizer">
        <div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div>
    </div>
    <div class="pp-track-info">
        <div class="pp-title" id="ppTitle">Connecting...</div>
        <div class="pp-artist" id="ppArtist"></div>
    </div>
    <div class="pp-progress-container">
        <div class="pp-progress-bar">
            <div class="pp-progress-fill" id="ppProgress"></div>
        </div>
        <div class="pp-time">
            <span class="pp-time-current" id="ppPosition">0:00</span>
            <span>/</span>
            <span id="ppDuration">0:00</span>
        </div>
    </div>
    <audio id="ppAudio" preload="auto"></audio>
    <div class="pp-controls">
        <button class="pp-btn pp-toggle" id="ppToggle" aria-label="Play/Stop">
            <span class="icon-play">&#9654;</span>
            <span class="icon-stop">&#9209;</span>
        </button>
        <div class="pp-volume">
            <span class="pp-volume-icon">&#128266;</span>
            <input type="range" class="pp-volume-slider" id="ppVolume" min="0" max="100" value="80">
        </div>
    </div>
    <div class="pp-next-track">
        <span class="pp-next-label">UP NEXT</span>
        <span class="pp-next-info" id="ppNext">Loading...</span>
    </div>
    <div class="pp-connection">
        <span class="pp-conn-status" id="ppConn">&#9679; Connected</span>
    </div>
</div>
<script>
(function(){
    "use strict";
    var AJAX_URL = ' . json_encode($ajaxUrl) . ';
    var playing = false;
    var currentFile = "";
    var audio = document.getElementById("ppAudio");
    var el = document.getElementById("popupPlayer");

    // Check if another popup is already active - close if so
    try {
        if (localStorage.getItem("djYmmudePopupActive") === "true") {
            alert("Another popup is already active.");
            window.close();
            return;
        }
    } catch(e) {}

    // Signal popup is active
    try { localStorage.setItem("djYmmudePopupActive", "true"); } catch(e){}

    // On close, signal popup inactive
    window.addEventListener("beforeunload", function(){
        try { localStorage.setItem("djYmmudePopupActive", "false"); } catch(e){}
    });

    // Volume
    var volSlider = document.getElementById("ppVolume");
    audio.volume = volSlider.value / 100;
    volSlider.addEventListener("input", function(e){
        audio.volume = e.target.value / 100;
    });

    // Toggle
    document.getElementById("ppToggle").addEventListener("click", function(){
        if (playing) { doStop(); } else { doPlay(); }
    });

    // Smooth progress from audio timeupdate
    audio.addEventListener("timeupdate", function(){
        if (!playing) return;
        var c = audio.currentTime;
        var d = audio.duration;
        if (!d || isNaN(d)) return;
        document.getElementById("ppPosition").textContent = fmt(c);
        document.getElementById("ppDuration").textContent = fmt(d);
        document.getElementById("ppProgress").style.width = ((c/d)*100) + "%";
    });

    // Track ended
    audio.addEventListener("ended", function(){
        fetchState().then(function(s){
            if (s && s.current) loadAndPlay(s);
        });
    });

    function doPlay(){
        fetchState().then(function(s){
            if (!s || !s.current) return;
            loadAndPlay(s);
        });
    }

    function loadAndPlay(s){
        currentFile = s.current.file;
        updateUI(s);
        audio.src = s.current.file;
        audio.load();
        var onReady = function(){
            audio.removeEventListener("canplay", onReady);
            audio.currentTime = s.current.position;
            audio.play().then(function(){
                playing = true;
                el.classList.add("playing");
            }).catch(function(e){ console.log("Play blocked:", e); });
        };
        audio.addEventListener("canplay", onReady);
    }

    function doStop(){
        audio.pause();
        audio.removeAttribute("src");
        audio.load();
        playing = false;
        currentFile = "";
        el.classList.remove("playing");
        document.getElementById("ppProgress").style.width = "0%";
        document.getElementById("ppPosition").textContent = "0:00";
    }

    function updateUI(s){
        if (s.current){
            document.getElementById("ppTitle").textContent = s.current.title || "";
            document.getElementById("ppArtist").textContent = s.current.artist || "";
        }
        if (s.listeners !== undefined){
            document.getElementById("ppListeners").textContent = s.listeners;
        }
        if (s.next){
            var t = s.next.title || "";
            if (s.next.artist) t += " \u2014 " + s.next.artist;
            document.getElementById("ppNext").textContent = t;
        }
    }

    function fetchState(){
        return fetch(AJAX_URL, { method:"GET", headers:{"Accept":"application/json"} })
            .then(function(r){ return r.ok ? r.json() : null; })
            .catch(function(){ return null; });
    }

    function fmt(sec){
        if (!sec || isNaN(sec)) return "0:00";
        var m = Math.floor(sec/60);
        var s = Math.floor(sec%60);
        return m + ":" + (s<10?"0":"") + s;
    }

    // Poll every 15s
    setInterval(function(){
        fetchState().then(function(s){
            if (!s || !s.current) return;
            updateUI(s);
            if (playing && s.current.file !== currentFile){
                loadAndPlay(s);
            }
            if (!playing){
                document.getElementById("ppPosition").textContent = fmt(s.current.position);
                document.getElementById("ppDuration").textContent = fmt(s.current.duration);
                document.getElementById("ppProgress").style.width = s.current.progress_percent + "%";
            }
        });
    }, 15000);

    // Auto-start
    doPlay();
})();
</script>
</body>
</html>';
    }

    /**
     * Register current visitor as active listener and clean stale ones
     */
    private function trackListener(): int
    {
        $db = $this->db;
        $now = Factory::getDate()->toSql();

        // Create unique hash from IP + User-Agent
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $hash = md5($ip . '|' . $ua);

        try {
            // Upsert: insert or update last_seen
            $query = "INSERT INTO " . self::LISTENERS_TABLE . " (session_hash, last_seen) "
                   . "VALUES (" . $db->quote($hash) . ", " . $db->quote($now) . ") "
                   . "ON DUPLICATE KEY UPDATE last_seen = " . $db->quote($now);
            $db->setQuery($query);
            $db->execute();

            // Clean up stale listeners
            $cutoff = date('Y-m-d H:i:s', time() - self::LISTENER_TIMEOUT);
            $query = $db->getQuery(true)
                ->delete(self::LISTENERS_TABLE)
                ->where($db->quoteName('last_seen') . ' < ' . $db->quote($cutoff));
            $db->setQuery($query);
            $db->execute();

            // Count active listeners
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from(self::LISTENERS_TABLE);
            $db->setQuery($query);
            $count = (int) $db->loadResult();

            return max(1, $count);
        } catch (\Throwable $e) {
            return 1; // fallback
        }
    }

    public function getBroadcastState(): array
    {
        $db = $this->db;
        $now = Factory::getDate()->toSql();

        // Track this listener
        $listenerCount = $this->trackListener();

        $query = $db->getQuery(true)
            ->select('*')
            ->from(self::STATE_TABLE)
            ->where('id = 1');
        $db->setQuery($query);
        $state = $db->loadAssoc();

        if (!$state) {
            return $this->initializeBroadcast($listenerCount);
        }

        $trackStart = strtotime($state['track_start']);
        $trackDuration = (int) $state['duration'];
        $elapsed = time() - $trackStart;

        if ($trackDuration > 0 && $elapsed >= $trackDuration) {
            return $this->advanceToNextTrack($state, $listenerCount);
        }

        $tracks = $this->getAllTracks();
        $nextIndex = (count($tracks) > 0) ? (((int)$state['track_index'] + 1) % count($tracks)) : 0;
        $nextTrack = isset($tracks[$nextIndex]) ? $tracks[$nextIndex] : null;

        return [
            'current' => [
                'file' => $state['track_file'],
                'title' => $state['track_title'],
                'artist' => $state['track_artist'],
                'position' => $elapsed,
                'duration' => $trackDuration,
                'remaining' => max(0, $trackDuration - $elapsed),
                'progress_percent' => $trackDuration > 0 ? round(($elapsed / $trackDuration) * 100, 1) : 0
            ],
            'next' => $nextTrack ? ['title' => $nextTrack['title'], 'artist' => $nextTrack['artist']] : null,
            'is_live' => true,
            'listeners' => $listenerCount,
            'updated' => $now
        ];
    }

    private function initializeBroadcast(int $listeners = 1): array
    {
        $tracks = $this->getAllTracks();
        if (empty($tracks)) {
            return ['current' => null, 'next' => null, 'is_live' => false, 'listeners' => $listeners];
        }

        $trackIndex = array_rand($tracks);
        return $this->setTrackState($tracks[$trackIndex], $trackIndex, $tracks, $listeners);
    }

    private function advanceToNextTrack(array $currentState, int $listeners = 1): array
    {
        $tracks = $this->getAllTracks();
        if (empty($tracks)) {
            return ['current' => null, 'next' => null, 'is_live' => false, 'listeners' => $listeners];
        }

        $nextIndex = ((int)$currentState['track_index'] + 1) % count($tracks);
        return $this->setTrackState($tracks[$nextIndex], $nextIndex, $tracks, $listeners);
    }

    private function setTrackState(array $track, int $index, array $allTracks, int $listeners = 1): array
    {
        $db = $this->db;
        $now = Factory::getDate()->toSql();
        $duration = $this->getTrackDuration($track['path']);

        $data = [
            'id' => 1,
            'track_file' => $track['url'],
            'track_title' => $track['title'],
            'track_artist' => $track['artist'],
            'track_index' => $index,
            'track_start' => $now,
            'duration' => $duration,
            'updated' => $now
        ];

        $query = $db->getQuery(true)->select('id')->from(self::STATE_TABLE)->where('id = 1');
        $db->setQuery($query);
        $exists = $db->loadResult();

        if ($exists) {
            $pairs = [];
            foreach ($data as $k => $v) {
                $pairs[] = $db->quoteName($k) . ' = ' . $db->quote($v);
            }
            $query = $db->getQuery(true)->update(self::STATE_TABLE)->set(implode(', ', $pairs))->where('id = 1');
        } else {
            $query = $db->getQuery(true)
                ->insert(self::STATE_TABLE)
                ->columns(array_keys($data))
                ->values(implode(',', array_map([$db, 'quote'], array_values($data))));
        }

        $db->setQuery($query);
        $db->execute();

        $nextIndex = ($index + 1) % count($allTracks);
        $nextTrack = $allTracks[$nextIndex];

        return [
            'current' => [
                'file' => $track['url'],
                'title' => $track['title'],
                'artist' => $track['artist'],
                'position' => 0,
                'duration' => $duration,
                'remaining' => $duration,
                'progress_percent' => 0
            ],
            'next' => ['title' => $nextTrack['title'], 'artist' => $nextTrack['artist']],
            'is_live' => true,
            'listeners' => $listeners,
            'updated' => $now
        ];
    }

    /**
     * Get all tracks SORTED ALPHABETICALLY - deterministic order!
     */
    private function getAllTracks(): array
    {
        $musicPath = $this->params->get('music_path', 'images/music');
        $fullPath = JPATH_ROOT . '/' . $musicPath;

        if (!Folder::exists($fullPath)) {
            return [];
        }

        $files = Folder::files($fullPath, '\.(' . implode('|', self::ALLOWED_EXTENSIONS) . ')$', false, true);
        $tracks = [];

        foreach ($files as $file) {
            $filename = basename($file);
            $ext = File::getExt($filename);
            $name = basename($filename, '.' . $ext);

            $artist = 'Unknown';
            $title = $name;
            if (strpos($name, ' - ') !== false) {
                list($artist, $title) = explode(' - ', $name, 2);
            }

            $tracks[] = [
                'path' => $file,
                'url' => Uri::root() . $musicPath . '/' . rawurlencode($filename),
                'filename' => $filename,
                'title' => $title,
                'artist' => trim($artist)
            ];
        }

        usort($tracks, function($a, $b) {
            return strcmp($a['filename'], $b['filename']);
        });

        return $tracks;
    }

    /**
     * Get MP3 duration by reading file header for bitrate
     */
    private function getTrackDuration(string $path): int
    {
        if (!file_exists($path)) {
            return 300;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'mp3') {
            $duration = $this->getMp3Duration($path);
            if ($duration > 0) {
                return $duration;
            }
        }

        $size = filesize($path);
        $estimated = (int)($size * 8 / 192000);
        return $estimated > 10 ? $estimated : 300;
    }

    /**
     * Read MP3 duration from first valid frame header
     */
    private function getMp3Duration(string $path): int
    {
        $fh = @fopen($path, 'rb');
        if (!$fh) return 0;

        $filesize = filesize($path);

        $header = fread($fh, 10);
        $offset = 0;
        if (substr($header, 0, 3) === 'ID3') {
            $tagSize = (ord($header[6]) << 21) | (ord($header[7]) << 14) | (ord($header[8]) << 7) | ord($header[9]);
            $offset = $tagSize + 10;
            fseek($fh, $offset);
        } else {
            fseek($fh, 0);
        }

        $found = false;
        $bitrate = 0;
        $maxSearch = min($filesize, $offset + 4096);

        while (ftell($fh) < $maxSearch) {
            $byte1 = fread($fh, 1);
            if ($byte1 === false) break;

            if (ord($byte1) === 0xFF) {
                $byte2 = fread($fh, 1);
                if ($byte2 === false) break;

                if ((ord($byte2) & 0xE0) === 0xE0) {
                    $byte3 = fread($fh, 1);
                    $byte4 = fread($fh, 1);
                    if ($byte3 === false || $byte4 === false) break;

                    $b2 = ord($byte2);
                    $b3 = ord($byte3);

                    $versionBits = ($b2 >> 3) & 0x03;
                    $layerBits = ($b2 >> 1) & 0x03;
                    $bitrateIndex = ($b3 >> 4) & 0x0F;

                    $bitrates_v1_l3 = [0,32,40,48,56,64,80,96,112,128,160,192,224,256,320,0];
                    $bitrates_v2_l3 = [0,8,16,24,32,40,48,56,64,80,96,112,128,144,160,0];

                    if ($versionBits === 3) {
                        $bitrate = isset($bitrates_v1_l3[$bitrateIndex]) ? $bitrates_v1_l3[$bitrateIndex] : 0;
                    } else {
                        $bitrate = isset($bitrates_v2_l3[$bitrateIndex]) ? $bitrates_v2_l3[$bitrateIndex] : 0;
                    }

                    if ($bitrate > 0) {
                        $found = true;
                        break;
                    }
                }
            }
        }

        fclose($fh);

        if ($found && $bitrate > 0) {
            $audioSize = $filesize - $offset;
            $duration = (int)($audioSize * 8 / ($bitrate * 1000));
            return $duration > 0 ? $duration : 0;
        }

        return 0;
    }

    private function serveBroadcastState(): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        try {
            $state = $this->getBroadcastState();
            echo json_encode($state);
        } catch (\Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function onExtensionAfterInstall($installer, $eid)
    {
        $this->createTables();
    }

    private function createTables(): void
    {
        $db = $this->db;

        $query = "CREATE TABLE IF NOT EXISTS " . self::STATE_TABLE . " (
            id INT PRIMARY KEY DEFAULT 1,
            track_file VARCHAR(500) NOT NULL,
            track_title VARCHAR(255) NOT NULL,
            track_artist VARCHAR(255),
            track_index INT DEFAULT 0,
            track_start DATETIME NOT NULL,
            duration INT DEFAULT 300,
            updated DATETIME NOT NULL
        ) ENGINE=InnoDB";
        $db->setQuery($query);
        $db->execute();

        $query = "CREATE TABLE IF NOT EXISTS " . self::LISTENERS_TABLE . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_hash VARCHAR(64) NOT NULL UNIQUE,
            last_seen DATETIME NOT NULL,
            INDEX idx_last_seen (last_seen)
        ) ENGINE=InnoDB";
        $db->setQuery($query);
        $db->execute();
    }
}
