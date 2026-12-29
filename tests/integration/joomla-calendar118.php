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
Factory::$application->loadIdentity(new \Joomla\CMS\User\User());

use Joomla\CMS\Table\Menu;
use MateMate\Component\MateMate\Administrator\Shared\ClubCalendar;
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/ClubCalendar.php';
$tag=$argv[3]??'';
if (!preg_match('/^cc[0-9a-f]{8}$/D',$tag)) exit(2);
$action=$argv[4];
$component=(int)$db->setQuery("SELECT extension_id FROM #__extensions WHERE element='com_matemate' AND type='component'")->loadResult();
$cat=fn($key)=>(int)$db->setQuery("SELECT id FROM #__matemate_categories WHERE title=".$db->quote($key))->loadResult();
$youth=$cat('youth');
$club=$cat('club');
$training=$cat('training');
$adult=$cat('adults');
$menu=function($suffix,$title,$params=[],$view='calendar') use ($db,$tag,$component) {
    $row=new Menu($db);
    $row->setLocation(1,'last-child');
    if (!$row->bind(['menutype'=>'mainmenu','title'=>$title,'alias'=>$tag.$suffix,'type'=>'component','published'=>1,
        'language'=>'*','access'=>1,'parent_id'=>1,'client_id'=>0,'component_id'=>$component,'params'=>json_encode((object)$params),
        'link'=>'index.php?option=com_matemate&view='.$view]) || !$row->check() || !$row->store()) throw new RuntimeException('Menu creation');
    return $row->id;
};
if ($action==='menus') {
    $ids=[];
    foreach (['one','two'] as $name) {
        $uuid=$db->setQuery("SELECT uuid FROM #__matemate_club_records WHERE kind='team' AND title=".$db->quote($tag.$name))->loadResult();
        $ids[$name]=$menu($name,$name,['cc_squads'=>[$uuid]]);
    }
    $ids['junior']=$menu('junior','Jugendtermine',['cc_audience'=>[$youth],'cc_page_size'=>'6']);
    $ids['other']=$menu('other','Jugendtraining',['cc_audience'=>[$youth],'cc_kind'=>[$training],'cc_page_size'=>'all']);
    $ids['custom']=$menu('custom','Training',['cc_kind'=>[$training],'cc_page_size'=>'custom','cc_custom_size'=>17]);
    echo json_encode($ids);
    exit;
}
if (in_array($action,['unpublish','optout','publish'],true)) {
    $id=(int)$db->setQuery('SELECT id FROM #__matemate_tournaments WHERE title='.$db->quote($tag.'Future'))->loadResult();
    if (!$id) exit(7);
    $row=(object)['id'=>$id,'published'=>(int)($action!=='unpublish'),'show_calendar'=>(int)($action!=='optout')];
    $db->updateObject('#__matemate_tournaments',$row,'id');
    exit;
}
if ($action!=='seed') {
    $id=(int)$db->setQuery("SELECT id FROM #__menu WHERE alias=".$db->quote($tag.'junior'))->loadResult();
    if (!$id) exit(3);
    $row=new Menu($db);
    if (!$row->load($id)) exit(4);
    if ($action==='delete') {
        if (!$row->delete($id)) exit(5);
    } else {
        $row->published=$action==='disable'?0:1;
        $row->params=json_encode(['cc_audience'=>[$adult]]);
        if (!$row->store()) exit(6);
    }
    exit;
}
$overview=$menu('overview','Turnierübersicht',[],'tournaments');
$record=function($kind,$title,$data) use ($db) {
    $row=(object)['kind'=>$kind,'title'=>$title,'payload'=>json_encode($data)];
    $db->insertObject('#__matemate_club_records',$row,'id');
    return (int)$row->id;
};
$owner=(int)$db->setQuery('SELECT MIN(id) FROM #__users WHERE block=0')->loadResult();
if (!$owner) throw new RuntimeException('Missing synthetic Joomla account');
$calendar=function($title,$count,$categories,$source=null,$visibility='public',$year=2095) use ($db,$tag,$youth,$owner) {
    $parts=[];
    for ($i=0;$i<$count;$i++) {
        $date=sprintf('%04d-01-%02d',$year,1+intdiv($i,16));
        $parts[]=['uid'=>'slot'.$i,'start'=>$date,'end'=>$date,'time'=>'12:00','until'=>'','label'=>'Slot '.$i,
            'status'=>$i===10?'cancelled':'','place'=>'','note'=>'','snapshot'=>''];
    }
    $payload=compact('parts','visibility','categories')+['status'=>'confirmed','owner'=>$owner,'youth'=>in_array($youth,$categories),
        'external'=>false,'groups'=>[8],'links'=>[],'recurring'=>$count>1,'template'=>0,'season'=>'','contact'=>'','snapshot'=>'',
        'description'=>'','location'=>'','room'=>'','meeting'=>'','directions'=>'','meettime'=>'','deadline'=>'','organiser'=>'','map'=>''];
    $row=(object)['title'=>$tag.$title,'source_key'=>$source,'revision'=>1,'payload'=>json_encode($payload)];
    $db->insertObject('#__matemate_calendar',$row,'id');
    return $row->id;
};
$season=$record('season',$tag,['year'=>2095,'start'=>'2095-01-01','end'=>'2095-12-31']);
foreach (['one','two'] as $name) {
    $team=$record('team',$tag.$name,['youth'=>0]);
    $entry=$record('entry',$tag,compact('team','season')+['stage'=>'active','roster'=>[],'versions'=>[]]);
    $fixture=$record('fixture',$tag,compact('entry')+['date'=>'2095-01-01','time'=>'12:00','state'=>'planned']);
    $calendar($name,1,[$club,$cat('match')],'match:'.$fixture);
}
$calendar('Junior',26,[$youth,$club,$training]);
$calendar('JuniorOther',1,[$youth,$club,$cat('party')]);
$calendar('Club',234,[$club,$training]);
$calendar('ClubOther',1,[$club]);
$calendar('Private',13,[$youth,$club,$training],null,'groups');
$calendar('Past',17,[$club],null,'public',2001);
$make=fn($suffix,$date,$public=1)=>S::createTournament(['title'=>$tag.$suffix,'format'=>'single_swiss','discipline'=>'rapid',
    'event_date'=>$date,'rounds'=>7,'rating_mode'=>'unrated','published'=>$public],1);
