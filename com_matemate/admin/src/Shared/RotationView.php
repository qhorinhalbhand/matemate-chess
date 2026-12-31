<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

final class RotationView
{
    private static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_ROTATION_'.strtoupper($key)));
    }

    public static function options(): string
    {
        $formats=S::formats();
        $formats['team_ko_random']=$formats['team_ko'];
        $html='';
        foreach (['byp'=>['swiss_fixed','rr_fixed','rr_fixed_double','team_ko'],'dyp'=>['swiss_random','rr_random','team_ko_random'],
                  'changing'=>array_keys(S::ROTATIONS)] as $group=>$keys) {
            $html.='<optgroup label="'.self::label($group).'">';
            foreach ($keys as $key) $html.='<option value="'.$key.'">'.S::h($formats[$key]).'</option>';
            $html.='</optgroup>';
        }
        $html.='</select>';
        foreach (S::ROTATIONS as $key=>$mode) {
            $html.='<p hidden data-rotation-hint="'.$key.'">'.self::label('hint_'.$mode).'</p>';
        }
        return $html.'</div><label class="d-block">'.self::label('bye')
            .'<select class="form-select" name="bye_points"><option>0</option><option>0.5</option><option selected>1</option></select></label>'
            .'<label hidden><input type="checkbox" name="whist_short" value="1"> '.self::label('short').'</label>'
            .'<label hidden><input type="checkbox" name="allow_repeats" value="1"> '.self::label('allow').'</label>';
    }

    public static function report(object $t,array $rounds): string
    {
        $tid=(int)$t->id;
        $whist=$t->format==='monster_whist';
        $n=count(S::activeParticipants($tid));
        $length=(int)$t->rounds;
        if (!$rounds && $whist && empty(S::rotationConfig($t)['shortened'])) $length=Rotation::whistRounds($n);
        if (!$rounds && $n>=4 && $length) {
            $total=$n%4*$length;
            return '<p class="alert alert-'.($total>$n?'warning':'info').'">'
                .self::label('plan').' · '.$length.' × '.($n%4).' = '.$total.' · '.self::label('range').' '
                .intdiv($total,$n).'–'.ceil($total/$n).' · '.self::label('bye').' '.S::byeValue($t).'</p>';
        }
        if (!$rounds) return '';
        $history=S::rotationHistory($tid,$rounds,true);
        $players=[];
        $rows=S::standings($tid);
        foreach ($rows as $row) $players[$row->player->player_id]=['rating'=>$row->rating];
        $q=Rotation::quality($players,$history);
        $html='<details class="mb-3"><summary>'.self::label('quality').'</summary><p>';
        foreach ($q['summary'] as $key=>$value) $html.=self::label($key).' '.($value===null?'–':round($value,2)).' · ';
        if ($whist) {
            $ids=array_keys($players);
            $html.=self::label('complete').' · '.self::label('schedule').' '.(Rotation::validateWhist($ids,S::rotationHistory($tid,$rounds))?'✓':'–')
                .' · '.self::label('played').' '.(Rotation::validateWhist($ids,$history)?'✓':'–');
        }
        $cols=['played','played_wins','win_rate','partners','opponents','partner_repeats','opponent_repeats',
            'byes','unplayed','partner_rating','opponent_rating','gap','expected','overperformance'];
        $html.='</p><div class="table-responsive"><table class="table"><thead><tr><th>'.Text::_('COM_MATEMATE_RANK_PLAYER').'</th>';
        foreach ($cols as $key) $html.='<th>'.self::label($key).'</th>';
        $html.='</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html.='<tr><td>'.S::h($row->name).'</td>';
            $values=$q['players'][$row->player->player_id]+(array)$row;
            foreach ($cols as $key) {
                $v=$values[$key];
                $html.='<td>'.($v===null?'–':($key==='win_rate'?round($v*100,2).'%':round($v,2))).'</td>';
            }
            $html.='</tr>';
        }
        $html.='</tbody></table></div>';
        foreach ($history as $i=>$round) {
            $log=$round['log'];
            $html.='<p>#'.($i+1).' · '.self::label('level_'.(int)($log['level']??1));
            if (!empty($log['repeats'])) $html.=' · '.self::label('partner_repeats');
            if (!empty($log['extra_byes'])) $html.=' · '.self::label('extra').' '.count($log['extra_byes']);
            $html.='</p>';
        }
        return $html.'</details>';
    }
}
