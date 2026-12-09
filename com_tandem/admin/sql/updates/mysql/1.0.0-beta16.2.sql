CREATE TABLE IF NOT EXISTS `#__tandem_series_archive` (
  `series_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`series_id`),
  FOREIGN KEY (`series_id`) REFERENCES `#__tandem_series` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
