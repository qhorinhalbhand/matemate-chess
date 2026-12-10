<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** Shared, escaped game and standing views; route and authorization supplied by caller. */
final class SingleRenderer
{
    public static function form(string $task,int $tid,string $action,bool $admin): string
    {
        return '<form method="post" action="'.TandemService::h($action).'" class="tandem-result-buttons">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="tandem_task" value="'.TandemService::h($task).'">'
            .'<input type="hidden" name="tournament_id" value="'.$tid.'">'
            .($admin?'<input type="hidden" name="return_view" value="tournaments"><input type="hidden" name="return_id" value="'.$tid.'">':'');
    }

    /** Both front and back use the same validated POST contract. */
    private static function drawControls(int $tid,int $latest,string $action,bool $admin,array $participants,callable $name,object $t): array
    {
        $hidden='<input type="hidden" name="expected_rounds" value="'.$latest.'">';
        $modes=TandemService::automaticPairingModes($t);
        $modeOptions='';
        foreach($modes as $value=>$label) $modeOptions.='<option value="'.$value.'">'.TandemService::h($label).'</option>';
        $auto=self::form('generate_round',$tid,$action,$admin).$hidden
            .'<label>Automatischer Paarungsmodus <select class="form-select form-select-sm" name="pairing_mode">'.$modeOptions.'</select></label>'
            .'<button class="btn btn-primary" type="submit">'.($latest?'Nächste Runde auslosen':'Erste Runde auslosen').'</button></form>';
        if(TandemService::isSingleRoundRobin($t) && !$latest) {
            $draw=self::form('generate_round',$tid,$action,$admin).$hidden.'<button class="btn btn-primary">'.Text::_('COM_TANDEM_RR_DRAW').'</button></form>';
            return [$draw,'<p>'.Text::_('COM_TANDEM_RR_DEFAULT').'</p>'];
        }
        if(TandemService::isSingleRoundRobin($t))return [$auto,'<p>Spielfreie Teilnehmer erhalten keinen Punkt. Noch offene Begegnungen werden nach Teilnehmeränderungen neu geplant.</p>'];
        $hint=count($modes)===1?'Automatischer Modus festgelegt. Manuelle Paarungen bleiben möglich.':($latest?'Für frühere Runden wurde noch kein automatischer Modus gespeichert. Die nächste automatische Auslosung legt ihn fest.':'Die erste automatische Auslosung legt den Modus für das gesamte Turnier fest.');
        $options='<option value="">Spieler/-in auswählen</option>';
        foreach($participants as $p){$id=(int)$p->player_id;$options.='<option value="'.$id.'">'.TandemService::h(html_entity_decode(strip_tags($name($id)),ENT_QUOTES|ENT_HTML5,'UTF-8')).'</option>';}
        $manual='<p class="small tandem-pairing-hint">'.TandemService::h($hint).'</p><details class="mb-3 tandem-manual-pairing" id="tandem-manual-'.$tid.'"><summary>Runde manuell paaren</summary><p>Alle aktiven Spieler einmal einsetzen, keine Wiederholung früherer Gegner. Weiß und Schwarz werden wie gewählt gespeichert. Bei ungerader Zahl ein Freilos unter den Teilnehmern mit den wenigsten bisherigen Freilosen oder kampflosen Siegen wählen. Farbpräferenzen können manuell übersteuert werden.</p>'
            .self::form('generate_round',$tid,$action,$admin).$hidden.'<input type="hidden" name="pairing_mode" value="manual"><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Brett</th><th>Weiß</th><th>Schwarz</th></tr></thead><tbody>';
        for($i=0;$i<intdiv(count($participants),2);$i++){
            $manual.='<tr><td>'.($i+1).'</td>';
            foreach([0=>'Weiß',1=>'Schwarz'] as $side=>$label)$manual.='<td><select required class="form-select" aria-label="Brett '.($i+1).' '.$label.'" name="manual_pairs['.$i.']['.$side.']">'.$options.'</select></td>';
            $manual.='</tr>';
        }
        $manual.='</tbody></table></div>';
        if(count($participants)%2)$manual.='<label>Freilos <select class="form-select" required name="manual_bye">'.$options.'</select></label>';
        $manual.='<button class="btn btn-primary" type="submit">Manuelle Paarungen speichern</button></form></details>';
        $manual.=self::uniqueSelectionsScript();
        return [$auto,$manual];
    }

