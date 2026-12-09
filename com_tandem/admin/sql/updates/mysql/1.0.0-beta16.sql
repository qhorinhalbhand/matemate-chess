CREATE TABLE IF NOT EXISTS `#__tandem_series` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(190) NOT NULL,
  `planned` SMALLINT UNSIGNED NOT NULL,
  `drops` SMALLINT UNSIGNED NOT NULL,
  `bonus` SMALLINT UNSIGNED NOT NULL,
  `placement_points` TEXT NOT NULL,
  `published` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__tandem_series_events` (
  `series_id` INT UNSIGNED NOT NULL,
  `tournament_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`series_id`,`tournament_id`),
  KEY `idx_tandem_series_event` (`tournament_id`),
  FOREIGN KEY (`series_id`) REFERENCES `#__tandem_series` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tournament_id`) REFERENCES `#__tandem_tournaments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
