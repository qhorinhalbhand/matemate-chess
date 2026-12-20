<?php
require __DIR__.'/edit-cases.php';
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
check('Replacement in round one, later games and independent adjustments', function() use ($ids) {
    [$a,$b,$c,$d,$e]=$ids;
    $tid=S::createTournament(['title'=>'Substitution','format'=>'single_swiss','rounds'=>3],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    $rid=S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]],0,true,true);
    $act=static function($op,$old=0,$new=0) use($tid,$rid){
        S::roundAction($tid,$rid,$op,S::roundRevision($tid,$rid),$old,$new,1);
    };
    if (S::visibleRounds($tid)) return false;
    $rev=S::roundRevision($tid,$rid);
    $act('publish');
    try {S::roundAction($tid,$rid,'reset',$rev,0,0,1);return false;}catch(RuntimeException $ex){}
    $act('start');
    try {$act('reset');return false;}catch(RuntimeException $ex){}
    S::addParticipants($tid,[$e],1);
    if(array_column(S::tournamentPlayers($tid),null,'player_id')[$e]->entry_round!=2)return false;
    foreach(S::singleGames($tid) as $g) S::setSingleResult($tid,$g->id,'white','',1,true);
    S::addPointAdjustment($tid,$a,1,'first',1);
    S::addPointAdjustment($tid,$a,-0.5,'second',1);
    S::nextRound($tid);
    $later=S::singleGames($tid)[2];
    S::setSingleResult($tid,$later->id,'draw','',1,true);
    $act('confirm');
    if(S::roundPhase(S::rounds($tid)[0])!=='confirmed') return false;
    try {$act('replace',$a,$e);return false;}catch(RuntimeException $ex){}
    $act('reopen');
    try {$act('replace',$a,$c);return false;}catch(RuntimeException $ex){}
    $act('replace',$a,$e);
    $games=S::singleGames($tid);
    $p=array_column(S::tournamentPlayers($tid),null,'player_id')[$a];
    if(S::adjustmentTotal($p)!=0.5 || $games[0]->white_id!=$e || $games[0]->result!=='white'
        || $games[2]->id!=$later->id || $games[2]->result!=='draw')return false;
    $row=S::tournamentStandingForPlayer($tid,$e);
    $opponent=S::tournamentStandingForPlayer($tid,$b);
    if ($row->wins!=1 || $row->sb!=$opponent->points || $row->buchholz<$opponent->points) return false;
    $rev=S::adjustmentRevision($p);
    S::removeAdjustment($tid,$a,0,$rev);
    try {S::removeAdjustment($tid,$a,0,$rev);return false;}catch(RuntimeException $ex){}
    $p=array_column(S::tournamentPlayers($tid),null,'player_id')[$a];
    if(S::adjustmentTotal($p)!=-0.5)return false;
    S::removeAdjustment($tid,$a,0,S::adjustmentRevision($p));
    return S::adjustmentList(array_column(S::tournamentPlayers($tid),null,'player_id')[$a])===[];
});
check('Reset removes only unstarted round data, preserves corrections and permits redraw',function()use($ids){
    foreach(['single_swiss','monster_dyp'] as $format){
        $tid=S::createTournament(['title'=>'Rollback','format'=>$format,'rounds'=>2,'rating_mode'=>'unrated'],1);
        S::addParticipants($tid,array_slice($ids,0,5));
        $rid=S::nextRound($tid,false,0,'swiss',[],0,true,true);
        S::addPointAdjustment($tid,$ids[0],1,'keep',1);
        S::roundAction($tid,$rid,'reset',S::roundRevision($tid,$rid),0,0,1);
        if(S::rounds($tid)||S::matches($tid)||S::singleGames($tid)||S::individualByes($rid))return false;
        S::addParticipants($tid,[$ids[5]],0);
        S::nextRound($tid);
        if(S::adjustmentTotal(array_column(S::tournamentPlayers($tid),null,'player_id')[$ids[0]])!=1)return false;
    }
    return true;
});
check('Team correction moves complete sides and preserves winner side, individual DYP corrections stay local',function()use($ids){
    for($i=0;$i<4;$i++) $ids[]=S::savePlayer(['first_name'=>'Side'.$i,'last_name'=>'Extra'.substr(hash('sha256',implode(',',$ids)),0,6),'active'=>1]);
    foreach (['swiss_fixed','monster_dyp'] as $format) {
        $tid=S::createTournament(['title'=>'Teams','format'=>$format,'rounds'=>2,'rating_mode'=>'unrated'],1);
        S::addParticipants($tid,array_merge(array_slice($ids,0,4),array_slice($ids,-4)));
        if ($format==='swiss_fixed') {
            foreach(array_chunk(array_slice($ids,-4),2) as [$x,$y]) S::createFixedTeam($tid,$x,$y);
            S::createFixedTeam($tid,$ids[0],$ids[1]);
            S::createFixedTeam($tid,$ids[2],$ids[3]);
        }
        $rid=S::nextRound($tid);
        $m=S::matches($tid)[0];
        S::setMatchResult($m->id,$m->team1_id,1,true,$tid);
        S::addParticipants($tid,[$ids[4],$ids[5]],1);
        $rev=S::roundRevision($tid,$rid);
        if ($format==='swiss_fixed') {
            $new=S::createFixedTeam($tid,$ids[4],$ids[5]);
            S::roundAction($tid,$rid,'team',$rev,$m->team1_id,$new,1);
            $after=S::matches($tid)[0];
            if($after->team1_id!=$new || $after->winner_team_id!=$new) return false;
        } else {
            S::roundAction($tid,$rid,'replace',$rev,$m->t1p1,$ids[4],1);
            $after=S::matches($tid)[0];
            if($after->t1p1!=$ids[4]||$after->winner_team_id!=$m->team1_id)return false;
        }
        if($after->forecast!==null||!str_contains($after->result_log,'original_forecast'))return false;
    }
    return true;
});
check('A withdrawn rated draw releases its own reservations and can start again',function()use($ids){
    $tid=S::createTournament(['title'=>'Reserve','format'=>'single_swiss','discipline'=>'960','rounds'=>1,'rating_mode'=>'auto'],1);
    $fresh=[];foreach(range(1,4) as $i) $fresh[]=S::savePlayer(['first_name'=>'Reserved'.$i,'last_name'=>'Fixture','active'=>1]);
    S::addParticipants($tid,$fresh);
    $rid=S::nextRound($tid,false,0,'swiss',[],0,true,true);
    S::roundAction($tid,$rid,'reset',S::roundRevision($tid,$rid),0,0,1);
    S::nextRound($tid);
    foreach(S::singleGames($tid) as $g) S::setSingleResult($tid,$g->id,'draw','',1,true);
    S::finalizeTournament($tid);
    return S::tournament($tid)->status==='completed';
});
