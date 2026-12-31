<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;

require_once __DIR__.'/ArchiveZip.php';
require_once __DIR__.'/ArchiveSettings.php';
require_once __DIR__.'/ReleaseInfo.php';

/** Called under the same write mutex as tournament and catalogue actions. */
final class Archive
{
    public const TABLES = [
        'players','venues','openings','ranking_templates','tournaments','series',
        'series_events','series_archive','tournament_players','rounds','teams','matches',
        'byes','individual_byes','single_games','ratings','rating_starts','rating_history',
        'model_history','predictions','catalog_links','external_history','migrations','history_imports','event_templates','calendar','categories','club_records','members','member_log','event_documents','signups','alias_book','series_teams',
    ];
    public const EXCLUDED = ['catalog','catalog_status','catalog_clubs','maintenance_log','archives','archive_log','archive_policy'];
    public const TRIGGERS = ['update','purge','club','final','round'];
    private const OBJECTS = ['players','venues','openings','ranking_templates','tournaments','series',
        'tournament_players','rounds','teams','matches','byes','individual_byes','single_games',
        'ratings','rating_starts','rating_history','model_history','predictions','external_history'];

    public static function migrate(object $db): void
    {
        foreach (self::OBJECTS as $name) {
            $table = '#__matemate_'.$name;
            $column = $db->setQuery("SHOW COLUMNS FROM $table LIKE 'uuid'")->loadAssoc();
            if (!$column) {
                $db->setQuery("ALTER TABLE $table ADD COLUMN uuid CHAR(36) NULL, ADD UNIQUE KEY mm_uuid (uuid)")->execute();
            }
            if (!$column || $column['Null']==='YES') {
                // Restartable after either DDL commit. Evaluate UUID once per legacy row.
                $db->setQuery("UPDATE $table SET uuid=UUID() WHERE uuid IS NULL")->execute();
                $db->setQuery("ALTER TABLE $table MODIFY uuid CHAR(36) NOT NULL DEFAULT (UUID())")->execute();
            }
        }
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_history_imports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, created DATETIME NOT NULL,
            uuid CHAR(36) NOT NULL, kind VARCHAR(16) NOT NULL, title VARCHAR(190) NOT NULL,
            digest CHAR(64) NOT NULL, payload LONGTEXT NOT NULL, UNIQUE KEY mm_document (kind,uuid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_archive_policy (
            setting VARCHAR(16) NOT NULL PRIMARY KEY, amount INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB')->execute();
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_archives (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, created DATETIME NOT NULL,
            payload LONGTEXT CHARACTER SET ascii NOT NULL
        ) ENGINE=InnoDB')->execute();
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_archive_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, created DATETIME NOT NULL,
            actor INT UNSIGNED NOT NULL, operation VARCHAR(32) NOT NULL
        ) ENGINE=InnoDB')->execute();
    }

    public static function policy(object $db): array
    {
        return $db->setQuery('SELECT setting,amount FROM #__matemate_archive_policy')->loadAssocList('setting','amount')
            + ['keep'=>10] + array_fill_keys(self::TRIGGERS,0);
    }

    public static function due(int $hours,?int $age): bool
    {
        return $hours>0 && ($age===null || $age>=3600*$hours);
    }

    public static function automatic(object $db, string $trigger): void
    {
        if (in_array($trigger,self::TRIGGERS,true) && self::policy($db)[$trigger]) {
            self::checkpoint($db,$trigger);
        }
    }

    private static function key(object $db): string
    {
        $secret = (string)Factory::getApplication()->get('secret');
        ArchiveZip::check($secret !== '');
        return hash_hmac('sha256','com_matemate.snapshot.'.$db->getPrefix(),$secret);
    }

    public static function rows(object $db, array $tables=self::TABLES, bool $lock=false): array
    {
        $data = [];
        foreach ($tables as $table) {
            ArchiveZip::check(in_array($table,self::TABLES,true));
            $order = match ($table) {
                'series_archive'=>'series_id', 'series_events'=>'series_id,tournament_id',
                'migrations'=>'migration_id', 'catalog_links'=>'player_id,source', default=>'id',
            };
            $data[$table] = $db->setQuery("SELECT * FROM #__matemate_$table ORDER BY $order".($lock?' FOR UPDATE':''))->loadAssocList();
        }
        if ($tables===self::TABLES && defined('JPATH_ROOT')) $data['settings']=ArchiveSettings::snapshot($db,$lock);
        return $data;
    }

    public static function inspect(object $db, string $bytes): array
    {
        $data = ArchiveZip::read($bytes,'snapshot',self::key($db));
        ArchiveZip::check(array_keys($data) === (defined('JPATH_ROOT')?[...self::TABLES,'settings']:self::TABLES));
        foreach ($data as $table=>$rows) {
            if ($table==='settings') continue;
            $schema = $db->getTableColumns($db->replacePrefix('#__matemate_'.$table));
            foreach ($rows as $row) {
                ArchiveZip::check(!array_diff_key($row,$schema) && !array_diff_key($schema,$row));
                if (isset($row['id'])) $ids[$table][$row['id']] = true;
            }
        }
        $refs = ['calendar_id'=>'calendar','player_id'=>'players','player1_id'=>'players','player2_id'=>'players',
            'white_id'=>'players','black_id'=>'players','series_id'=>'series','tournament_id'=>'tournaments',
            'reserved'=>'tournaments','team1_id'=>'teams','team2_id'=>'teams','team_id'=>'teams',
            'winner_team_id'=>'teams','round_id'=>'rounds'];
        foreach ($data as $table=>$rows) {
            if ($table==='settings') continue;
            foreach ($rows as $row) {
                if ($table==='members') ArchiveZip::check(isset($ids['players'][$row['id']]));
                foreach ($refs as $field=>$target) {
                    if (empty($row[$field])) continue;
                    if ($field==='tournament_id' && !empty($row['deleted_title'])) continue;
                    ArchiveZip::check(isset($ids[$target][$row[$field]]));
                }
            }
        }
        return $data;
    }

    public static function history(object $db): array
    {
        return $db->setQuery('SELECT id,created,LENGTH(payload) AS bytes'.(defined('JPATH_ROOT')?',component_version,reason':'').' FROM #__matemate_archives ORDER BY id DESC')->loadAssocList('id');
    }

    public static function load(object $db, int $id): string
    {
        $bytes = base64_decode((string)$db->setQuery("SELECT payload FROM #__matemate_archives WHERE id=$id")->loadResult(),true);
        ArchiveZip::check(is_string($bytes) && $bytes !== '');
        return $bytes;
    }

    public static function validateCapacity(object $db): string
    {
        return ArchiveZip::write(self::rows($db),'snapshot',self::key($db));
    }

    public static function checkpoint(object $db,string $trigger='safety'): void
    {
        self::store($db,self::validateCapacity($db),$trigger);
    }

    public static function store(object $db, string $bytes,string $trigger='upload'): void
    {
        self::inspect($db,$bytes);
        $db->setQuery('INSERT INTO #__matemate_archives (created,payload) VALUES (UTC_TIMESTAMP(),'.$db->quote(base64_encode($bytes)).')')->execute();
        $id = (int)$db->insertid();
        ArchiveZip::check(self::load($db,$id)===$bytes);
        if (defined('JPATH_ROOT')) {
            $db->setQuery('UPDATE #__matemate_archives SET component_version='.$db->quote(ReleaseInfo::VERSION).',reason='.$db->quote($trigger).' WHERE id='.$id)->execute();
        }
        // Only prune after a complete, verified write. At most ten local copies.
        $keep = min(10,max(2,(int)self::policy($db)['keep']));
        foreach (array_slice(array_keys(array_filter(self::history($db),static fn($item)=>($item['component_version']??ReleaseInfo::VERSION)===ReleaseInfo::VERSION)),$keep) as $old) {
            $db->setQuery('DELETE FROM #__matemate_archives WHERE id='.(int)$old)->execute();
        }
    }

    public static function remove(object $db, int $id): void
    {
        foreach (self::history($db) as $other=>$meta) {
            if ($other == $id) continue;
            try { self::inspect($db,self::load($db,(int)$other)); }
            catch (\DomainException) { continue; }
            $db->setQuery("DELETE FROM #__matemate_archives WHERE id=$id")->execute();
            return;
        }
        throw new \DomainException('COM_MATEMATE_DATA_INVALID');
    }

    public static function atomic(object $db, callable $work): void
    {
        $db->transactionStart();
        try {
            $work();
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    public static function restore(object $db, array $data, string $expected,bool $settings=false,bool $rights=false): void
    {
        ArchiveZip::check(!$rights || $settings);
        self::checkpoint($db);
        self::atomic($db,static function() use ($db,$data,$expected,$settings,$rights) {
            $current = self::rows($db,self::TABLES,true);
            ArchiveZip::check(hash('sha256',serialize($current))===$expected);
            if (defined('JPATH_ROOT')) ArchiveSettings::checkRestore($current,$data,$rights);
            if ($settings) ArchiveSettings::restore($db,$data['settings'],$rights);
            foreach (array_reverse(self::TABLES) as $name) {
                $db->setQuery("DELETE FROM #__matemate_$name")->execute();
            }
            foreach (self::TABLES as $name) {
                $owners = array_column($current[$name],'created_by','uuid');
                foreach ($data[$name] as $row) {
                    if (isset($row['created_by'])) $row['created_by'] = $owners[$row['uuid']] ?? 0;
                    // Joomla quotes scalar values. Preserve the full decimal round-trip of DOUBLE columns.
                    foreach ($row as $key=>$value) {
                        if (is_float($value)) $row[$key]=json_encode($value,JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
                    }
                    $object = (object)$row;
                    ArchiveZip::check($db->insertObject('#__matemate_'.$name,$object));
                }
            }
        });
    }
}
