<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class KnockoutRenderer
{
    public static function stage(array $frame,int $number): string
    {
        return self::label($frame['kind']).' · '.self::label('ROUND').' '.$number;
    }

    private static function label(string $key): string
    {
        return MateMateService::h(Text::_('COM_MATEMATE_KO_'.$key));
    }

    /** Draw controls are only offered by the existing pairing-authorised form. */
    public static function controls(object $t,int $latest,string $action,bool $admin,string $hidden,array $players,callable $name): array
    {
        $form=SingleRenderer::form('generate_round',(int)$t->id,$action,$admin).$hidden;
        if ($latest) return [$form.'<button class="btn btn-primary">'.self::label('NEXT').'</button></form>',''];

        $form.='<input type="hidden" name="pairing_mode" value="manual">';
        $options='<label><input type="checkbox" name="manual_pairs[reseed]" value="1"> '.self::label('RESEED').'</label>';
        $submit='<button type="submit" class="btn btn-primary">'.self::label('DRAW').'</button></form>';
        $auto=$form.'<label>'.self::label('SEED').' <select name="manual_pairs[seeding]" class="form-select">'
            .'<option value="rating">'.MateMateService::h(RatingRenderer::seedLabel($t)).'</option>'
            .'<option value="random">'.self::label('RANDOM').'</option></select></label>'.$options.$submit;
        $manual='<details class="mb-3"><summary>'.self::label('MANUAL').'</summary>'.$form
            .'<input type="hidden" name="manual_pairs[seeding]" value="manual"><div class="matemate-ko-seeds">';
        $ids=Knockout::manualDefaults($players,RatingRenderer::seedField($t));
        foreach ($ids as $i=>$pid) {
            $label=MateMateService::h(html_entity_decode(strip_tags($name($pid)),ENT_QUOTES|ENT_HTML5,'UTF-8'));
            $manual.='<label>'.$label.' <input class="form-control" type="number" required min="1" max="'.count($ids)
                .'" name="manual_pairs[seeds]['.$pid.']" value="'.($i+1).'"></label>';
        }
        return [$auto,'<p>'.self::label('LOCK').'</p>'.$manual.'</div>'.$options.$submit.'</details>'];
    }

    /** Reuse the caller's privacy-aware HTML label; never load player profiles here. */
    public static function tree(object $t,array $rounds,array $games,callable $name): string
    {
        if (empty($t->ko_plan)) return '';
        $plan=json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR);
        if (!empty($plan['double'])) {
            $de=DoubleElimination::state($plan,Qualification::bracket($games,$plan['offset']??0));
            $frames=$de['frames'];
            if (count($rounds)>count($frames)) $frames[]=$de;
            $html='<section class="matemate-section"><h3>'.self::label('DE').'</h3>';
            foreach ([['UPPER'],['LOWER'],['GRAND','RESET']] as $lane) {
                $html.='<div class="matemate-bracket">';
                foreach ($frames as $i=>$frame) {
                    if (!in_array($frame['kind'],$lane,true)) continue;
                    $html.='<section><h4>'.self::stage($frame,$i+1).'</h4><ol>';
                    foreach ($frame['pairs'] as $j=>[$a,$b]) {
                        $winner=$frame['winners'][$j]??0;
                        $html.='<li>'.($a===$winner?'✓ ':'').$name($a).' – '.($b===$winner?'✓ ':'').$name($b).'</li>';
                    }
                    foreach ($frame['byes'] as $pid) $html.='<li>'.$name($pid).' · '.self::label('BYE').'</li>';
                    $html.='</ol></section>';
                }
                $html.='</div>';
            }
            return $html.'</section>';
        }
        if (!empty($plan['offset'])) {
            $rounds=array_slice($rounds,$plan['offset']);
            $games=Qualification::bracket($games,$plan['offset']);
        }
        $legs=$t->format===MateMateService::FORMAT_SINGLE_KO_DOUBLE ? 2 : 1;
        $frames=Knockout::frames($plan,$games,$legs);
        $rank=array_flip($plan['seeds']);
        $label=static fn(int $pid)=>'<small>#'.($rank[$pid]+1).'</small> '.$name($pid);
        $html='<section class="matemate-section"><h3>'.self::label('TREE').'</h3><p>'
            .self::label(strtoupper($plan['method'])).' · '.self::label($plan['reseed']?'RESEED':'FIXED').'</p>'
            .'<div class="matemate-bracket">';
        foreach ($frames as $r=>$frame) {
            $html.='<section><h4>'.Knockout::roundName($r+1,count($frames),count($rank)).'</h4><ol>';
            $board=0;
            $arranged=isset($rounds[$r]) || ($r>0 && ($rounds[$r-1]->status??'')==='completed');
            foreach(array_chunk($frame['slots'],2) as $i=>$pair) {
                $both=$pair[0] && $pair[1];
                $group=$both?($frame['groups'][$board]??[]):[];
                $winner=$both?($frame['winners'][$board++]??0):($arranged?max($pair):0);
                if ($group) $pair=[(int)$group[0]->white_id,(int)$group[0]->black_id];
                $html.='<li><small>R'.($r+1).' · #'.($i+1).'</small>';
                foreach ($pair as $side=>$pid) {
                    if ($plan['reseed'] && !$arranged) $person=self::label('PENDING');
                    elseif ($pid && ($arranged || $r===count($rounds))) $person=$label($pid);
                    elseif ($arranged) $person=self::label('BYE');
                    else $person=self::label('WINNER').' R'.$r.' · #'.($i*2+$side+1);
                    $html.='<div>'.($pid && $pid===$winner?'<strong>✓ '.$person.'</strong>':$person).'</div>';
                }
                if ($group) {
                    $results=array_map(static fn($g)=>SingleEngine::RESULTS[$g->result ?? '']??'…',$group);
                    $html.='<small>'.MateMateService::h(implode(' · ',$results)).'</small>';
                }
                $html.='</li>';
            }
            $html.='</ol></section>';
        }
        return $html.'</div></section>';
    }
}
