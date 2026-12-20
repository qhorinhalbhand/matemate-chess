CREATE TABLE IF NOT EXISTS `#__matemate_venues` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(190) NOT NULL,
  `room` VARCHAR(190) NOT NULL,
  `street` VARCHAR(190) NOT NULL,
  `postal_code` VARCHAR(32) NOT NULL,
  `city` VARCHAR(190) NOT NULL,
  `country` VARCHAR(190) NOT NULL,
  `website` VARCHAR(1024) NOT NULL,
  `directions` TEXT NOT NULL,
  `internal_notes` TEXT NOT NULL,
  `active` TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_venues` (`active`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