    private static function uniqueSelectionsScript(): string
    {
        return '<script>(function(){const root=document.currentScript.previousElementSibling;if(!root)return;const fields=Array.from(root.querySelectorAll("select"));function refresh(){const used=new Set(fields.map(f=>f.value).filter(Boolean));for(const f of fields)for(const o of f.options){o.hidden=!!o.value&&o.value!==f.value&&used.has(o.value);o.disabled=o.hidden;}}for(const f of fields)f.addEventListener("change",refresh);refresh();})();</script>';
    }
    private static function correctionForm(object $round,array $games,array $byes,callable $name,int $tid,string $action,bool $double=false,bool $ko=false): string
    {
        $revision=TandemService::pairingRevision($games,(int)($byes[0]->player_id??0));
        if($double)$games=array_values(array_filter($games,static fn($g)=>(int)$g->board_no%2===1));
        if($ko)$games=array_map(static fn($group)=>$group[0],SingleEngine::knockoutGroups($games));
        $ids=[];foreach($games as $g){$ids[]=(int)$g->white_id;$ids[]=(int)$g->black_id;}$bye=(int)($byes[0]->player_id??0);if($bye)$ids[]=$bye;
        $select=static function(string $field,int $selected)use($ids,$name):string{$html='<select class="form-select form-select-sm" name="'.$field.'">';foreach($ids as $id)$html.='<option value="'.$id.'"'.($id===$selected?' selected':'').'>'.TandemService::h(html_entity_decode(strip_tags($name($id)),ENT_QUOTES|ENT_HTML5,'UTF-8')).'</option>';return $html.'</select>';};
        $html='<details><summary>Paarungen dieser Runde korrigieren</summary><p>Alle bisherigen Personen genau einmal zuordnen. Ergebnisse bleiben am jeweiligen Brett und an der Farbe. '.($ko?'Eindeutige Änderungen der Qualifizierten werden auf spätere KO-Runden übertragen.':'Andere Runden bleiben unverändert.').'</p>'.self::form('correct_single_pairings',$tid,$action,true).'<input type="hidden" name="round_id" value="'.(int)$round->id.'"><input type="hidden" name="revision" value="'.$revision.'"><table class="table table-sm"><thead><tr><th>Brett</th><th>Weiß</th><th>Schwarz</th></tr></thead><tbody>';
        foreach($games as $g)$html.='<tr><td>'.(int)$g->board_no.'</td><td>'.$select('correct_pairs['.(int)$g->id.'][0]',(int)$g->white_id).'</td><td>'.$select('correct_pairs['.(int)$g->id.'][1]',(int)$g->black_id).'</td></tr>';
        $html.='</tbody></table>';if($bye)$html.='<label>Freilos '.$select('correct_bye',$bye).'</label>';
        return $html.'<button class="btn btn-warning" type="submit" onclick="return confirm(\'Paarungen korrigieren? Ergebnisse bleiben an Brett und Farbe.\')">Paarungen korrigieren</button></form></details>';
    }

