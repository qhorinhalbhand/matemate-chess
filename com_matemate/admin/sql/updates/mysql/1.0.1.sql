CREATE TABLE IF NOT EXISTS `#__matemate_catalog_clubs` (
  `source` VARCHAR(4) NOT NULL,
  `external_id` VARCHAR(24) NOT NULL,
  `club_id` VARCHAR(24) NOT NULL DEFAULT '',
  `club` VARCHAR(190) NOT NULL DEFAULT '',
  PRIMARY KEY (`source`,`external_id`,`club_id`,`club`),
  KEY `idx_catalog_membership` (`source`,`club_id`,`club`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_maintenance_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_id` INT UNSIGNED NOT NULL,
  `created` DATETIME NOT NULL,
  `operation` VARCHAR(24) NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `affected_ids` MEDIUMTEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
