<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

final class Withdrawal
{
    public static function state(object $t,int $pid): ?array
    {
        foreach(array_reverse(json_decode($t->decisions_json??'[]',true,32,JSON_THROW_ON_ERROR)) as $row){
            if(in_array($pid,$row['out']??[],true)) return empty($row['undo'])?$row:null;
        }
        return null;
    }

    public static function revision(object $t): string
    {
        return hash('sha256',$t->decisions_json??'[]');
    }

    public static function supported(object $t,array $rounds): bool
    {
        return $t->status==='active' && $rounds && count($rounds)<(int)$t->rounds
            && empty($t->phase_plan) && empty($t->rule_profile) && empty($t->ko_plan) && !$t->archived
            && !BergerSchedule::fixed($t) && !MateMateService::isSingleKnockout($t)
            && !MateMateService::isRoundRobin($t) && !MateMateService::isSingleRoundRobin($t)
            && !in_array($t->format,['team_ko','monster_whist'],true);
    }
}
