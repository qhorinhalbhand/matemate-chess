<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

\defined('_JEXEC') or die;

final class PhaseView
{
    private static function l(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_PHASE_'.strtoupper($key)));
    }

    private static function form(object $t,string $url,bool $admin,string $op,int $i=-1,int $rank=0): string
    {
        return SingleRenderer::form('generate_round',(int)$t->id,$url,$admin)
            .'<input type="hidden" name="phase_action[revision]" value="'.S::phaseRevision($t).'">'
            .'<input type="hidden" name="phase_action[op]" value="'.$op.'">'
            .'<input type="hidden" name="phase_action[group]" value="'.$i.'">'
            .'<input type="hidden" name="phase_action[rank]" value="'.$rank.'">';
    }

    private static function button(string $op): string
    {
        return '<button class="btn btn-primary btn-sm" type="submit">'.self::l($op).'</button></form>';
    }

    private static function field(string $key,string $value,string $type='text',string $attrs=''): string
    {
        return '<input class="form-control" type="'.$type.'" name="phase_action['.$key.']" value="'.S::h($value).'" '.$attrs.'>';
    }

    private static function select(string $key,array $list,string $value=''): string
    {
        $h='<select class="form-select" name="phase_action['.$key.']">';
        foreach ($list as $id=>$title) $h.='<option value="'.S::h((string)$id).'"'.((string)$id===$value?' selected':'').'>'.$title.'</option>';
        return $h.'</select>';
    }

    private static function choice(string $key,array $keys,array $plan): string
    {
        return '<label>'.self::l($key).self::select($key,array_combine($keys,array_map(self::l(...),$keys)),$plan[$key]??'').'</label>';
    }

    public static function editor(object $t,callable $name,string $url,bool $admin,array $plan=[]): string
    {
        $h='<details class="matemate-section"><summary>'.self::l('editor').'</summary><p>'.self::l('hint').'</p>';
        $people=S::tournamentPlayers((int)$t->id,$t);
        if (count($people)<4) return $h.'</details>';
        $n=count($plan['pools']??[])?:2;
        $h.=self::form($t,$url,$admin,'preview').'<div class="w-100"><div class="row g-2 row-cols-1 row-cols-md-3">';
        $h.='<label>'.self::l('count').self::field('count',(string)$n,'number','min="2" max="'.min(64,intdiv(count($people),2)).'" required').'</label>'
            .self::choice('method',['snake','rating','random','manual'],$plan)
            .self::choice('system',['rr','double','swiss'],$plan)
            .'<label>'.self::l('quota').self::field('quota',(string)($plan['quota'][0]??2),'number','min="1" required').'</label>'
            .self::choice('mode',['final','ko','placement','split'],$plan)
            .self::choice('carry',['none','first','all'],$plan).'</div>';
        $h.='<details class="my-3"'.($plan?' open':'').'><summary>'.self::l('advanced').'</summary><p>'.self::l('policy').'</p>'
            .'<label>'.self::l('swiss_n').self::field('swiss',(string)($plan['swiss']??3),'number','min="1" max="99"').'</label>'
            .'<label class="m-2"><input type="checkbox" name="phase_action[bronze]" value="1"'.(($plan['bronze']??true)?' checked':'').'> '.self::l('bronze').'</label>'
            .'<p>'.self::l('last').'</p>';
        $keys=[''=>'–'];
        foreach (Ranking::available($t) as $key) $keys[$key]=S::h(Text::_('COM_MATEMATE_RANK_'.strtoupper($key)));
        foreach (range(0,4) as $j) $h.='<label>'.($j+1).'. '.self::select('last][',$keys,$plan['last'][$j]??'').'</label> ';
        $labels=[];
        for ($i=0;$i<$n;++$i) {
            $label=$plan['labels'][$i]??chr(65+$i);
            $labels[$i]=S::h($label);
            $h.='<div class="d-flex gap-2 flex-wrap"><label>'.self::l('group').' '.($i+1).self::field('labels]['.$i,$label,'text','maxlength="50"').'</label>'
                .'<label>'.self::l('override').self::field('limits]['.$i,isset($plan['quota'][$i])&&$plan['quota'][$i]!==$plan['quota'][0]?(string)$plan['quota'][$i]:'','number','min="1"').'</label></div>';
        }
        $h.='<p>'.self::l('manual_hint').'</p><div class="row g-2 row-cols-1 row-cols-sm-2 row-cols-xl-4">';
        foreach ($people as $k=>$p) {
            $id=(int)$p->player_id;
            $index=$k%$n;
            foreach ($plan['pools']??[] as $i=>$ids) if (in_array($id,$ids,true)) $index=$i;
            $h.='<label>'.strip_tags($name($id)).self::select('manual]['.$id,$labels,(string)$index).'</label>';
        }
        return $h.'</div></details></div>'.self::button('preview').'</details>';
    }

