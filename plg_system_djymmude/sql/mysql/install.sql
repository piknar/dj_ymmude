-- DJ Ymmude Broadcast State Table
-- Stores synchronized track playback state

CREATE TABLE IF NOT EXISTS `#__dj_ymmude_state` (
    `id` INT(11) PRIMARY KEY DEFAULT 1,
    `track_file` VARCHAR(500) NOT NULL DEFAULT '',
    `track_title` VARCHAR(255) NOT NULL DEFAULT '',
    `track_artist` VARCHAR(255) DEFAULT '',
    `track_index` INT(11) DEFAULT 0,
    `track_start` DATETIME NOT NULL,
    `duration` INT(11) DEFAULT 300,
    `updated` DATETIME NOT NULL,
    INDEX `idx_updated` (`updated`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert initial row
INSERT INTO `#__dj_ymmude_state` (`id`, `track_file`, `track_title`, `track_artist`, `track_start`, `duration`, `updated`)
VALUES (1, '', 'Initializing...', 'Ymmude', NOW(), 0, NOW())
ON DUPLICATE KEY UPDATE `id`=`id`;
