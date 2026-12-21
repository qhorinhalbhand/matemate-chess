<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;

check('Edit before drawing, reset, protect live results and preserve manual entries',static function(){
    $ids=[];
    foreach (range(1,4) as $i) $ids[]=S::savePlayer(['first_name'=>'Edit'.$i,'last_name'=>'Fixture','active'=>1,'rapid_elo'=>1500+$i,'blitz_elo'=>1700+$i]);
    $state=ModernRatings::states($ids);
    $id=S::createTournament(['title'=>'First','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1,
        'event_date'=>'2027-01-02','time_control'=>'10+3','round_days'=>'02-01-2027 1 11:00'],1);
    $rev=static fn()=>S::editRevision(S::tournament($id));
    $change=static fn($target,$ok=true)=>S::changeFormat($id,$target,$rev(),$ok,1);
    $old=$rev();
    S::renameEvent($id,'Second',$old,false);
    try { S::renameEvent($id,'Stale',$old,false);return false; } catch(RuntimeException){}
    S::addParticipants($id,$ids);
    S::changeSeed($id,[],$ids[0],'1876',1);
    $rid=S::nextRound($id);
    S::renameEvent($id,'Running',$rev(),false);
    try {$change('single_swiss:blitz');return false;}catch(RuntimeException){}
    S::addPointAdjustment($id,$ids[0],1,'keep',1);
    S::roundAction($id,$rid,'reset',S::roundRevision($id,$rid),0,0,1);
    try {$change('single_swiss:blitz',false);return false;}catch(RuntimeException){}
    $change('single_swiss:blitz');
    $p=array_column(S::tournamentPlayers($id),null,'player_id')[$ids[0]];
    if ($p->seed_rating!=1701 || $p->seed_source!=='blitz' || $p->seed_manual!=1876 || S::adjustmentTotal($p)!=1) return false;
    $change('swiss_fixed:tandem');
    S::createFixedTeam($id,$ids[0],$ids[1]);
    if (count(S::tournamentPlayers($id))!==4 || !S::fixedTeams($id)) return false;
    $change('monster_balanced:tandem');
    if (S::fixedTeams($id) || S::tournament($id)->rating_mode!=='openskill') return false;
    $change('single_swiss:rapid');
    $event=S::tournament($id);
    if ($event->title!=='Running'||$event->time_control!=='10+3'||!str_contains($event->round_times,'11:00')) return false;
    S::nextRound($id);
    foreach (S::singleGames($id) as $game) S::setSingleResult($id,(int)$game->id,'white','',1,true);
    try {$change('single_rr:960');return false;}catch(RuntimeException){}
    S::finalizeTournament($id);
    try {S::renameEvent($id,'Denied',$rev(),false);return false;}catch(RuntimeException){}
    S::renameEvent($id,'Final',$rev(),true);
    return S::tournament($id)->title==='Final' && count(S::singleGames($id))===2 && ModernRatings::states($ids)===$state;
});
check('Reject invalid formats and bypasses of strict rule mode',static function(){
    $id=S::createTournament(['title'=>'Strict','format'=>'single_rr','discipline'=>'rapid','time_control'=>'10+3','rule_mode'=>'strict','rules_confirm'=>1],1);
    foreach (['single_rr:opening','monster_dyp:rapid','single_swiss:rapid'] as $target) {
        try { S::changeFormat($id,$target,S::editRevision(S::tournament($id)),true,1);return false; } catch(RuntimeException){}
    }
    return S::tournament($id)->discipline==='rapid';
});

check('Reset the first untouched knockout draw only, retain compatible settings and roster',static function(){
    $ids=[];
    foreach (range(1,4) as $i) $ids[]=S::savePlayer(['first_name'=>'Bracket'.$i,'last_name'=>'Edit','active'=>1]);
    foreach (['single_ko','team_ko'] as $format) {
        $single=$format==='single_ko';
        $id=S::createTournament(['title'=>'Draw','format'=>$format,'discipline'=>'rapid','ko_rules'=>['placements'=>'3','games'=>3]],1);
        S::addParticipants($id,$ids);
        if (!$single) {
            S::createFixedTeam($id,$ids[0],$ids[1]);
            S::createFixedTeam($id,$ids[2],$ids[3]);
        }
        $rid=S::nextRound($id);
        S::roundAction($id,$rid,'reset',S::roundRevision($id,$rid),0,0,1);
        $t=S::tournament($id);
        if (!empty($t->ko_plan)||S::rounds($id)||$t->status!=='planned')return false;
        S::changeFormat($id,$single?'single_ko:blitz':'swiss_fixed:tandem',S::editRevision($t),true,1);
        if ($single) {
            $rules=json_decode(S::tournament($id)->ko_rules,true);
            if ($rules['placements']!=='3'||$rules['main']['games']!==3||$rules['main']['rating']!=='blitz') return false;
        } elseif (count(S::fixedTeams($id))!==2) return false;
    }
    return true;
});
check('Retain compatible tie-break and information columns in order',static function(){
    $id=S::createTournament(['title'=>'Criteria','format'=>'single_swiss','discipline'=>'rapid'],1);
    $row=(object)['id'=>$id,'ranking_config'=>'{"active":["points","black_wins","played_wins"],"info":["all_wins"]}'];
    S::db()->updateObject('#__matemate_tournaments',$row,'id');
    S::changeFormat($id,'swiss_fixed:tandem',S::editRevision(S::tournament($id)),true,1);
    return json_decode(S::tournament($id)->ranking_config,true)===['active'=>['points','played_wins'],'info'=>['all_wins']];
});
