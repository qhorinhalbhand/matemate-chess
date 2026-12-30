<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

check('Manual tie requires correction rights, persists a draw without extra game',function()use($ids){
    $tid=S::createTournament(['title'=>'Decision','format'=>'single_ko','ko_rules'=>['stages'=>[['mode'=>'decision']]]],1);
    S::addParticipants($tid,array_slice($ids,0,2));
    S::nextRound($tid,false,0);
    $g=S::singleGames($tid)[0];
    S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
    $decision=['decision'=>'white'];
    try {S::setSingleResult($tid,(int)$g->id,'draw','draw',1,true,false,$decision); return false;} catch(RuntimeException $expected){}
    for ($i=0;$i<2;$i++) S::setSingleResult($tid,(int)$g->id,'draw','draw',1,true,true,$decision);
    $games=S::singleGames($tid);
    return count($games)===1 && $games[0]->result==='draw' && $games[0]->ko_winner==$g->white_id && S::rounds($tid)[0]->status==='completed';
});
check('Winner swap updates pending final and bronze once, then protects played final',function()use($ids){
    [$a,$b,$c,$d]=array_slice($ids,0,4);
    $tid=S::createTournament(['title'=>'Correction','format'=>'single_ko','ko_rules'=>['placements'=>'3']],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    [$first,$second]=S::singleGames($tid);
    foreach ([$first,$second] as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    S::nextRound($tid,false,1);
    try {S::setSingleResult($tid,(int)$first->id,'black','white',1,true,true); return false;} catch(RuntimeException $expected){}
    $confirm=['confirm'=>1];
    S::setSingleResult($tid,(int)$first->id,'black','white',1,true,true,$confirm);
    $games=S::singleGames($tid);
    S::setSingleResult($tid,(int)$first->id,'black','white',1,true,true,$confirm);
    if ($games!=S::singleGames($tid) || count($games)!==4) return false;
    [,, $final,$bronze]=$games;
    if (!in_array($b,[$final->white_id,$final->black_id]) || !in_array($a,[$bronze->white_id,$bronze->black_id])) return false;
    S::setSingleResult($tid,(int)$final->id,'white','',1,true);
    $before=S::singleGames($tid);
    try {S::setSingleResult($tid,(int)$first->id,'white','black',1,true,true,$confirm); return false;} catch(RuntimeException $expected){}
    return $before==S::singleGames($tid);
});
check('Double elimination corrects upper winner before the next unplayed draw',function()use($ids){
    [$a,$b,$c,$d]=array_slice($ids,0,4);
    $tid=S::createTournament(['title'=>'Swap double','format'=>'single_ko','ko_rules'=>['double'=>'reset']],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    S::nextRound($tid,false,1);
    $games=S::singleGames($tid);
    S::setSingleResult($tid,(int)$games[0]->id,'black','white',1,true,true,['confirm'=>1]);
    $next=S::singleGames($tid)[2];
    if (!in_array($b,[$next->white_id,$next->black_id])) return false;
    S::setSingleResult($tid,(int)$next->id,'white','',1,true);
    S::nextRound($tid,false,2);
    $lower=S::singleGames($tid)[3];
    return in_array($a,[$lower->white_id,$lower->black_id]);
});
