<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;

trait CatalogClubs
{
    /** Search both the primary and additional memberships without exposing private profile data. */
    public static function clubs(string $source, string $query): array
    {
        if (trim($query) === '' || mb_strlen($query) > 190) return [];
        $db = MateMateService::db();
        $like = $db->quote('%'.strtr($query, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%');
        $where = ' WHERE source='.self::source($source)." AND (club LIKE $like ESCAPE '!' OR club_id LIKE $like ESCAPE '!')";
        return $db->setQuery('SELECT club_id,club FROM #__matemate_catalog'.$where
            .' UNION SELECT club_id,club FROM #__matemate_catalog_clubs'.$where.' ORDER BY club,club_id LIMIT 101')->loadObjectList();
    }

    public static function members(string $source, object $club): array
    {
        $db = MateMateService::db();
        $quoted = self::source($source);
        if ($club->club_id === '' && $club->club === '') return [];
        $where = ' WHERE source='.$quoted.' AND club_id='.$db->quote($club->club_id).' AND club='.$db->quote($club->club);
        return $db->setQuery('SELECT c.* FROM #__matemate_catalog c INNER JOIN (SELECT external_id FROM #__matemate_catalog'
            .$where.' UNION SELECT external_id FROM #__matemate_catalog_clubs'.$where.') m ON m.external_id=c.external_id'
            .' WHERE c.source='.$quoted.' ORDER BY c.name,c.external_id')->loadObjectList();
    }

    public static function clubDigest(array $rows): string
    {
        $hash = hash_init('sha256');
        foreach ($rows as $row) hash_update($hash, self::digest($row).'|'.$row->club_id.'|'.$row->fide_id.';');
        return hash_final($hash);
    }

    /** The name is only a reason for manual review, never a basis for linking. */
    private static function nameKey(object $profile): string
    {
        return mb_strtolower(preg_replace('/\s+/u',' ',trim($profile->last_name).' '.trim($profile->first_name)));
    }

    /** Return new, updated, skipped and unresolved counts. Any storage error rolls back the entire selection. */
    public static function importClub(string $source, object $club, string $digest, array $ids, bool $update): array
    {
        return self::transaction(static function ($db) use ($source,$club,$digest,$ids,$update) {
            // Same lock order as replacement. The other feed can also supply an identity.
            $db->setQuery('SELECT source FROM #__matemate_catalog_status ORDER BY source FOR UPDATE')->loadObjectList();
            $rows = self::members($source,$club);
            $selected = array_fill_keys($ids,true);
            if (!$ids || count($ids)!==count($selected) || !hash_equals(self::clubDigest($rows),$digest)
                || array_diff_key($selected,array_column($rows,null,'external_id'))) {
                throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
            }
            $counts = [0,0,0,0];
            $rows = array_filter($rows,static fn($r)=>isset($selected[$r->external_id]));
            foreach (array_chunk($rows,250) as $batch) {
                $names = [];
                $last = array_unique(array_column($batch,'last_name'));
                $list = implode(',',array_map([$db,'quote'],$last));
                foreach ($db->setQuery('SELECT first_name,last_name FROM #__matemate_players WHERE last_name IN ('.$list.')')->loadObjectList() as $p) {
                    $names[self::nameKey($p)] = true;
                }
                foreach ($batch as $row) {
                    $key = self::nameKey($row);
                    if ($club->club !== '') $row->club = $club->club;
                    $result = self::adoptMember($db,$row,isset($names[$key]),$update);
                    ++$counts[$result];
                    if ($result===0) $names[$key] = true;
                }
            }
            return $counts;
        });
    }

    private static function memberIdentities(object $db, object $row): array
    {
        if (!self::personalId($row->source,$row->external_id)) return [];
        $ids = [$row->source=>$row->external_id];
        $fide = $row->source==='fide' ? $row->external_id : $row->fide_id;
        if ($fide !== '') {
            $ids['fide'] = $fide;
            $dsb = $db->setQuery("SELECT external_id FROM #__matemate_catalog WHERE source='dsb' AND fide_id="
                .$db->quote($fide).' LIMIT 2')->loadObjectList();
            if (count($dsb)>1) return [];
            // Do not infer an unconfirmed DSB link from the FIDE feed.
            if ($row->source==='fide' && $dsb && self::owner($db,"'dsb'",$dsb[0]->external_id)) {
                $ids['dsb'] = $dsb[0]->external_id;
            }
        }
        return $ids;
    }

    private static function adoptMember(object $db, object $row, bool $sameName, bool $update): int
    {
        $ids = self::memberIdentities($db,$row);
        if (!$ids) return 3;
        $player = 0;
        $missing = [];
        foreach ($ids as $source=>$id) {
            $owner = self::owner($db,self::source($source),$id);
            if (!$owner) $missing[$source] = $id;
            elseif ($player && $player!==$owner) return 3;
            else $player = $owner;
        }
        if ($player) {
            $profile = $db->setQuery('SELECT * FROM #__matemate_players WHERE id='.$player.' FOR UPDATE')->loadObject();
            if (!$profile) return 3;
            foreach (self::links($player) as $link) {
                if (isset($ids[$link->source]) && $ids[$link->source]!==$link->external_id) return 3;
            }
            if (!$update) return 2;
            $result = (self::updateProfile($db,$profile,[$row]) || $missing) ? 1 : 2;
        } else {
            if ($sameName) return 3;
            foreach ([$row->first_name,$row->last_name] as $name) {
                if (trim($name)==='' || mb_strlen($name)>120 || strip_tags($name)!==$name) return 3;
            }
            $player = MateMateService::savePlayerRecord(['active'=>1]+(array)$row,0,$row->source);
            $result = 0;
        }
        foreach ($missing as $source=>$id) {
            $db->setQuery('INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES ('
                .$player.','.self::source($source).','.$db->quote($id).')')->execute();
        }
        return $result;
    }
}
