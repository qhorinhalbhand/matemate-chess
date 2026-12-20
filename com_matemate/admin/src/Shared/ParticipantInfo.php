<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Display-only counts. Never feed these numbers into the pairing engines. */
final class ParticipantInfo
{
    public static function released(object $round): bool
    {
        return in_array($round->phase??'published',['published','running','ended','confirmed'],true);
    }

    public static function selectRound(object $t,array $rounds,int $number): ?object
    {
        $selected=$firstOpen=null;
        foreach ($rounds as $round) {
            if (!self::released($round)) continue;
            if ($number!==0) {
                if ((int)$round->round_no===$number) return $round;
                continue;
            }
            if (($round->phase??'')==='running') return $round;
            if (BergerSchedule::fixed($t) && self::automatic($t,$round)==='pairs') $firstOpen??=$round;
            $selected=$round;
        }
        return $firstOpen??$selected;
    }

    public static function automatic(object $t,?object $round): string
    {
        if ($t->status==='completed') return 'final';
        return !$round || $round->status==='completed' || in_array($round->phase??'',['ended','confirmed'],true)
            ?'standings':'pairs';
    }

    public static function counts(object $t,array $players,?object $round): array
    {
        $total=count($players);
        $active=count(array_filter($players,static fn($p)=>(int)($p->tournament_active??1)===1));
        $inactive=$total-$active;
        $single=S::isSingle($t);
        $teams=null;
        if (!$single && !S::isDyp($t)) {
            $teams=count(S::activeTeams((int)$t->id));
            if (!$teams && S::isRandom($t) && !$round) $teams=intdiv($active,2);
        }
        if (!$round) {
            $units=$teams??$active;
            $size=(!$single && $teams===null)?4:2;
            $boards=intdiv($units,$size)*($single?1:2);
            $byes=$units%$size;
            if (str_contains($t->format??'','ko') || str_contains($t->format??'','rr')) $byes=null;
        } else {
            $rid=(int)$round->id;
            $byes=count(S::individualByes($rid));
            if ($single) {
                // Return legs and playoff games reuse the same physical board.
                $pairs=[];
                foreach (S::singleGames((int)$t->id) as $game) {
                    if ((int)$game->round_id!==$rid || str_ends_with((string)$game->result,'_forfeit')) continue;
                    $a=(int)$game->white_id;
                    $b=(int)$game->black_id;
                    if ($a && $b) $pairs[min($a,$b).':'.max($a,$b)]=true;
                }
                $boards=count($pairs);
            } else {
                $byes+=count(S::byes($rid));
                $pairs=[];
                foreach (S::matches((int)$t->id,$rid) as $match) {
                    $a=(int)$match->team1_id;
                    $b=(int)$match->team2_id;
                    if ($a && $b && !$match->forfeit) $pairs[min($a,$b).':'.max($a,$b)]=true;
                }
                $boards=2*count($pairs);
            }
        }
        return compact('total','active','inactive','teams','boards','byes');
    }

    public static function summary(object $t,array $players,?object $round): string
    {
        $parts=[];
        foreach (self::counts($t,$players,$round) as $key=>$value) {
            if ($value===null || (!$value && in_array($key,['inactive','byes'],true))) continue;
            if ($key==='boards') {
                $parts[]=$round?Text::_('COM_MATEMATE_SCREEN_ROUND').' '.(int)$round->round_no:Text::_('COM_MATEMATE_SCREEN_ESTIMATE');
            }
            $parts[]=Text::_('COM_MATEMATE_SCREEN_'.strtoupper($key)).' '.$value;
        }
        return implode(' · ',$parts);
    }
}