$tid=$make('Adult','2000-01-01');
$past=$make('Old','2002-01-01');
$today=$make('Today',(new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin')))->format('Y-m-d'));
$hidden=$make('Hidden','2095-03-01',0);
$future=$make('Future','2095-04-01');
$days=[];
for ($i=1;$i<=7;$i++) $days['2095-02-0'.$i]=1;
$row=(object)['id'=>$tid,'round_days'=>json_encode($days)];
$db->updateObject('#__matemate_tournaments',$row,'id');
$calendar('Adult',0,[$adult,$club,$cat('tournament')],'tournament:'.$tid);
$calendar('Hidden',0,[$adult,$club],'tournament:'.$hidden);
$sources=new ReflectionMethod(ClubCalendar::class,'sources');
foreach (['mixed'=>[$past,$tid],'expired'=>[$past,$hidden]] as $type=>$members) {
    $series=(object)['title'=>$tag.$type,'planned'=>2,'drops'=>0,'bonus'=>0,'placement_points'=>'[]','published'=>1];
    $db->insertObject('#__matemate_series',$series,'id');
    foreach ($members as $id) {
        $pair=(object)['series_id'=>$series->id,'tournament_id'=>$id];
        $db->insertObject('#__matemate_series_events',$pair);
    }
    $entries=$sources->invoke(null);
    verify(isset($entries['series:'.$series->id])===($type==='mixed'),'series '.$type);
}
verify(!isset($entries['tournament:'.$past]) && !isset($entries['tournament:'.$hidden]) && isset($entries['tournament:'.$today])
    && isset($entries['tournament:'.$tid]) && isset($entries['tournament:'.$future]),'source eligibility');
verify(isset($sources->invoke(null,'tournament:'.$past)['tournament:'.$past]),'historical selection');
echo json_encode(compact('overview','club','training','youth','tid','future'));
