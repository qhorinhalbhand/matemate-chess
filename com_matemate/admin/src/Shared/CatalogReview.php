<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;

trait CatalogReview
{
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
