<?php
defined("_JEXEC") or die;

$moduleId = $module->id;

function ymmudeFormatTime($seconds) {
    if (!$seconds || !is_numeric($seconds)) return '0:00';
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    return $m . ':' . str_pad($s, 2, '0', STR_PAD_LEFT);
}
?>

<div id="dj-ymmude-<?php echo $moduleId; ?>" class="dj-ymmude-player" data-module-id="<?php echo $moduleId; ?>">

    <!-- Popup overlay -->
    <div class="ymmude-popup-overlay" style="display:none;">
        <div class="ymmude-popup-overlay-content">
            <span class="popup-overlay-icon">&#9835;</span>
            <span class="popup-overlay-text">Playing in popup</span>
            <button class="ymmude-popup-focus-btn" title="Focus popup window">Show Player</button>
        </div>
    </div>

    <!-- Header -->
    <div class="ymmude-header">
        <span class="ymmude-live-indicator">
            <span class="live-dot"></span>
            <span class="live-text">LIVE</span>
        </span>
        
    </div>

    <div class="ymmude-player-main">
        <!-- Crate Selector -->
        <div class="ymmude-crate-area">
            <select class="ymmude-crate-select" data-action="crate-select">
                <option value="0">All Music (Library)</option>
            </select>
            <div class="ymmude-new-crate">
                <input type="text" class="ymmude-crate-name" data-action="new-crate-name" placeholder="New crate..." maxlength="255">
                <button class="ymmude-btn ymmude-btn-sm" data-action="new-crate" title="Create Crate">+</button>
            </div>
        </div>

        <!-- Visualizer -->
        <div class="ymmude-visualizer">
            <div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div><div class="bar"></div>
        </div>

        <!-- Track Info -->
        <div class="ymmude-track-info">
            <div class="track-title" data-field="title">Loading your library...</div>
            <div class="track-artist" data-field="artist"></div>
        </div>

        <!-- Progress -->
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

        <!-- Controls -->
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

    <!-- Next Track -->
    <div class="ymmude-next-track">
        <span class="next-label">UP NEXT</span>
        <span class="next-info" data-field="next">Loading...</span>
    </div>

    <!-- Connection -->
    <div class="ymmude-connection" data-field="connection">
        <span class="conn-status">&#9679; Connected</span>
    </div>

    <!-- Playlist -->
    <div class="ymmude-playlist-header">
        <span class="playlist-label">&#9776; PLAYLIST</span>
    </div>
    <div class="ymmude-playlist">
        <div class="ymmude-track-item loading">Loading tracks...</div>
    </div>
</div>
