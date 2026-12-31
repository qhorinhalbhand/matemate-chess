<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

final class CompactBracket
{
    /** Published fixed brackets only. Never infer a reseeded or manually allocated branch. */
    public static function rows(array $plan,array $games,int $round,int $legs,bool $finished,callable $name,string $winner,string $bye): array
    {
        if (!$games || $round<1 || !empty($plan['double']) || !empty($plan['reseed']) || count($plan['seeds']??[])<2) return [];
        $frames=Knockout::frames($plan+['reseed'=>false],$games,$legs);
        $last=count($frames)-1;
        $index=$finished?$last:min($round-1,max(0,$last-1));
        $frame=$frames[$index];
        $rows=$cards=$qualified=[];
        $played=0;
        $card=static function(array $group) use ($name): array {
            $s=KnockoutDuel::summary($group);
            $result=[];
            foreach ($s['stages'] as $i=>$part) {
                $prefix=($part['meta']['mode']??'')==='armageddon'?'Armageddon ':($i?'TB '.$i.' ':'');
                $result[]=$prefix.$part['total'];
            }
            $player=static fn($pid)=>($s['winner']===$pid?'✓ ':'').$name($pid);
            return [$player($s['a']),$player($s['b']),implode(' · ',$result)];
        };
        foreach (array_chunk($frame['slots'],2) as [$a,$b]) {
            if (!$a || !$b) {
                if ($index>0) return [];
                $qualified[]=$name($a?:$b);
                $cards[]=[$name($a?:$b),$bye,''];
                continue;
            }
            $group=$frame['groups'][$played]??null;
            if (!$group || empty($group[0]->ko_meta)) return [];
            $cards[]=$card($group);
            $pid=$frame['winners'][$played]??0;
            $qualified[]=$pid?$name($pid):$winner.' '.($played+1);
            ++$played;
        }
        foreach (array_chunk($cards,2) as $i=>$current) {
            $future=$frames[$index+1]['groups'][$i]??null;
            $next=$future?$card($future):[$qualified[2*$i],$qualified[2*$i+1]??'',''];
            $rows[]=compact('current','next');
        }
        return $rows;
    }
}
