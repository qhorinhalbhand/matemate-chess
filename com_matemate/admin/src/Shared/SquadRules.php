<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

/** Pure checks. Level 1 denotes the highest division, independent of team numbers. */
final class SquadRules
{
    public static function rank(array $e,int $pos): array
    {
        $reserve=$pos>$e['boards'];
        $number=$reserve && !$e['lowest'] ? $e['number']*1000+$pos-$e['boards'] : $e['first']+$pos-1;
        return ['rank'=>$number,'order'=>$e['number']*1000+$pos,'reserve'=>$reserve];
    }

    public static function line(array $e,array $line,array $pool): string
    {
        if (count($line)!==$e['boards']) return 'boards';
        $seen=[];$gap=false;$prev=0;
        foreach ($line as $id) {
            if (!$id) {$gap=true;continue;}
            if (!isset($pool[$id]) || isset($seen[$id])) return 'duplicate';
            if ($e['system']!=='free' && ($gap || $pool[$id]['order']<=$prev)) return 'order';
            $seen[$id]=1;
            $prev=$pool[$id]['order'];
        }
        return !$seen || ($gap && !$e['lowest'] && $e['system']!=='free')?'boards':'';
    }

    public static function check(array $p,array $from,array $to,string $date,array $history,bool $playoff): array
    {
        $block=$review=$warning=[];
        $used=0;$higher=[];$dates=[];$first=null;
        $limit=$playoff?2:match($to['profile']){
            'regional','district'=>3,'custom'=>$to['quota'],default=>2
        };
        $up=$to['level']<$from['level'];
        $free=$to['system']==='free';
        if (!$free) {
            if (in_array($p['permitState']??'', ['paused','ended','pending','none'],true)) $block[]='licence';
            if ($to['level']>$from['level'] || $to['number']>$from['number']) $block[]='down';
            if ($to['system']==='squad' && $to['team']!==$from['team']) $block[]='squad';
            if (empty($p['joined']) || empty($p['permit']) || empty($p['member']) || empty($p['active'])) $review[]='unknown';
            if (($p['permit']??'')>$date || ($p['joined']??'')>$date) $block[]='early';
            $jan=($to['second']??2027).'-01-01';
            if (!$to['lowest'] && ($p['joined']??'')>$jan) $block[]='joining';
            if (!$to['lowest'] && $to['profile']==='district' && !empty($p['late']) && ($p['permit']??'')>=$jan) $block[]='permit';
        }
        foreach ($history as $past) {
            if ($past['system']==='free' || $past['date']>$date) continue;
            $replacement=$past['team']!==$from['team'];
            if ($replacement && $past['class']===$to['class'] && $past['level']===$to['level']) $first??=$past['team'];
            if ($past['level']>=$from['level']) continue;
            $dates[]=$past['date'];
            if ($past['system']==='squad') $higher[$past['dayKey']??$past['date']]=true;
            if ((!empty($past['playoff']))===$playoff) $used++;
        }
        if (!$free) {
            if ($first!==null && $first!==$to['team']) $block[]='bound';
            if (count($higher)>3 && !$up) $block[]='lost';
            if ($to['system']==='list' && $up) {
                if ($used>=$limit) $block[]='quota';
                elseif ($used+1===$limit) $warning[]='last';
            }
            if ($to['profile']==='review') $review[]='special';
        }
        return compact('block','review','warning','used','limit','dates');
    }

    public static function preserves(array $roster,array $ids):bool
    {
        $i=0;
        foreach($roster as $id=>$row){
            if(!empty($row['protected']) && (int)($ids[$i]??0)!==(int)$id) return false;
            $i++;
        }
        return true;
    }

    public static function internal(array $p): bool
    {
        return $p['active'] && $p['member'];
    }

    public static function overlap(array $a,array $b): bool
    {
        if (($a['group']??null)===($b['group']??null) && !empty($a['roundKey']) && $a['roundKey']===($b['roundKey']??'')) return true;
        $start=static fn($x)=>strtotime($x['date'].' '.$x['time'].' UTC');
        return $start($a)<$start($b)+60*($b['duration']??360) && $start($b)<$start($a)+60*($a['duration']??360);
    }
}
