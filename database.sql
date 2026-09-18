CREATE DATABASE IF NOT EXISTS `lucas-rozotte_memory-php`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `lucas-rozotte_memory-php`;

DROP TABLE IF EXISTS player;

CREATE TABLE player (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    player_name VARCHAR(100) NOT NULL,
    player_score INT UNSIGNED NULL,
    player_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;