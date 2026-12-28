<?php
namespace Joomla\CMS\Component;
use MateMate\Component\MateMate\Administrator\Shared\{Rights,RightsDraft};
define('_JEXEC',1);
class ComponentHelper {
    public static array $params=['members_enabled'=>1,'rights_policy'=>['version'=>2]];
    public static function getParams($component){return new self;}
    public function get($key,$default=null){return self::$params[$key]??$default;}
}
require __DIR__.'/../com_matemate/admin/src/Shared/Rights.php';
require __DIR__.'/../com_matemate/admin/src/Shared/RightsDraft.php';
$user=new class {
    public int $id=23;
    public function authorise($action,$asset){return $action!=='core.admin';}
    public function getAuthorisedGroups(){return [5];}
};
function expect117(bool $condition,string $message): void
{
    if (!$condition) throw new \LogicException($message);
}
$params=&ComponentHelper::$params;
$params['rights_bindings']=[['group'=>5,'role'=>16]];
expect117((Rights::PROFILES[16]??'')==='Kassenwart','treasurer');
foreach (range(1,20) as $n) expect117(Rights::allows($user,sprintf('B%02d',$n)),'B'.$n);
foreach (range(1,17) as $n) expect117(Rights::member($user,sprintf('P%02d',$n),5),'P'.$n);
foreach (['A05','C02','H04','O01','M06','N08','G01','L05'] as $code) expect117(!Rights::allows($user,$code),$code);
expect117(Rights::allows($user,'A04') && Rights::memberAccess($user),'navigation');
$params['rights_bindings']=[['user'=>23,'role'=>5,'area'=>[1],'player'=>[7]]];
expect117(Rights::member($user,'P09',7) && !Rights::member($user,'P09',6) && !Rights::member($user,'P13',7),'youth');
unset($params['rights_bindings'][0]['area']);
expect117(!Rights::member($user,'P09',7),'no area');
$params['rights_bindings']=[['user'=>23,'role'=>10,'player'=>[7]]];
expect117(Rights::member($user,'P07',7) && !Rights::member($user,'P07',6) && !Rights::member($user,'P08',7),'coach');
$params['rights_bindings']=[['group'=>5,'role'=>3]];
expect117(Rights::member($user,'P07',6) && !Rights::member($user,'P13',6) && !Rights::allows($user,'M03'),'manager');
$params['rights_bindings']=[['group'=>5,'role'=>2,'omit'=>['P13']]];
expect117(!Rights::allows($user,'M03') && !Rights::allows($user,'M06'),'no fees via backups');
$params['rights_bindings']=[['group'=>5,'role'=>16]];
$params['rights_policy']['roles'][16]=['base'=>7,'name'=>'Old clone','changes'=>[]];
$draft=RightsDraft::start($params);
expect117($draft['bindings'][0]['role']===17 && $draft['policy']['roles'][17]['name']==='Old clone' && !isset($draft['policy']['roles'][16]),'preserve local role');
expect117(!Rights::member($user,'P13',6),'no old role escalation');
$params['rights_policy']=['version'=>2,'roles'=>[]];
$params['rights_bindings']=[['user'=>23,'role'=>9,'team'=>[2],'season'=>[3]]];
$entry=['team'=>2,'season'=>3,'stage'=>'active','versions'=>[
    ['since'=>'2001-01-01','roster'=>[6=>['rank'=>1]]],
    ['since'=>'2999-01-01','roster'=>[7=>['rank'=>1]]],
]];
$load=static fn(array $e)=>Rights::clearAppointments([['kind'=>'entry','payload'=>json_encode($e)]]);
$load($entry);
expect117(Rights::member($user,'P07',6) && !Rights::member($user,'P07',7),'only current approved roster');
$params['rights_bindings'][0]['omit']=['O09'];
expect117(!Rights::member($user,'P07',6),'captain contact exclusion');
unset($params['rights_bindings'][0]['omit']);
foreach ([['stage'=>'draft'],['stage'=>'closed'],['team'=>4],['season'=>4]] as $change) {
    $load($change+$entry);
    expect117(!Rights::member($user,'P07',6),'wrong team, season or stage');
}
$params['rights_bindings']=[['group'=>5,'role'=>2,'omit'=>['P14']]];
expect117(!Rights::allows($user,'M06'),'no restoration without fee editing');
$params['rights_bindings']=[['group'=>5,'role'=>16]];
$params['members_enabled']=0;
expect117(!Rights::member($user,'P07',6) && !Rights::memberAccess($user),'disabled directory');
$params['members_enabled']=1;
unset($params['rights_policy']);
expect117(!Rights::member($user,'P13',6) && !Rights::memberAccess($user),'disabled rights');
unset($params['rights_bindings']);
expect117(!Rights::allows($user,'P01'),'legacy');
echo "PASS membership permissions, scope and old local clone\n";
