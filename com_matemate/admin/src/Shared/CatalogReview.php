<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;

trait CatalogReview
{
    /** Keep the destination unchanged and absorb only an unused duplicate's links. */
    public static function compare(int $keep,int $remove,bool $lock=false): ?array
    {
        if ($keep<1 || $remove<1 || $keep===$remove) return null;
        $db=MateMateService::db();
        $suffix=$lock?' FOR UPDATE':'';
        if (defined('JPATH_ROOT')) {
            // Never drop or implicitly transfer a private file. The protected profile
            // can be kept as the destination when the other profile is genuinely unused.
            if ($db->setQuery("SELECT 1 FROM #__matemate_members WHERE id=$remove".$suffix)->loadResult()) return null;
            foreach ($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind IN ('entry','account')".$suffix)->loadColumn() as $raw) {
                $record=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
                if (($record['player']??0)===$remove && empty($record['revoked'])) return null;
                foreach ($record['leaders']??[] as $leader) if (in_array($remove,[$leader['captain'],$leader['deputy']],true)) return null;
                foreach ([$record,...($record['versions']??[]),...(is_array($record['revoked']??null)?$record['revoked']:[])] as $version) if (isset($version['roster'][$remove])) return null;
            }
        }
        $players=$db->setQuery("SELECT * FROM #__matemate_players WHERE id IN ($keep,$remove) ORDER BY id".$suffix)->loadObjectList();
        if (count($players)!==2) return null;
        $players=array_column($players,null,'id');
        if (defined('JPATH_ROOT') && (in_array($players[$remove]->membership_status,['member','former','trial'],true)
            || $players[$remove]->joined_on || $players[$remove]->eligible_from || ($players[$remove]->permit_status??'unknown')!=='unknown')) return null;
        $checks=[
            'ratings'=>"player_id=$remove AND (reserved<>0 OR revision<>0)",
            'teams'=>"player1_id=$remove OR player2_id=$remove",
            'single_games'=>"white_id=$remove OR black_id=$remove",
        ];
        foreach (['tournament_players','model_history','rating_history','external_history','rating_starts','individual_byes'] as $table) {
            $checks[$table]="player_id=$remove";
        }
        foreach ($checks as $table=>$where) {
            if ($db->setQuery("SELECT 1 FROM #__matemate_$table WHERE $where LIMIT 1".$suffix)->loadResult()) return null;
        }
        $links=$db->setQuery("SELECT * FROM #__matemate_catalog_links WHERE player_id IN ($keep,$remove) ORDER BY player_id,source".$suffix)->loadObjectList();
        // Combining two sets of IDs could assert a new cross-source identity.
        if (count(array_unique(array_column($links,'player_id')))>1) return null;
        $digest=hash('sha256',json_encode([$keep,$remove,$players,$links],JSON_THROW_ON_ERROR));
        return compact('players','links','digest');
    }

    public static function merge(int $keep,int $remove,string $digest): void
    {
        $pair=self::compare($keep,$remove);
        if (!$pair || !hash_equals($pair['digest'],$digest)) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
        Archive::checkpoint(MateMateService::db());
        self::transaction(static function($db) use ($keep,$remove,$digest) {
            $pair=self::compare($keep,$remove,true);
            if (!$pair || !hash_equals($pair['digest'],$digest)) throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
            $db->setQuery("UPDATE #__matemate_catalog_links SET player_id=$keep WHERE player_id=$remove")->execute();
            $db->setQuery("DELETE FROM #__matemate_ratings WHERE player_id=$remove")->execute();
            $db->setQuery("DELETE FROM #__matemate_players WHERE id=$remove")->execute();
        });
    }

