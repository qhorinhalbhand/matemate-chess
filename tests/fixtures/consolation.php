<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

check('Consolation admits only eliminated entrants, supports late entry and protects the main bracket',function()use($ids){
    [$a,$b,$c,$d]=array_slice($ids,0,4);
    $tid=S::createTournament(['title'=>'Cup','format'=>'single_ko','event_date'=>'2026-10-10','age_year'=>2027,'age_group'=>20],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    [$first,$second]=S::singleGames($tid);
    S::setSingleResult($tid,(int)$first->id,'white','',1,true);
    try {S::createConsolation($tid,'rolling',3,1,'12:00'); return false;} catch(RuntimeException $expected){}
    S::setSingleResult($tid,(int)$second->id,'white','',1,true);
    $child=S::createConsolation($tid,'rolling',3,1,'12:00');
    if ((int)S::tournament($child)->age_year!==2027 || (int)S::tournament($child)->age_group!==20) return false;
    try {S::createConsolation($tid,'ko',3,1,'12:00'); return false;} catch(RuntimeException $expected){}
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
    $tid=S::createTournament(['title'=>'Cup','format'=>'single_ko','event_date'=>'2026-10-10','age_year'=>2027,'age_group'=>20,'ko_rules'=>['placements'=>'3']],1);
    S::addParticipants($tid,[$a,$b,$c,$d]);
    S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
    foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    if (S::eliminatedPlayers(S::tournament($tid))) return false;
    S::nextRound($tid,false,1);
    foreach (array_slice(S::singleGames($tid),2) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    S::finalizeTournament($tid);
    $before=serialize(S::standings($tid));
    $child=S::createConsolation($tid,'ko',5,1,'12:00');
    S::addParticipants($child,[$b,$d]);
    S::nextRound($child,false,0);
    S::setSingleResult($child,(int)S::singleGames($child)[0]->id,'black','',1,true);
    S::finalizeTournament($child);
    return S::tournament($child)->format==='single_ko' && serialize(S::standings($tid))===$before;
});

check('Rolling auto admission skips duplicates and credits no retroactive result',function()use($ids){
    $tid=S::createTournament(['title'=>'Auto cup','format'=>'single_ko'],1);
    S::addParticipants($tid,array_slice($ids,0,4));
    S::nextRound($tid,false,0);
    foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    $child=S::createConsolation($tid,'automatic',3,1,'12:00');
    if (count(S::tournamentPlayers($child))!==2) return false;
    S::nextRound($child,false,0);
    S::setSingleResult($child,(int)S::singleGames($child)[0]->id,'white','',1,true);
    S::nextRound($tid,false,1);
    $final=S::singleGames($tid)[2];
    S::setSingleResult($tid,(int)$final->id,'white','',1,true);
    S::nextRound($child,false,1);
    $entries=array_column(S::tournamentPlayers($child),'entry_round','player_id');
    return count($entries)===3 && (int)$entries[$final->black_id]===2 && !isset($entries[$final->white_id]);
});

check('Qualification playoff blocks cut, rejects stale result, leaves Swiss games alone',function()use($ids){
    $tid=S::createTournament(['title'=>'Cut','format'=>'single_ko','ko_rules'=>['qualification'=>'swiss','cut'=>2,
        'qual_rounds'=>1,'criteria'=>'points','tie'=>'play_ko']],1);
    S::addParticipants($tid,array_slice($ids,0,4));
    S::nextRound($tid,false,0);
    foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
    $table=serialize(S::standings($tid));
    try {S::nextRound($tid,false,1); return false;} catch(RuntimeException $expected){}
    for ($i=0;$i<3;$i++) {
        $q=json_decode(S::tournament($tid)->ko_rules,true)['qual'];
        $state=\MateMate\Component\MateMate\Administrator\Shared\Qualification::playoff(S::standings($tid),$q);
        $revision=hash('sha256',json_encode([$q,$state]));
        S::playoffResult($tid,$revision,'a');
        try {S::playoffResult($tid,$revision,'a');return false;} catch(RuntimeException $expected){}
    }
    if ($table!==serialize(S::standings($tid)) || count(S::singleGames($tid))!==2) return false;
    S::nextRound($tid,false,1);
    return count(S::singleGames($tid))===3;
});

check('Team knockout early, even and reset decisions persist only required matches',function()use($ids){
    foreach ([['games'=>5,'early'=>1],['games'=>2],['games'=>1,'double'=>'reset']] as $rules) {
        $tid=S::createTournament(['title'=>'Team','format'=>'team_ko','ko_rules'=>$rules,'rating_mode'=>'unrated'],1);
        S::addParticipants($tid,array_slice($ids,0,4));
        [$a,$b,$c,$d]=$ids;
        $first=S::createFixedTeam($tid,$a,$b);
        $second=S::createFixedTeam($tid,$c,$d);
        $rid=S::nextRound($tid,false,0);
        foreach ([$first,$rules['games']===5?$first:$second,$first] as $i=>$winner) {
            if ($i && isset($rules['double'])) $rid=S::nextRound($tid,false,$i);
            $m=array_values(array_filter(S::matches($tid,$rid),static fn($m)=>!$m->winner_team_id))[0];
            S::setMatchResult((int)$m->id,$winner,1,true,$tid);
        }
        S::finalizeTournament($tid);
        if (count(S::matches($tid))!==3 || (int)S::standings($tid)[0]->team_id!==$first) return false;
    }
    return true;
});

check('Double elimination after qualification filters regular games and keeps non-qualifiers',function()use($ids){
    foreach (['single_ko','team_ko'] as $format) {
        $single=$format==='single_ko';
        $tid=S::createTournament(['title'=>'Hybrid','format'=>$format,'ko_rules'=>['qualification'=>'swiss','cut'=>2,
            'qual_rounds'=>1,'criteria'=>'points','double'=>'reset'],'rating_mode'=>'unrated'],1);
        $field=array_slice($ids,0,$single?3:6);
        S::addParticipants($tid,$field);
        if (!$single) foreach (array_chunk($field,2) as [$a,$b]) S::createFixedTeam($tid,$a,$b);
        for ($i=0;$i<3;$i++) {
            $rid=S::nextRound($tid,false,$i);
            if ($single) {
                foreach (S::singleGames($tid) as $game) if ((int)$game->round_id===$rid) {
                    $winner??=(int)$game->white_id;
                    if ($i===1) $winner=(int)$game->white_id;
                    S::setSingleResult($tid,(int)$game->id,$winner===(int)$game->white_id?'white':'black','',1,true);
                }
            } else {
                foreach (S::matches($tid,$rid) as $m) S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
            }
        }
        S::finalizeTournament($tid);
        if (array_column(S::standings($tid),'rank')!==[1,2,3]) return false;
    }
    return true;
});
