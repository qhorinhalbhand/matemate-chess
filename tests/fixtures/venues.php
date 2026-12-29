<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
use MateMate\Component\MateMate\Administrator\Shared\Venues;

function venueScenario(string $suffix): bool
{
    $input=['name'=>'Hall '.$suffix,'street'=>'Old & Safe','website'=>'https://example.org','active'=>'1','internal_notes'=>'SECRET'];
    foreach ([['website'=>'javascript:alert(1)'],['name'=>' '],['city'=>str_repeat('x',201)],['active'=>'2']] as $invalid) {
        try { Venues::save(0,$invalid+$input); return false; } catch (DomainException) {}
    }
    $id=Venues::save(0,$input);
    $choice=['mode'=>'saved','id'=>$id];
    $snapshot=Venues::resolve($choice);
    if (str_contains($snapshot,'SECRET')) return false;
    $sid=SeriesService::save(0,'Series '.$suffix,3,0,1,'10',true,null,$snapshot);
    $data=['title'=>'Event '.$suffix,'format'=>'single_swiss','published'=>1];
    $tid=S::createTournament(['venue'=>['mode'=>'inherit'],'new_series'=>$sid]+$data,1);
    $custom=['mode'=>'custom','name'=>'Annex '.$suffix,'store'=>1];
    $other=S::createTournament(['venue'=>$custom,'new_series'=>$sid]+$data,1);
    $none=S::createTournament(['venue'=>['mode'=>'none'],'new_series'=>$sid]+$data,1);
    if (count(SeriesService::events($sid))!==3 || Venues::html(S::tournament($none))!=='') return false;
    if (!in_array($custom['name'],array_column(Venues::active(),'name'),true)) return false;
    Venues::save($id,['street'=>'New address']+$input);
    S::db()->setQuery("UPDATE #__matemate_tournaments SET modified='2001-01-01 00:00:00' WHERE id=".(int)$other)->execute();
    S::setVenue($other,$choice);
    if (S::tournament($other)->modified==='2001-01-01 00:00:00') return false;
    if (!str_contains(Venues::html(S::tournament($other)),'New address')) return false;
    S::setVenue($other,['mode'=>'none']);
    SeriesService::save($sid,'Series '.$suffix,3,0,1,'10',true,null,'');
    Venues::save($id,['active'=>'0']+$input);
    try { S::setVenue($other,$choice); return false; } catch (DomainException) {}
    Venues::remove($id);
    S::db()->setQuery("UPDATE #__matemate_tournaments SET status='completed' WHERE id=$tid")->execute();
    try { S::setVenue($tid,['mode'=>'none']); return false; } catch (DomainException) {}
    $html=Venues::html(S::tournament($tid));
    return str_contains($html,'Old &amp; Safe') && !str_contains($html,'SECRET')
        && Venues::html(S::tournament($other))==='';
}
