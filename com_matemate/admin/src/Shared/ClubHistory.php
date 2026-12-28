<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Shared guard for deletion and catalog duplicate resolution. */
final class ClubHistory
{
    public static function references(array $record,int $id): bool
    {
        if (($record['player']??0)===$id && empty($record['revoked'])) return true;
        foreach ($record['leaders']??[] as $leader) {
            if (in_array($id,[$leader['captain']??0,$leader['deputy']??0],true)) return true;
        }
        foreach ([$record,...($record['versions']??[]),...($record['previous']??[]),
            ...(is_array($record['revoked']??null)?$record['revoked']:[])] as $state) {
            if (isset($state['roster'][$id]) || isset($state['available'][$id])
                || in_array($id,$state['boardIds']??[],true)) return true;
        }
        return false;
    }

    public static function inUse(object $db,int $id,bool $lock): bool
    {
        $sql="SELECT payload FROM #__matemate_club_records WHERE kind IN ('entry','account','fixture')";
        foreach ($db->setQuery($sql.($lock?' FOR UPDATE':''))->loadColumn() as $raw) {
            if (self::references(json_decode($raw,true,64,JSON_THROW_ON_ERROR),$id)) return true;
        }
        return false;
    }
}
