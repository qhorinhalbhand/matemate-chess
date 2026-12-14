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
            || !in_array($tie,['lot','manual'],true) || !in_array($seed,['rank','random'],true)
            || strlen($time)>160 || preg_match('/[\x00-\x1f<>]/',$time) || !empty($input['double'])) {
            throw new \InvalidArgumentException('Qualifikation und K.-o.-Einstellungen prüfen.');
        }
        $criteria=array_map('trim',explode(',',(string)($input['criteria']??'points,buchholz,sb')));
        Ranking::validate((object)['format'=>'single_swiss'],$criteria,[]);
        return compact('mode','count','rounds','tie','seed','time','criteria');
    }

    public static function rounds(array $q,int $entries): int
    {
        if (!$q) return 0;
        return $q['mode']==='rr' ? $entries-1+$entries%2 : $q['rounds'];
    }

    public static function qualify(array $rows,array $q,array $manual): array
    {
        $order=$manual['order']??[];
        if ($q['tie']==='manual') {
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
        foreach (['cut'=>8,'qual_rounds'=>5,'qual_time'=>'','criteria'=>'points,buchholz,sb'] as $key=>$v) {
            $html.='<label class="d-block">'.$t(strtoupper($key)).'<input class="form-control" name="ko_rules['.$key.']" value="'.$v.'"></label>';
        }
        return $html.$select('tie',['lot','manual']).$select('qual_seed',['rank','random']).'</details>';
    }
}
