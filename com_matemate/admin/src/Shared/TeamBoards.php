<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

require_once __DIR__.'/SingleEngine.php';

/** Scores always use team order, even when the second team plays White. */
final class TeamBoards
{
    private static function check(bool $valid): void
    {
        if (!$valid) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
    }

    public static function layout(int $n,string $pattern,string $seats,bool $reverse=false,string $custom=''): array
    {
        self::check($n>0 && $n<=1000);
        if ($pattern==='custom') self::check(strlen($custom)===$n && preg_match('/^[WB]+$/D',$custom)===1);
        $out=[];
        for ($i=0;$i<$n;$i++) {
            $firstWhite=$reverse!==match($pattern) {
                'alternating'=>$i%2===0,'reverse'=>$i%2===1,'blocks'=>$i%4<2,
                'half'=>$i<intdiv($n+1,2),'same'=>true,'custom'=>$custom[$i]==='W',
                default=>throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID'),
            };
            $firstNear=match($seats) {
                'team','fixed','mirror'=>true,'white'=>$firstWhite,'alternating'=>$i%2===0,
                default=>throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID'),
            };
            $out[]=['board'=>$i+1,'seat'=>$seats==='mirror'?$n-$i:$i+1]+compact('firstWhite','firstNear');
        }
        return $out;
    }

    public static function lineup(array $roster,int $n,string $mode,array $picks): array
    {
        self::check($n>0 && $n<=1000 && count($picks)<=$n && array_is_list($picks)
            && in_array($mode,['fixed','relative','free','random'],true));
        $rank=array_flip(array_values($roster));
        self::check(count($rank)===count($roster));
        $seen=[];
        $last=-1;
        foreach ($picks as $i=>$pid) {
            if ($pid===0) continue;
            self::check(is_int($pid) && $pid>0 && isset($rank[$pid]) && !isset($seen[$pid]));
            self::check($mode!=='fixed' || $rank[$pid]===$i);
            self::check($mode!=='relative' || $rank[$pid]>$last);
            $last=$rank[$pid];
            $seen[$pid]=true;
        }
        if ($mode==='random') shuffle($picks);
        return array_pad($picks,$n,0);
    }

    public static function score(array $layout,array $results,array $points=[2,1,0]): array
    {
        $n=count($layout);
        self::check($n>0 && count($results)===$n && array_is_list($results) && count($points)===3
            && $points[0]>$points[1] && $points[1]>=$points[2] && $points[2]>=0);
        $bp=$berlin=$wins=[0,0];
        $open=0;
        foreach ($layout as $i=>$board) {
            self::check($board['board']===$i+1 && is_bool($board['firstWhite']));
            if ($results[$i]===null) {++$open;continue;}
            $pair=SingleEngine::scores($results[$i]);
            if (!$board['firstWhite']) $pair=array_reverse($pair);
            foreach ($pair as $side=>$value) {
                $bp[$side]+=$value;
                $berlin[$side]+=($n-$i)*$value;
                $wins[$side]+=(int)($value===1.0);
            }
        }
        $delta=$bp[0]<=>$bp[1];
        $mp=$open?null:[$points[1-$delta],$points[1+$delta]];
        return compact('bp','berlin','wins','mp','open');
    }

    public static function decision(array $score,array $chain): int|string|null
    {
        if ($score['open']) return null;
        foreach (['bp',...$chain] as $step) {
            if (in_array($step,['replay','armageddon','manual'],true)) return $step;
            self::check(in_array($step,['bp','berlin'],true));
            [$a,$b]=$score[$step];
            if ($a!=$b) return $a>$b?0:1;
        }
        return null;
    }

    public static function table(array $ids,array $matches,array $order=['mp','bp','bh_mp','sb_mp'],int $legs=1): array
    {
        Ranking::validate((object)['format'=>'team_boards'],$order,[]);
        $rows=$encounters=[];
        sort($ids);
        foreach ($ids as $id) {
            self::check($id>0 && !isset($rows[$id]));
            $rows[$id]=(object)(['team_id'=>$id,'byes'=>0]+array_fill_keys(Ranking::TEAM,0));
            $rows[$id]->direct=null;
        }
        foreach ($matches as [$a,$b,$score]) {
            self::check(isset($rows[$a]) && (!$b || isset($rows[$b])) && $a!==$b);
            if ($score['mp']===null) continue;
            foreach ([$a,$b] as $side=>$id) {
                if (!$id) continue;
                $other=$side?$a:$b;
                $row=$rows[$id];
                foreach (['mp','bp','berlin'] as $key) $row->$key+=$score[$key][$side];
                if (!$other) {++$row->byes;continue;}
                $row->board_wins+=$score['wins'][$side];
                $row->match_wins+=(int)($score['bp'][$side]>$score['bp'][1-$side]);
                $encounters[$id][$other][]=$score[$order[0]][$side];
            }
        }
        foreach ($matches as [$a,$b,$score]) {
            if (!$b || $score['mp']===null) continue;
            foreach ([$a,$b] as $side=>$id) {
                $opponent=$rows[$side?$a:$b];
                foreach (['mp','bp'] as $key) {
                    $rows[$id]->{'bh_'.$key}+=$opponent->$key;
                    $rows[$id]->{'sb_'.$key}+=$opponent->$key*$score[$key][$side];
                }
            }
        }
        return Ranking::sortGroups([array_values($rows)],$order,$encounters,$legs);
    }
}
