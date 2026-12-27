<?php
use MateMate\Component\MateMate\Administrator\Shared\Chess960;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

check('RC5 Chess960 transactions, reset, draft, release, start and Berger advance',function() use ($ids){
    foreach (['pairs','start','manual'] as $publication) {
        $id=S::createTournament(['title'=>'Chess960','format'=>'single_rr','discipline'=>'960','mode960'=>'round',
            'publish960'=>$publication,'rating_mode'=>'unrated','published'=>1],1);
        S::addParticipants($id,array_slice($ids,0,4));
        $state=fn()=>S::tournament($id);
        $plan=fn()=>json_decode($state()->opening_plan,true);
        $action=fn($rid,$op)=>S::roundAction($id,$rid,$op,S::roundRevision($id,$rid),0,0,1);
        $rid=S::nextRound($id,false,0,'swiss',[],0,true,true);
        $original=$plan()['numbers'];
        if(count(array_unique($original))!==3 || Chess960::releases($state()))return false;
        $action($rid,'reset');
        $rid=S::nextRound($id,false,0,'swiss',[],0,true,true);
        if($original!==$plan()['numbers'])return false;
        $rev=$plan()['revision'];
        S::set960($id,$rev,1,'set',869);
        try { S::set960($id,$rev,1,'set',518); return false; } catch (DomainException) {}
        $action($rid,'publish');
        if(Chess960::releases($state())!==($publication==='pairs'?[1=>869]:[]))return false;
        if($publication==='manual')S::set960($id,$plan()['revision'],1,'publish',-1);
        $action($rid,'start');
        if(Chess960::releases($state())!==[1=>869])return false;
        foreach(S::singleGames($id) as $game)if($game->round_id==$rid)S::setSingleResult($id,(int)$game->id,'draw','',1,true);
        if(Chess960::published($state(),2)!==($publication==='pairs'?$original[2]:null))return false;
        foreach(S::singleGames($id) as $game)if($game->round_no==2)S::setSingleResult($id,(int)$game->id,'draw','',1,true);
        if(Chess960::published($state(),2)!==($publication==='manual'?null:$original[2]))return false;
    }
    return true;
});

check('RC5 Chess960 per-round Swiss, deterministic release and five rounds',function() use ($ids){
    $id=S::createTournament(['title'=>'Evening','format'=>'single_swiss','discipline'=>'960','rounds'=>5,
        'mode960'=>'round','time_control'=>'10+3','rating_mode'=>'unrated','published'=>1],1);
    S::addParticipants($id,$ids);
    S::set960($id,1,1,'set',869);
    $last=[];
    foreach(range(1,5) as $n){
        $rid=S::nextRound($id,false,$n-1);
        $positions=Chess960::releases(S::tournament($id));
        if(count(array_unique($positions))!==$n || $positions[1]!==869 || array_diff_assoc($last,$positions))return false;
        foreach(S::singleGames($id) as $game)if($game->round_id==$rid)S::setSingleResult($id,(int)$game->id,'draw','',1,true);
        if(Chess960::releases(S::tournament($id))!==$positions)return false;
        $last=$positions;
    }
    return true;
});
