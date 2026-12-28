<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

require_once __DIR__.'/CalendarDates.php';

/** Club ordering only. A 1001 reserve belongs behind the first team, before team two. */
final class TeamOrder
{
    public const AGES=[8,10,12,14,16,18,20];

    public static function title(array $team,?array $fixture=null): string
    {
        $age=(int)($team['age']??0);
        $prefix=$age?'U'.$age.' ':'';
        $home=$age?preg_replace('/^U\s*'.$age.'\b\s*/iu','',$team['title']):$team['title'];
        if (!$fixture) return $prefix.$home;
        return $prefix.($fixture['away']?$fixture['title'].' – '.$home:$home.' – '.$fixture['title']);
    }

    private static function same(array $a,array $b): bool
    {
        return $a['season']===$b['season'] && ($a['rankGroup']??'')!=='' &&
            mb_strtolower($a['rankGroup'])===mb_strtolower($b['rankGroup']??'');
    }

    public static function group(array $all,array $team): array
    {
        $all[$team['id']??0]=$team;
        $group=array_filter($all,fn($x)=>self::same($team,$x));
        uasort($group,fn($a,$b)=>$a['rankIndex']<=>$b['rankIndex']);
        return $group;
    }

    public static function range(array $all,array $team): array
    {
        $group=self::group($all,$team);
        $start=1;
        $index=1;
        foreach ($group as $id=>$x) {
            if ($id===($team['id']??0)) break;
            $start+=$x['boards'];
            ++$index;
        }
        $end=$start+$team['boards']-1;
        $last=$index===count($group);
        $reserve=$last?$end+1:$index*1000+1;
        return compact('start','end','reserve','index','last');
    }

    /** Reject ambiguous blocks, including edits that invalidate other teams. */
    public static function valid(array $all,array $team): bool
    {
        $indices=$players=[];
        $start=1;
        $group=self::group($all,$team);
        foreach ($group as $x) {
            if (isset($indices[$x['rankIndex']])) return false;
            $indices[$x['rankIndex']]=true;
            $block=count($indices)*1000;
            $last=count($indices)===count($group);
            $end=$start+$x['boards']-1;
            if ($end>999 && count($group)>1) return false;
            $used=[];
            foreach ($x['roster']??[] as $id=>$p) {
                if (isset($players[$id])) return false;
                $players[$id]=true;
                $number=$p['order']??0;
                if (!$number) continue;
                if (isset($used[$number])) return false;
                $used[$number]=true;
                $regular=$number>=$start && $number<=($last?999:$end);
                $reserve=!$last && $number>$block && $number<$block+1000;
                if (!$regular && !$reserve) return false;
            }
            $start=$end+1;
        }
        return true;
    }

    /** Only pass teams authorised for the current operator. */
    public static function pool(array $allowed,array $team,bool $all=false): array
    {
        $result=[];
        $group=isset($team['rankGroup'])?self::group($allowed,$team):[$team['id']=>$team];
        foreach ($group as $id=>$x) {
            if (!$all && $id!==$team['id'] && ($x['rankIndex']<$team['rankIndex'] || !empty($x['archived']))) continue;
            $list=$x['roster'];
            uasort($list,fn($a,$b)=>(($a['order']??0)?:PHP_INT_MAX)<=>(($b['order']??0)?:PHP_INT_MAX));
            foreach ($list as $pid=>$player) $result[$pid]??=['entry'=>$id]+$player;
        }
        return $result;
    }

    /** Time intervals are half-open. Do not invent a finish if the clock is unknown. */
    public static function overlaps(array $a,array $b):bool
    {
        foreach ([$a,$b] as $match) {
            if ($match['state']==='cancelled' || empty($match['time']) || empty($match['duration'])) return false;
        }
        $first=CalendarDates::local($a['date'],$a['time'])->getTimestamp();
        $second=CalendarDates::local($b['date'],$b['time'])->getTimestamp();
        return $first<$second+60*$b['duration'] && $second<$first+60*$a['duration'];
    }

    /** Posted checkboxes form a dense list. Unranked players keep manual order. */
    public static function lineup(array $pool,array $ids,int $limit): ?array
    {
        if (!array_is_list($ids) || count($ids)>$limit) return null;
        $index=array_flip(array_keys($pool));
        $last=-1;
        $out=[];
        foreach ($ids as $raw) {
            if ((!is_string($raw) && !is_int($raw)) || !ctype_digit((string)$raw)) return null;
            $id=(int)$raw;
            if (!$id || !isset($pool[$id]) || isset($out[$id])) return null;
            if (!empty($pool[$id]['order'])) {
                if ($index[$id]<=$last) return null;
                $last=$index[$id];
            }
            $out[$id]=$id;
        }
        return array_values($out);
    }
}
