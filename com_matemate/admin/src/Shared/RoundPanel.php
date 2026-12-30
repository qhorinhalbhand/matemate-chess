<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Reuse the same management POST and CSRF contract on both clients. */
final class RoundPanel
{
    private static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_ROUND_'.strtoupper($key)));
    }

    private static function check(string $key): string
    {
        return '<label><input type="checkbox" name="ack" value="1" required> '.self::label($key).'</label>';
    }

    public static function draft(): string
    {
        return '<label class="d-block"><input type="checkbox" name="draft" value="1"> '.self::label('private').'</label>';
    }

    public static function adjustments(int $tid,object $p,string $url): string
    {
        $html='';
        foreach (S::adjustmentList($p) as $index=>$entry) {
            $html.='<details><summary>'.S::h(trim($p->snapshot_first.' '.$p->snapshot_last)).' · '
                .sprintf('%+.2f',(float)$entry['points']).' '.S::h($entry['reason']??'').'</summary>'
                .SingleRenderer::form('remove_adjustment',$tid,$url,true)
                .'<input type="hidden" name="player_id" value="'.(int)$p->player_id.'">'
                .'<input type="hidden" name="entry" value="'.(int)$index.'">'
                .'<input type="hidden" name="revision" value="'.S::adjustmentRevision($p).'">'
                .self::check('delete_check').'<button class="btn btn-sm btn-danger">'.self::label('delete').'</button></form></details>';
        }
        return $html;
    }

    public static function render(object $t,array $rounds,array $players,string $url,bool $edit,bool $correct): string
    {
        if (!empty($t->phase_plan) || !$rounds || $t->status!=='active' || $t->archived || (!$edit && !$correct)) return '';
        $tid=(int)$t->id;
        $single=S::isSingle($t);
        $games=$single?S::singleGames($tid):S::matches($tid);
        $fixed=BergerSchedule::fixed($t);
        $ko=S::isSingleKnockout($t)||$t->format==='team_ko';
        $assigned=[];
        foreach ($games as $g) {
            foreach ($single?[$g->white_id,$g->black_id]:[$g->t1p1,$g->t1p2,$g->t2p1,$g->t2p2] as $pid) {
                $assigned[$g->round_id][$pid]=true;
            }
        }
        $html='<div class="my-2"><strong>'.self::label('control').'</strong>';
        if (!$fixed && !$ko) $html.='<p class="small">'.self::label('late').'</p>';
        foreach (array_reverse($rounds) as $r) {
            $rid=(int)$r->id;
            $phase=S::roundPhase($r);
            $html.='<details'.($phase==='draft'?' open':'').'><summary>'.self::label('round').' '.(int)$r->round_no.' · '.self::label($phase).'</summary>';
            $form=static fn($task)=>SingleRenderer::form($task,$tid,$url,true)
                .'<input type="hidden" name="round_id" value="'.$rid.'"><input type="hidden" name="revision" value="'.S::roundRevision($tid,$rid,$rounds,$games).'">';
            $op=['draft'=>'publish','published'=>'start','ended'=>'confirm','confirmed'=>'reopen'][$phase]??'';
            if ($op && ($op==='reopen'?$correct:$edit) && ($op!=='start'||(int)$r->round_no===BergerSchedule::reportRound($t,$rounds))) {
                $html.=$form($op==='reopen'?'edit_round':'round_state').'<button class="btn btn-sm btn-primary" name="op" value="'.$op.'">'.self::label($op).'</button></form>';
            }
            if ($correct && (!$ko || S::canResetBracket($t,$rounds)) && ($fixed || (int)end($rounds)->id===$rid)
                && ($phase==='draft'||($phase==='published'&&!StrictRules::active($t)))
                && (!$fixed || !array_filter($rounds,static fn($item)=>!in_array(S::roundPhase($item),['published','draft'],true)))) {
                $html.=$form('edit_round').self::check($fixed?'schedule_check':'reset_check')
                    .'<button class="btn btn-sm btn-danger" name="op" value="reset">'.self::label('reset').'</button></form>';
            }
            if ($correct && !$fixed && !$ko && !StrictRules::active($t) && $phase!=='confirmed' && ($single||S::isDyp($t))) {
                $busy=$assigned[$rid]??[];
                foreach (S::individualByes($rid) as $bye) $busy[$bye->player_id]=true;
                $from=$to='';
                foreach ($players as $p) {
                    $pid=(int)$p->player_id;
                    $option='<option value="'.$pid.'">'.S::h($p->snapshot_first.' '.$p->snapshot_last).' (#'.$pid.')</option>';
                    if (isset($assigned[$rid][$pid])) $from.=$option;
                    elseif (!isset($busy[$pid])) $to.=$option;
                }
                if ($from && $to) {
                    $html.=$form('edit_round');
                    foreach (['from'=>$from,'to'=>$to] as $key=>$options) {
                        $html.='<label>'.self::label($key).'<select class="form-select" name="'.$key.'" required><option value="">–</option>'.$options.'</select></label>';
                    }
                    $html.=self::check('seat_check').'<button class="btn btn-warning" name="op" value="replace">'.self::label('replace').'</button></form>';
                } else $html.='<p>'.self::label('add_first').'</p>';
            }
            if ($correct && $phase!=='confirmed' && in_array($t->format,['swiss_fixed','swiss_random'],true)) {
                $paired=[];
                foreach ($games as $m) if ((int)$m->round_id===$rid) {
                    $paired[$m->team1_id]=$paired[$m->team2_id]=true;
                }
                $rest=array_map('intval',array_column(S::byes($rid),'team_id'));
                $from=$to='';
                foreach (S::fixedTeams($tid) as $team) {
                    $id=(int)$team->id;
                    if (in_array($id,$rest,true)) continue;
                    $title=implode(' / ',array_map([S::class,'formatName'],S::teamPlayers($id)));
                    $option='<option value="'.$id.'">'.S::h($title).' (#'.$id.')</option>';
                    if (isset($paired[$id])) $from.=$option;
                    $to.=$option;
                }
                $html.=$form('edit_round');
                foreach (['side'=>$from,'other'=>$to] as $i=>$options) {
                    $html.='<label>'.self::label($i).'<select class="form-select" name="'.($i==='side'?'from':'to').'" required><option value="">–</option>'.$options.'</select></label>';
                }
                $html.=self::check('team_check').'<button class="btn btn-warning" name="op" value="team">'.self::label('replace').'</button></form>';
            }
            $html.='</details>';
        }
        return $html.'</div>';
    }
}
