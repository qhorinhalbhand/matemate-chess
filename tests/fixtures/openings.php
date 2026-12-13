<?php
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
use MateMate\Component\MateMate\Site\Service\SiteRenderer;

check('Thematic Swiss, frozen openings, double colours, management and active series', static function () {
    $oldRights=Factory::$rights;
    $oldGuest=Factory::$guest;
    try {
        Factory::$guest=false;
        Factory::$rights=['*'];
        $site=new SiteRenderer();
        $data=['title'=>'Opening fixture','discipline'=>'opening','rounds'=>2,'format'=>'single_swiss_double',
            'pairing_source'=>'elo','event_comment'=>'Public & safe','published'=>1];
        try { S::createTournament(['format'=>'single_ko']+$data,1); return false; }
        catch (InvalidArgumentException $expected) {}
        $tid=S::createTournament($data,1);
        $series=SeriesService::save(0,'Thematic League',1,0,1,'10',true);
        SeriesService::link($series,$tid);
        if (str_contains($site->render('runningseries'),'Thematic League')) return false;
        $ids=[];
        foreach(range(1,4) as $i) $ids[]=S::savePlayer(['first_name'=>'Opening','last_name'=>'Player'.$i,'active'=>1,'elo'=>1200+100*$i,'dwz'=>2000-100*$i]);
        S::addParticipants($tid,$ids);
        try { S::nextRound($tid);return false; } catch(DomainException $expected) {}
        if(S::rounds($tid)) return false;
        OpeningBook::save(0,'Gambit','1. e4 e5');
        S::setComment($tid,'Public & safe',[2=>'Defence 1. d4 d5'],0);
        S::nextRound($tid);
        if (!str_contains($site->render('runningseries'),'Thematic League')) return false;
        OpeningBook::remove((int)OpeningBook::all()[0]->id);
        $games=S::singleGames($tid);
        if (count($games)!==4 || $games[0]->white_id!==$games[1]->black_id) return false;
        foreach ($games as $g) S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
        S::nextRound($tid);
        $html=$site->render('tournament',$tid);
        $manage=$site->render('manage',$tid);
        foreach (['Gambit','Defence 1. d4 d5','Public &amp; safe'] as $label) {
            if (!str_contains($html,$label) || !str_contains($manage,$label)) throw new RuntimeException('missing '.$label);
        }
        if (substr_count($manage,'<details class="matemate-round" open')!==1
            || !str_contains($manage,'<details class="matemate-round"><summary>Runde 1')
            || !str_contains($manage,'correct_pairs[') || !str_contains($manage,'o.disabled=o.hidden')) return false;
        foreach (S::singleGames($tid) as $g) if (!$g->result) S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
        S::finalizeTournament($tid);
        return !str_contains($site->render('runningseries'),'Thematic League');
    } finally { Factory::$rights=$oldRights;Factory::$guest=$oldGuest; }
});
