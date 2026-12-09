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
        return self::transaction(static function ($db) use ($quoted, $source, $file) {
            $db->setQuery('INSERT INTO #__tandem_catalog_status (source) VALUES ('.$quoted.')'
                .' ON DUPLICATE KEY UPDATE source=VALUES(source)')->execute();
            $db->setQuery('DELETE FROM #__tandem_catalog WHERE source='.$quoted)->execute();
            $insert = 'INSERT INTO #__tandem_catalog (source,external_id,name,dwz,elo,rapid_elo,blitz_elo) VALUES ';
            $batch = [];
            $count = 0;
            foreach (CatalogParser::rows($source, $file) as [$id,$name,$dwz,$elo,$rapid,$blitz]) {
                $batch[] = '('.$quoted.','.$db->quote($id).','.$db->quote($name).",$dwz,$elo,$rapid,$blitz)";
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
    }

    public static function search(string $query): array
    {
        $db = TandemService::db();
        if (trim($query) === '' || mb_strlen($query) > 190) return [];
        $prefix = strtr($query, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        return $db->setQuery('SELECT * FROM #__tandem_catalog WHERE external_id='.$db->quote($query)
            .' OR name LIKE '.$db->quote($prefix)." ESCAPE '!' ORDER BY (external_id=".$db->quote($query)
            .') DESC,name,source,external_id', 0, 25)->loadObjectList();
    }

    public static function links(int $player): array
    {
        return TandemService::db()->setQuery('SELECT l.source,l.external_id,c.name,c.dwz,c.elo,c.rapid_elo,c.blitz_elo'
            .' FROM #__tandem_catalog_links l LEFT JOIN #__tandem_catalog c'
            .' ON c.source=l.source AND c.external_id=l.external_id WHERE l.player_id='.$player)->loadObjectList();
    }

    public static function digest(object $row): string
    {
        return hash('sha256', implode('|', [$row->source,$row->external_id,$row->name,$row->dwz,$row->elo,$row->rapid_elo,$row->blitz_elo]));
    }

    public static function link(int $player, string $source, string $id, bool $apply, ?string $digest = null): void
    {
        $quoted = self::source($source);
        self::transaction(static function ($db) use ($player,$source,$quoted,$id,$apply,$digest) {
            $row = $db->setQuery('SELECT * FROM #__tandem_catalog WHERE source='.$quoted
                .' AND external_id='.$db->quote($id).' FOR UPDATE')->loadObject();
            if (!$row || ($digest !== null && !hash_equals(self::digest($row), $digest))
                || !$db->setQuery('SELECT id FROM #__tandem_players WHERE id='.$player.' FOR UPDATE')->loadResult()) {
                throw new DomainException('COM_TANDEM_CATALOG_INVALID');
            }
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
            foreach (($source === 'dsb' ? ['dwz'] : ['elo','rapid_elo','blitz_elo']) as $field) {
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
