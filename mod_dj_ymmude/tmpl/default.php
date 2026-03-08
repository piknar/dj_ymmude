<?php
defined("_JEXEC") or die;

$moduleId = $module->id;
$hasTrack = !empty($state['current']);
$listenerCount = isset($state['listeners']) ? (int)$state['listeners'] : 0;

function ymmudeFormatTime($seconds) {
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    return $m . ':' . str_pad($s, 2, '0', STR_PAD_LEFT);
}
?>

<div id="dj-ymmude-<?php echo $moduleId; ?>" class="dj-ymmude-player" data-module-id="<?php echo $moduleId; ?>">

    <!-- Popup overlay - shown when popup is active -->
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
        <span class="ymmude-listeners">
            <span class="listener-count"><?php echo $listenerCount; ?></span> listening
        </span>
    </div>

    <div class="ymmude-player-main">

        <div class="ymmude-visualizer">
            <div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div>
        </div>

        <div class="ymmude-track-info">
            <div class="track-title" data-field="title">
                <?php echo $hasTrack ? htmlspecialchars($state['current']['title']) : 'Waiting for broadcast...'; ?>
            </div>
            <div class="track-artist" data-field="artist">
                <?php echo $hasTrack ? htmlspecialchars($state['current']['artist']) : ''; ?>
            </div>
        </div>

        <div class="ymmude-progress-container">
            <div class="ymmude-progress-bar">
                <div class="ymmude-progress-fill" data-field="progress" style="width: <?php echo $hasTrack ? $state['current']['progress_percent'] : 0; ?>%"></div>
            </div>
            <div class="ymmude-time">
                <span class="time-current" data-field="position"><?php echo $hasTrack ? ymmudeFormatTime($state['current']['position']) : '0:00'; ?></span>
                <span class="time-separator">/</span>
                <span class="time-total" data-field="duration"><?php echo $hasTrack ? ymmudeFormatTime($state['current']['duration']) : '0:00'; ?></span>
            </div>
        </div>

        <audio class="ymmude-audio" preload="auto"></audio>

        <div class="ymmude-controls">
            <button class="ymmude-btn ymmude-toggle" aria-label="Play/Stop">
                <span class="ymmude-icon-play">&#9654;</span>
                <span class="ymmude-icon-stop">&#9209;</span>
            </button>
            <div class="ymmude-volume">
                <span class="volume-icon">&#128266;</span>
                <input type="range" class="volume-slider" min="0" max="100" value="80">
            </div>
            <button class="ymmude-btn ymmude-popout-btn" aria-label="Pop out player" title="Open in popup window">
                <span class="ymmude-icon-popout">&#10697;</span>
            </button>
        </div>

    </div>

    <div class="ymmude-next-track">
        <span class="next-label">UP NEXT</span>
        <span class="next-info" data-field="next">
            <?php
            if (!empty($state['next'])) {
                echo htmlspecialchars($state['next']['title']);
                if (!empty($state['next']['artist'])) {
                    echo ' &mdash; ' . htmlspecialchars($state['next']['artist']);
                }
            } else {
                echo 'Random from library';
            }
            ?>
        </span>
    </div>

    <div class="ymmude-connection" data-field="connection">
        <span class="conn-status">&#9679; Connected</span>
    </div>

</div>