    private static function table(array $rows,callable $name,array $keys,int $limit=0): string
    {
        $h='<div class="table-responsive"><table class="table table-sm"><thead><tr><th>#</th><th>'.self::l('unit').'</th>';
        foreach ($keys as $key) $h.='<th>'.S::h(Text::_('COM_MATEMATE_RANK_'.strtoupper($key))).'</th>';
        $h.='</tr></thead><tbody>';
        foreach ($rows as $j=>$r) {
            $h.='<tr'.($limit && $j===$limit?' class="border-top border-3"':'').'><td>'.$r->rank.'.</td><td>'.$name((int)$r->player->player_id).'</td>';
            foreach ($keys as $key) $h.='<td>'.S::h((string)($r->{$key}??'–')).'</td>';
            $h.='</tr>';
        }
        return $h.'</tbody></table></div>';
    }

    private static function order(array $ids,callable $name): string
    {
        $labels=[];
        foreach ($ids as $id) $labels[$id]=strip_tags($name($id)).' · #'.$id;
        $h='';
        foreach ($ids as $j=>$id) $h.='<label>'.($j+1).'. '.self::select('order][',$labels,(string)$id).'</label> ';
        return $h;
    }

    private static function games(array $games,callable $name,array $r,object $t,string $url,bool $admin,bool $report,bool $correct): string
    {
        $h='';
        foreach ($games as $j=>$game) {
            $current=(string)$game->result;
            $h.='<article class="py-2 border-bottom">'.(($r['places'][$j]??1)===3?'<strong>'.self::l('bronze').'</strong> · ':'')
                .$name((int)$game->white_id).' – '.$name((int)$game->black_id).' <strong>'.(SingleEngine::RESULTS[$current]??'…').'</strong>';
            if ($current!==''?$correct:$report) {
                if ($current!=='') $h.='<details><summary>'.self::l('correct').'</summary>';
                $h.=SingleRenderer::form($current!==''?'single_correct':'single_result',(int)$t->id,$url,$admin)
                    .'<input type="hidden" name="game_id" value="'.(int)$game->id.'"><input type="hidden" name="expected_result" value="'.S::h($current).'">';
                if ($current!=='') $h.='<label>'.self::l('reason').'<input name="duel[reason]" required maxlength="400"></label>'
                    .'<label><input type="checkbox" required name="duel[confirm]" value="1"> '.self::l('impact').'</label>';
                foreach (SingleEngine::RESULTS as $code=>$label) {
                    if ($code===$current || ($code==='double_forfeit' && ($r['stage']==='tie'||$r['places']))) continue;
                    $h.='<button type="submit" class="btn btn-sm btn-primary" name="result" value="'.$code.'">'.$label.'</button>';
                }
                $h.='</form>'.($current!==''?'</details>':'');
            }
            $h.='</article>';
        }
        return $h;
    }

    private static function confirm(): string
    {
        return '<label><input type="checkbox" name="phase_action[confirm]" value="1" required> '.self::l('confirm').'</label>';
    }

