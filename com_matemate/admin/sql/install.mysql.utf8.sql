CREATE TABLE IF NOT EXISTS `#__matemate_players` (
  `show_ranking` TINYINT NOT NULL DEFAULT 1,
  `show_directory` TINYINT NOT NULL DEFAULT 1,
  `membership_status` VARCHAR(16) NOT NULL DEFAULT 'unknown',
  `joined_on` DATE NULL,
  `eligible_from` DATE NULL,
  `permit_status` VARCHAR(12) NULL,
  `public_visibility` VARCHAR(12) NOT NULL DEFAULT 'full',
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(120) NOT NULL,
  `last_name` VARCHAR(120) NOT NULL,
  `nickname` VARCHAR(120) NOT NULL DEFAULT '',
  `dwz` INT UNSIGNED NOT NULL DEFAULT 0,
  `elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `rapid_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `blitz_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `automatic_960` TINYINT NOT NULL DEFAULT 0,
  `chess960_elo` INT UNSIGNED NOT NULL DEFAULT 1200,
  `club` VARCHAR(190) NOT NULL DEFAULT '',
  `age_prizes` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `birth_year` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `birth_date` DATE DEFAULT NULL,
  `gender` VARCHAR(1) NOT NULL DEFAULT '',
  `tandem_elo` DECIMAL(8,2) NOT NULL DEFAULT 1200.00,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_matemate_players_name` (`last_name`,`first_name`),
  KEY `idx_matemate_players_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_tournaments` (
  `phase_plan` MEDIUMTEXT NULL,
  `calendar_config` TEXT NULL,
  `show_calendar` TINYINT NOT NULL DEFAULT 1,
  decisions_json MEDIUMTEXT NULL,
  rating_approval_requested TINYINT NOT NULL DEFAULT 0,
  `rotation_config` MEDIUMTEXT NULL,
  `rule_profile` MEDIUMTEXT NULL,
  `ko_rules` MEDIUMTEXT NULL,
  `ranking_config` MEDIUMTEXT NULL,
  `expected_entries` INT UNSIGNED NOT NULL DEFAULT 0,
  `ko_plan` MEDIUMTEXT NULL,
  `event_comment` TEXT NULL,
  `venue_snapshot` TEXT NULL,
  `opening_plan` LONGTEXT NULL,
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(190) NOT NULL,
  `event_date` DATE NOT NULL,
  `age_year` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `age_group` SMALLINT NOT NULL DEFAULT -1,
  `rr_start_order` TEXT DEFAULT NULL,
  `round_days` TEXT DEFAULT NULL,
  `round_times` TEXT DEFAULT NULL,
  `event_time` VARCHAR(5) DEFAULT NULL,
  `time_control` VARCHAR(160) DEFAULT NULL,
  `format` VARCHAR(32) NOT NULL,
  `discipline` VARCHAR(16) NOT NULL DEFAULT 'tandem',
  `rounds` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `rating_mode` VARCHAR(12) NOT NULL DEFAULT 'unrated',
  `rating_policy` VARCHAR(255) NOT NULL DEFAULT '',
  `published` TINYINT(1) NOT NULL DEFAULT 0,
  `nickname_only` TINYINT(1) NOT NULL DEFAULT 0,
  `automatic_pairing` VARCHAR(6) NOT NULL DEFAULT '',
  `prize_config` TEXT DEFAULT NULL,
  `prize_results` TEXT DEFAULT NULL,
  `archived` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'planned',
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL,
  `registration_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `officials` TEXT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_matemate_tournaments_date` (`event_date`),
  KEY `idx_matemate_tournaments_public` (`published`,`archived`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_tournament_players` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `player_id` INT UNSIGNED NOT NULL,
  `tournament_active` TINYINT(1) NOT NULL DEFAULT 1,
  `entry_round` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `snapshot_first` VARCHAR(120) NOT NULL,
  `snapshot_last` VARCHAR(120) NOT NULL,
  `snapshot_nickname` VARCHAR(120) NOT NULL DEFAULT '',
  `entry_classic_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `entry_rapid_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `entry_blitz_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `entry_chess960_elo` INT UNSIGNED NOT NULL DEFAULT 0,
  `point_adjustments` TEXT DEFAULT NULL,
  `seed_rating` DECIMAL(8,2) NULL,
  `seed_source` VARCHAR(16) NOT NULL DEFAULT '',
  `seed_manual` INT UNSIGNED NOT NULL DEFAULT 0,
  `seed_internal` VARCHAR(12) NOT NULL DEFAULT '',
  `seed_audit` MEDIUMTEXT NULL,
  `entry_dwz` INT UNSIGNED NOT NULL DEFAULT 0,
  `entry_elo` DECIMAL(8,2) NOT NULL DEFAULT 1500.00,
  `elo_change` DECIMAL(8,2) DEFAULT NULL,
  `elo_before` DECIMAL(8,2) DEFAULT NULL,
  `elo_after` DECIMAL(8,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_tournament_player` (`tournament_id`,`player_id`),
  KEY `idx_matemate_tp_player` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_rounds` (
  phase VARCHAR(16) NULL,
  edit_no INT UNSIGNED NOT NULL DEFAULT 0,
  `pairing_log` MEDIUMTEXT NULL,
  `opening_text` TEXT NULL,
  `draw_scores` MEDIUMTEXT NULL,
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_no` TINYINT UNSIGNED NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `created` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_round` (`tournament_id`,`round_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_teams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_id` INT UNSIGNED DEFAULT NULL,
  `team_name` VARCHAR(120) NOT NULL DEFAULT '',
  `player1_id` INT UNSIGNED NOT NULL,
  `player2_id` INT UNSIGNED NOT NULL,
  `team_rating` DECIMAL(8,2) NOT NULL DEFAULT 1500.00,
  `signature` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_matemate_teams_tournament` (`tournament_id`,`round_id`),
  KEY `idx_matemate_teams_players` (`player1_id`,`player2_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_matches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_id` INT UNSIGNED NOT NULL,
  `match_no` SMALLINT UNSIGNED NOT NULL,
  `team1_id` INT UNSIGNED NOT NULL,
  `team2_id` INT UNSIGNED NOT NULL,
  `winner_team_id` INT UNSIGNED DEFAULT NULL,
  `forfeit` TINYINT(1) NOT NULL DEFAULT 0,
  `deciding_board` TINYINT UNSIGNED DEFAULT NULL,
  `reported_by` INT UNSIGNED DEFAULT NULL,
  `reported_at` DATETIME DEFAULT NULL,
  `note` VARCHAR(255) NOT NULL DEFAULT '',
  `forecast` TEXT NULL,
  `result_log` MEDIUMTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_match_no` (`round_id`,`match_no`),
  KEY `idx_matemate_matches_tournament` (`tournament_id`,`round_id`),
  KEY `idx_matemate_matches_result` (`winner_team_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_byes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_id` INT UNSIGNED NOT NULL,
  `team_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_bye` (`round_id`,`team_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_rating_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `player_id` INT UNSIGNED NOT NULL,
  `tournament_id` INT UNSIGNED DEFAULT NULL,
  `value_before` DECIMAL(8,2) NOT NULL,
  `value_after` DECIMAL(8,2) NOT NULL,
  `change_value` DECIMAL(8,2) NOT NULL,
  `source_type` VARCHAR(20) NOT NULL DEFAULT 'manual',
  `created` DATETIME NOT NULL,
  `deleted_title` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_matemate_rating_player` (`player_id`,`created`),
  KEY `idx_matemate_rating_tournament` (`tournament_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_individual_byes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_id` INT UNSIGNED NOT NULL,
  `player_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_individual_bye` (`round_id`,`player_id`),
  KEY `idx_matemate_individual_bye_tournament` (`tournament_id`,`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_single_games` (
  `result_audit` MEDIUMTEXT NULL,
  `ko_meta` TEXT NULL,
  `ko_winner` INT UNSIGNED NULL,
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `round_id` INT UNSIGNED NOT NULL,
  `board_no` SMALLINT UNSIGNED NOT NULL,
  `white_id` INT UNSIGNED NOT NULL,
  `black_id` INT UNSIGNED NOT NULL,
  `result` VARCHAR(20) DEFAULT NULL,
  `reported_by` INT UNSIGNED DEFAULT NULL,
  `reported_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_matemate_single_board` (`round_id`,`board_no`),
  KEY `idx_matemate_single_event` (`tournament_id`,`round_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_series` (
  `calendar_config` TEXT NULL,
  `venue_snapshot` TEXT NULL,
  `ranking_order` VARCHAR(80) NULL,
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(190) NOT NULL,
  `planned` SMALLINT UNSIGNED NOT NULL,
  `drops` SMALLINT UNSIGNED NOT NULL,
  `bonus` SMALLINT UNSIGNED NOT NULL,
  `placement_points` TEXT NOT NULL,
  `published` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_series_events` (
  `series_id` INT UNSIGNED NOT NULL,
  `tournament_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`series_id`,`tournament_id`),
  KEY `idx_matemate_series_event` (`tournament_id`),
  FOREIGN KEY (`series_id`) REFERENCES `#__matemate_series` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tournament_id`) REFERENCES `#__matemate_tournaments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_series_archive` (
  `series_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`series_id`),
  FOREIGN KEY (`series_id`) REFERENCES `#__matemate_series` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `player_id` INT UNSIGNED NOT NULL,
  `system` VARCHAR(12) NOT NULL,
  `revision` INT UNSIGNED NOT NULL,
  `reserved` INT UNSIGNED NOT NULL,
  `model` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings` (`player_id`,`system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_rating_starts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `player_id` INT UNSIGNED NOT NULL,
  `system` VARCHAR(12) NOT NULL,
  `revision` INT UNSIGNED NOT NULL,
  `before_state` TEXT NOT NULL,
  `parameters` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rating_starts` (`tournament_id`,`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_model_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED DEFAULT NULL,
  `player_id` INT UNSIGNED NOT NULL,
  `system` VARCHAR(12) NOT NULL,
  `algorithm` VARCHAR(80) NOT NULL,
  `games` INT UNSIGNED NOT NULL,
  `before_state` TEXT NOT NULL,
  `after_state` TEXT NOT NULL,
  `change_value` DOUBLE NOT NULL,
  `parameters` TEXT NOT NULL,
  `created` DATETIME NOT NULL,
  `deleted_title` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_model_history` (`player_id`,`tournament_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_predictions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` INT UNSIGNED NOT NULL,
  `match_id` INT UNSIGNED NOT NULL,
  `round_no` INT UNSIGNED NOT NULL,
  `played_at` DATETIME NOT NULL,
  `probability_a` DOUBLE NOT NULL,
  `probability_b` DOUBLE NOT NULL,
  `details` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_predictions` (`tournament_id`,`match_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_catalog` (
  `source` VARCHAR(4) NOT NULL,
  `external_id` VARCHAR(24) NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `first_name` VARCHAR(190) NOT NULL DEFAULT '',
  `last_name` VARCHAR(190) NOT NULL DEFAULT '',
  `birth_date` DATE DEFAULT NULL,
  `club` VARCHAR(190) NOT NULL DEFAULT '',
  `birth_year` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `gender` VARCHAR(1) NOT NULL DEFAULT '',
  `dwz` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `rapid_elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `blitz_elo` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `club_id` VARCHAR(24) NOT NULL DEFAULT '',
  `fide_id` VARCHAR(24) NOT NULL DEFAULT '',
  PRIMARY KEY (`source`,`external_id`),
  KEY `idx_catalog_fide` (`source`,`fide_id`),
  KEY `idx_catalog_club` (`source`,`club_id`,`club`),
  KEY `idx_catalog_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_catalog_status` (
  `source` VARCHAR(4) NOT NULL,
  `imported` DATETIME DEFAULT NULL,
  `entries` INT UNSIGNED NOT NULL DEFAULT 0,
  `country` CHAR(3) NOT NULL DEFAULT '',
  `skipped` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_external_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `player_id` INT UNSIGNED NOT NULL,
  `source` VARCHAR(12) NOT NULL,
  `discipline` VARCHAR(16) NOT NULL,
  `value_before` INT UNSIGNED NOT NULL,
  `value_after` INT UNSIGNED NOT NULL,
  `status_before` VARCHAR(12) NOT NULL,
  `status_after` VARCHAR(12) NOT NULL,
  `created` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_external_player` (`player_id`),
  FOREIGN KEY (`player_id`) REFERENCES `#__matemate_players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__matemate_catalog_links` (
  `player_id` INT UNSIGNED NOT NULL,
  `source` VARCHAR(4) NOT NULL,
  `external_id` VARCHAR(24) NOT NULL,
  PRIMARY KEY (`player_id`,`source`),
  UNIQUE KEY `idx_catalog_link` (`source`,`external_id`),
  FOREIGN KEY (`player_id`) REFERENCES `#__matemate_players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__matemate_openings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(160) NOT NULL,
  `moves` TEXT NOT NULL,
  `eco` VARCHAR(3) NOT NULL DEFAULT '',
  `notation` VARCHAR(4) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__matemate_ranking_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(120) NOT NULL,
  `definition` TEXT NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
