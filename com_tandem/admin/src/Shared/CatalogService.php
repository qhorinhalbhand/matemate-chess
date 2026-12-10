<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;

require_once __DIR__.'/CatalogParser.php';

final class CatalogService
{
    private static function transaction(callable $work): mixed
    {
        $db = TandemService::db();
        $db->transactionStart();
        try {
            $result = $work($db);
            $db->transactionCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    private static function source(string $source): string
    {
        if (!isset(CatalogParser::LIMITS[$source])) throw new DomainException('COM_TANDEM_CATALOG_INVALID');
        return TandemService::db()->quote($source);
    }

    /** Serialize each feed independently. DML only, so validation/duplicate failures roll back. */
    public static function replace(string $source, string $file): int
    {
        $quoted = self::source($source);
        try {
            return self::transaction(static function ($db) use ($quoted, $source, $file) {
                self::clearRows($db, $quoted);
                $insert = 'INSERT INTO #__tandem_catalog (source,external_id,name,dwz,elo,rapid_elo,blitz_elo,first_name,last_name,birth_year,gender) VALUES ';
                $batch = [];
                $seen = [];
                $count = 0;
                foreach (CatalogParser::rows($source, $file) as $row) {
                    [$id,$name,$dwz,$elo,$rapid,$blitz,$first,$last,$year,$gender] = $row;
                    if ($source === 'dsb') {
                        // Each club membership can repeat the same person in the export.
                        $fingerprint = hash('sha256', serialize($row), true);
                        if (isset($seen[$id])) {
                            if ($seen[$id] !== $fingerprint) throw new DomainException('COM_TANDEM_CATALOG_STAGE_ID');
                            continue;
                        }
                        $seen[$id] = $fingerprint;
                    }
                    $batch[] = '('.$quoted.','.$db->quote($id).','.$db->quote($name).",$dwz,$elo,$rapid,$blitz,"
                        .$db->quote($first).','.$db->quote($last).','.$year.','.$db->quote($gender).')';
                    ++$count;
                    if (count($batch) === 500) {
                        $db->setQuery($insert.implode(',', $batch))->execute();
                        $batch = [];
                    }
                }
                if ($batch) $db->setQuery($insert.implode(',', $batch))->execute();
                $db->setQuery('UPDATE #__tandem_catalog_status SET entries='.$count.', imported=UTC_TIMESTAMP() WHERE source='.$quoted)->execute();
                return $count;
            });
        } catch (DomainException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new DomainException('COM_TANDEM_CATALOG_STAGE_STORE', 0, $e);
        }
    }

    private static function clearRows(object $db, string $quoted): void
    {
        $db->setQuery('INSERT INTO #__tandem_catalog_status (source) VALUES ('.$quoted.')'
            .' ON DUPLICATE KEY UPDATE source=VALUES(source)')->execute();
        $db->setQuery('DELETE FROM #__tandem_catalog WHERE source='.$quoted)->execute();
    }

    public static function clear(string $source): void
    {
        $quoted = self::source($source);
        self::transaction(static function ($db) use ($quoted) {
            self::clearRows($db, $quoted);
            $db->setQuery('DELETE FROM #__tandem_catalog_status WHERE source='.$quoted)->execute();
        });
    }

    public static function search(string $query): array
    {
        $db = TandemService::db();
        if (trim($query) === '' || mb_strlen($query) > 190) return [];
        $prefix = strtr($query, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        return $db->setQuery('SELECT c.*,l.player_id FROM #__tandem_catalog c LEFT JOIN #__tandem_catalog_links l'
            .' ON l.source=c.source AND l.external_id=c.external_id WHERE c.external_id='.$db->quote($query)
            .' OR name LIKE '.$db->quote($prefix)." ESCAPE '!' ORDER BY (c.external_id=".$db->quote($query)
            .') DESC,c.name,c.source,c.external_id', 0, 25)->loadObjectList();
    }

    public static function links(int $player): array
    {
        return TandemService::db()->setQuery('SELECT l.source,l.external_id,c.name,c.dwz,c.elo,c.rapid_elo,c.blitz_elo,c.first_name,c.last_name,c.birth_year,c.gender'
            .' FROM #__tandem_catalog_links l LEFT JOIN #__tandem_catalog c'
            .' ON c.source=l.source AND c.external_id=l.external_id WHERE l.player_id='.$player)->loadObjectList();
    }

    public static function digest(object $row, ?object $player = null): string
    {
        $values = [$row->source,$row->external_id,$row->name,$row->dwz,$row->elo,$row->rapid_elo,$row->blitz_elo,
            $row->first_name,$row->last_name,$row->birth_year,$row->gender];
        if ($player) {
            foreach (self::ratingFields($row->source) as $field) $values[] = $player->$field;
        }
        return hash('sha256', json_encode(array_map('strval', $values), JSON_THROW_ON_ERROR));
    }

    public static function ratingFields(string $source): array
    {
        return $source === 'dsb' ? ['dwz'] : ['elo','rapid_elo','blitz_elo'];
    }

    public static function personalId(string $source, string $id): bool
    {
        return $source === 'fide' || (bool)preg_match('/^(?:NU)?[1-9][0-9]{0,15}$/D', $id);
    }

    private static function lockedRow(object $db, string $quoted, string $id): object
    {
        $row = $db->setQuery('SELECT * FROM #__tandem_catalog WHERE source='.$quoted.' AND external_id='.$db->quote($id).' FOR UPDATE')->loadObject();
        if (!$row || !self::personalId($row->source, $row->external_id)) throw new DomainException('COM_TANDEM_CATALOG_INVALID');
        return $row;
    }

    private static function owner(object $db, string $quoted, string $id): int
    {
        return (int)$db->setQuery('SELECT player_id FROM #__tandem_catalog_links WHERE source='.$quoted
            .' AND external_id='.$db->quote($id).' FOR UPDATE')->loadResult();
    }

    public static function create(string $source, string $id, string $digest, string $first, string $last): int
    {
        $quoted = self::source($source);
        return self::transaction(static function ($db) use ($quoted,$id,$digest,$first,$last) {
            $row = self::lockedRow($db, $quoted, $id);
            if ($existing = self::owner($db, $quoted, $id)) return $existing;
            if (!hash_equals(self::digest($row), $digest) || mb_strlen($first) > 120 || mb_strlen($last) > 120) {
                throw new DomainException('COM_TANDEM_CATALOG_INVALID');
            }
            $player = TandemService::savePlayerRecord(['first_name'=>$first, 'last_name'=>$last, 'active'=>1] + (array)$row, 0);
            $db->setQuery('INSERT INTO #__tandem_catalog_links (player_id,source,external_id) VALUES ('
                .$player.','.$quoted.','.$db->quote($id).')')->execute();
            return $player;
        });
    }

    public static function link(int $player, string $source, string $id, bool $apply, ?string $digest = null): void
    {
        $quoted = self::source($source);
        self::transaction(static function ($db) use ($player,$source,$quoted,$id,$apply,$digest) {
            $row = self::lockedRow($db, $quoted, $id);
            $profile = $db->setQuery('SELECT * FROM #__tandem_players WHERE id='.$player.' FOR UPDATE')->loadObject();
            if (!$profile || ($digest !== null && !hash_equals(self::digest($row, $profile), $digest))) {
                throw new DomainException('COM_TANDEM_CATALOG_INVALID');
            }
            $owner = self::owner($db, $quoted, $id);
            if ($owner && $owner !== $player) throw new DomainException('COM_TANDEM_CATALOG_CONFLICT');
            $existing = $db->setQuery('SELECT external_id FROM #__tandem_catalog_links WHERE player_id='.$player
                .' AND source='.$quoted.' FOR UPDATE')->loadResult();
            if ($existing === null) {
                $db->setQuery('INSERT INTO #__tandem_catalog_links (player_id,source,external_id) VALUES ('
                    .$player.','.$quoted.','.$db->quote($row->external_id).')')->execute();
            } elseif ((string)$existing !== $row->external_id) {
                throw new DomainException('COM_TANDEM_CATALOG_CONFLICT');
            }
            if (!$apply) return;
            $updates = [];
            foreach (self::ratingFields($source) as $field) {
                if ((int)$row->$field > 0) $updates[] = $field.'='.(int)$row->$field;
            }
            if ($updates) $db->setQuery('UPDATE #__tandem_players SET '.implode(',', $updates)
                .', modified=UTC_TIMESTAMP() WHERE id='.$player)->execute();
        });
    }

    public static function unlink(int $player, string $source, string $id): void
    {
        $db = TandemService::db();
        $db->setQuery('DELETE FROM #__tandem_catalog_links WHERE player_id='.$player.' AND source='.self::source($source)
            .' AND external_id='.$db->quote($id))->execute();
    }
}
