<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;

return new class implements InstallerScriptInterface {
    private string $minimumJoomla = '5.4.7';
    private string $minimumPhp = '8.3.0';

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
            Factory::getApplication()->enqueueMessage(
                'Diese Komponente benötigt mindestens PHP ' . $this->minimumPhp . '.',
                'error'
            );
            return false;
        }
        if (defined('JVERSION') && version_compare(JVERSION, $this->minimumJoomla, '<')) {
            Factory::getApplication()->enqueueMessage(
                'Diese Komponente benötigt mindestens Joomla ' . $this->minimumJoomla . '.',
                'error'
            );
            return false;
        }
        return true;
    }

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        // Intentionally keep the component tables: uninstalling the code must not
        // silently destroy player records, tournament history or rating history.
        Factory::getApplication()->enqueueMessage(
            'Die Datenbanktabellen von MateMate Chess bleiben erhalten. Bitte vor einer endgültigen Datenlöschung ein Datenbank-Backup erstellen.',
            'message'
        );
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (in_array($type, ['install', 'update', 'discover_install'], true)) {
            // No destructive migration: retained and pre-beta5 events keep their
            // original fixed K. Inspect columns so retries and reinstalls are safe.
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery('CREATE TABLE IF NOT EXISTS `#__tandem_individual_byes` (   `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,   `tournament_id` INT UNSIGNED NOT NULL,   `round_id` INT UNSIGNED NOT NULL,   `player_id` INT UNSIGNED NOT NULL,   PRIMARY KEY (`id`),   UNIQUE KEY `uq_tandem_individual_bye` (`round_id`,`player_id`),   KEY `idx_tandem_individual_bye_tournament` (`tournament_id`,`player_id`) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci')->execute();
            $db->setQuery('CREATE TABLE IF NOT EXISTS `#__tandem_single_games` (   `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,   `tournament_id` INT UNSIGNED NOT NULL,   `round_id` INT UNSIGNED NOT NULL,   `board_no` SMALLINT UNSIGNED NOT NULL,   `white_id` INT UNSIGNED NOT NULL,   `black_id` INT UNSIGNED NOT NULL,   `result` VARCHAR(20) DEFAULT NULL,   `reported_by` INT UNSIGNED DEFAULT NULL,   `reported_at` DATETIME DEFAULT NULL,   PRIMARY KEY (`id`),   UNIQUE KEY `uq_tandem_single_board` (`round_id`,`board_no`),   KEY `idx_tandem_single_event` (`tournament_id`,`round_id`) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci')->execute();
            $table = $db->replacePrefix('#__tandem_tournaments');
            $columns = $db->getTableColumns($table);
            // Seed only on introduction (or a fresh install), never on routine upgrades.
            if (!isset($columns['nickname_only']) || $type === 'install') {
                $this->seedCorrectionPermission($db);
            }
            foreach ([
                'rating_mode' => "VARCHAR(12) NOT NULL DEFAULT 'fixed'",
                'rating_policy' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'nickname_only' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'automatic_pairing' => "VARCHAR(6) NOT NULL DEFAULT ''",
                'discipline' => "VARCHAR(16) NOT NULL DEFAULT 'tandem'",
                'prize_config' => 'TEXT DEFAULT NULL',
                'rr_start_order' => 'TEXT DEFAULT NULL',
                'round_days' => 'TEXT DEFAULT NULL',
                'base_minutes' => 'SMALLINT UNSIGNED DEFAULT NULL',
                'event_time' => 'VARCHAR(5) DEFAULT NULL',
                'time_control' => 'VARCHAR(160) DEFAULT NULL',
                'prize_results' => 'TEXT DEFAULT NULL',
            ] as $name => $definition) {
                if (!isset($columns[$name])) {
                    $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD COLUMN '
                        . $db->quoteName($name) . ' ' . $definition)->execute();
                }
            }
            $table = $db->replacePrefix('#__tandem_matches');
            if (!isset($db->getTableColumns($table)['forfeit'])) {
                $db->setQuery('ALTER TABLE '.$db->quoteName($table).' ADD COLUMN '.$db->quoteName('forfeit').' TINYINT(1) NOT NULL DEFAULT 0')->execute();
            }
            $table = $db->replacePrefix('#__tandem_tournament_players');
            $columns = $db->getTableColumns($table);
            foreach (['tournament_active'=>'TINYINT(1) NOT NULL DEFAULT 1','entry_round'=>'TINYINT UNSIGNED NOT NULL DEFAULT 1','entry_classic_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','entry_rapid_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','entry_blitz_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','entry_chess960_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','point_adjustments'=>'TEXT DEFAULT NULL'] as $name=>$definition) {
                if (!isset($columns[$name])) $db->setQuery('ALTER TABLE '.$db->quoteName($table).' ADD COLUMN '.$db->quoteName($name).' '.$definition)->execute();
            }
            $table = $db->replacePrefix('#__tandem_players');
            $columns = $db->getTableColumns($table);
            foreach (['elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','rapid_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','blitz_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','chess960_elo'=>'INT UNSIGNED NOT NULL DEFAULT 0','birth_year'=>'SMALLINT UNSIGNED NOT NULL DEFAULT 0', 'birth_date'=>'DATE DEFAULT NULL', 'gender'=>"VARCHAR(1) NOT NULL DEFAULT ''"] as $name=>$definition) {
                if (!isset($columns[$name])) $db->setQuery('ALTER TABLE '.$db->quoteName($table).' ADD COLUMN '.$db->quoteName($name).' '.$definition)->execute();
            }
            $catalog = $db->replacePrefix('#__tandem_catalog');
            $columns = $db->getTableColumns($catalog);
            foreach ([
                'first_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
                'last_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
                'birth_year' => "SMALLINT UNSIGNED NOT NULL DEFAULT 0",
                'gender' => "VARCHAR(1) NOT NULL DEFAULT ''",
            ] as $name => $definition) {
                if (!isset($columns[$name])) {
                    $db->setQuery('ALTER TABLE '.$db->quoteName($catalog).' ADD COLUMN '.$db->quoteName($name).' '.$definition)->execute();
                }
            }
            $missing = $db->setQuery('SELECT p.* FROM #__tandem_players p WHERE '
                .'(SELECT COUNT(*) FROM #__tandem_ratings r WHERE r.player_id=p.id)<2')->loadObjectList();
            if ($missing) {
                require_once JPATH_ADMINISTRATOR.'/components/com_tandem/src/Shared/TandemService.php';
                $db->transactionStart();
                try {
                    foreach ($missing as $player) {
                        \Tandem\Component\Tandem\Administrator\Shared\ModernRatings::initialize($player,true);
                    }
                    $db->transactionCommit();
                } catch (\Throwable $e) {
                    $db->transactionRollback();
                    throw $e;
                }
            }
        }
        return true;
    }

    /** Standard Joomla Administrator group only; custom groups must be configured explicitly. */
    private function seedCorrectionPermission(DatabaseInterface $db): void
    {
        $group = $db->setQuery("SELECT id FROM `#__usergroups` WHERE id = 7 AND title = 'Administrator'")->loadObject();
        $asset = $db->setQuery("SELECT id, rules FROM `#__assets` WHERE name = 'com_tandem'")->loadObject();
        if (!$group || !$asset) return;
        $rules = json_decode((string)$asset->rules, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($rules) || array_key_exists('tandem.correct', $rules)) return;
        $rules['tandem.correct'] = [7 => 1];
        $row = (object)['id'=>(int)$asset->id, 'rules'=>json_encode($rules, JSON_THROW_ON_ERROR)];
        $db->updateObject('#__assets', $row, 'id');
    }
};
