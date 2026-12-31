<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard as Guard;

return new class implements InstallerScriptInterface {
    private bool $pending = false;
    private bool $forced = false;
    private string $details = '';
    private ?string $location = null;
    private array $locks = [];

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') return true;
        $app = Factory::getApplication();
        $source = $adapter->getParent()->getPath('source');
        $app->getLanguage()->load('com_matemate.sys', $source.'/admin', null, true);
        $manifest = $adapter->getManifest();
        $to = (string)$manifest->version;
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $this->details = 'operation='.$type.' user='.(int)($app->getIdentity()->id ?? 0);
        Log::addLogger(['text_file'=>'matemate-updates.php'], Log::ALL, ['matemate.update']);
        try {
            if (!in_array($type, ['install','update'], true)) throw new DomainException('PACKAGE');
            $meta = json_decode(file_get_contents($source.'/release.json'), true, 16, JSON_THROW_ON_ERROR);
            $accept = require $source.'/admin/src/Shared/platform-check.php';
            if ($db->getServerType() !== 'mysql'
                || !$accept($meta, JVERSION, PHP_VERSION, $db->getServerType(), $db->getVersion())
                || ($meta['engine'] ?? '') !== 'InnoDB') {
                throw new DomainException('PLATFORM');
            }
            $enabled = $db->setQuery("SELECT SUPPORT FROM information_schema.ENGINES WHERE ENGINE='InnoDB'")->loadResult();
            $prefix = $db->getPrefix().'matemate_';
            $other = $db->setQuery("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()"
                ." AND LEFT(TABLE_NAME,".strlen($prefix).")=".$db->quote($prefix)
                ." AND TABLE_TYPE='BASE TABLE' AND ENGINE<>'InnoDB'")->loadResult();
            if (!in_array($enabled, ['YES','DEFAULT'], true) || (int)$other !== 0) {
                throw new DomainException('PLATFORM');
            }
            require_once $source.'/admin/src/Shared/UpdateGuard.php';
            if ($adapter->getElement() !== 'com_matemate' || (string)$manifest->element !== 'com_matemate'
                || (string)$manifest['type'] !== 'component' || !Guard::release($to)
                || (string)$manifest->updateservers->server !== Guard::CHANNELS['stable']) {
                throw new DomainException('PACKAGE');
            }
            $this->details .= ' target='.$to;
            if ($type === 'update') {
                $user = $app->getIdentity();
                if (!$app->isClient('administrator') || !Guard::allowed($user)
                    || $app->getInput()->getCmd('option') !== 'com_installer'
                    || !Session::checkToken('post')) throw new DomainException('AUTH');
                $session = $app->getSession();
                $grant = $session->get(Guard::SESSION);
                $session->remove(Guard::SESSION);
            }
            foreach (['site','write'] as $scope) {
                Guard::lock($db, $scope);
                $this->locks[] = $scope;
            }
            register_shutdown_function(function () use ($db) {
                if ($this->pending) $this->audit('aborted before postflight', Log::ERROR);
                $this->release($db);
            });
            $installed = $db->setQuery("SELECT extension_id,manifest_cache FROM #__extensions WHERE type='component' AND element='com_matemate' AND state=0")->loadObject();
            if (($type === 'update') !== (bool)$installed) throw new DomainException('PACKAGE');
            if ($installed || is_file($source.'/SHA256SUMS.json')) {
                if (!Guard::intact($source)) throw new DomainException('HASH');
                if (($meta['version'] ?? '') !== $to) throw new DomainException('PACKAGE');
            }
            // Uninstallation deliberately retains data. A reinstall may therefore
            // encounter the same pre-RC3 schema as a regular upgrade.
            $table=$db->getPrefix().'matemate_tournaments';
            $incompatible=0;
            if (in_array($table,$db->getTableList(),true)) {
                $columns=$db->getTableColumns($table);
                // Old formats can survive uninstall or a partial migration.
                $legacy=isset($columns['rotation_config'])?' AND rotation_config IS NULL':'';
                $incompatible=(int)$db->setQuery("SELECT COUNT(*) FROM #__matemate_tournaments WHERE format IN ('monster_dyp','swiss_random','rr_random')".$legacy)->loadResult();
                if ($incompatible) throw new DomainException('OLDDYP');
            }
            if (!$installed && in_array($table,$db->getTableList(),true)
                && !isset($db->getTableColumns($table)['ko_rules'])
                && $db->setQuery("SELECT 1 FROM #__matemate_tournaments WHERE format IN ('single_ko','single_ko_double') LIMIT 1")->loadResult()) {
                throw new DomainException('OLDKO');
            }
            if ($installed) {
                $from = json_decode($installed->manifest_cache, true)['version'] ?? '';
                // A manual repair must carry precisely the previously installed inventory.
                $receipt = JPATH_ADMINISTRATOR.'/components/com_matemate/package.sha256';
                $repair = $from === $to && is_file($receipt)
                    && hash_equals(trim(file_get_contents($receipt)), hash_file('sha256', $source.'/SHA256SUMS.json'));
                if (!$repair && !Guard::upgrade($from, $to)) throw new DomainException('VERSION');
                // Even a forced update must never reinterpret an old bracket.
                if (version_compare($from, '1.0.0-rc.3', '<')
                    && $db->setQuery("SELECT 1 FROM #__matemate_tournaments WHERE format IN ('single_ko','single_ko_double') LIMIT 1")->loadResult()) {
                    throw new DomainException('OLDKO');
                }
                $this->details .= ' from='.$from;
                $this->location = $db->setQuery('SELECT s.location FROM #__update_sites s JOIN #__update_sites_extensions x ON x.update_site_id=s.update_site_id WHERE x.extension_id='.(int)$installed->extension_id)->loadResult();
                $events = Guard::active($db);
                if ($events) {
                    $this->details .= ' events='.implode(',',array_keys($events));
                    if (!Guard::valid($grant,(int)$user->id,$from,$to,array_keys($events),time())) {
                        throw new DomainException('ACTIVE');
                    }
                    $this->forced = true;
                }
                // Run the installed version's policy before replacing any files.
                $backup=JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Archive.php';
                if (version_compare($from,'1.1.0-rc.1','>=') && is_file($backup)) {
                    require_once $backup;
                    if ($from==='1.1.0-rc.1' && \MateMate\Component\MateMate\Administrator\Shared\Archive::policy($db)['update']) {
                        // Preserve all RC1 snapshots even when the previous retention limit is reached.
                        $zip=\MateMate\Component\MateMate\Administrator\Shared\Archive::validateCapacity($db);
                        \MateMate\Component\MateMate\Administrator\Shared\Archive::inspect($db,$zip);
                        $db->setQuery('INSERT INTO #__matemate_archives (created,payload) VALUES (UTC_TIMESTAMP(),'.$db->quote(base64_encode($zip)).')')->execute();
                    } else {
                        \MateMate\Component\MateMate\Administrator\Shared\Archive::automatic($db,'update');
                    }
                }
                $app->enqueueMessage(Text::_('COM_MATEMATE_UPDATE_BACKUP'),'warning');
            }
            $this->audit('started');
            $this->pending = true;
            return true;
        } catch (Throwable $e) {
            $this->release($db);
            $code = $e instanceof DomainException ? $e->getMessage() : 'FAILED';
            if (!preg_match('/^[A-Z]+$/D',$code)) $code = 'BUSY';
            $this->audit('rejected '.$code,Log::ERROR);
            $message=$code==='OLDDYP' ? Text::sprintf('COM_MATEMATE_UPDATE_OLDDYP',$incompatible)
                : Text::_('COM_MATEMATE_UPDATE_'.$code);
            $app->enqueueMessage($message, 'error');
            return false;
        }
    }

    private function audit(string $result, int $priority = Log::INFO): void
    {
        Log::add($this->details.' forced='.(int)$this->forced.' '.$result, $priority, 'matemate.update');
    }

    private function release(DatabaseInterface $db): void
    {
        while ($scope = array_pop($this->locks)) Guard::unlock($db, $scope);
    }

    public function install(InstallerAdapter $adapter): bool { return $this->update($adapter); }
    public function update(InstallerAdapter $adapter): bool
    {
        // MySQL lacks portable ADD COLUMN IF NOT EXISTS. Recheck each table on retry.
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $additions = [
            'openings'=>['eco'=>"VARCHAR(3) NOT NULL DEFAULT ''",'notation'=>"VARCHAR(4) NOT NULL DEFAULT ''"],
            'model_history'=>[
                'deleted_title' => "VARCHAR(255) NULL",
            ],
            'rating_history'=>[
                'deleted_title' => "VARCHAR(255) NULL",
            ],
            'catalog'=>[
                'club_id' => "VARCHAR(24) NOT NULL DEFAULT ''",
                'fide_id' => "VARCHAR(24) NOT NULL DEFAULT ''",
            ],
            'matches'=>[
                'forecast' => "TEXT NULL",
                'result_log' => "MEDIUMTEXT NULL",
            ],
            'tournament_players'=>[
                'seed_rating' => "DECIMAL(8,2) NULL",
                'seed_source' => "VARCHAR(16) NOT NULL DEFAULT ''",
                'seed_manual' => "INT UNSIGNED NOT NULL DEFAULT 0",
                'seed_internal' => "VARCHAR(12) NOT NULL DEFAULT ''",
                'seed_audit' => "MEDIUMTEXT NULL",
            ],
            'players'=>[
                'show_ranking' => "TINYINT NOT NULL DEFAULT 1",
                'show_directory' => "TINYINT NOT NULL DEFAULT 1",
                'membership_status' => "VARCHAR(16) NOT NULL DEFAULT 'unknown'",
                'joined_on' => "DATE NULL",
                'eligible_from' => "DATE NULL",
                'permit_status' => "VARCHAR(12) NULL",
                'automatic_960' => "TINYINT NOT NULL DEFAULT 0",
                'public_visibility' => "VARCHAR(12) NOT NULL DEFAULT 'full'",
            ],
            'single_games'=>[
                'result_audit' => "MEDIUMTEXT NULL",
                'ko_meta' => "TEXT NULL",
                'ko_winner' => "INT UNSIGNED NULL",
            ],
            'series'=>[
                'calendar_config' => "TEXT NULL",
                'venue_snapshot' => "TEXT NULL",
                'ranking_order' => "VARCHAR(80) NULL",
            ],
            'tournaments'=>[
                'phase_plan' => "MEDIUMTEXT NULL",
                'calendar_config' => "TEXT NULL",
                'show_calendar' => "TINYINT NOT NULL DEFAULT 1",
                'template_token'=>'CHAR(64) NULL',
                'decisions_json'=>'MEDIUMTEXT NULL',
                'rating_approval_requested'=>'TINYINT NOT NULL DEFAULT 0',
                'age_year' => "SMALLINT UNSIGNED NOT NULL DEFAULT 0",
                'age_group' => "SMALLINT NOT NULL DEFAULT -1",
                'registration_minutes' => "INT UNSIGNED NOT NULL DEFAULT 0",
                'officials' => "TEXT NULL",
                'rotation_config' => "MEDIUMTEXT NULL",
                'rule_profile' => "MEDIUMTEXT NULL",
                'ko_rules' => "MEDIUMTEXT NULL",
                'ranking_config' => "MEDIUMTEXT NULL",
                'expected_entries' => "INT UNSIGNED NOT NULL DEFAULT 0",
                'ko_plan' => "MEDIUMTEXT NULL",
                'event_comment' => "TEXT NULL",
                'venue_snapshot' => "TEXT NULL",
                'opening_plan' => "LONGTEXT NULL",
            ],
            'rounds'=>[
                'phase' => "VARCHAR(16) NULL",
            'edit_no' => "INT UNSIGNED NOT NULL DEFAULT 0",
            'pairing_log' => "MEDIUMTEXT NULL",
                'opening_text' => "TEXT NULL",
                'draw_scores' => "MEDIUMTEXT NULL",
            ],
        ];
        foreach ($additions as $suffix => $fields) {
            $table = $db->getPrefix().'matemate_'.$suffix;
            $existing = $db->getTableColumns($table);
            $clauses = [];
            foreach (array_diff_key($fields, $existing) as $column => $type) {
                $clauses[] = 'ADD COLUMN '.$db->quoteName($column).' '.$type;
            }
            if (isset($fields['opening_plan'],$existing['opening_plan']) && strtolower($existing['opening_plan'])==='text') {
                $clauses[]='MODIFY COLUMN '.$db->quoteName('opening_plan').' LONGTEXT NULL';
            }
            if ($clauses) $db->setQuery('ALTER TABLE '.$db->quoteName($table).' '.implode(', ', $clauses))->execute();
        }
        $db->setQuery('CREATE TABLE IF NOT EXISTS `#__matemate_external_history` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        $catalog=$db->quoteName($db->getPrefix().'matemate_catalog');
        if (!$db->setQuery("SHOW INDEX FROM $catalog WHERE Key_name = 'idx_catalog_fide'")->loadObject()) {
            $db->setQuery("ALTER TABLE $catalog ADD INDEX idx_catalog_fide (source,fide_id)")->execute();
        }
        if (!$db->setQuery("SHOW INDEX FROM $catalog WHERE Key_name = 'idx_catalog_club'")->loadObject()) {
            $db->setQuery("ALTER TABLE $catalog ADD INDEX idx_catalog_club (source,club_id,club)")->execute();
        }
        $db->setQuery('CREATE TABLE IF NOT EXISTS `#__matemate_migrations` (
            `migration_id` VARCHAR(80) NOT NULL PRIMARY KEY
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Chess960Migration.php';
        $counts = \MateMate\Component\MateMate\Administrator\Shared\Chess960Migration::run($db);
        // Reinstallations may retain older tables without a matching Joomla schema cursor.
        $memberSchema = JPATH_ADMINISTRATOR.'/components/com_matemate/sql/updates/mysql/1.1.0.sql';
        foreach (explode(';',file_get_contents($memberSchema)) as $ddl) {
            if (trim($ddl)!=='') $db->setQuery(trim($ddl))->execute();
        }
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Archive.php';
        \MateMate\Component\MateMate\Administrator\Shared\Archive::migrate($db);
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/ClubCalendar.php';
        \MateMate\Component\MateMate\Administrator\Shared\ClubCalendar::migrate($db);
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/EventDocument.php';
        \MateMate\Component\MateMate\Administrator\Shared\EventDocument::migrate($db);
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/SignupDesk.php';
        \MateMate\Component\MateMate\Administrator\Shared\SignupDesk::migrate($db);
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/AliasBook.php';
        \MateMate\Component\MateMate\Administrator\Shared\AliasBook::migrate($db);
        require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/SeriesTeams.php';
        \MateMate\Component\MateMate\Administrator\Shared\SeriesTeams::migrate($db);
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_event_templates (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL,
            definition LONGTEXT NOT NULL, uuid CHAR(36) NOT NULL DEFAULT (UUID()), UNIQUE KEY mm_template_uuid (uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        foreach (['component_version'=>"VARCHAR(32) NOT NULL DEFAULT '1.1.0-rc.1'",'reason'=>"VARCHAR(24) NOT NULL DEFAULT 'legacy'"] as $field=>$definition) {
            if (!$db->setQuery("SHOW COLUMNS FROM #__matemate_archives LIKE ".$db->quote($field))->loadObject()) {
                $db->setQuery("ALTER TABLE #__matemate_archives ADD COLUMN $field $definition")->execute();
            }
        }
        if ($counts) $this->details .= ' chess960='.json_encode($counts);
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        Factory::getApplication()->enqueueMessage(Text::_('COM_MATEMATE_UPDATE_RETAINED'),'message');
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (in_array($type,['install','update'],true)) {
            $inventory = $adapter->getParent()->getPath('source').'/SHA256SUMS.json';
            if (is_file($inventory) && !file_put_contents(JPATH_ADMINISTRATOR.'/components/com_matemate/package.sha256',hash_file('sha256',$inventory),LOCK_EX)) {
                throw new \RuntimeException('Package receipt');
            }
            $module=new \Joomla\CMS\Installer\Installer();
            $module->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
            if (!$module->install(JPATH_ADMINISTRATOR.'/components/com_matemate/mod_matemate_calendar')) {
                throw new \RuntimeException('mod_matemate_calendar');
            }
        }
        if (!$this->pending) return true;
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        // Joomla's Extension plugin reads this in-memory manifest after postflight.
        if ($this->location === Guard::CHANNELS['rc']) {
            $adapter->getParent()->getManifest()->updateservers->server[0] = $this->location;
        }
        $this->audit('postflight complete');
        $this->pending = false;
        $this->release($db);
        return true;
    }
};
