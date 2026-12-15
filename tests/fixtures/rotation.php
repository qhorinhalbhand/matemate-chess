<?php
use MateMate\Component\MateMate\Administrator\Shared\{MateMateService as S,Ranking,OpenSkill};
foreach (['monster_classic','monster_balanced','monster_dyp','monster_whist','rotation_random'] as $format) {
    check('RC4 three rounds and individual ranking '.$format,function()use($ids,$format,$renderer){
        $tid=S::createTournament(['title'=>'Rotation','format'=>$format,'rounds'=>3,'rating_mode'=>'unrated','published'=>1],1);
        $pool=array_slice($ids,0,4);
        S::addParticipants($tid,$pool);
        if ($format==='monster_whist') S::setStartNumbers($tid,array_combine($pool,[4,3,2,1]),'manual');
        $pairs=[];
        for ($i=0;$i<3;$i++) {
            if (!$i || $format!=='monster_whist') S::nextRound($tid,false,$i);
            $r=S::rounds($tid)[$i];
            if (!$r->pairing_log) return false;
            $m=S::matches($tid,$r->id)[0];
            foreach ([[$m->t1p1,$m->t1p2],[$m->t2p1,$m->t2p2]] as $team) {
                sort($team);
                $pairs[]=implode('-',$team);
            }
            S::setMatchResult($m->id,$m->team1_id,1,true,$tid);
        }
        $t=S::tournament($tid);
        $keys=Ranking::config($t)['active'];
        if ($format==='rotation_random') {
            if ($keys!==Ranking::STANDARD || S::byeValue($t)!=1) return false;
        } elseif (count(array_unique($pairs))!==6 || S::byeValue($t)!=0.5 ||
            $keys!==['points','played_wins','buchholz','partner_buchholz','sb','overperformance','partner_rating','opponent_rating','win_rate']) return false;
        S::finalizeTournament($tid);
        return count(S::standings($tid))===4 && str_contains($renderer->render('tournament',$tid),'COM_MATEMATE_RANK_PLAYER');
    });
}
check('RC4 DYP forfeits and byes are excluded from played metrics',function()use($ids){
    $tid=S::createTournament(['title'=>'Exclusions','format'=>'monster_dyp','rounds'=>1,'rating_mode'=>'unrated','bye_points'=>'0'],1);
    S::addParticipants($tid,array_slice($ids,0,5));
    S::nextRound($tid);
    $m=S::matches($tid)[0];
    S::setMatchResult($m->id,$m->team1_id,1,true,$tid,0,false,true);
    $rows=S::standings($tid);
    foreach ($rows as $row) {
        if ($row->played || $row->sb || $row->buchholz || $row->partner_buchholz!==null || $row->overperformance!==null || $row->win_rate!==null) return false;
    }
    return array_sum(array_column($rows,'points'))==2;
});

check('RC4 preset round trip, rejection and copied criteria',function()use($db){
    $create=fn($format)=>S::createTournament(['title'=>'Preset','format'=>$format,'rating_mode'=>'unrated'],1);
    $revision=fn($tid)=>hash('sha256',S::tournament($tid)->ranking_config);
    $first=$create('monster_classic');
    S::setRanking($first,['points'=>'active','partner_rating'=>'active','win_rate'=>'info'],false,1,$revision($first),'','Test preset');
    $key=(string)$db->sql('SELECT MAX(id) AS id FROM #__matemate_ranking_templates')['rows'][0]['id'];
    $second=$create('monster_balanced');
    S::setRanking($second,[],false,1,$revision($second),$key);
    $fixed=$create('swiss_fixed');
    try { S::setRanking($fixed,[],false,1,$revision($fixed),$key);return false; }
    catch (InvalidArgumentException $expected) {}
    S::setRanking($first,[],false,1,$revision($first),'monster');
    return Ranking::config(S::tournament($first))['active']===Ranking::MONSTER
        && Ranking::config(S::tournament($second))===['active'=>['points','partner_rating'],'info'=>['win_rate']];
});
check('RC4 fixed DYP knockout draws once and excludes rotating teams',function()use($ids){
    try { S::createTournament(['title'=>'Invalid','format'=>'rotation_random','ko_rules'=>['games'=>1]],1);return false; }
    catch (InvalidArgumentException $expected) {}
    $tid=S::createTournament(['title'=>'KO draw','format'=>'team_ko_random','rating_mode'=>'unrated'],1);
    S::addParticipants($tid,array_slice($ids,0,4));
    S::nextRound($tid);
    $t=S::tournament($tid);
    return S::isRandom($t) && $t->format==='team_ko' && count(S::fixedTeams($tid))===2 && count(S::matches($tid))===1;
});
check('RC4 shortened Whist locks roster and displays quality',function()use($ids){
    $tid=S::createTournament(['title'=>'Short','format'=>'monster_whist','whist_short'=>1,'rounds'=>2,'rating_mode'=>'unrated'],1);
    S::addParticipants($tid,array_slice($ids,0,5));
    S::nextRound($tid);
    try { S::addParticipants($tid,[$ids[5]]);return false; } catch(RuntimeException $expected) {}
    $html=\MateMate\Component\MateMate\Administrator\Shared\RotationView::report(S::tournament($tid),S::rounds($tid));
    return str_contains($html,'COM_MATEMATE_ROTATION_QUALITY') && count(S::rounds($tid))===2;
});
check('RC4 inverse criteria are ascending, null last, ties shared',function(){
    $rows=[];
    foreach ([null,100,100,0] as $i=>$rating) $rows[]=(object)['team_id'=>$i+1,'partner_rating'=>$rating];
    $sorted=Ranking::sort($rows,['partner_rating']);
    return array_column($sorted,'rank')===[1,2,2,4] && array_column($sorted,'team_id')===[4,2,3,1];
});
check('RC4 played metrics use frozen snapshots and real opponents',function()use($ids){
    $tid=S::createTournament(['title'=>'Played','format'=>'monster_balanced','rounds'=>1,'rating_mode'=>'unrated'],1);
    S::addParticipants($tid,array_slice($ids,0,4));
    S::nextRound($tid);
    $m=S::matches($tid)[0];
    $cfg=S::rotationConfig(S::tournament($tid));
    $states=$cfg['states'];
    $expected=OpenSkill::rate([$states[$m->t1p1],$states[$m->t1p2]],[$states[$m->t2p1],$states[$m->t2p2]],true,$cfg['parameters'])['probability'];
    S::setMatchResult($m->id,$m->team1_id,1,true,$tid);
    $a=S::tournamentStandingForPlayer($tid,$m->t1p1);
    $b=S::tournamentStandingForPlayer($tid,$m->t2p1);
    return $a->win_rate==1 && $a->partner_buchholz==1 && $a->partner_rating==$states[$m->t1p2]['rating']
        && $a->opponent_rating==($states[$m->t2p1]['rating']+$states[$m->t2p2]['rating'])/2
        && abs($a->overperformance-(1-$expected))<1e-10 && $b->buchholz==2 && $b->sb==0 && $b->played_wins===0;
});
