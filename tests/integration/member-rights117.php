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
// Run only on the synthetic role-scenarios installation. Restore in the Python finally block.
$where=" WHERE type='component' AND element='com_matemate'";
$raw=$db->setQuery('SELECT params FROM #__extensions'.$where)->loadResult();
$params=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
$write=static function(string $value) use ($db,$where): void {
    $db->setQuery('UPDATE #__extensions SET params='.$db->quote($value).$where)->execute();
    Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
        ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
};
if ($stage==='restore') {
    $prior=stream_get_contents(STDIN);
    checkRole(!empty(json_decode($prior,true,64,JSON_THROW_ON_ERROR)['rights_bindings']),'Saved fixtures');
    $write($prior);
    exit;
}
$entry=json_decode($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='entry' AND title='Synthetic113 entry'")->loadResult(),true,32,JSON_THROW_ON_ERROR);
$pid=(int)array_key_first($entry['roster']);
$other=(int)$db->setQuery('SELECT MAX(id) FROM #__matemate_players WHERE id<>'.$pid)->loadResult();
checkRole($other>0 && $pid>0 && $other!==$pid,'Test players');
$roles=[2,3,4,5,7,9,10,13,14,16];
if ($stage==='assign') {
    checkRole(!Rights::central() && count(Rights::bindings()??[])===1,'RC1 fixture');
    $params['members_enabled']=1;
    $params['rights_policy']=['version'=>2,'roles'=>[]];
    foreach ($roles as $role) {
        $subject=$users->loadUserByUsername('r117user'.$role);
        checkRole((int)$subject->id>0 && !$subject->authorise('core.admin','com_matemate'),'Non-admin test account');
        $params['rights_bindings'][]=['role'=>$role,'user'=>(int)$subject->id]+match ($role) {
            5=>['area'=>[1],'player'=>[$pid]],
            9=>['team'=>[$entry['team']],'season'=>[$entry['season']]],
            10=>['player'=>[$pid]],
            default=>[],
        };
    }
    $write(json_encode($params,JSON_THROW_ON_ERROR));
    echo json_encode([$pid,$raw],JSON_THROW_ON_ERROR);
    exit;
}
checkRole($stage==='check' && Rights::central(),'Expected active fixture');
foreach ($roles as $role) {
    $subject=$users->loadUserByUsername('r117user'.$role);
    $full=in_array($role,[2,16],true);
    $reader=in_array($role,[3,4,13],true);
    foreach ([$pid,$other] as $p) {
        $assigned=($p===$pid);
        $youth=$role===5 && $assigned;
        $team=$role===9 && $assigned;
        $coach=$role===10 && $assigned;
        foreach (range(1,17) as $number) {
            $right=sprintf('P%02d',$number);
            $expected=$full || match($number){
                1=>$reader||$youth||$team,
                5=>$reader||$youth,
                7=>$reader||$youth||$team||$coach,
                9,11=>$youth,
                default=>false,
            };
            checkRole(Rights::member($subject,$right,$p)===$expected,"Role $role / $right / assigned ".(int)$assigned);
        }
    }
    checkRole(Rights::allows($subject,'M03')===($role===2),"Full backup boundary $role");
    if ($role===16) {
        foreach (range(1,20) as $n) checkRole(Rights::allows($subject,sprintf('B%02d',$n)),'Treasurer players '.$n);
        foreach (['N01','N08','A05','O01','C02','M06','G01','H04'] as $code)
            checkRole(!Rights::allows($subject,$code),'Treasurer separation '.$code);
    }
}
foreach (range(1,17) as $number) {
    $code=sprintf('P%02d',$number);
    checkRole(Rights::member($users->loadUserByUsername(getenv('MM_QA_USER')),$code,$pid),'Super user');
    checkRole(!Rights::member(new Joomla\CMS\User\User(),$code,$pid),'Guest denied');
}
echo "PASS RC7 real Joomla identities, scoped players, team and season, treasurer and backup boundaries\n";
