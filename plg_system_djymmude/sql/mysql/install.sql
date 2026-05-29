-- DJ Ymmude Per-User Player with Crates
-- New tables for crate-based per-user music player

-- User crates (playlists)
CREATE TABLE IF NOT EXISTS `#__dj_ymmude_crates` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `created` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tracks within crates
CREATE TABLE IF NOT EXISTS `#__dj_ymmude_crate_tracks` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `crate_id` INT(11) NOT NULL,
    `music_id` INT(11) NOT NULL COMMENT 'FK to y2meta_music',
    `position` INT(11) DEFAULT 0,
    PRIMARY KEY (`id`),
    INDEX `idx_crate_id` (`crate_id`),
    INDEX `idx_music_id` (`music_id`),
    FOREIGN KEY (`crate_id`) REFERENCES `#__dj_ymmude_crates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-user player state (replaces broadcast state)
CREATE TABLE IF NOT EXISTS `#__dj_ymmude_user_state` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `current_crate_id` INT(11) DEFAULT NULL COMMENT 'NULL = default (all music library)',
    `current_music_id` INT(11) DEFAULT NULL,
    `track_position` INT(11) DEFAULT 0 COMMENT 'seconds elapsed',
    `is_playing` TINYINT(1) DEFAULT 0,
    `volume` INT(3) DEFAULT 80,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_user_id` (`user_id`),
    INDEX `idx_updated` (`updated`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Listeners table (live listener tracking)
CREATE TABLE IF NOT EXISTS `#__dj_ymmude_listeners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_hash` VARCHAR(64) NOT NULL UNIQUE,
    `last_seen` DATETIME NOT NULL,
    INDEX `idx_last_seen` (`last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
