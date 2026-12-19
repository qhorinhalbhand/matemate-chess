<?php
use MateMate\Component\MateMate\Administrator\Service\AdminRenderer;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Site\Service\SiteRenderer;

foreach ([
    ['classic','dwz','DWZ',1210], ['classic','elo','Klassik-ELO',1320],
    ['rapid','dwz','Rapid-ELO',1430], ['blitz','dwz','Blitz-ELO',1540],
    ['960','dwz','Chess960-ELO',1650], ['tandem','dwz','Tandem-ELO',1760],
] as [$discipline,$source,$label,$value]) {
    check("Registration preview, seed order and saved prize for $label", static function () use ($db,$discipline,$source,$label,$value) {
        $profile=['first_name'=>'Seed','last_name'=>'Zulu','active'=>1,'dwz'=>1210,'elo'=>1320,
            'rapid_elo'=>1430,'blitz_elo'=>1540,'chess960_elo'=>1650,'tandem_elo'=>1760];
        $targetField=['classic'=>$source==='elo'?'elo':'dwz','rapid'=>'rapid_elo','blitz'=>'blitz_elo',
            '960'=>'chess960_elo','tandem'=>'tandem_elo'][$discipline];
        foreach (['dwz','elo','rapid_elo','blitz_elo','chess960_elo','tandem_elo'] as $field) {
            if ($field!==$targetField) $profile[$field]=2500;
        }
        $top=S::savePlayer($profile);
        $under=S::savePlayer(['last_name'=>'Alpha']+[$targetField=>1010]+$profile);
        $db->sql('UPDATE #__matemate_players SET chess960_elo=0 WHERE id=?',[$top]);
        $tid=S::createTournament(['title'=>'Entry '.$label,'format'=>$discipline==='tandem'?'monster_dyp':'single_swiss',
            'discipline'=>$discipline,'pairing_source'=>$source,'published'=>1,'rounds'=>1,'rating_mode'=>'unrated','nickname_only'=>2,
            'prizes'=>['rating1'=>14,'rating1_limit'=>$value,'rating_source'=>$source]],1);
        $admin=new AdminRenderer();
        $html=$admin->render('tournaments',$tid);
        if (!str_contains($html,'<th scope="col">'.$label.'</th>')
            || !preg_match('~<tr data-player="'.$top.'"[^>]* data-rating="'.$value.'"[^>]*>(.*?)</tr>~su',$html,$row)
            || !str_contains($row[1],'name="player_ids[]" value="'.$top.'"> Seed Zulu')
            || !str_ends_with($row[1],'<td>'.$value.'</td>')) return false;
        S::addParticipants($tid,[$under,$top]);
        foreach ([$admin->render('tournaments',$tid),(new SiteRenderer())->render('tournament',$tid)] as $html) {
            $list=substr($html,strpos($html,$label.' bei Anmeldung'));
            if (!str_contains($list,$label.' bei Anmeldung') || !str_contains($list,'>'.$value.'</td>')
                || strpos($list,'Zulu')===false || strpos($list,'Alpha')===false || strpos($list,'Zulu')>strpos($list,'Alpha')) return false;
        }
        if ($discipline==='tandem') {
            $others=[]; foreach (['Beta','Gamma'] as $name) $others[]=S::savePlayer(['last_name'=>$name,'tandem_elo'=>2500]+$profile);
            S::addParticipants($tid,$others);
        }
        S::nextRound($tid);
        if ($discipline==='tandem') {
            $m=S::matches($tid)[0]; S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
        } else {
            $g=S::singleGames($tid)[0]; S::setSingleResult($tid,(int)$g->id,$g->white_id==$top?'white':'black','',1,true);
        }
        S::finalizeTournament($tid);
        $award=json_decode(S::tournament($tid)->prize_results,true)[0];
        return in_array($award['player_id'], $discipline==='tandem'?[$under,$top]:[$top],true);
    });
}

check('Equal seeds use surname, first name and ID, missing rapid stays missing and uses default seed', static function () {
    $tid=S::createTournament(['title'=>'Rapid tie','format'=>'single_swiss','discipline'=>'rapid','published'=>1],1);
    $ids=[];
    foreach ([['Ada','Zebra',1700],['Berta','Alpha',1700],['Anton','Alpha',1700],['Missing','Aardvark',0],['Anton','Alpha',1700]] as [$first,$last,$rating]) {
        $ids[]=S::savePlayer(['first_name'=>$first,'last_name'=>$last,'rapid_elo'=>$rating,'active'=>1]);
    }
    S::addParticipants($tid,array_reverse($ids));
    S::savePlayer(['first_name'=>'Missing','last_name'=>'Aardvark','rapid_elo'=>2500,'active'=>1],$ids[3]);
    $rows=S::tournamentPlayers($tid,S::tournament($tid));
    if (array_map('intval',array_column($rows,'player_id'))!==[$ids[2],$ids[4],$ids[1],$ids[0],$ids[3]]) return false;
    foreach ([(new AdminRenderer())->render('tournaments',$tid),(new SiteRenderer())->render('tournament',$tid)] as $html) {
        if ($rows[4]->entry_rapid_elo!=0 || !str_contains($html,'<td>1200 · COM_MATEMATE_SEED_DEFAULT')) return false;
    }
    return true;
});

check('Tournament seed, manual correction, audit, frozen entry and historical lock',static function()use($db){
    $pid=S::savePlayer(['first_name'=>'Rapid','last_name'=>'Fallback','active'=>1,'dwz'=>1600]);
    $tid=S::createTournament(['title'=>'Rapid','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1],1);
    S::addParticipants($tid,[$pid]);
    $entry=S::tournamentPlayers($tid)[0];
    if ($entry->seed_source!=='dwz' || $entry->seed_rating!=1600 || $entry->entry_rapid_elo!=0) return false;
    $db->sql('UPDATE #__matemate_players SET dwz=2200 WHERE id=?',[$pid]);
    S::changeSeed($tid,['mode'=>'discipline'],0,'',1);
    if (S::tournamentPlayers($tid)[0]->seed_source!=='missing') return false;
    S::changeSeed($tid,[],$pid,'1300',1);
    $entry=S::tournamentPlayers($tid)[0];
    if ($entry->seed_source!=='manual' || $entry->seed_rating!=1300 || count(json_decode($entry->seed_audit,true))!==2) return false;
    S::changeSeed($tid,['mode'=>'auto'],0,'',1);
    if (S::tournamentPlayers($tid)[0]->seed_rating!=1600 || S::player($pid)->rapid_elo!=0) return false;
    $db->sql("UPDATE #__matemate_tournaments SET status='completed' WHERE id=?",[$tid]);
    try { S::changeSeed($tid,[],$pid,'1500',1); return false; }
    catch (RuntimeException) { return S::tournamentPlayers($tid)[0]->seed_rating==1600; }
});
