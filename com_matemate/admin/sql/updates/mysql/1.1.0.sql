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

CREATE TABLE IF NOT EXISTS `#__matemate_members` (
  `id` INT UNSIGNED NOT NULL,
  `member_no` VARCHAR(64) NULL,
  `revision` CHAR(32) NOT NULL,
  `sport` LONGTEXT NOT NULL,
  `details` LONGTEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mm_member_number` (`member_no`),
  FOREIGN KEY (`id`) REFERENCES `#__matemate_players` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__matemate_member_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id` INT UNSIGNED NOT NULL,
  `created` DATETIME NOT NULL,
  `actor` INT UNSIGNED NOT NULL,
  `operation` VARCHAR(128) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `mm_member_audit` (`subject_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
