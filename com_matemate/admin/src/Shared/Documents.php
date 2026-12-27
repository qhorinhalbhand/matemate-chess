<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
require_once __DIR__.'/Trf.php';

/** Private, short-lived print previews. Browser PDF preserves Unicode and local branding. */
final class Documents
{
    private static function labels(object $t):array
    {
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $labels=['K02'=>$de?'Teilnehmerliste':'Participants','K03'=>$de?'Setzliste':'Seed list',
            'K04'=>$de?'Paarungen und Ergebnisse':'Pairings and results',
            'K05'=>$de?'Zwischenstand':'Standings','K08'=>$de?'Ergebniszettel':'Result slips',
            'K11'=>$de?'Turnierausschreibung und Zeitplan':'Announcement and schedule',
            'K14'=>$de?'Notfallunterlagen erstellen':'Create emergency papers'];
        if($t->discipline==='opening') $labels['K12']=$de?'Eröffnungsstellungen':'Opening positions';
        if($t->discipline==='960') $labels['K12']='Chess960';
        if($t->status==='completed'){
            unset($labels['K05']);
            $labels['K06']=$de?'Abschlusstabelle':'Final standings';
            $labels['K07']=$de?'Preisvergabe':'Awards';
        }
        if(Trf::supported($t)) $labels['K15']='TRF16';
        return $labels;
    }

    private static function available(object $user,object $t):array
    {
        $scope=['tournament'=>(int)$t->id];
        foreach(['C01','B03','D01'] as $required) if(!Rights::allows($user,$required,$scope)) return [];
        return array_filter(self::labels($t),static fn($k)=>Rights::allows($user,$k,$scope),ARRAY_FILTER_USE_KEY);
    }

    public static function menu(object $user,object $t,string $hidden):string
    {
        $html='';
        foreach(self::available($user,$t) as $key=>$label){
            $html.='<button class="btn btn-outline-secondary" name="document" value="'.$key.'">'.$label.'</button>';
        }
        return $html?'<details><summary>PDF / TRF</summary><form method="post" target="_blank" rel="noopener" class="d-flex flex-wrap gap-2">'.$hidden.$html.'</form></details>':'';
    }

    public static function board(string $fen):string
    {
        $rows=explode('/',explode(' ',$fen)[0]);
        if(count($rows)!==8) return '';
        $icons=array_combine(str_split('KQRBNPkqrbnp'),mb_str_split('♔♕♖♗♘♙♚♛♜♝♞♟'));
        $html='<table class="board"><tbody>';
        foreach($rows as $i=>$row){
            if(!preg_match('/^[KQRBNPkqrbnp1-8]+$/D',$row)) return '';
            $cells=preg_replace_callback('/[1-8]/',fn($m)=>str_repeat(' ',(int)$m[0]),$row);
            if(strlen($cells)!==8) return '';
            $html.='<tr><th>'.(8-$i).'</th>';
            foreach(str_split($cells) as $piece) $html.=isset($icons[$piece])?'<td data-print-piece="'.$piece.'">'.$icons[$piece].'</td>':'<td></td>';
            $html.='</tr>';
        }
        return $html.'</tbody><tfoot><tr><th></th><th>'.implode('</th><th>',range('a','h')).'</th></tr></tfoot></table>';
    }

    public static function send(object $app,object $post):void
    {
        $id=$post->getInt('return_id');
        $t=S::tournament($id);
        $key=$post->getCmd('document');
        $label=$t?(self::available($app->getIdentity(),$t)[$key]??null):null;
        if(!$label) throw new \RuntimeException('Access denied',403);
        $players=array_column(S::tournamentPlayers($id,$t),null,'player_id');
        $rounds=S::rounds($id);
        $trf=$key==='K15';
        if($trf){
            $byes=[];
            foreach($rounds as $r) $byes[$r->round_no]=array_column(S::individualByes((int)$r->id),'player_id');
            $db=S::db();
            $links=$db->setQuery('SELECT l.player_id,l.external_id FROM #__matemate_catalog_links l INNER JOIN #__matemate_tournament_players p ON p.player_id=l.player_id WHERE p.tournament_id='.$id.' AND l.source='.$db->quote('fide'))->loadObjectList();
            $output=Trf::build($t,$players,S::standings($id),S::singleGames($id),$byes,array_column($links,'external_id','player_id'));
            $app->setHeader('Content-Disposition','attachment; filename="MateMate-'.$id.'.trf"',true);
        } else {
            $output=self::page($t,$key,$label,$players,$rounds);
        }
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->setHeader('Content-Type',$trf?'text/plain; charset=us-ascii':'text/html; charset=UTF-8',true);
        $app->setHeader('X-Robots-Tag','noindex, noarchive',true);
        $app->sendHeaders();
        echo $output;
        $app->close();
    }

