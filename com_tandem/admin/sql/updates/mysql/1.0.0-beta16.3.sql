CREATE TABLE IF NOT EXISTS `#__tandem_ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `player_id` INT UNSIGNED NOT NULL,
  `system` VARCHAR(12) NOT NULL,
  `revision` INT UNSIGNED NOT NULL,
  `reserved` INT UNSIGNED NOT NULL,
  `model` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ratings` (`player_id`,`system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__tandem_rating_starts` (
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

CREATE TABLE IF NOT EXISTS `#__tandem_model_history` (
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_model_history` (`player_id`,`tournament_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__tandem_predictions` (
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