    public static function render(object $t,callable $name,string $url,bool $admin,bool $report,bool $correct,bool $pair,bool $finish): string
    {
        $state=S::phaseState($t);
        $p=$state['plan'];
        if (!$p['started'] && !$pair) return '';
        $live=S::phaseEligible($t);
        $pair=$live && $pair;
        $h='<section class="matemate-section" id="mm-phases"><h3>'.self::l('editor').' · '.self::l($p['system']).' → '.self::l($p['mode']).'</h3>';
        $form=static fn($op,$i=-1,$rank=0)=>self::form($t,$url,$admin,$op,$i,$rank);
        $current=$p['finals']?'final':'pool';
        $h.='<nav class="d-flex flex-wrap gap-3">';
        foreach ([$current,$current==='final'?'pool':'final'] as $stage) if ($state[$stage]) {
            foreach ($state[$stage] as $i=>$g) {
                $title[$stage][$i]=$stage==='pool'?self::l('group').' '.S::h($p['labels'][$i]):self::l($p['mode']).' '.($i+1);
                $h.='<a href="#mm-'.$stage.$i.'">'.$title[$stage][$i].'</a>';
            }
        }
        $h.='<a href="#mm-total">'.self::l('total').'</a></nav>';
        if (!$p['started']) {
            $h.='<h4>'.self::l('preview').'</h4>'.self::editor($t,$name,$url,$admin,$p)
                .$form('start').PlayingDays::summary($t).self::confirm().self::button('start')
                .$form('cancel').self::button('cancel');
        } elseif ($current==='final') {
            if ($p['mode']!=='ko') $h.='<p>'.self::l('carry').' · '.self::l($p['carry']).'</p>';
            if ($pair && !in_array('final',array_column($p['map'],'stage'),true)) $h.=$form('revert').self::confirm().self::button('revert');
        }
        foreach (['final','pool'] as $stage) foreach ($state[$stage] as $i=>$group) {
            $ko=$stage==='final' && $p['mode']==='ko';
            $maps=array_filter($p['map'],fn($r)=>$r['group']===$i && ($r['stage']===$stage || ($stage==='pool' && $r['stage']==='tie')));
            $n=count(array_filter($maps,fn($r)=>$r['stage']===$stage));
            $q=$stage==='pool'?$p['quota'][$i]:0;
            $h.='<details id="mm-'.$stage.$i.'" class="my-3"'.($current===$stage?' open':'').'><summary><strong>'.$title[$stage][$i]
                .' ('.count($group['rows']).')</strong> · '.self::l('round').' '.$n.($ko?'':' / '.$group['rounds'])
                .($q?' · '.self::l('quota').' '.$q:'').' · '.self::l($group['complete']?'done':'open').'</summary>';
            if ($pair && $p['started'] && $group['next']) {
                $h.=$form('next',$i).self::button('next');
                foreach ($group['next']['pairs'] as [$a,$b]) $h.='<div class="mt-2">'.$name($a).' – '.$name($b).'</div>';
            }
            if (!empty($group['blocked'])) {
                $h.=self::l('blocked');
                if ($pair) $h.=$form('shorten',$i).self::confirm().self::button('shorten');
            }
            $h.=self::table($group['rows'],$name,$ko?['points']:($stage==='pool'?$p['criteria']:$p['last']),$q);
            if ($stage==='final' && $state['carried'][$i]) $h.='<details><summary>'.self::l('carry').'</summary>'
                .self::games($state['carried'][$i],$name,[],$t,$url,$admin,false,false).'</details>';
            if ($ko) $h.=self::tree($p['finals'][$i],$state,$name);
            foreach (array_reverse($maps,true) as $rid=>$r) {
                $games=$state['games'][$rid];
                $open=array_filter($games,fn($g)=>$g->result===null);
                $h.='<details'.($open?' open':'').'><summary>'.self::l($r['stage']==='tie'?'play':'round').' '.$r['local'].' · '
                    .(count($games)-count($open)).'/'.count($games).'</summary>'
                    .self::games($games,$name,$r,$t,$url,$admin,$live&&$report,$live&&$correct);
                foreach ($r['byes'] as $id) $h.='<p>'.self::l('bye').' · '.$name($id).'</p>';
                if ($pair && count($open)===count($games)) $h.=$form('undo').self::field('round',(string)$rid,'hidden').self::confirm().self::button('undo');
                $h.='</details>';
            }
            $h.='</details>';
        }
        if ($tr=$state['transition']) {
            $h.='<h4>'.self::l('qualification').'</h4>';
            foreach ($state['decisions'] as $i=>$orders) foreach ($orders as $rank=>$ids) {
                $h.='<p>'.S::h($p['labels'][$i]).' · '.$rank.'. '.implode(' → ',array_map($name,$ids)).'</p>';
            }
            foreach ($tr['ties'] as ['group'=>$i,'rank'=>$rank,'ids'=>$ids]) {
                $h.='<p>'.self::l('pending').' · '.S::h($p['labels'][$i]).' · '.$rank.'. '.implode(', ',array_map($name,$ids)).'</p>';
                if ($pair && isset($tr['pending'][$i][$rank])) {
                    $h.=$form('play',$i,$rank).self::button('play');
                    if (empty($state['play'][$i][$rank])) $h.='<details><summary>'.self::l('decide').'</summary>'
                        .$form('decide',$i,$rank).self::order($ids,$name).'<label>'.self::l('reason').self::field('reason','','text','required maxlength="400"').'</label>'.self::button('decide').'</details>';
                }
            }
            if (!$tr['ties']) {
                $h.='<p>'.implode(', ',array_map($name,$tr['qualified'])).'</p>';
                if (!$p['finals']) {
                    $h.='<h4>'.self::l('preview').' · '.self::l($p['mode']).'</h4>';
                    foreach ($tr['groups'] as $i=>$ids) $h.='<p>'.($i+1).'. '.implode(', ',array_map($name,$ids)).'</p>';
                    if ($p['mode']==='ko') $h.=self::tree($tr['groups'][0],$state,$name);
                    if ($pair) $h.=$form('advance').($p['mode']==='ko'?'<details><summary>'.self::l('order').'</summary>'.self::order($tr['groups'][0],$name).'</details>':'').self::button('advance');
                }
            }
        }
        $h.='<h4 id="mm-total">'.self::l('total').' · '.self::l($state['complete']?'done':'open').'</h4>'
            .self::table($state['rows'],$name,['points']);
        if ($live && $finish && $state['complete']) $h.=SingleRenderer::form('finalize_tournament',(int)$t->id,$url,true).self::confirm().self::button('finish');
        return $h.'</section>';
    }

