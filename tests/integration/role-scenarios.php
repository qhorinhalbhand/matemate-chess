<?php
/** Synthetic CI only. Run via role-scenarios.py after the helper scenario. */
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules;

if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true' || ($argv[2]??'')!=='--synthetic-local-test'
    || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$config=new JConfig();
if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',$config->host)
    || $config->dbprefix!=='ci_' || !str_starts_with($config->db,'mmci')) exit(2);
$container=Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$container->get(Joomla\Console\Application::class);
Factory::$application->loadIdentity(new Joomla\CMS\User\User());
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/TournamentRules.php';
$db=$container->get(DatabaseInterface::class);
function checkRole(bool $pass,string $label): void
{
    if (!$pass) throw new RuntimeException($label);
}
checkRole((int)$db->setQuery("SELECT enabled FROM #__extensions WHERE type='plugin' AND folder='behaviour' AND element='compat6'")->loadResult()===0,'compat6');
$stage=$argv[3]??'';
$users=$container->get(UserFactoryInterface::class);
if ($stage==='desk') {
    $id=S::createTournament(['title'=>'Registration115','format'=>'single_swiss','discipline'=>'960','rounds'=>3,
        'rating_mode'=>'unrated','published'=>0],1);
    $db->setQuery("INSERT INTO #__matemate_catalog (source,external_id,fide_id,name,first_name,last_name,club,birth_year,birth_date,dwz,elo) VALUES
        ('dsb','NU115672','91599321','López, Elia','Elia','López','Testclub 115',2002,'2002-02-04',1510,0),
        ('fide','91599321','','López, Elia','Elia','López','',2002,NULL,0,1600),
        ('fide','91599322','','Meyer, Rune','Rune','Meyer','',2003,NULL,0,1750),
        ('dsb','NU115673','','Müller, Jona','Jona','Müller','Testclub 115',2001,NULL,1430,0)")->execute();
    S::savePlayer(['first_name'=>'Intern115','last_name'=>'Klein','active'=>1]);
    S::savePlayer(['first_name'=>'Former115','last_name'=>'Klein','active'=>0]);
    foreach (['East','West'] as $club) S::savePlayer(['first_name'=>'Sam115','last_name'=>'Meyer','club'=>$club,'active'=>1]);
    echo json_encode($id,JSON_THROW_ON_ERROR).PHP_EOL;
    exit;
}
if ($stage==='deskcheck') {
    $tid=(int)$argv[4];
    checkRole(count(S::tournamentPlayers($tid))===5,'Five registrations');
    $p=$db->setQuery("SELECT * FROM #__matemate_players WHERE last_name='López' AND first_name='Elia'")->loadObject();
    checkRole($p && $p->membership_status==='guest' && $p->public_visibility==='hidden' && !$p->birth_date
        && (int)$p->dwz===1510 && (int)$p->elo===1600,'Private guest and both sources');
    checkRole((int)$db->setQuery('SELECT COUNT(*) FROM #__matemate_catalog_links WHERE player_id='.(int)$p->id)->loadResult()===2,'Two links');
    echo "PASS: local registration, guest identity, DSB and FIDE\n";
    exit;
}
if ($stage==='prepare') {
    checkRole(!Rights::central() && count(Rights::bindings()??[])===1,'Expected the unchanged RC1 helper assignment');
    $events=[];
    foreach (['Direct112','Review112','Foreign112'] as $label) {
        $players=[];
        foreach (['North','East','South','West'] as $given) {
            $players[]=S::savePlayer(['first_name'=>$given,'last_name'=>$label,'active'=>1,'dwz'=>1600,'elo'=>1700]);
        }
        $id=S::createTournament(['title'=>$label,'format'=>'single_swiss','discipline'=>'960','rounds'=>1,
            'rating_mode'=>'auto','published'=>0],1);
        S::addParticipants($id,$players);
        S::nextRound($id);
        foreach (S::singleGames($id) as $game) S::setSingleResult($id,(int)$game->id,'white','',1,true);
        checkRole(S::tournament($id)->rating_mode==='glicko2' && S::rounds($id)[0]->status==='completed','Rated fixture');
        $events[]=$id;
    }
    $record=static function(string $kind,array $payload) use ($db): int {
        $json=$db->quote(json_encode($payload,JSON_THROW_ON_ERROR));
        $db->setQuery("INSERT INTO #__matemate_club_records (uuid,kind,title,payload)
            VALUES (UUID(),'$kind','Synthetic113 $kind',$json)")->execute();
        return (int)$db->insertid();
    };
    $season=$record('season',['start'=>'2026-07-01','end'=>'2027-06-30','year'=>2026]);
    $team=$record('team',['number'=>1,'youth'=>0,'age'=>0]);
    $player=(int)$players[0];
    $entry=$record('entry',compact('team','season')+['level'=>1,'boards'=>1,'number'=>1,'class'=>'Test','quota'=>0,'profile'=>'free',
        'lowest'=>1,'stage'=>'active','roster'=>[$player=>['name'=>'Test','dwz'=>1500,'rank'=>1,'order'=>1]],'system'=>'free','group'=>'QA','versions'=>[['since'=>'2026-08-01','roster'=>[$player=>['name'=>'Test','dwz'=>1500,'rank'=>1,'order'=>1]]]]]);
    $fixture=$record('fixture',compact('entry')+['date'=>'2027-02-01','time'=>'14:00','state'=>'draft',
        'available'=>[],'line'=>[$player],'round'=>'1','playoff'=>false,'roundKey'=>'qa-1','requests'=>[]]);
    $record('fixture',compact('entry')+['date'=>'2027-02-02','time'=>'14:00','state'=>'draft',
        'available'=>[],'line'=>[$player],'round'=>'2','playoff'=>false,'roundKey'=>'qa-1','requests'=>[]]);
    echo json_encode([...$events,$team,$season,$entry,$fixture,$player],JSON_THROW_ON_ERROR).PHP_EOL;
    exit;
}
$events=array_map('intval',array_slice($argv,4));
checkRole(count($events)===8,'Three tournaments and team fixture');
[$direct,$review,$other,$team,$season,$entry,$fixture,$player]=$events;
$events=[$direct,$review,$other];
$scope=compact('team','season');
$captain=$users->loadUserByUsername('captain113');
if (in_array($stage,['race','retry'],true)) {
    $count=0;
    foreach ($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='fixture'")->loadColumn() as $json) {
        $m=json_decode($json,true,32,JSON_THROW_ON_ERROR);
        if ($m['entry']===$entry && ($m['available'][$player]??0)===3) $count++;
    }
    checkRole($count===($stage==='race'?1:2),'Only one concurrent availability edit from the same revision may persist');
    echo "PASS: competing availability updates and stale retry".PHP_EOL;
    exit;
}
if ($stage==='draft') checkRole(!Rights::teamAccess($captain),'Inactive captain draft');
if (in_array($stage,['revoke','revoked'],true)) {
    $id=(int)$captain->id;
    checkRole($id>0 && Rights::central(),'Expected active synthetic captain');
    $payload=json_decode($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE id=$fixture")->loadResult(),true,32,JSON_THROW_ON_ERROR);
    checkRole((int)($payload['available'][$player]??0)===3,'Only authorized availability persisted');
    if ($stage==='revoke') {
        checkRole(Rights::allows($captain,'O10',$scope),'Authorized before revocation');
        // Simulate an external directory sync without Joomla user save events or cache clearing.
        $db->setQuery("UPDATE #__user_usergroup_map SET group_id=2 WHERE user_id=$id AND group_id=3")->execute();
        checkRole($db->getAffectedRows()===1,'External Author membership removed');
    } else {
        checkRole(!Rights::teamAccess($captain),'Removed group no longer grants team tasks');
    }
    echo "PASS: $stage external group with active frontend session\n";
    exit;
}
if (in_array($stage,['draft','restored'],true)) {
    checkRole(!Rights::central() && count(Rights::bindings()??[])===1,'Draft must not change active assignments');
    echo "PASS: $stage RC1 assignment retained\n";
    exit;
}
checkRole(in_array($stage,['active','played'],true) && Rights::central(),'Central permissions active');
$director=$users->loadUserByUsername('director112');
$limited=$users->loadUserByUsername('review112');
$youth=$users->loadUserByUsername('youth112');
$editor=$users->loadUserByUsername('editor112');
$sport=$users->loadUserByUsername('sport113');
checkRole(!Rights::allows($sport,'O15',$scope),'League approval disabled');
checkRole(Rights::allows($sport,'O02',$scope) && !Rights::allows($editor,'O02',$scope),'Separate captain appointment');
checkRole(!Rights::allows($youth,'O02',$scope) && Rights::allows($youth,'O02',$scope+['area'=>1]),'Youth team boundary');
if ($stage==='active' && in_array(3,array_map('intval',$captain->getAuthorisedGroups()),true)) {
    checkRole(!Rights::allows($captain,'O15',$scope) && Rights::allows($captain,'O33',$scope)
        && !Rights::allows($captain,'O09',$scope) && !Rights::allows($captain,'O31',$scope)
        && !Rights::allows($captain,'O33',['season'=>$season+1]+$scope),'Inherited captain scope, local change and exception');
}
checkRole(!$director->authorise('matemate.run','com_matemate') && TournamentRules::canFrontendManage($director),'No second sport ACL');
checkRole(Rights::allows($director,'E15',['tournament'=>$direct]) && Rights::allows($director,'E16',['tournament'=>$direct]),'Direct rating grant');
checkRole(Rights::allows($limited,'E15',['tournament'=>$review]) && !Rights::allows($limited,'E16',['tournament'=>$review]),'Missing rating grant');
checkRole(!Rights::allows($director,'C01',['tournament'=>$other]) && !Rights::allows($director,'E15',['tournament'=>$other]),'Foreign tournament');
checkRole(Rights::allows($editor,'H17') && Rights::allows($editor,'H18') && !Rights::allows($editor,'N08'),'Calendar editor');
foreach (['N04','N05','N06','N07'] as $code) {
    checkRole(!Rights::allows($youth,$code) && Rights::allows($youth,$code,['area'=>1]),'Youth only '.$code);
}
$bindings=Rights::bindings();
checkRole($bindings[0]['role']===11 && Rights::allows($users->loadUserByUsername('helper110a'),'E08',
    ['tournament'=>$bindings[0]['tournament'][0]]),'Inherited legacy helper grant preserved');
foreach ($events as $id) {
    $event=S::tournament($id);
    $rated=$stage==='played' && $id===$direct;
    checkRole($event->status===($rated?'completed':'active'),'Tournament status '.$id);
    checkRole((int)$event->rating_approval_requested===(int)($stage==='played' && $id===$review),'Approval status '.$id);
    foreach (S::tournamentPlayers($id) as $person) {
        checkRole(ModernRatings::state((int)$person->player_id,'glicko2')['played']===(int)$rated,'Rating applied exactly once');
    }
}
if ($stage==='played') {
    checkRole((Rights::youth()['group_name']??'')==='U18 proposal','Youth defaults');
    checkRole(!$db->setQuery("SELECT id FROM #__usergroups WHERE title='U18 proposal'")->loadResult(),'No group provisioning');
}
echo "PASS: ".$stage." Joomla users, permissions, tournament and rating states\n";
