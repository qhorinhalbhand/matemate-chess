<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** Shared, escaped game and standing views; route and authorization supplied by caller. */
final class SingleRenderer
{
    public static function form(string $task,int $tid,string $action,bool $admin): string
    {
        return '<form method="post" action="'.MateMateService::h($action).'" class="matemate-result-buttons">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="matemate_task" value="'.MateMateService::h($task).'">'
            .'<input type="hidden" name="tournament_id" value="'.$tid.'">'
            .($admin?'<input type="hidden" name="return_view" value="tournaments"><input type="hidden" name="return_id" value="'.$tid.'">':'');
    }

    /** Both front and back use the same validated POST contract. */
    private static function drawControls(int $tid,int $latest,string $action,bool $admin,array $participants,callable $name,object $t): array
    {
        $hidden='<input type="hidden" name="expected_rounds" value="'.$latest.'">'.PlayingDays::confirmation($t);
        if (MateMateService::isSingleKnockout($t) && (!$latest || !empty($t->ko_plan))) {
            return KnockoutRenderer::controls($t,$latest,$action,$admin,$hidden,$participants,$name);
        }
        $modes=MateMateService::automaticPairingModes($t);
        $modeOptions='';
        foreach($modes as $value=>$label) $modeOptions.='<option value="'.$value.'">'.MateMateService::h($label).'</option>';
        $auto=self::form('generate_round',$tid,$action,$admin).$hidden
            .'<label>Automatischer Paarungsmodus <select class="form-select form-select-sm" name="pairing_mode">'.$modeOptions.'</select></label>'
            .'<button class="btn btn-primary" type="submit">'.($latest?'Nächste Runde auslosen':'Erste Runde auslosen').'</button></form>';
        if(MateMateService::isSingleRoundRobin($t) && !$latest) {
            $draw=self::form('generate_round',$tid,$action,$admin).$hidden.'<button class="btn btn-primary">'.Text::_('COM_MATEMATE_RR_DRAW').'</button></form>';
            return [$draw,'<p>'.Text::_('COM_MATEMATE_RR_DEFAULT').'</p>'];
        }
        if(MateMateService::isSingleRoundRobin($t))return [$auto,'<p>Spielfreie Teilnehmer erhalten keinen Punkt. Noch offene Begegnungen werden nach Teilnehmeränderungen neu geplant.</p>'];
        $hint=count($modes)===1?'Automatischer Modus festgelegt. Manuelle Paarungen bleiben möglich.':($latest?'Für frühere Runden wurde noch kein automatischer Modus gespeichert. Die nächste automatische Auslosung legt ihn fest.':'Die erste automatische Auslosung legt den Modus für das gesamte Turnier fest.');
        $options='<option value="">Spieler/-in auswählen</option>';
        foreach($participants as $p){$id=(int)$p->player_id;$options.='<option value="'.$id.'">'.MateMateService::h(html_entity_decode(strip_tags($name($id)),ENT_QUOTES|ENT_HTML5,'UTF-8')).'</option>';}
        $manual='<p class="small matemate-pairing-hint">'.MateMateService::h($hint).'</p><details class="mb-3 matemate-manual-pairing" id="matemate-manual-'.$tid.'"><summary>Runde manuell paaren</summary><p>Alle aktiven Spieler einmal einsetzen, keine Wiederholung früherer Gegner. Weiß und Schwarz werden wie gewählt gespeichert. Bei ungerader Zahl ein Freilos unter den Teilnehmern mit den wenigsten bisherigen Freilosen oder kampflosen Siegen wählen. Farbpräferenzen können manuell übersteuert werden.</p>'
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
    private static function correctionForm(object $round,array $games,array $byes,callable $name,int $tid,string $action,bool $double=false,bool $ko=false,bool $fixedKo=false): string
    {
        $revision=MateMateService::pairingRevision($games,(int)($byes[0]->player_id??0));
        if($double)$games=array_values(array_filter($games,static fn($g)=>(int)$g->board_no%2===1));
        if($ko)$games=array_map(static fn($group)=>$group[0],SingleEngine::knockoutGroups($games));
        $ids=[];foreach($games as $g){$ids[]=(int)$g->white_id;$ids[]=(int)$g->black_id;}$bye=(int)($byes[0]->player_id??0);if($bye)$ids[]=$bye;
        $allowed=[];
        if ($fixedKo) {
            foreach ($games as $g) {
                $white=(int)$g->white_id;
                $black=(int)$g->black_id;
                $allowed[$white]=$allowed[$black]=[$white,$black];
            }
        }
        $select=static function(string $field,int $selected)use($ids,$name,$allowed):string{$html='<select class="form-select form-select-sm" required name="'.$field.'"><option value="">–</option>';foreach(($allowed[$selected]??$ids) as $id)$html.='<option value="'.$id.'"'.($id===$selected?' selected':'').'>'.MateMateService::h(html_entity_decode(strip_tags($name($id)),ENT_QUOTES|ENT_HTML5,'UTF-8')).'</option>';return $html.'</select>';};
        $html='<details><summary>Paarungen dieser Runde korrigieren</summary><p>Zum Tauschen zuerst beide Felder mit „–“ freigeben. Alle bisherigen Personen genau einmal zuordnen. Ergebnisse bleiben am jeweiligen Brett und an der Farbe. '.($fixedKo?'Im gesetzten K.-o.-Baum können nur die Farben pro Brett getauscht werden.':($ko?'Eindeutige Änderungen der Qualifizierten werden auf spätere KO-Runden übertragen.':'Andere Runden bleiben unverändert.')).'</p>'.self::form('correct_single_pairings',$tid,$action,true).'<input type="hidden" name="round_id" value="'.(int)$round->id.'"><input type="hidden" name="revision" value="'.$revision.'"><table class="table table-sm"><thead><tr><th>Brett</th><th>Weiß</th><th>Schwarz</th></tr></thead><tbody>';
        foreach($games as $g)$html.='<tr><td>'.(int)$g->board_no.'</td><td>'.$select('correct_pairs['.(int)$g->id.'][0]',(int)$g->white_id).'</td><td>'.$select('correct_pairs['.(int)$g->id.'][1]',(int)$g->black_id).'</td></tr>';
        $html.='</tbody></table>';
        if ($fixedKo && $bye) $html.='<input type="hidden" name="correct_bye" value="'.$bye.'">';
        elseif ($bye) $html.='<label>Freilos '.$select('correct_bye',$bye).'</label>';
        return $html.'<button class="btn btn-warning" type="submit" onclick="return confirm(\'Paarungen korrigieren? Ergebnisse bleiben an Brett und Farbe.\')">Paarungen korrigieren</button></form></details>'.self::uniqueSelectionsScript();
    }

    public static function games(object $t,callable $name,string $action,bool $admin,bool $canReport,bool $canCorrect,bool $canPair,bool $canFinalize,bool $management=false): string
    {
        $tid=(int)$t->id; $rounds=MateMateService::rounds($tid); $games=MateMateService::singleGames($tid);
        $reportRound=BergerSchedule::reportRound($t,$rounds);
        $closed=$t->status==='completed'; $latest=count($rounds); $ready=!$rounds||end($rounds)->status==='completed';
        $html=KnockoutRenderer::tree($t,$rounds,$games,$name).BergerSchedule::numbers($t,$name).'<section class="matemate-section"><h3>Tabelle</h3><div class="matemate-table-wrap table-responsive"><table class="matemate-table table"><thead><tr><th>Platz</th><th>Spieler/-in</th><th>Punkte</th><th>Buchholz</th><th>Sonneborn-Berger</th></tr></thead><tbody>';
        foreach(MateMateService::standings($tid) as $r) {
            $html.='<tr><td>'.$r->rank.'</td><td>'.$name((int)$r->player->player_id).(!(int)$r->player->tournament_active?' <small>(pausiert)</small>':'').'</td><td>'.MateMateService::h($r->points).(MateMateService::adjustmentList($r->player)?'<br><small>Punktkorrektur: '.MateMateService::h(MateMateService::adjustmentText($r->player, !$admin)).'</small>':'').'</td><td>'.number_format($r->buchholz,2,',','.').'</td><td>'.number_format($r->sb,2,',','.').'</td></tr>';
        }
        $html.='</tbody></table></div></section><section class="matemate-section"><h3>Runden und Ergebnisse</h3><p class="small">Vereinsmodus: keine FIDE-zertifizierte Paarung. Freilose und kampflose Partien tragen nicht direkt zu Buchholz oder Sonneborn-Berger bei.</p>';
        if(MateMateService::isSingleDoubleSwiss($t))$html.='<p>Doppelpartien: zwei Partien je Begegnung mit Farbwechsel; jede Partie zählt einzeln, Freilos zwei Punkte.</p>';
        if(MateMateService::isSingleKnockout($t))$html.='<p>KO: Remis bzw. Gleichstand nach Doppelpartien führt zum Stichkampf mit Farbwechsel. Nur Gewinner und Freilos-Empfänger erreichen die nächste Runde.</p>';
        $pairButton='';
        if (!$closed && $canPair) {
            $active=MateMateService::singleEligibleParticipants($t);
            $problem=count($active)<2?(MateMateService::isSingleKnockout($t)&&$rounds&&$ready&&count($active)===1?'Sieger/-in steht fest.':'Mindestens zwei aktive Teilnehmer werden benötigt.'):($rounds?null:MateMateService::startProblem($t,count($active),0));
            if (!$ready) $html.='<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($problem) $html.='<p>'.MateMateService::h($problem).'</p>';
            elseif (MateMateService::singleCanDraw($t)) {[$pairButton,$manual]=self::drawControls($tid,$latest,$action,$admin,$active,$name,$t);$html.=$pairButton.$manual;}
        }
        foreach ($rounds as $round) {
            $html.=$admin&&!$management?'<div class="matemate-round"><h4>Runde '.(int)$round->round_no.'</h4>':'<details class="matemate-round"'.((!$management&&BergerSchedule::fixed($t))||(int)$round->round_no===$reportRound?' open':'').'><summary>Runde '.(int)$round->round_no.'</summary>';
            if (!empty($round->opening_text)) {
                $html.='<p class="matemate-event-comment"><strong>'.Text::_('COM_MATEMATE_OPENING').'</strong> '.MateMateService::h($round->opening_text).'</p>';
            }
            if($admin&&!$closed&&$canCorrect&&!BergerSchedule::fixed($t)){$roundGames=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));if($roundGames)$html.=self::correctionForm($round,$roundGames,MateMateService::individualByes((int)$round->id),$name,$tid,$action,MateMateService::isSingleDoubleSwiss($t),MateMateService::isSingleKnockout($t),!empty($t->ko_plan));}
            $rest=BergerSchedule::rest($t,(int)$round->round_no);
            if ($rest) $html.='<p>'.Text::_('COM_MATEMATE_RR_REST').' · '.$name($rest).' · '.Text::_('COM_MATEMATE_RR_ZERO').'</p>';
            $labels=[];
            if(MateMateService::isSingleKnockout($t)){
                $rg=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));$legs=$t->format===MateMateService::FORMAT_SINGLE_KO_DOUBLE?2:1;
                foreach(SingleEngine::knockoutGroups($rg) as $i=>$group)foreach($group as $j=>$g)$labels[(int)$g->id]='Begegnung '.($i+1).' · '.($j<$legs?'Partie '.($j+1):'Stichkampf '.($j-$legs+1));
            }
            foreach($games as $g) {
                if ((int)$g->round_id!==(int)$round->id) continue;
                $current=(string)$g->result;
                $html.='<article class="matemate-card matemate-single-game"><div><strong>'.($labels[(int)$g->id]??('Brett '.(int)$g->board_no)).'</strong> · Weiß: '.$name((int)$g->white_id).' – Schwarz: '.$name((int)$g->black_id).'</div><p>'.MateMateService::h(SingleEngine::RESULTS[$current]??'Ergebnis offen').'</p>';
                $normal=!$closed&&$canReport&&(int)$round->round_no===$reportRound;
                $history=!$closed&&!$normal&&$canCorrect&&$current!=='';
                if ($normal||$history) {
                    $html.=self::form($history?'single_correct':'single_result',$tid,$action,$admin).'<input type="hidden" name="game_id" value="'.(int)$g->id.'"><input type="hidden" name="expected_result" value="'.MateMateService::h($current).'">';
                    foreach (SingleEngine::RESULTS as $code=>$label) {
                        if ($code===$current) continue;
                        $html.='<button class="btn btn-sm btn-primary" type="submit" name="result" value="'.$code.'">'.MateMateService::h($label).'</button>';
                    }
                    $html.='</form>';
                }
                $html.='</article>';
            }
            foreach(MateMateService::individualByes((int)$round->id) as $bye) $html.='<div class="matemate-bye">Freilos: '.$name((int)$bye->player_id).' – '.(MateMateService::isSingleDoubleSwiss($t)?'2 Punkte':'1 Punkt').'</div>';
            $html.=$admin&&!$management?'</div>':'</details>';
        }
        if(!$admin&&$rounds&&$pairButton!=='')$html.=$pairButton.(MateMateService::isSingleRoundRobin($t)||!empty($t->ko_plan)?'':'<a class="btn btn-outline-secondary" href="#matemate-manual-'.$tid.'">Zur manuellen Paarung</a>');
        if ($canFinalize&&!$closed&&$latest>0&&!MateMateService::singleCanDraw($t)&&$ready&&(!MateMateService::isSingleKnockout($t)||count(MateMateService::singleEligibleParticipants($t))===1)) $html.=self::form('finalize_tournament',$tid,$action,true).'<button class="btn btn-success" onclick="return confirm(\'Turnier endgültig abschließen?\')">Turnier abschließen</button></form>';
        if ($closed) $html.='<p>Abgeschlossen – Ergebnisse endgültig gesperrt.</p>';
        return $html.'</section>';
    }
}
