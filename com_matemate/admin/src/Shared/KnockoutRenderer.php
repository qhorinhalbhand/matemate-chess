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

    /** Legs and aggregate both follow the listed players, including reversed colours. */
    private static function score(array $group,int $first): string
    {
        if (!$group) return '';
        $total=[0,0];
        $stages=[];
        foreach ($group as $game) {
            $meta=KnockoutDuel::meta($game);
            $stage=$meta['stage']??0;
            $key=($meta['mode']??'')==='armageddon'?'Armageddon':($stage?Text::_('COM_MATEMATE_DUEL_STAGE').' '.$stage:self::label('REGULAR'));
            $index=(int)$game->white_id===$first?0:1;
            if ($game->result!==null) {
                [$w,$b]=SingleEngine::scores($game->result);
                $total[$index]+=$w;
                $total[1-$index]+=$b;
            }
            $result=SingleEngine::RESULTS[$game->result??'']??'…';
            $stages[$key][]=$index?implode(':',array_reverse(explode(':',$result))):$result;
        }
        $html='<small>'.self::label('SCORE').' <b>'.implode(':',$total).'</b></small>';
        if (count($group)===1 && str_ends_with($group[0]->result??'','forfeit')) {
            $html.=' <small>'.$stages[$key][0].'</small>';
        }
        if (count($group)>1) {
            $html.='<details><summary>'.count($group).' '.Text::_('COM_MATEMATE_DUEL_GAMES').'</summary>';
            foreach ($stages as $title=>$results) $html.='<div><small>'.$title.' '.implode(' · ',$results).'</small></div>';
            $html.='</details>';
        }
        return $html;
    }

    private static function doubleTree(array $plan,array $games,callable $name): string
    {
        $de=DoubleElimination::state($plan,$games);
        $frames=$de['frames'];
        if (!empty($de['pairs'])) $frames[]=$de;
        $lanes=$prior=$byRound=[];
        foreach ($games as $g) $byRound[(int)$g->round_no][]=$g;
        foreach ($frames as $i=>$frame) {
            $kind=$frame['kind'];
            $groups=SingleEngine::knockoutGroups($byRound[$i+1]??[]);
            $content='<section><h4>'.self::stage($frame,$i+1).'</h4><ol>';
            foreach ($frame['pairs'] as $j=>[$a,$b]) {
                $group=$groups[$j]??[];
                $winner=$group?KnockoutDuel::state($group)['winner']:0;
                $ref='R'.($i+1).' #'.($j+1);
                $content.='<li><div><small>'.$ref.'</small>';
                foreach ([$a,$b] as $pid) {
                    $label=$name($pid);
                    if ($pid===$winner) $label='<strong>✓ '.$label.'</strong>';
                    elseif ($winner) {
                        $out=$kind==='UPPER'?'DROPS':'OUT';
                        if ($kind==='GRAND' && $winner===$b && $plan['double']==='reset') $out='RESET';
                        $label.=' · <small>'.self::label($out).'</small>';
                    }
                    $source=isset($prior[$pid])?'<small>'.$prior[$pid].' → </small>':'';
                    $content.='<div>'.$source.$label.'</div>';
                    $prior[$pid]=$ref;
                }
                $content.=self::score($group,$a).'</div></li>';
            }
            foreach ($frame['byes'] as $pid) $content.='<li><div>'.$name($pid).' · '.self::label('BYE').'</div></li>';
            $lane=$kind==='RESET'?'GRAND':$kind;
            $lanes[$lane]=($lanes[$lane]??'').$content.'</ol></section>';
        }
        $html='<section class="matemate-section"><h3>'.self::label('DE').'</h3>';
        foreach (['UPPER','LOWER','GRAND'] as $lane) {
            $html.='<div class="matemate-bracket" tabindex="0">'.($lanes[$lane]??'<section><h4>'.self::label($lane).'</h4><p>'.self::label('UNKNOWN').'</p></section>').'</div>';
        }
        return $html.'</section>';
    }

    /** Reuse the caller's privacy-aware HTML label; never load player profiles here. */
    public static function tree(object $t,array $rounds,array $games,callable $name): string
    {
        if (empty($t->ko_plan)) return '';
        $plan=json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR);
        if (!empty($plan['offset'])) {
            $rounds=array_slice($rounds,$plan['offset']);
            $games=Qualification::bracket($games,$plan['offset']);
        }
        if (!empty($plan['double'])) return self::doubleTree($plan,$games,$name);
        $legs=$t->format===MateMateService::FORMAT_SINGLE_KO_DOUBLE ? 2 : 1;
        $frames=Knockout::frames($plan,$games,$legs);
        $rank=array_flip($plan['seeds']);
        $label=static fn(int $pid)=>'<small>#'.($rank[$pid]+1).'</small> '.$name($pid);
        $html='<section class="matemate-section"><h3>'.self::label('TREE').'</h3><p>'
            .self::label(strtoupper($plan['method'])).' · '.self::label($plan['reseed']?'RESEED':'FIXED').'</p>'
            .'<div class="matemate-bracket'.($plan['reseed']?'':' matemate-fixed-tree').'" tabindex="0">';
        foreach ($frames as $r=>$frame) {
            $html.='<section><h4>'.Knockout::roundName($r+1,count($frames),count($rank)).'</h4><ol>';
            $board=0;
            $arranged=isset($rounds[$r]) || ($r>0 && ($rounds[$r-1]->status??'')==='completed');
            foreach(array_chunk($frame['slots'],2) as $i=>$pair) {
                $both=$pair[0] && $pair[1];
                $group=$both?($frame['groups'][$board]??[]):[];
                $winner=$both?($frame['winners'][$board++]??0):($arranged?max($pair):0);
                if ($group) $pair=[(int)$group[0]->white_id,(int)$group[0]->black_id];
                $html.='<li><div><small>R'.($r+1).' · #'.($i+1).'</small>';
                foreach ($pair as $side=>$pid) {
                    if ($plan['reseed'] && !$arranged) $person=self::label('PENDING');
                    elseif ($pid && ($arranged || $r===count($rounds))) $person=$label($pid);
                    elseif ($arranged) $person=self::label('BYE');
                    else $person=self::label('WINNER').' R'.$r.' · #'.($i*2+$side+1);
                    if ($pid && $pid===$winner) $person='<strong>✓ '.$person.'</strong>';
                    elseif ($winner && $pid) $person.=' · <small>'.self::label('OUT').'</small>';
                    $html.='<div>'.$person.'</div>';
                }
                $html.=self::score($group,(int)$pair[0]).'</div></li>';
            }
            $html.='</ol></section>';
        }
        $html.='</div>';
        $placements=[];
        foreach ($games as $g) {
            if (KnockoutDuel::meta($g)['place']>1) $placements[(int)$g->round_no][]=$g;
        }
        if ($placements) {
            $html.='<h4>'.self::label('PLACE').'</h4><div class="matemate-bracket" tabindex="0">';
            foreach ($placements as $r=>$boards) {
                $html.='<section><h5>'.self::label('ROUND').' '.$r.'</h5><ol>';
                foreach (SingleEngine::knockoutGroups($boards) as $group) {
                    $first=$group[0];
                    $winner=KnockoutDuel::state($group)['winner'];
                    $html.='<li><div><small>'.Text::_('COM_MATEMATE_DUEL_RANK').' '.KnockoutDuel::meta($first)['place'].'</small>';
                    foreach ([(int)$first->white_id,(int)$first->black_id] as $pid) {
                        $html.='<div>'.($winner===$pid?'✓ ':'').$name($pid).'</div>';
                    }
                    $html.=self::score($group,(int)$first->white_id).'</div></li>';
                }
                $html.='</ol></section>';
            }
            $html.='</div>';
        }
        return $html.'</section>';
    }
}
