<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

check('Consolation admits only eliminated entrants, supports late entry and protects the main bracket',function()use($ids){
    [$a,$b,$c,$d]=array_slice($ids,0,4);
    $tid=S::createTournament(['title'=>'Cup','format'=>'single_ko'],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    [$first,$second]=S::singleGames($tid);
    S::setSingleResult($tid,(int)$first->id,'white','',1,true);
    try {S::createConsolation($tid,'rolling',3,1); return false;} catch(RuntimeException $expected){}
    S::setSingleResult($tid,(int)$second->id,'white','',1,true);
    $child=S::createConsolation($tid,'rolling',3,1);
    try {S::createConsolation($tid,'ko',3,1); return false;} catch(RuntimeException $expected){}
    try {S::addParticipants($child,[$a]); return false;} catch(RuntimeException $expected){}
    if (S::addParticipants($child,[$b,$d])!==2 || S::tournament($child)->published) return false;
    try {S::setSingleResult($tid,(int)$first->id,'black','white',1,true); return false;} catch(RuntimeException $expected){}
    S::nextRound($child,false,0);
    $game=S::singleGames($child)[0];
    S::setSingleResult($child,(int)$game->id,'white','',1,true);
    S::nextRound($tid,false,1);
    $final=S::singleGames($tid)[2];
    S::setSingleResult($tid,(int)$final->id,'white','',1,true);
    $late=(int)$final->black_id;
    if (S::addParticipants($child,[$late],1)!==1) return false;
    $entry=array_column(S::tournamentPlayers($child),'entry_round','player_id');
    return (int)$entry[$late]===2 && count(S::singleGames($tid))===3 && (int)S::standings($tid)[0]->player->player_id===(int)$final->white_id;
});

check('Consolation reserves bronze contenders and a separate KO cannot alter main standings',function()use($ids){
    [$a,$b,$c,$d]=array_slice($ids,0,4);
    $tid=S::createTournament(['title'=>'Cup','format'=>'single_ko','ko_rules'=>['placements'=>'3']],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    if (S::eliminatedPlayers(S::tournament($tid))) return false;
    S::nextRound($tid,false,1);
    foreach (array_slice(S::singleGames($tid),2) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    S::finalizeTournament($tid);
    $before=serialize(S::standings($tid));
    $child=S::createConsolation($tid,'ko',5,1);
    S::addParticipants($child,[$b,$d]);
    S::nextRound($child,false,0);
    S::setSingleResult($child,(int)S::singleGames($child)[0]->id,'black','',1,true);
    S::finalizeTournament($child);
    return S::tournament($child)->format==='single_ko' && serialize(S::standings($tid))===$before;
});
