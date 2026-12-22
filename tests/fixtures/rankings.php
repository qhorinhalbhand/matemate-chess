<?php
use MateMate\Component\MateMate\Administrator\Shared\{MateMateService as S,Ranking,SeriesService};
use MateMate\Component\MateMate\Administrator\Service\AdminRenderer;
use Joomla\CMS\Factory;

check('RC3 ranking persistence, confirmation, immutable pairings and final lock',function()use($ids,$renderer){
    $tid=S::createTournament(['title'=>'Ranking','format'=>'single_swiss','rounds'=>1,'published'=>1],1);
    $revision=fn()=>hash('sha256',S::tournament($tid)->ranking_config);
    S::setRanking($tid,['points'=>'active','sb'=>'info'],false,1,$revision());
    $pair=array_slice($ids,0,2);
    S::addParticipants($tid,$pair);
    S::nextRound($tid,false,0,'manual',[$pair]);
    $g=S::singleGames($tid)[0];
    S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    $games=S::singleGames($tid);
    $new=['black_wins'=>'active','points'=>'info'];
    $rev=$revision();
    try {S::setRanking($tid,$new,false,1,$rev);return false;}catch(RuntimeException $e){}
    S::setRanking($tid,$new,true,1,$rev);
    try {S::setRanking($tid,['points'=>'active'],true,1,$rev);return false;}catch(RuntimeException $e){}
    if (S::singleGames($tid)!=$games || array_column(S::standings($tid),'rank')!==[1,1]) return false;
    $saved=json_decode(S::tournament($tid)->ranking_config,true);
    if ($saved['log'][1]['old']['active']!==['points'] || $saved['log'][1]['new']['active']!==['black_wins']) return false;
    $rights=Factory::$rights;
    Factory::$rights=['*'];
    try {
        $admin=new AdminRenderer();
        foreach ([$admin->renderManagement($tid),$admin->render('tournaments',$tid),$renderer->render('tournament',$tid)] as $html) {
            if (!str_contains($html,'<th>COM_MATEMATE_RANK_BLACK_WINS</th>')||!str_contains($html,'COM_MATEMATE_RANK_INFO')) return false;
        }
    } finally {Factory::$rights=$rights;}
    S::finalizeTournament($tid);
    try { S::setRanking($tid,['points'=>'active'],true,1,$revision());return false; } catch(RuntimeException $e) {}
    S::setTournamentFlag($tid,'archived',1);
    try { S::setRanking($tid,['points'=>'active'],true,1,$revision());return false; } catch(RuntimeException $e) {}
    $series=SeriesService::save(0,'RC3 cup',1,0,0,'10,5',true,['first','total']);
    SeriesService::link($series,$tid);
    $summary=SeriesService::results($series,true);
    return $summary['series']->ranking_order==='first,total'
        && array_column($summary['rows'],'total')===[10,10]
        && array_column($summary['rows'],'rank')===[1,1]
        && Ranking::config(S::tournament($tid))['active']===['black_wins'];
});
check('RC3 legacy fallback and isolated team or MonsterDYP criteria',function()use($ids,$db){
    foreach (['swiss_fixed','monster_dyp'] as $format) {
        $tid=S::createTournament(['title'=>'Team ranks','format'=>$format,'rounds'=>1,'rating_mode'=>'unrated'],1);
        $db->sql('UPDATE #__matemate_tournaments SET ranking_config=NULL WHERE id=?',[$tid]);
        if (Ranking::config(S::tournament($tid))['active']!==Ranking::STANDARD) return false;
        S::addParticipants($tid,array_slice($ids,0,4));
        seedMatches($tid,array_slice($ids,0,2),array_slice($ids,2,2),[true]);
        S::setRanking($tid,['sb'=>'active','points'=>'info'],true,1,hash('sha256',''));
        $rows=S::standings($tid);
        if (count($rows)!==($format==='swiss_fixed'?2:4) || array_unique(array_column($rows,'rank'))!==[1]) return false;
    }
    return true;
});
check('RC3 Swiss next draw and ratings are independent of ranking order',function()use($ids){
    $players=array_slice($ids,0,4);
    $before=array_map([S::class,'player'],$players);
    $boards=[];
    foreach ([false,true] as $custom) {
        $tid=S::createTournament(['title'=>'Swiss comparison','format'=>'single_swiss','rounds'=>2],1);
        S::addParticipants($tid,$players);
        S::nextRound($tid,false,0,'manual',array_chunk($players,2));
        foreach(S::singleGames($tid) as $game) S::setSingleResult($tid,(int)$game->id,'white','',1,true);
        if ($custom) {
            S::setRanking($tid,['black_wins'=>'active'],true,1,hash('sha256',S::tournament($tid)->ranking_config));
            if (array_column(S::standings($tid),'rank')!==[1,1,1,1]) return false;
        }
        S::nextRound($tid);
        $boards[]=array_map(fn($g)=>[$g->white_id,$g->black_id],S::singleGames($tid));
    }
    return $boards[0]===$boards[1] && count($boards[0])===4 && array_map([S::class,'player'],$players)==$before;
});
check('RC2 unconfigured events retain the original individual prize allocation',function()use($ids,$db){
    $tid=S::createTournament(['title'=>'RC2 cup','format'=>'single_swiss','rounds'=>1],1);
    $db->sql('UPDATE #__matemate_tournaments SET ranking_config=NULL WHERE id=?',[$tid]);
    S::addParticipants($tid,array_slice($ids,0,4));
    S::nextRound($tid);
    foreach (S::singleGames($tid) as $game) S::setSingleResult($tid,(int)$game->id,'draw','',1,true);
    S::finalizeTournament($tid);
    $prizes=json_decode(S::tournament($tid)->prize_results,true);
    return array_column($prizes,'player_id')===array_slice($ids,0,3);
});

check('RC3 setup saves clocks and starts Rapid, youth Blitz and Monster-DYP',static function()use($ids) {
    while (count($ids)<8) $ids[]=S::savePlayer(['first_name'=>'Setup','last_name'=>'Player'.count($ids),'active'=>1]);
    foreach (['rapid'=>'10+3','blitz'=>'3+2','tandem'=>'5+0'] as $discipline=>$clock) {
        $single=$discipline!=='tandem';
        $id=S::createTournament(['title'=>'Setup '.$discipline,'format'=>$single?'single_swiss':'monster_dyp',
            'tournament_type'=>$single?'single':'tandem','discipline'=>$discipline,'event_date'=>'2092-06-05',
            'age_group'=>$discipline==='blitz'?18:'','event_time'=>'23:45','registration_minutes'=>30,
            'rounds'=>$single?5:7,'time_control'=>$clock,'rating_mode'=>'unrated',
            'ranking'=>['points'=>'active','sb'=>'active','buchholz'=>'info']],1);
        $t=S::tournament($id);
        if ($t->time_control!==$clock || (int)$t->rounds!==($single?5:7) ||
            Ranking::config($t)['active']!==['points','sb'] || $discipline!==$t->discipline) return false;
        if ($discipline==='blitz' && (int)$t->age_group!==18) return false;
        S::addParticipants($id,array_slice($ids,0,8));
        S::nextRound($id);
        if (!($single?S::singleGames($id):S::matches($id))) return false;
    }
    return true;
});
