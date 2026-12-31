<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

require_once __DIR__.'/TeamBoards.php';
require_once __DIR__.'/PairingEngine.php';

final class TeamRounds
{
    public static function bye(float $mp,float $bp): array
    {
        if ($mp<0 || $bp<0) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        return ['mp'=>[$mp,0],'bp'=>[$bp,0],'berlin'=>[0,0],'wins'=>[0,0],'open'=>0];
    }

    /** Phase-local history contains [first, second or zero, score, round]. */
    public static function pair(array $ids,string $system,array $history,array $order=['mp','bp','bh_mp','sb_mp']): array
    {
        $n=count($ids);
        $invalid='COM_MATEMATE_RANK_INVALID';
        if ($n<2 || !array_is_list($ids) || count(array_unique($ids))!==$n || min($ids)<1)
            throw new \InvalidArgumentException($invalid);
        $round=0;
        $met=[];
        foreach ($history as [$a,$b,$score,$number]) {
            if ($score['mp']===null) throw new \LogicException($invalid);
            $round=max($round,$number);
            if ($b) $met[]=PairingEngine::pairKey($a,$b);
        }
        if ($system==='ko') {
            $size=2;
            while ($size<$n) $size*=2;
            $pairs=[];
            for ($i=0;$i<$size/2;$i++) $pairs[]=[$ids[$i],$ids[$size-1-$i]??0];
            return $pairs;
        }
        if ($system==='swiss') {
            $rows=TeamBoards::table($ids,$history,$order);
            $items=[];
            foreach ($rows as $i=>$row) {
                $items[]=['id'=>$row->team_id,'points'=>$row->{$order[0]},'rating'=>$n-$i,'byes'=>$row->byes];
            }
            $draw=PairingEngine::swiss($items,$met);
            $pairs=[];
            foreach ($draw['pairs'] as [$a,$b]) $pairs[]=[$a['id'],$b['id']];
            if ($draw['bye']) $pairs[]=[$draw['bye']['id'],0];
            return $pairs;
        }
        if (!in_array($system,['rr','double'],true)) throw new \InvalidArgumentException($invalid);
        if ($n%2) $ids[]=0;
        $schedule=PairingEngine::roundRobin($ids);
        $length=count($schedule);
        if ($round>=$length*($system==='double'?2:1)) throw new \LogicException($invalid);
        $pairs=[];
        foreach ($schedule[$round%$length] as $i=>[$a,$b]) {
            if (!$a || !$b) $pairs[]=[max($a,$b),0];
            else {
                $swap=$i===0?($round%$length)%2===1:$i%2===1;
                $pairs[]=$swap!==($round>=$length)?[$b,$a]:[$a,$b];
            }
        }
        return $pairs;
    }
}