    private static function page(object $t,string $key,string $label,array $players,array $rounds):string
    {
        $id=(int)$t->id;
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $all=$key==='K14';
        $names=[];
        foreach($players as $pid=>$p) $names[$pid]=S::h(trim($p->snapshot_first.' '.$p->snapshot_last));
        $name=static fn($pid)=>$names[$pid]??'–';
        $title=S::h($t->title);
        $html='<!doctype html><html lang="'.($de?'de':'en').'"><meta charset="utf-8"><title>'.$title.' · '.$label.'</title>
<style>@page{size:A4;margin:14mm;@bottom-center{content:counter(page)" / "counter(pages)}}
body{max-width:185mm;margin:auto;color:black;background:white;font:10pt/1.35 system-ui;overflow-wrap:anywhere}
img{max-width:44mm;max-height:17mm}h1{font-size:17pt}h2,h3{break-after:avoid}
table{width:100%;border-collapse:collapse;margin-bottom:4mm}th,td{border:1px solid #999;padding:1.5mm;text-align:left}
thead{display:table-header-group}tr,.board{break-inside:avoid}
.board svg{width:8mm;height:8mm;vertical-align:middle}.board{width:85mm;table-layout:fixed}.board td,.board th{text-align:center;padding:0;height:9mm}.board td{font:18pt serif}
.board tr:nth-child(odd) td:nth-child(odd),.board tr:nth-child(even) td:nth-child(even){background:#bbb;print-color-adjust:exact}
@media print{nav{display:none}}</style><body><nav>'.($de?'Drucken / Als PDF speichern':'Print / Save as PDF').' · Ctrl+P</nav>'
            .'<script defer src="'.S::h(\Joomla\CMS\Uri\Uri::root().'media/com_matemate/js/diagram.js?v='.ReleaseInfo::VERSION).'"></script>'
            .Branding::frontend('header').'<h1>'.$title.' · '.$label.'</h1>'.Venues::html($t)
            .'<p>'.S::h(DisplayDate::compact($t->event_date).' · '.$t->discipline.' · '.$t->time_control).' · '.gmdate(DisplayDate::format().' H:i').' UTC</p>';
        if($all || $key==='K11') $html.=OpeningBook::commentHtml($t).PlayingDays::summary($t);
        if($all || in_array($key,['K02','K03'],true)){
            $order=json_decode($t->rr_start_order??'[]',true) ?: array_keys($players);
            $numbers=array_flip($order);
            $html.='<table><thead><tr><th>#</th><th>Name</th><th>'.RatingRenderer::seedLabel($t).'</th><th>Status</th></tr></thead><tbody>';
            if($key==='K02') asort($names,SORT_NATURAL|SORT_FLAG_CASE);
            foreach($names as $pid=>$text){
                $out=Withdrawal::state($t,$pid);
                $html.='<tr><td>'.(isset($numbers[$pid])?$numbers[$pid]+1:'–').'</td><td>'.$text.'</td><td>'.S::h(RatingRenderer::seedValue($t,$players[$pid])).'</td><td>'
                    .($out?($de?'Rücktritt R':'Withdrawn R').$out['from']:($players[$pid]->tournament_active?'✓':'Pause')).'</td></tr>';
            }
            $html.='</tbody></table>';
        }
        if($all || in_array($key,['K05','K06'],true)){
            $html.=RankingView::header($t);
            foreach(S::standings($id) as $row){
                $who=isset($row->player)?$name($row->player->player_id):S::h($row->team_name??'');
                $html.=RankingView::row(Ranking::config($t),$row,$who);
            }
            $html.='</tbody></table></div></section>';
        }
        if($key==='K07') $html.=PrizeEngine::render($t,$name);
        if($all || in_array($key,['K04','K08','K12'],true)){
            $single=S::isSingle($t);
            $games=$single?S::singleGames($id):S::matches($id);
            foreach($rounds as $r){
                $no=(int)$r->round_no;
                $html.='<h2>'.($de?'Runde ':'Round ').$no.'</h2>';
                $number=Chess960::published($t,$no);
                if($number!==null) $html.='<h3>Chess960 #'.$number.'</h3>'.self::board(Chess960::board($number));
                if ($t->discipline==='opening') {
                    $board=OpeningDisplay::data(OpeningPlan::snapshot($t,$r));
                    if ($board) $html.=OpeningDisplay::figure($board,true);
                }
                if($key==='K12') continue;
                $html.='<table><thead><tr><th>#</th><th>'.($single?($de?'Weiß':'White'):'A').'</th><th>'.($single?($de?'Schwarz':'Black'):'B').'</th><th>'.($de?'Ergebnis':'Result').'</th></tr></thead><tbody>';
                foreach($games as $g){
                    if($g->round_id!=$r->id) continue;
                    if($single){
                        $a=$name($g->white_id);$b=$name($g->black_id);
                        $score=SingleEngine::RESULTS[$g->result??'']??'';
                    }else{
                        $a=$name($g->t1p1).' / '.$name($g->t1p2);
                        $b=$name($g->t2p1).' / '.$name($g->t2p2);
                        $score=$g->winner_team_id?($g->winner_team_id==$g->team1_id?'1:0':'0:1').($g->forfeit?' *':''):'';
                    }
                    $html.='<tr><td>'.(int)($g->board_no??$g->match_no).'</td><td>'.$a.'</td><td>'.$b.'</td><td>'.($score===''||$key==='K08'?'___ : ___':$score).'</td></tr>';
                }
                $html.='</tbody></table>';
                foreach([...S::individualByes((int)$r->id),...S::byes((int)$r->id)] as $bye)
                    $html.='<p>'.($de?'Freilos':'Bye').' · '.(isset($bye->player_id)?$name($bye->player_id):$name($bye->player1_id).' / '.$name($bye->player2_id)).'</p>';
            }
        }
        if($all) $html.='<p>'.($de?'Vor der nächsten Auslosung Ergebnisse, Farben, Gegner und Freilose abgleichen. Manuelle Paarungen dokumentieren. Keine FIDE-Garantie.':'Verify results, colours, opponents and byes before pairing. Record manual draws. No FIDE guarantee.').'</p>';
        return $html.'</body></html>';
    }
}
