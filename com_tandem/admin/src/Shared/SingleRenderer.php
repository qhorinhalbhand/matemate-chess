<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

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
    private static function drawControls(int $tid,int $latest,string $action,bool $admin,array $participants,callable $name): array
    {
        $hidden='<input type="hidden" name="expected_rounds" value="'.$latest.'">';
        $auto=self::form('generate_round',$tid,$action,$admin).$hidden
            .'<label>Paarungsmodus <select class="form-select form-select-sm" name="pairing_mode"><option value="swiss">Schweizer System</option><option value="random">Zufall (ohne Wiederholungen)</option></select></label>'
            .'<button class="btn btn-primary" type="submit">'.($latest?'Nächste Runde auslosen':'Erste Runde auslosen').'</button></form>';
        $options='<option value="">Spieler auswählen</option>';
        foreach($participants as $p){$id=(int)$p->player_id;$options.='<option value="'.$id.'">'.TandemService::h(html_entity_decode(strip_tags($name($id)),ENT_QUOTES|ENT_HTML5,'UTF-8')).'</option>';}
        $manual='<details class="mb-3"><summary>Runde manuell paaren</summary><p>Alle aktiven Spieler einmal einsetzen, keine Wiederholung früherer Gegner. Weiß und Schwarz werden wie gewählt gespeichert. Bei ungerader Zahl ein Freilos unter den Teilnehmern mit den wenigsten bisherigen Freilosen oder kampflosen Siegen wählen. Farbpräferenzen können manuell übersteuert werden.</p>'
            .self::form('generate_round',$tid,$action,$admin).$hidden.'<input type="hidden" name="pairing_mode" value="manual"><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Brett</th><th>Weiß</th><th>Schwarz</th></tr></thead><tbody>';
        for($i=0;$i<intdiv(count($participants),2);$i++){
            $manual.='<tr><td>'.($i+1).'</td>';
            foreach([0=>'Weiß',1=>'Schwarz'] as $side=>$label)$manual.='<td><select required class="form-select" aria-label="Brett '.($i+1).' '.$label.'" name="manual_pairs['.$i.']['.$side.']">'.$options.'</select></td>';
            $manual.='</tr>';
        }
        $manual.='</tbody></table></div>';
        if(count($participants)%2)$manual.='<label>Freilos <select class="form-select" required name="manual_bye">'.$options.'</select></label>';
        $manual.='<button class="btn btn-primary" type="submit">Manuelle Paarungen speichern</button></form></details>';
        return [$auto,$manual];
    }

    public static function games(object $t,callable $name,string $action,bool $admin,bool $canReport,bool $canCorrect,bool $canPair,bool $canFinalize): string
    {
        $tid=(int)$t->id; $rounds=TandemService::rounds($tid); $games=TandemService::singleGames($tid);
        $closed=$t->status==='completed'; $latest=count($rounds); $ready=!$rounds||end($rounds)->status==='completed';
        $html='<section class="tandem-section"><h3>Tabelle</h3><div class="tandem-table-wrap table-responsive"><table class="tandem-table table"><thead><tr><th>Platz</th><th>Spieler</th><th>Punkte</th><th>Buchholz</th><th>Sonneborn-Berger</th></tr></thead><tbody>';
        foreach(TandemService::standings($tid) as $r) {
            $html.='<tr><td>'.$r->rank.'</td><td>'.$name((int)$r->player->player_id).(!(int)$r->player->tournament_active?' <small>(pausiert)</small>':'').'</td><td>'.TandemService::h($r->points).'</td><td>'.number_format($r->buchholz,2,',','.').'</td><td>'.number_format($r->sb,2,',','.').'</td></tr>';
        }
        $html.='</tbody></table></div></section><section class="tandem-section"><h3>Runden und Ergebnisse</h3><p class="small">Vereinsmodus: keine FIDE-zertifizierte Paarung. Freilose und kampflose Partien tragen nicht direkt zu Buchholz oder Sonneborn-Berger bei.</p>';
        $pairButton='';
        if (!$closed && $canPair) {
            $active=array_values(array_filter(TandemService::tournamentPlayers($tid),static fn($p)=>(int)$p->tournament_active===1));
            $problem=count($active)<2?'Mindestens zwei aktive Teilnehmer werden benötigt.':($rounds?null:TandemService::startProblem($t,count($active),0));
            if ($problem) $html.='<p>'.TandemService::h($problem).'</p>';
            elseif (!$ready) $html.='<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($latest<(int)$t->rounds) {[$pairButton,$manual]=self::drawControls($tid,$latest,$action,$admin,$active,$name);$html.=$pairButton.$manual;}
        }
        foreach ($rounds as $round) {
            $html.=$admin?'<div class="tandem-round"><h4>Runde '.(int)$round->round_no.'</h4>':'<details class="tandem-round"'.((int)$round->round_no===$latest?' open':'').'><summary>Runde '.(int)$round->round_no.'</summary>';
            foreach($games as $g) {
                if ((int)$g->round_id!==(int)$round->id) continue;
                $current=(string)$g->result;
                $html.='<article class="tandem-card"><div><strong>Brett '.(int)$g->board_no.'</strong> · Weiß: '.$name((int)$g->white_id).' – Schwarz: '.$name((int)$g->black_id).'</div><p>'.TandemService::h(SingleEngine::RESULTS[$current]??'Ergebnis offen').'</p>';
                $normal=!$closed&&$canReport&&(int)$round->round_no===$latest;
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
            foreach(TandemService::individualByes((int)$round->id) as $bye) $html.='<div class="tandem-bye">Freilos: '.$name((int)$bye->player_id).' – 1 Punkt</div>';
            $html.=$admin?'</div>':'</details>';
        }
        if(!$admin&&$rounds)$html.=$pairButton;
        if ($canFinalize&&!$closed&&$latest===(int)$t->rounds&&$ready) $html.=self::form('finalize_tournament',$tid,$action,true).'<button class="btn btn-success" onclick="return confirm(\'Turnier endgültig abschließen?\')">Turnier abschließen</button></form>';
        if ($closed) $html.='<p>Abgeschlossen – Ergebnisse endgültig gesperrt.</p>';
        return $html.'</section>';
    }
}
