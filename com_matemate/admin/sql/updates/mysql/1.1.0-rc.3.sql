CREATE TABLE IF NOT EXISTS `#__matemate_club_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) NOT NULL DEFAULT (UUID()),
  `kind` VARCHAR(24) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `revision` INT UNSIGNED NOT NULL DEFAULT 1,
  `payload` LONGTEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mm_club_uuid` (`uuid`),
  KEY mm_club_kind (`kind`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
