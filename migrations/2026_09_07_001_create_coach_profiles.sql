-- Migration 008: Create coach_profiles extended table
-- Stores coach-specific profile fields without bloating the users table.

CREATE TABLE IF NOT EXISTS `coach_profiles` (
    `user_id`        INT(11) NOT NULL,
    `fide_id`        VARCHAR(20)   DEFAULT NULL,
    `title`          VARCHAR(50)   DEFAULT NULL,
    `specialties`    TEXT          DEFAULT NULL,
    `languages`      VARCHAR(255)  DEFAULT NULL,
    `availability`   TEXT          DEFAULT NULL,
    `session_rate`   DECIMAL(10,2) DEFAULT NULL,
    `youtube_url`    VARCHAR(255)  DEFAULT NULL,
    `twitter_url`    VARCHAR(255)  DEFAULT NULL,
    `lichess_url`    VARCHAR(255)  DEFAULT NULL,
    `chess_com_url`  VARCHAR(255)  DEFAULT NULL,
    `is_public`      TINYINT(1)    DEFAULT 1,
    `banner_image`   VARCHAR(255)  DEFAULT NULL,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_cp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed a default row for every existing coach so they can edit immediately
INSERT IGNORE INTO `coach_profiles` (`user_id`)
SELECT `id` FROM `users` WHERE `role` = 'coach';