    private static function tree(array $ids,array $state,callable $name): string
    {
        $slots=Knockout::slots($ids);
        $h='<div class="d-flex flex-wrap align-items-stretch gap-3 my-3">';
        $played=[];
        foreach ($state['games'] as $rid=>$games) if ($state['plan']['map'][$rid]['stage']==='final') {
            foreach ($games as $g) $played[PairingEngine::pairKey($g->white_id,$g->black_id)][]=$g;
        }
        for ($round=1;count($slots)>1;++$round) {
            $next=[];
            $h.='<div class="d-flex flex-column justify-content-around gap-2"><strong>'.self::l(count($slots)===2?'last_game':(count($slots)===4?'semi':'round')).' '.$round.'</strong>';
            foreach (array_chunk($slots,2) as $j=>[$a,$b]) {
                $winner=null;
                $scores=[];
                if ($a && $b) foreach ($played[PairingEngine::pairKey($a,$b)]??[] as $g) {
                    if ($g->result===null) continue;
                    [$w,$z]=SingleEngine::scores($g->result);
                    $scores[]=$name((int)$g->white_id).' '.SingleEngine::RESULTS[$g->result];
                    if ($w!==$z) $winner=$w>$z?$g->white_id:$g->black_id;
                }
                if ($round===1 && (!$a||!$b)) $winner=$a?:$b;
                $next[]=$winner;
                $h.='<div class="border rounded p-2">#'.($j+1);
                foreach ([$a,$b] as $id) {
                    $label=$id?$name((int)$id):($round===1?self::l('bye'):'…');
                    $h.='<div>'.($id && $winner && (int)$id===(int)$winner?'<strong>✓ '.$label.'</strong>':$label).'</div>';
                }
                $h.=implode(' · ',$scores).(count($slots)>2?' ─→ #'.(intdiv($j,2)+1):'').'</div>';
            }
            $slots=$next;
        }
        return $h.'</div>';
    }
}
