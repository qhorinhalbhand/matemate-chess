<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Qualification
{
    public static function config(array $input): array
    {
        $mode=$input['qualification']??'';
        if (!$mode) return [];
        $count=(int)($input['cut']??8);
        $rounds=(int)($input['qual_rounds']??5);
        $tie=$input['tie']??'lot';
        $seed=$input['qual_seed']??'rank';
        $time=trim((string)($input['qual_time']??''));
        if (!in_array($mode,['swiss','rr'],true) || $count<2 || $count>65535 || $rounds<1 || $rounds>30
            || !in_array($tie,['lot','manual','play_ko','play_rr'],true) || !in_array($seed,['rank','random'],true)
            || strlen($time)>160 || preg_match('/[\x00-\x1f<>]/',$time)) {
            throw new \InvalidArgumentException('Qualifikation und K.-o.-Einstellungen prüfen.');
        }
        $criteria=array_map('trim',explode(',',(string)($input['criteria']??'points,buchholz,sb')));
        Ranking::validate((object)['format'=>'single_swiss'],$criteria,[]);
        $settings=[];
        if (str_starts_with($tie,'play_')) {
            $play_games=filter_var($input['play_games']??1,FILTER_VALIDATE_INT);
            $extra=filter_var($input['extra']??1,FILTER_VALIDATE_INT);
            $finish=$input['finish']??'sudden';
            $play_time=trim((string)($input['play_time']??''));
            if ($play_games<1 || $play_games>99 || $extra===false || $extra<0 || $extra>99
                || !in_array($finish,['sudden','lot'],true) || strlen($play_time)>160 || preg_match('/[\x00-\x1f<>]/',$play_time)) {
                throw new \InvalidArgumentException('Stichkampfregeln prüfen.');
            }
            $settings=compact('play_games','extra','finish','play_time');
        }
        return $settings+compact('mode','count','rounds','tie','seed','time','criteria');
    }

    public static function depth(int $entries,array $rules): int
    {
        return empty($rules['double'])?(int)ceil(log($entries,2)):DoubleElimination::length($entries,$rules['double']);
    }

    public static function rounds(array $q,int $entries): int
    {
        if (!$q) return 0;
        return $q['mode']==='rr' ? $entries-1+$entries%2 : $q['rounds'];
    }

    /** Replay a separate log. Only the next board can accept a new result. */
    public static function playoff(array $rows,array $q): array
    {
        $groups=[];
        foreach ($rows as $row) $groups[(int)$row->rank][]=(int)($row->team_id??$row->player->player_id);
        $cursor=0;
        $pending=[];
        $duel=static function(int $a,int $b) use(&$cursor,&$pending,$q): int {
            $margin=0;
            for ($n=1;;$n++) {
                [$left,$right]=$n%2?[$a,$b]:[$b,$a];
                $lot=$n>$q['play_games']+$q['extra'] && $q['finish']==='lot';
                if (!isset($q['results'][$cursor])) {
                    $pending=['pair'=>[$left,$right],'game'=>$n,'lot'=>$lot];
                    return 0;
                }
                [$x,$y,$result]=$q['results'][$cursor++];
                if ($x!==$left || $y!==$right) throw new \RuntimeException('Qualifikation geändert.');
                $margin+=($result==='draw'?0:($result==='a'?1:-1))*($left===$a?1:-1);
                if ($n>=$q['play_games'] && $margin!==0) return $margin>0?$a:$b;
            }
        };
        // Classify both branches recursively, including groups straddling several slots.
        $knockout=static function(array $ids,int $needed) use(&$knockout,$duel): array {
            if (count($ids)<2 || $needed<=0) return $ids;
            $draw=Knockout::draw(Knockout::slots($ids));
            $win=$draw['byes'];
            $loss=[];
            foreach ($draw['pairs'] as [$a,$b]) {
                $winner=$duel($a,$b);
                if (!$winner) return [];
                $win[]=$winner;
                $loss[]=$winner===$a?$b:$a;
            }
            $top=$knockout($win,$needed);
            if (!$top) return [];
            $bottom=$knockout($loss,$needed-count($win));
            return $bottom?array_merge($top,$bottom):[];
        };
        $ids=[];
        foreach ($groups as $rank=>$pool) {
            $need=$q['count']-count($ids);
            if ($need<=0 || count($pool)<2 || ($q['seed']==='random' && count($pool)<=$need)) {
                array_push($ids,...$pool);
                continue;
            }
            sort($pool,SORT_NUMERIC);
            $buckets=[$pool];
            if ($q['tie']==='play_rr') {
                $wins=array_fill_keys($pool,0);
                if (count($pool)%2) $pool[]=0;
                foreach (PairingEngine::roundRobin($pool) as $round) foreach ($round as [$a,$b]) {
                    if (!$a || !$b) continue;
                    $winner=$duel($a,$b);
                    if (!$winner) return $pending;
                    $wins[$winner]++;
                }
                $buckets=[];
                foreach ($wins as $id=>$score) $buckets[$score][]=$id;
                krsort($buckets);
            }
            foreach ($buckets as $bucket) {
                $order=$knockout($bucket,$q['count']-count($ids));
                if (!$order) return $pending;
                array_push($ids,...$order);
            }
        }
        if ($cursor!==count($q['results']??[])) throw new \RuntimeException('Qualifikation geändert.');
        return compact('ids');
    }

    public static function controls(object $t,array $rounds,callable $name,string $action): string
    {
        $q=json_decode($t->ko_rules??'{}',true)['qual']??[];
        if (!str_starts_with($q['tie']??'','play_') || !$rounds || end($rounds)->status!=='completed'
            || $t->archived || $t->status==='completed' || !empty($t->ko_plan)) return '';
        $rows=MateMateService::standings((int)$t->id);
        if (count($rounds)!==self::rounds($q,count($rows))) return '';
        $state=self::playoff($rows,$q);
        $html='<h4>'.Text::_('COM_MATEMATE_KO_'.strtoupper($q['tie'])).' · '.MateMateService::h($q['play_time']).'</h4>';
        foreach ($q['results']??[] as [$a,$b,$result]) {
            $html.='<p>'.$name($a).' '.['a'=>'1–0','b'=>'0–1','draw'=>'½–½'][$result].' '.$name($b).'</p>';
        }
        if (!isset($state['pair'])) return $html;
        [$a,$b]=$state['pair'];
        $html.=SingleRenderer::form('playoff_result',(int)$t->id,$action,true)
            .'<input type="hidden" name="revision" value="'.hash('sha256',json_encode([$q,$state])).'">'
            .'<p>#'.$state['game'].' '.$name($a).' – '.$name($b).'</p>';
        $options=$state['lot']?['lot'=>Text::_('COM_MATEMATE_KO_LOT')]:['a'=>'1–0','b'=>'0–1'];
        if (!$state['lot'] && $t->format!=='team_ko') $options['draw']='½–½';
        foreach ($options as $key=>$label) $html.='<button class="btn btn-primary" name="result" value="'.$key.'">'.$label.'</button>';
        return $html.'</form>';
    }

    public static function qualify(array $rows,array $q,array $manual): array
    {
        $order=$manual['order']??[];
        if (str_starts_with($q['tie'],'play_')) {
            $state=self::playoff($rows,$q);
            if (isset($state['pair'])) throw new \RuntimeException(Text::_('COM_MATEMATE_KO_PENDING_PLAY'));
            $priority=array_flip($state['ids']);
            usort($rows,static fn($a,$b)=>$priority[$a->player->player_id]<=>$priority[$b->player->player_id]);
        } elseif ($q['tie']==='manual') {
            if (empty($manual['confirm']) || !is_array($order) || count($order)!==count($rows)) throw new \InvalidArgumentException('Reihenfolge bestätigen.');
            $sorted=[];
            foreach ($rows as $row) {
                $n=$order[$row->player->player_id]??'';
                if (!ctype_digit((string)$n) || $n<1 || $n>count($rows) || isset($sorted[(int)$n])
                    || $rows[$n-1]->rank!==$row->rank) throw new \InvalidArgumentException('Nur innerhalb geteilter Plätze sortieren.');
                $sorted[(int)$n]=$row;
            }
            ksort($sorted);
            $rows=array_values($sorted);
        } else {
            shuffle($rows);
            usort($rows,static fn($a,$b)=>$a->rank<=>$b->rank);
        }
        $seeds=$tail=$ranks=[];
        foreach ($rows as $row) {
            $pid=(int)$row->player->player_id;
            $ranks[$pid]=$row->rank;
            if (count($seeds)<$q['count']) $seeds[]=$pid;
            else $tail[$pid]=max($q['count']+1,$row->rank);
        }
        if ($q['seed']==='random') shuffle($seeds);
        return compact('seeds','tail','ranks')+['method'=>$q['seed'],'reseed'=>!empty($manual['reseed'])];
    }

    /** Project tournament round numbers onto local bracket round numbers. */
    public static function bracket(array $games,int $offset): array
    {
        if (!$offset) return $games;
        $out=[];
        foreach ($games as $g) if ((int)$g->round_no>$offset) {
            $copy=clone $g;
            $copy->round_no-=$offset;
            $out[]=$copy;
        }
        return $out;
    }

    public static function fields(): string
    {
        $t=static fn($k)=>Text::_('COM_MATEMATE_KO_'.$k);
        $select=static function($key,$keys) use($t) {
            $html='<label class="d-block">'.$t(strtoupper($key)).'<select class="form-select" name="ko_rules['.$key.']">';
            foreach ($keys as $v) $html.='<option value="'.$v.'">'.$t(strtoupper($v?:'off')).'</option>';
            return $html.'</select></label>';
        };
        $html='<details><summary>'.$t('QUALIFICATION').'</summary>'.$select('qualification',['','swiss','rr']);
        foreach (['cut'=>8,'qual_rounds'=>5,'qual_time'=>'','criteria'=>'points,buchholz,sb','play_games'=>1,'play_time'=>'','extra'=>1] as $key=>$v) {
            $html.='<label class="d-block">'.$t(strtoupper($key)).'<input class="form-control" name="ko_rules['.$key.']" value="'.$v.'"></label>';
        }
        return $html.$select('tie',['lot','manual','play_ko','play_rr']).$select('finish',['sudden','lot']).$select('qual_seed',['rank','random']).'</details>';
    }
}
