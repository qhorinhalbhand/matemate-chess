<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Replay only completed duels. Losers enter the lower bracket once and
 * the lower bracket contracts before the next upper round. */
final class DoubleElimination
{
    public static function length(int $entries,string $policy): int
    {
        $upper=2**(int)floor(log($entries-1,2));
        $lower=$entries-$upper;
        $rounds=1;
        while ($upper>1 || $lower>1) {
            if ($lower>$upper) $lower=intdiv($lower+1,2);
            else {
                $upper=intdiv($upper,2);
                $lower+=$upper;
            }
            $rounds++;
        }
        return $rounds+1+(int)($policy==='reset');
    }

    /** Winner lists in original board order. Incomplete rounds never propagate. */
    public static function history(array $games): array
    {
        $rounds=$history=[];
        foreach ($games as $g) $rounds[(int)$g->round_no][]=$g;
        ksort($rounds);
        foreach ($rounds as $boards) {
            $winners=[];
            foreach (SingleEngine::knockoutGroups($boards) as $group) {
                $winner=KnockoutDuel::state($group)['winner'];
                if (!$winner) break 2;
                $winners[]=$winner;
            }
            $history[]=$winners;
        }
        return $history;
    }

    public static function state(array $plan,array $games): array
    {
        return self::next($plan,self::history($games));
    }

    public static function next(array $plan,array $history): array
    {
        $seeds=$plan['seeds'];
        $upper=Knockout::slots($seeds);
        $lower=$out=$frames=[];
        $reset=false;
        for ($i=0;;$i++) {
            if (count($lower)>count($upper)) {
                $kind='LOWER';
                $slots=$lower;
                if (count($slots)%2) array_unshift($slots,0);
            } elseif (count($upper)>1) {
                $kind='UPPER';
                $slots=$upper;
            } elseif ($lower) {
                $kind=$reset?'RESET':'GRAND';
                $slots=[$upper[0],$lower[0]];
            } else {
                return ['pairs'=>[],'out'=>$out,'frames'=>$frames,'winner'=>$upper[0]];
            }
            $draw=Knockout::draw($slots);
            $pairs=$draw['pairs'];
            $frame=['kind'=>$kind]+$draw;
            if (!isset($history[$i])) return $frame+compact('out','frames');
            $winners=$history[$i];
            if (count($pairs)!==count($winners)) throw new \LogicException('Invalid bracket size');
            $losers=[];
            foreach ($pairs as $j=>[$a,$b]) {
                if (!in_array($winners[$j],[$a,$b],true)) throw new \LogicException('Invalid bracket winner');
                $losers[]=$winners[$j]===$a?$b:$a;
            }
            $frames[]=$frame+compact('winners');
            if ($kind==='UPPER') {
                $upper=Knockout::advance($slots,$winners,$seeds,$plan['reseed']);
                // Cross newly dropped opponents with survivors from opposite lanes.
                $merged=[];
                foreach (array_reverse($losers) as $j=>$id) {
                    if (isset($lower[$j])) $merged[]=$lower[$j];
                    $merged[]=$id;
                }
                $lower=array_merge($merged,array_slice($lower,count($losers)));
            } elseif ($kind==='LOWER') {
                foreach ($losers as $pid) $out[$pid]=$i+1;
                $lower=Knockout::advance($slots,$winners,$seeds,false);
                if ($plan['reseed']) {
                    $priority=array_flip($seeds);
                    usort($lower,static fn($a,$b)=>$priority[$a]<=>$priority[$b]);
                }
            } elseif (!$reset && $plan['double']==='reset' && $winners[0]===$lower[0]) {
                $reset=true;
            } else {
                $out[$losers[0]]=$i+1;
                $upper=$winners;
                $lower=[];
            }
        }
    }
}
