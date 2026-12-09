CREATE TABLE IF NOT EXISTS `#__tandem_catalog` (
  `source` VARCHAR(4) NOT NULL,
  `external_id` VARCHAR(24) NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `dwz` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `rapid_elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `blitz_elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`source`,`external_id`),
  KEY `idx_catalog_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__tandem_catalog_status` (
  `source` VARCHAR(4) NOT NULL,
  `imported` DATETIME DEFAULT NULL,
  `entries` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__tandem_catalog_links` (
  `player_id` INT UNSIGNED NOT NULL,
  `source` VARCHAR(4) NOT NULL,
  `external_id` VARCHAR(24) NOT NULL,
  PRIMARY KEY (`player_id`,`source`),
  UNIQUE KEY `idx_catalog_link` (`source`,`external_id`),
  FOREIGN KEY (`player_id`) REFERENCES `#__tandem_players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
