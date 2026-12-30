<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
check('Independent pools, preview, replay-safe corrections, final table and lock',function(){
    $id=S::createTournament(['title'=>'Phase fixture','format'=>'single_swiss','discipline'=>'rapid','rounds'=>3],1);
    $players=[];
    foreach(range(1,8) as $i)$players[]=S::savePlayer(['first_name'=>'Pool'.$i,'last_name'=>'Fixture','active'=>1]);
    S::addParticipants($id,$players);
    $act=fn($op,$extra=[])=>S::phaseAction($id,1,['op'=>$op,'revision'=>S::phaseRevision(S::tournament($id))]+$extra);
    $deny=function($fn){try{$fn();}catch(RuntimeException|InvalidArgumentException $e){return true;}return false;};
    $act('preview',['count'=>2,'method'=>'snake','mode'=>'final','system'=>'rr','carry'=>'first','quota'=>2]);
    $act('cancel');
    $act('preview',['count'=>2,'method'=>'snake','mode'=>'final','system'=>'rr','carry'=>'first','quota'=>2]);
    $act('start',['confirm'=>1]);
    if(!$deny(fn()=>S::removeParticipant($id,$players[0]))||!$deny(fn()=>S::nextRound($id))||!$deny(fn()=>S::addParticipants($id,[$players[0]])))return false;
    $score=function()use($id){
        foreach(S::singleGames($id) as $g)if(!$g->result)S::setSingleResult($id,$g->id,$g->white_id<$g->black_id?'white':'black','',1,true);
    };
    foreach([0,1] as $i)for($n=0;$n<3;$n++){
        $act('next',['group'=>$i]);
        if(!$i&&!$n){
            $g=S::singleGames($id)[0];
            S::setSingleResult($id,$g->id,'draw','',1,true);
            $result=$g->white_id<$g->black_id?'white':'black';
            for($k=0;$k<2;$k++)S::setSingleResult($id,$g->id,$result,'draw',1,true,true,['confirm'=>1,'reason'=>'Correction']);
        }
        $score();
    }
    $act('advance');
    for($i=0;$i<6&&S::singleCanDraw(S::tournament($id));$i++){
        $act('next',['group'=>0]);$score();
    }
    if(!$deny(fn()=>S::setSingleResult($id,$g->id,'draw',$result,1,true,true,['confirm'=>1,'reason'=>'Too late'])))return false;
    if(count(S::singleGames($id))!==16||count(S::standings($id))!==8)return false;
    S::finalizeTournament($id);
    return S::tournament($id)->status==='completed';
});
