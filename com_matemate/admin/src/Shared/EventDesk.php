<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Minimal projection for helpers and arbiters. Never render the full management page here. */
final class EventDesk
{
    public static function render(object $user,object $t,string $url): string
    {
        $id=(int)$t->id;
        $can=static fn($code)=>Rights::allows($user,$code,['tournament'=>$id]);
        $form=static fn($task)=>SingleRenderer::form($task,$id,$url,true);
        $html='';
        if ($can('E20')) {
            $html.='<details><summary>Schiedsrichterentscheidungen</summary>';
            foreach (json_decode($t->decisions_json??'[]',true) as $entry) {
                $html.='<p>'.S::h($entry['at'].' · '.$entry['reason']).'</p>';
            }
            $html.=$form('record_decision').'<label>Entscheidung und Begründung <textarea name="reason" maxlength="1000" required></textarea></label><button>Dokumentieren</button></form></details>';
        }
        if ($can('D03') && $can('D02') && $t->status==='planned') {
            $html.='<details><summary>Neue Person vor Ort</summary>'.$form('onsite_player')
                .'<label>Vorname <input name="first_name" required></label><label>Nachname <input name="last_name" required></label>'
                .'<button>Auf Dubletten prüfen und anmelden</button></form></details>';
        }
        if (!empty($t->rating_approval_requested) && $can('E15')) $html.='<p>Wertungsfreigabe angefordert.</p>';
        if ($can('C03')) return $html;
        if (!$can('E08')) throw new \RuntimeException('E08',403);
        $players=S::tournamentPlayers($id,$t);
        $aliases=TournamentRules::eventAliases($id,$players);
        $names=[];
        foreach ($players as $p) {
            $pid=(int)$p->player_id;
            $names[$pid]=S::h($can('B03') ? trim($p->snapshot_first.' '.$p->snapshot_last)
                : (PublicIdentity::restrictedLabel($p) ?? ($aliases[$pid]??'–')));
            if ($can('E12') && $t->status==='active' && !StrictRules::active($t)) {
                $html.='<details><summary>'.$names[$pid].' · Punkte</summary>'.$form('add_point_adjustment')
                    .'<input type="hidden" name="player_id" value="'.$pid.'"><label>Punkte <input type="number" step=".01" name="points" required></label>'
                    .'<label>Grund <input name="reason" required></label><button>Speichern</button></form>'
                    .($can('E13')?RoundPanel::adjustments($id,$p,$url):'').'</details>';
            }
        }
        $rounds=S::visibleRounds($id);
        $latest=BergerSchedule::reportRound($t,$rounds);
        $single=S::isSingle($t);
        $games=$single?S::singleGames($id):S::matches($id);
        foreach ($rounds as $round) {
            if ($can('E14') && S::roundPhase($round)==='ended') {
                $html.=$form('round_state').'<input type="hidden" name="op" value="confirm">'
                    .'<input type="hidden" name="round_id" value="'.(int)$round->id.'"><input type="hidden" name="revision" value="'
                    .S::h(S::roundRevision($id,(int)$round->id)).'"><button>Runde '.(int)$round->round_no.' abschließen</button></form>';
            }
            if ((int)$round->round_no!==$latest || S::roundPhase($round)!=='running') continue;
            foreach ($games as $g) {
                if ((int)$g->round_id!==(int)$round->id) continue;
                $ids=$single?[$g->white_id,$g->black_id]:[$g->t1p1,$g->t1p2,$g->t2p1,$g->t2p2];
                $labels=array_map(static fn($pid)=>$names[$pid]??'–',$ids);
                $html.='<p>Tisch '.(int)($single?$g->board_no:$g->match_no).' · '
                    .implode(' – ',array_map(static fn($pair)=>implode(' / ',$pair),array_chunk($labels,$single?1:2))).'</p>';
                if ($single?(string)$g->result!=='':(bool)$g->winner_team_id) {
                    $html.='<p>Gemeldet</p>';
                    continue;
                }
                $html.=$form($single?'single_result':'set_result').'<input type="hidden" name="'.($single?'game_id':'match_id').'" value="'.(int)$g->id.'">';
                $choices=$single?['white'=>'1:0','draw'=>'½:½','black'=>'0:1']:[$g->team1_id=>'1:0',$g->team2_id=>'0:1'];
                foreach ($choices as $value=>$label) $html.='<button type="submit" name="'.($single?'result':'winner_team_id').'" value="'.S::h((string)$value).'">'.$label.'</button>';
                $html.='</form>';
            }
        }
        return $html;
    }
}
