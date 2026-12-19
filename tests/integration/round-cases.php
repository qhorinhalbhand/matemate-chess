<?php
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
    $act('publish');
    $act('start');
    try {$act('reset');return false;}catch(RuntimeException $ex){}
    S::addParticipants($tid,[$e],1);
    foreach(S::singleGames($tid) as $g) S::setSingleResult($tid,$g->id,'white','',1,true);
    S::addPointAdjustment($tid,$a,1,'first',1);
    S::addPointAdjustment($tid,$a,-0.5,'second',1);
    S::nextRound($tid);
    $later=S::singleGames($tid)[2];
    S::setSingleResult($tid,$later->id,'draw','',1,true);
    $act('reopen');
    try {$act('replace',$a,$c);return false;}catch(RuntimeException $ex){}
    $act('replace',$a,$e);
    $games=S::singleGames($tid);
    $p=array_column(S::tournamentPlayers($tid),null,'player_id')[$a];
    if(S::adjustmentTotal($p)!=0.5 || $games[0]->white_id!=$e || $games[0]->result!=='white'
        || $games[2]->id!=$later->id || $games[2]->result!=='draw')return false;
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
