<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** Shared, escaped game and standing views; route and authorization supplied by caller. */
require_once __DIR__.'/RoundPanel.php';
require_once __DIR__.'/PhaseView.php';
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
        $hidden='<input type="hidden" name="expected_rounds" value="'.$latest.'">'.PlayingDays::confirmation($t)
            .($admin&&!MateMateService::isSingleKnockout($t)?RoundPanel::draft():'');
        $qual=json_decode($t->ko_rules??'{}',true)['qual']??[];
        if ($qual && empty($t->ko_plan)) {
            $cut=$latest===Qualification::rounds($qual,count($participants));
            $form=self::form('generate_round',$tid,$action,$admin).$hidden;
            if ($cut) {
                $form.='<input type="hidden" name="pairing_mode" value="manual"><label><input type="checkbox" name="manual_pairs[reseed]" value="1"> '.Text::_('COM_MATEMATE_KO_RESEED').'</label>';
                if ($qual['tie']==='manual') {
                    foreach (MateMateService::standings($tid) as $i=>$row) {
                        $pid=(int)$row->player->player_id;
                        $form.='<label class="d-block">'.$name($pid).' <input type="number" min="1" required name="manual_pairs[order]['.$pid.']" value="'.($i+1).'"></label>';
                    }
                    $form.='<label><input type="checkbox" required name="manual_pairs[confirm]" value="1"> '.Text::_('COM_MATEMATE_KO_CONFIRM').'</label>';
                }
            }
            return [$form.'<button class="btn btn-primary">'.Text::_($cut?'COM_MATEMATE_KO_DRAW':'COM_MATEMATE_KO_NEXT').'</button></form>',''];
        }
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
        $html='<details><summary>Paarungen dieser Runde korrigieren</summary><p>Zum Tauschen zuerst beide Felder mit „–“ freigeben. Alle bisherigen Personen genau einmal zuordnen. Ergebnisse bleiben am jeweiligen Brett und an der Farbe. '.($fixedKo?'Im K.-o.-Baum ist ein Farbtausch nur vor dem ersten Ergebnis im jeweiligen Duell möglich.':($ko?'Eindeutige Änderungen der Qualifizierten werden auf spätere KO-Runden übertragen.':'Andere Runden bleiben unverändert.')).'</p>'.self::form('correct_single_pairings',$tid,$action,true).'<input type="hidden" name="round_id" value="'.(int)$round->id.'"><input type="hidden" name="revision" value="'.$revision.'"><table class="table table-sm"><thead><tr><th>Brett</th><th>Weiß</th><th>Schwarz</th></tr></thead><tbody>';
        foreach($games as $g)$html.='<tr><td>'.(int)$g->board_no.'</td><td>'.$select('correct_pairs['.(int)$g->id.'][0]',(int)$g->white_id).'</td><td>'.$select('correct_pairs['.(int)$g->id.'][1]',(int)$g->black_id).'</td></tr>';
        $html.='</tbody></table>';
        if ($fixedKo && $bye) $html.='<input type="hidden" name="correct_bye" value="'.$bye.'">';
        elseif ($bye) $html.='<label>Freilos '.$select('correct_bye',$bye).'</label>';
        return $html.'<button class="btn btn-warning" type="submit" onclick="return confirm(\'Paarungen korrigieren? Ergebnisse bleiben an Brett und Farbe.\')">Paarungen korrigieren</button></form></details>'.self::uniqueSelectionsScript();
    }

    public static function games(object $t,callable $name,string $action,bool $admin,bool $canReport,bool $canCorrect,bool $canPair,bool $canFinalize,bool $management=false): string
    {
        if (!empty($t->phase_plan)) return PhaseView::render($t,$name,$action,$admin,$canReport,$canCorrect,$canPair,$canFinalize);
        $tid=(int)$t->id; $rounds=MateMateService::rounds($tid); $games=MateMateService::singleGames($tid);
        if (!$admin) {
            $rounds=MateMateService::visibleRounds($tid);
            $visible=array_column($rounds,null,'id');
            $games=array_values(array_filter($games,static fn($g)=>isset($visible[$g->round_id])));
        }
        $plan=json_decode($t->ko_plan??'{}',true,512,JSON_THROW_ON_ERROR);
        $qual=json_decode($t->ko_rules??'{}',true)['qual']??[];
        $offset=$plan['offset']??($qual?count($rounds):0);
        $fieldSize=count($plan['seeds']??[]);
        $de=empty($plan['double'])?null:DoubleElimination::state($plan,Qualification::bracket($games,$offset));
        $reportRound=BergerSchedule::reportRound($t,$rounds);
        $closed=$t->status==='completed'; $latest=count($rounds); $ready=!$rounds||end($rounds)->status==='completed';
        $html=(!$rounds && $canPair && MateMateService::phaseEligible($t)?PhaseView::editor($t,$name,$action,$admin):'')
            .KnockoutRenderer::tree($t,$rounds,$games,$name).(($admin||$rounds)?BergerSchedule::numbers($t,$name):'') . RankingView::header($t);
        if ($qual && isset($plan['ranks'])) {
            $summary='<details><summary>'.Text::_('COM_MATEMATE_KO_QUALIFICATION').'</summary><ul>';
            foreach ($plan['ranks'] as $pid=>$rank) $summary.='<li>'.(int)$rank.'. '.$name((int)$pid).'</li>';
            $html=$summary.'</ul></details>'.$html;
        }
        $config = Ranking::config($t);
        $ratings=[];
        foreach (MateMateService::standings($tid) as $r) {
            $ratings[(int)$r->player->player_id]=RatingRenderer::seedValue($t,$r->player);
            $label = $name((int)$r->player->player_id).(!(int)$r->player->tournament_active?' <small>(pausiert)</small>':'');
            $adjust = MateMateService::adjustmentList($r->player)?'<br><small>Punktkorrektur: '.MateMateService::h(MateMateService::adjustmentText($r->player, !$admin)).'</small>':'';
            $html .= RankingView::row($config,$r,$label,$adjust);
        }
        $html.='</tbody></table></div></section><section class="matemate-section"><h3>Runden und Ergebnisse</h3>';
        if ($rounds) $html.='<p class="small">'.Text::_('COM_MATEMATE_DRAW_NOTE').'</p>';
        if (!empty($t->rule_profile)) $html.='<p>'.Text::_('COM_MATEMATE_STRICT_SUMMARY').'</p>';
        elseif (!MateMateService::isSingleKnockout($t)) $html.='<p class="small">Vereinsmodus: keine FIDE-zertifizierte Paarung. Freilose und kampflose Partien tragen nicht direkt zu Buchholz oder Sonneborn-Berger bei.</p>';
        if(MateMateService::isSingleDoubleSwiss($t))$html.='<p>Doppelpartien: zwei Partien je Begegnung mit Farbwechsel; jede Partie zählt einzeln, Freilos zwei Punkte.</p>';
        $ko=MateMateService::isSingleKnockout($t);
        $seeds=$ko && !empty($t->ko_plan)?json_decode($t->ko_plan,true,32,JSON_THROW_ON_ERROR)['seeds']:[];
        $pairButton='';
        if (!$closed && $canPair) {
            $active=MateMateService::singleEligibleParticipants($t);
            $problem=count($active)<2?(MateMateService::isSingleKnockout($t)&&$rounds&&$ready&&count($active)===1?'Sieger/-in steht fest.':'Mindestens zwei aktive Teilnehmer werden benötigt.'):($rounds?null:MateMateService::startProblem($t,count($active),0));
            if (!$ready) $html.='<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($problem) $html.='<p>'.MateMateService::h($problem).'</p>';
            elseif (MateMateService::singleCanDraw($t)) {[$pairButton,$manual]=self::drawControls($tid,$latest,$action,$admin,$active,$name,$t);$html.=$pairButton.$manual;}
        }
        foreach ($rounds as $round) {
            $number=(int)$round->round_no;
            $qualification=$number<=$offset;
            $title=$qualification ? Text::_('COM_MATEMATE_KO_QUALIFICATION').' '.$number.' · '.MateMateService::h($qual['time'])
                : (MateMateService::isSingleKnockout($t) && !empty($t->ko_plan)
                ? ($de ? KnockoutRenderer::stage($de['frames'][$number-$offset-1]??$de,$number-$offset)
                    : Knockout::roundName($number-$offset,(int)$t->rounds-$offset,$fieldSize)) : 'Runde '.$number);
            $html.=$admin&&!$management?'<div class="matemate-round"><h4>'.$title.'</h4>':'<details class="matemate-round"'.((!$management&&BergerSchedule::fixed($t))||(int)$round->round_no===$reportRound?' open':'').'><summary>'.$title.'</summary>';
            $html.=Chess960::diagram($t,(int)$round->round_no);
            if (($t->discipline??'')==='opening') {
                $board=OpeningDisplay::data(OpeningPlan::snapshot($t,$round));
                if ($board) $html.=OpeningDisplay::figure($board);
            }
            if(($round->phase??'')!=='confirmed'&&!$qualification&&$admin&&!$closed&&$canCorrect&&!BergerSchedule::fixed($t)){$roundGames=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));if($roundGames)$html.=self::correctionForm($round,$roundGames,MateMateService::individualByes((int)$round->id),$name,$tid,$action,MateMateService::isSingleDoubleSwiss($t),MateMateService::isSingleKnockout($t),!empty($t->ko_plan));}
            $rest=BergerSchedule::rest($t,(int)$round->round_no);
            if ($rest) $html.='<p>'.Text::_('COM_MATEMATE_RR_REST').' · '.$name($rest).' · '.Text::_('COM_MATEMATE_RR_ZERO').'</p>';
            $labels=$blocked=$decisions=$starts=$ends=[];
            $displayGames=$games;
            if ($ko && !$qualification) {
                $rg=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$round->id));
                $displayGames=[];
                foreach (SingleEngine::knockoutGroups($rg) as $i=>$group) {
                    array_push($displayGames,...$group);
                    $summary=KnockoutDuel::summary($group);
                    $decision=$summary['manual'];
                    $first=(int)$group[0]->id;
                    $winner=$summary['winner'];
                    $heading=Text::_('COM_MATEMATE_DUEL_DUEL').' '.($i+1).' · '.$name($summary['a']).' – '.$name($summary['b']);
                    foreach ($summary['stages'] as $stage=>$part) {
                        $heading.=' · '.($stage?Text::_('COM_MATEMATE_DUEL_STAGE').' '.$stage.' ':'')
                            .(($part['meta']['mode']??'')==='armageddon'?'Armageddon ':'').$part['total'];
                    }
                    if ($winner) $heading.=' · '.Text::_('COM_MATEMATE_DUEL_ADVANCES').' '.$name($winner);
                    $starts[$first]='<details class="mm-duel" data-decided="'.(int)(bool)$winner.'" data-tiebreak="'.(int)(count($summary['stages'])>1).'"'.($winner?'':' open').'><summary>'.$heading.'</summary>';
                    $ends[(int)end($group)->id]='</details>';
                    if ($decision) $decisions[$decision]=true;
                    $wait=false;
                    foreach ($group as $g) {
                        $labels[(int)$g->id]=KnockoutDuelRenderer::game($g,$i+1,$name);
                        if ($wait) $blocked[(int)$g->id]=true;
                        if ($g->result===null) $wait=true;
                    }
                }
            }
            foreach($displayGames as $g) {
                if ((int)$g->round_id!==(int)$round->id) continue;
                $html.=$starts[(int)$g->id]??'';
                $current=(string)$g->result;
                $assign=$ko && KnockoutDuel::pending(KnockoutDuel::meta($g));
                $html.='<article class="matemate-card matemate-single-game" data-game="'.(int)$g->id.'" data-open="'.(int)($current==='').'"><div><strong>'.($labels[(int)$g->id]??('Brett '.(int)$g->board_no)).'</strong> · '.($assign?'':Text::_('COM_MATEMATE_DUEL_WHITE').' ').$name((int)$g->white_id).DrawScores::label($round,(int)$g->white_id).' – '.($assign?'':Text::_('COM_MATEMATE_DUEL_BLACK').' ').$name((int)$g->black_id).DrawScores::label($round,(int)$g->black_id).'</div><p>'.MateMateService::h(SingleEngine::RESULTS[$current]??'Ergebnis offen').'</p>';
                $html.='<details><summary>'.RatingRenderer::seedLabel($t).'</summary>'
                    .($ratings[$g->white_id]??'–').' / '.($ratings[$g->black_id]??'–').'</details>';
                if (!$closed && $canCorrect && isset($decisions[(int)$g->id]) && !in_array($round->phase??'',['draft','confirmed'],true)) {
                    $meta=KnockoutDuel::meta($g);
                    $html.=self::form('single_correct',$tid,$action,$admin)
                        .'<input type="hidden" name="game_id" value="'.(int)$g->id.'">'
                        .'<input type="hidden" name="result" value="'.MateMateService::h($current).'">'
                        .'<input type="hidden" name="expected_result" value="'.MateMateService::h($current).'">'
                        .'<input type="hidden" name="duel[previous]" value="'.MateMateService::h($meta['decision']??'').'">'
                        .'<fieldset><legend>'.Text::_('COM_MATEMATE_DUEL_DECISION').'</legend>'
                        .KnockoutDuelRenderer::impact($g,$games);
                    foreach (['white','black'] as $side) {
                        if (($meta['decision']??'')===$side) continue;
                        $person=MateMateService::h(html_entity_decode(strip_tags($name((int)$g->{$side.'_id'})),ENT_QUOTES|ENT_HTML5,'UTF-8'));
                        $html.='<button type="submit" class="btn btn-primary" name="duel[decision]" value="'.$side.'">'
                            .Text::_('COM_MATEMATE_DUEL_ADVANCES').' '.$person.'</button>';
                    }
                    $html.='</fieldset></form>';
                }
                $normal=!$closed&&$canReport&&(int)$round->round_no===$reportRound;
                if (!empty($t->rule_profile) && $current!=='') $normal=false;
                $history=!$qualification&&!$closed&&!$normal&&$canCorrect&&$current!=='';
                if (!in_array($round->phase??'',['draft','confirmed'],true) && ($normal||$history) && !isset($blocked[(int)$g->id])) {
                    $html.=self::form($history?'single_correct':'single_result',$tid,$action,$admin).'<input type="hidden" name="game_id" value="'.(int)$g->id.'"><input type="hidden" name="expected_result" value="'.MateMateService::h($current).'">';
                    if (!empty($t->rule_profile)) {
                        $html.='<label>'.Text::_('COM_MATEMATE_STRICT_REASON').'<input class="form-control" name="duel[reason]" maxlength="500"'.($history?' required':'').'></label>';
                        foreach (['white','black'] as $side) $html.='<label><input type="checkbox" name="duel[withdraw_'.$side.']" value="1"> '.Text::_('COM_MATEMATE_STRICT_WITHDRAW').' '.Text::_('COM_MATEMATE_DUEL_'.strtoupper($side)).'</label>';
                    }
                    if ($ko && $history) $html.=KnockoutDuelRenderer::impact($g,$games);
                    if ($assign) $html.=KnockoutDuelRenderer::assign($g,$name,$seeds);
                    else foreach (SingleEngine::RESULTS as $code=>$label) {
                        if ($code===$current || ($ko && !$qualification && $code==='double_forfeit')) continue;
                        $html.='<button class="btn btn-sm btn-primary" type="submit" name="result" value="'.$code.'">'.MateMateService::h($label).'</button>';
                    }
                    $html.='</form>';
                }
                $html.='</article>'.($ends[(int)$g->id]??'');
            }
            foreach(MateMateService::individualByes((int)$round->id) as $bye) $html.='<div class="matemate-bye">Freilos: '.$name((int)$bye->player_id).DrawScores::label($round,(int)$bye->player_id).' – '.($ko&&!$qualification?Text::_('COM_MATEMATE_DUEL_ADVANCE'):(MateMateService::isSingleDoubleSwiss($t)?'2 Punkte':'1 Punkt')).'</div>';
            $html.=$admin&&!$management?'</div>':'</details>';
        }
        if(!$admin&&$rounds&&$pairButton!=='')$html.=$pairButton.(MateMateService::isSingleRoundRobin($t)||$ko?'':'<a class="btn btn-outline-secondary" href="#matemate-manual-'.$tid.'">Zur manuellen Paarung</a>');
        if ($canFinalize&&!$closed&&$latest>0&&!MateMateService::singleCanDraw($t)&&$ready&&(!MateMateService::isSingleKnockout($t)||count(MateMateService::singleEligibleParticipants($t))===1)) $html.=self::form('finalize_tournament',$tid,$action,true).'<button class="btn btn-success" onclick="return confirm(\'Turnier endgültig abschließen?\')">Turnier abschließen</button></form>';
        if ($closed) $html.='<p>Abgeschlossen – Ergebnisse endgültig gesperrt.</p>';
        return $html.'</section>';
    }
}
