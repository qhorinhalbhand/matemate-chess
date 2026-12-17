<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;


if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--synthetic-local-test' || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$container = Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application = $container->get(Joomla\Console\Application::class);
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
$db = $container->get(DatabaseInterface::class);
function verify(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}

if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',(new JConfig())->host)) exit(2);
$suffix=bin2hex(random_bytes(5));



use MateMate\Component\MateMate\Administrator\Shared\{Maintenance,ModernRatings,SeriesService};
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Input\Input;
// Workers use independent Joomla connections on the same disposable test site.
if (($argv[3]??'')==='report') {
    $tid=(int)$argv[4];
    if (S::tournament($tid)->title!=='Forecast '.$argv[5]) exit(2);
    $match=S::matches($tid)[0];
    echo "ready\n";
    if (trim(fgets(STDIN))!=='report') exit(2);
    try {
        S::setMatchResult($match->id,(int)$match->{$argv[6]==='1'?'team1_id':'team2_id'},(int)$argv[6],true,$tid);
        echo "saved\n";
    } catch (RuntimeException $e) {
        if (!str_contains($e->getMessage(),'inzwischen')) throw $e;
        echo "stale\n";
    }
    exit;
}
$admin=(int)$db->setQuery('SELECT user_id FROM #__user_usergroup_map WHERE group_id=8 LIMIT 1')->loadResult();
Factory::$application->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById($admin));
$actor=Factory::getApplication()->getIdentity();
verify(Maintenance::allowed($actor),'Super user can maintain');
$players=[];
for ($i=0;$i<6;$i++) $players[]=S::savePlayer(['first_name'=>'Plan'.$i,'last_name'=>$suffix,'active'=>1,'tandem_elo'=>1300+80*$i]);
$states=fn()=>$db->setQuery('SELECT * FROM #__matemate_ratings ORDER BY id')->loadAssocList();
foreach (['unrated','auto'] as $mode) {
    $tid=S::createTournament(['title'=>'Forecast '.$suffix,'format'=>'monster_dyp','rounds'=>1,'rating_mode'=>$mode,'published'=>1,'event_time'=>'10:00'],1);
    $prior=$states();
    S::addParticipants($tid,$players);
    S::nextRound($tid);
    $m=S::matches($tid)[0];
    $f=json_decode($m->forecast??'{}',true);
    verify(!$m->winner_team_id && count($f['before']??[])===4 && $f['rated']===($mode==='auto')
        && abs($f['a_probability']+$f['b_probability']-1)<1e-10,"Stored before result $mode");
    $workers=[];
    foreach ([1,2] as $side) {
        $proc=proc_open([PHP_BINARY,__FILE__,$argv[1],$argv[2],'report',$tid,$suffix,$side],
            [['pipe','r'],['pipe','w'],STDERR],$pipes);
        $workers[]=[$proc,$pipes];
    }
    foreach ($workers as [, $pipes]) verify(trim(fgets($pipes[1]))==='ready','Independent reporter ready');
    foreach ($workers as [, $pipes]) {fwrite($pipes[0],"report\n");fclose($pipes[0]);}
    $results=[];
    foreach ($workers as [$proc,$pipes]) {
        $results[]=trim(stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        verify(proc_close($proc)===0,'Reporter exited normally');
    }
    sort($results);
    verify($results===['saved','stale'],'One concurrent report accepted');
    $winner=(int)S::matches($tid)[0]->winner_team_id;
    S::setMatchResult($m->id,$winner===(int)$m->team1_id?(int)$m->team2_id:(int)$m->team1_id,1,true,$tid,$winner,true);
    S::finalizeTournament($tid);
    $after=S::matches($tid)[0];
    verify($m->forecast===$after->forecast && count(json_decode($after->result_log,true))===2,'Correction preserves forecast');
    verify(($states()===$prior)===($mode==='unrated'),'Only rated tournament writes player ratings');
    $events[]=$tid;
}
$series=fn()=>SeriesService::save(0,'Test '.$suffix,3,0,0,'10,5',true);
$one=$series();$two=$series();
foreach($events as $tid) SeriesService::link($one,$tid);
SeriesService::link($two,$events[0]);
SeriesService::setArchived($one,true);
$purge=function($id,$kind='series',$scope='only')use($actor){
    $item=$kind==='series'?SeriesService::find($id):S::tournament($id);
    $html=Maintenance::panel($kind,$item,'');
    preg_match('/name="revision" value="([a-f0-9]+)"/',$html,$matches);
    return ['purge_id'=>$id,'purge_kind'=>$kind,'scope'=>$scope,'phrase'=>'DELETE '.$id,'revision'=>$matches[1]];
};
$input=$purge($one,'series','cascade');
try { Maintenance::execute(new Input($input));throw new Exception('Missing cascade confirmation accepted'); }
catch (DomainException $ok) {}
$stale=$input;
$stale['revision']=str_repeat('0',64);
try { Maintenance::execute(new Input($stale+['cascade_confirm'=>1]));throw new Exception('Stale preview accepted'); }
catch (DomainException $ok) {}
Factory::$application->loadIdentity(new \Joomla\CMS\User\User());
try { Maintenance::execute(new Input($input+['cascade_confirm'=>1]));throw new Exception('Guest accepted'); }
catch (DomainException $ok) {}
finally { Factory::$application->loadIdentity($actor); }
$before=$states();
Maintenance::execute(new Input($input+['cascade_confirm'=>1]));
verify(!SeriesService::find($one)&&S::tournament($events[0])&&!S::tournament($events[1])&&count(SeriesService::events($two))===1,'Only exclusive events deleted');
verify($states()===$before && (int)$db->setQuery("SELECT COUNT(*) FROM #__matemate_model_history WHERE deleted_title=".$db->quote('Forecast '.$suffix))->loadResult()===4,'Preserved rating history');
Maintenance::execute(new Input($purge($two)));
verify(S::tournament($events[0])&&!SeriesService::find($two),'Default keeps tournaments');
Maintenance::execute(new Input($purge($events[0],'event')));
verify(!S::tournament($events[0]) && $states()===$before,'Completed event removed without rating changes');