    public static function games(object $t,callable $name,string $action,bool $admin,bool $canReport,bool $canCorrect,bool $canPair,bool $canFinalize): string
    {
        $tid=(int)$t->id; $rounds=TandemService::rounds($tid); $games=TandemService::singleGames($tid);
        $reportRound=BergerSchedule::reportRound($t,$rounds);
        $closed=$t->status==='completed'; $latest=count($rounds); $ready=!$rounds||end($rounds)->status==='completed';
        $html=BergerSchedule::numbers($t,$name).'<section class="tandem-section"><h3>Tabelle</h3><div class="tandem-table-wrap table-responsive"><table class="tandem-table table"><thead><tr><th>Platz</th><th>Spieler/-in</th><th>Punkte</th><th>Buchholz</th><th>Sonneborn-Berger</th></tr></thead><tbody>';
        foreach(TandemService::standings($tid) as $r) {
            $html.='<tr><td>'.$r->rank.'</td><td>'.$name((int)$r->player->player_id).(!(int)$r->player->tournament_active?' <small>(pausiert)</small>':'').'</td><td>'.TandemService::h($r->points).(TandemService::adjustmentList($r->player)?'<br><small>Punktkorrektur: '.TandemService::h(TandemService::adjustmentText($r->player)).'</small>':'').'</td><td>'.number_format($r->buchholz,2,',','.').'</td><td>'.number_format($r->sb,2,',','.').'</td></tr>';
        }
        $html.='</tbody></table></div></section><section class="tandem-section"><h3>Runden und Ergebnisse</h3><p class="small">Vereinsmodus: keine FIDE-zertifizierte Paarung. Freilose und kampflose Partien tragen nicht direkt zu Buchholz oder Sonneborn-Berger bei.</p>';
        if(TandemService::isSingleDoubleSwiss($t))$html.='<p>Doppelpartien: zwei Partien je Begegnung mit Farbwechsel; jede Partie zählt einzeln, Freilos zwei Punkte.</p>';
        if(TandemService::isSingleKnockout($t))$html.='<p>KO: Remis bzw. Gleichstand nach Doppelpartien führt zum Stichkampf mit Farbwechsel. Nur Gewinner und Freilos-Empfänger erreichen die nächste Runde; neue Anmeldungen sind zwischen den Runden möglich. Eindeutige Siegerkorrekturen werden in späteren Runden fortgeschrieben.</p>';
        $pairButton='';
        if (!$closed && $canPair) {
            $active=TandemService::singleEligibleParticipants($t);
            $problem=count($active)<2?(TandemService::isSingleKnockout($t)&&$rounds&&$ready&&count($active)===1?'Sieger/-in steht fest.':'Mindestens zwei aktive Teilnehmer werden benötigt.'):($rounds?null:TandemService::startProblem($t,count($active),0));
            if (!$ready) $html.='<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($problem) $html.='<p>'.TandemService::h($problem).'</p>';
            elseif (TandemService::singleCanDraw($t)) {[$pairButton,$manual]=self::drawControls($tid,$latest,$action,$admin,$active,$name,$t);$html.=$pairButton.$manual;}
        }
        foreach ($rounds as $round) {
            $html.=$admin?'<div class="tandem-round"><h4>Runde '.(int)$round->round_no.'</h4>':'<details class="tandem-round"'.(BergerSchedule::fixed($t)||(int)$round->round_no===$reportRound?' open':'').'><summary>Runde '.(int)$round->round_no.'</summary>';
            if($admin&&!$closed&&$canCorrect&&!BergerSchedule::fixed($t)){$roundGames=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));if($roundGames)$html.=self::correctionForm($round,$roundGames,TandemService::individualByes((int)$round->id),$name,$tid,$action,TandemService::isSingleDoubleSwiss($t),TandemService::isSingleKnockout($t));}
            $rest=BergerSchedule::rest($t,(int)$round->round_no);
            if ($rest) $html.='<p>'.Text::_('COM_TANDEM_RR_REST').' · '.$name($rest).' · '.Text::_('COM_TANDEM_RR_ZERO').'</p>';
            $labels=[];
            if(TandemService::isSingleKnockout($t)){
                $rg=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));$legs=$t->format===TandemService::FORMAT_SINGLE_KO_DOUBLE?2:1;
                foreach(SingleEngine::knockoutGroups($rg) as $i=>$group)foreach($group as $j=>$g)$labels[(int)$g->id]='Begegnung '.($i+1).' · '.($j<$legs?'Partie '.($j+1):'Stichkampf '.($j-$legs+1));
            }
            foreach($games as $g) {
                if ((int)$g->round_id!==(int)$round->id) continue;
                $current=(string)$g->result;
                $html.='<article class="tandem-card tandem-single-game"><div><strong>'.($labels[(int)$g->id]??('Brett '.(int)$g->board_no)).'</strong> · Weiß: '.$name((int)$g->white_id).' – Schwarz: '.$name((int)$g->black_id).'</div><p>'.TandemService::h(SingleEngine::RESULTS[$current]??'Ergebnis offen').'</p>';
                $normal=!$closed&&$canReport&&(int)$round->round_no===$reportRound;
                $history=!$closed&&!$normal&&$canCorrect&&$current!=='';
                if ($normal||$history) {
                    $html.=self::form($history?'single_correct':'single_result',$tid,$action,$admin).'<input type="hidden" name="game_id" value="'.(int)$g->id.'"><input type="hidden" name="expected_result" value="'.TandemService::h($current).'">';
                    foreach (SingleEngine::RESULTS as $code=>$label) {
                        if ($code===$current) continue;
                        $html.='<button class="btn btn-sm btn-primary" type="submit" name="result" value="'.$code.'">'.TandemService::h($label).'</button>';
                    }
                    $html.='</form>';
                }
                $html.='</article>';
            }
            foreach(TandemService::individualByes((int)$round->id) as $bye) $html.='<div class="tandem-bye">Freilos: '.$name((int)$bye->player_id).' – '.(TandemService::isSingleDoubleSwiss($t)?'2 Punkte':'1 Punkt').'</div>';
            $html.=$admin?'</div>':'</details>';
        }
        if(!$admin&&$rounds&&$pairButton!=='')$html.=$pairButton.(TandemService::isSingleRoundRobin($t)?'':'<a class="btn btn-outline-secondary" href="#tandem-manual-'.$tid.'">Zur manuellen Paarung</a>');
        if ($canFinalize&&!$closed&&$latest>0&&!TandemService::singleCanDraw($t)&&$ready&&(!TandemService::isSingleKnockout($t)||count(TandemService::singleEligibleParticipants($t))===1)) $html.=self::form('finalize_tournament',$tid,$action,true).'<button class="btn btn-success" onclick="return confirm(\'Turnier endgültig abschließen?\')">Turnier abschließen</button></form>';
        if ($closed) $html.='<p>Abgeschlossen – Ergebnisse endgültig gesperrt.</p>';
        return $html.'</section>';
    }
}