    /** Lock the exact selected profiles and sources when rebuilding a submitted preview. */
    public static function review(array $ids = []): array
    {
        $db = MateMateService::db();
        $filter = $ids ? ' WHERE p.id IN ('.implode(',',array_map('intval',$ids)).')' : '';
        $lock = $ids ? ' FOR UPDATE' : '';
        $profiles = $db->setQuery('SELECT p.* FROM #__matemate_players p'.$filter.' ORDER BY p.id'.$lock)->loadObjectList();
        $links = [];
        $rows = $db->setQuery('SELECT l.player_id,l.source,l.external_id,c.name,c.first_name,c.last_name,c.fide_id,'
            .'c.dwz,c.elo,c.rapid_elo,c.blitz_elo,c.club,c.birth_year,c.birth_date FROM #__matemate_catalog_links l'
            .' LEFT JOIN #__matemate_catalog c ON c.source=l.source AND c.external_id=l.external_id'
            .str_replace('p.id','l.player_id',$filter).' ORDER BY l.player_id,l.source'.$lock)->loadObjectList();
        foreach ($rows as $row) $links[$row->player_id][$row->source]=$row;
        $results=[];
        foreach ($profiles as $p) {
            $linked = $links[$p->id] ?? [];
            $status = ['dsb'=>'unlinked','fide'=>'unlinked'];
            $changes = $uncertain = [];
            $conflict = !empty($linked['dsb']->fide_id) && isset($linked['fide'])
                && $linked['dsb']->fide_id !== $linked['fide']->external_id;
            foreach ($linked as $source=>$row) {
                if ($conflict || !self::personalId($source,$row->external_id)) {
                    $status[$source]='conflict';
                    continue;
                }
                if ($row->name===null) {
                    $status[$source]='missing';
                    continue;
                }
                $status[$source]='linked';
                foreach (self::ratingFields($source) as $field) {
                    if ((int)$row->$field>0) {
                        if ((int)$row->$field!==(int)$p->$field) $changes[$source.'.'.$field]=(int)$row->$field;
                    } elseif ((int)$p->$field>0) {
                        $uncertain[]=$source.'.'.$field;
                    }
                }
                foreach (['first_name','last_name','club','birth_date','birth_year'] as $field) {
                    if ($field==='birth_year' && ($row->birth_date || $p->birth_date)) continue;
                    if (!$row->$field || (string)$row->$field===(string)$p->$field) continue;
                    if (str_ends_with($field,'_name') && (mb_strlen($row->$field)>120 || strip_tags($row->$field)!==$row->$field)) continue;
                    $changes[$source.'.'.$field]=$row->$field;
                }
            }
            $digest=hash('sha256',json_encode([$p,$linked],JSON_THROW_ON_ERROR));
            $results[$p->id]=compact('p','linked','changes','uncertain','status','digest');
        }
        return $results;
    }

    /** Only consume server-recomputed fields. Conflicting choices abort the whole selection. */
    public static function applySelection(array $selection,array $digests): int
    {
        if (!$selection) throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
        return self::transaction(static function ($db) use ($selection,$digests) {
            $review=self::review(array_keys($selection));
            foreach ($selection as $id=>$keys) {
                $item=$review[$id] ?? null;
                if (!$item || !is_array($keys) || !$keys || !hash_equals($item['digest'],$digests[$id] ?? '')) {
                    throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                }
                $obj=(object)['id'=>(int)$id,'modified'=>\Joomla\CMS\Factory::getDate()->toSql()];
                foreach ($keys as $key) {
                    if (!isset($item['changes'][$key])) throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
                    [$source,$field]=explode('.',$key);
                    if (isset($obj->$field) || ($field==='birth_date' && isset($obj->birth_year))) {
                        throw new DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                    }
                    $obj->$field=$item['changes'][$key];
                    if ($field==='birth_date') $obj->birth_year=(int)substr($obj->birth_date,0,4);
                    PlayerProfile::log($db,(int)$id,$item['p'],(object)[$field=>$obj->$field],$source);
                }
                $db->updateObject('#__matemate_players',$obj,'id',true);
            }
            return count($selection);
        });
    }
}
