<?php
namespace Joomla\CMS\Component;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\RightsDraft;

require __DIR__.'/../com_matemate/admin/src/Shared/Rights.php';
require __DIR__.'/../com_matemate/admin/src/Shared/RightsDraft.php';
class ComponentHelper {
    public static array $params=[];
    public static function getParams($component){return new self;}
    public function get($key,$default=null){return self::$params[$key]??$default;}
}
$account=new class {
    public int $id=23;
    public bool $guest=false, $block=false, $admin=false;
    public array $groups=[4];
    public function getAuthorisedGroups(){return $this->groups;}
    public function authorise($action,$asset){return $action!=='core.admin' || $this->admin;}
};
function check(bool $valid,string $label): void {if (!$valid) throw new \LogicException($label);}
$scope=['team'=>8,'season'=>5];
$captain=['group'=>4,'team'=>[8],'season'=>[5]];
$params=&ComponentHelper::$params;
check(!Rights::allows($account,'O03',$scope),'legacy Joomla');
$params['rights_bindings']=[['group'=>4,'role'=>3]];
check(!Rights::allows($account,'O03',$scope),'RC1 binding');
$params['rights_policy']=['version'=>2,'roles'=>[]];
foreach (Rights::PROFILES as $role=>$name) {
    $account->admin=$role===1;
    $params['rights_bindings']=[['role'=>$role,'area'=>[1]]+($role===9?$captain:['group'=>4])];
    for ($i=1;$i<=35;$i++) {
        $code=sprintf('O%02d',$i);
        $active=in_array($i,[1,2,3,4,9,10,29,30,31,32,33,34,35],true);
        $global=($active && in_array($role,[1,2,3,4],true)) || ($role===9 && $i===29);
        $team=$role===9 && in_array($i,[3,4,9,10,30,31,33,34,35],true);
        check(Rights::allows($account,$code,$scope)===($global||$team),"$name $code");
        check(Rights::allows($account,$code,$scope+['area'=>1])===($global||$team||($active && $role===5)),"youth $name $code");
        foreach ([[],['team'=>8],['season'=>5],['team'=>9]+$scope,['season'=>7]+$scope] as $wrong) {
            check(Rights::allows($account,$code,$wrong)===$global,"outside $name $code");
        }
        $account->guest=true;
        check(!Rights::allows($account,$code,$scope),"guest $code");
        $account->guest=false;
    }
}
$params['rights_policy']['roles'][16]=['base'=>9,'name'=>'Local','changes'=>['O09'=>'-']];
$params['rights_bindings']=[['role'=>16,'omit'=>['O31']]+$captain,['role'=>9,'user'=>23,'team'=>[9],'season'=>[6]]];
check(Rights::teamAccess($account),'navigation');
check(!Rights::allows($account,'O09',$scope) && !Rights::allows($account,'O31',$scope),'exceptions');
check(Rights::allows($account,'O33',$scope) && Rights::allows($account,'O09',['team'=>9,'season'=>6]),'template inheritance');
check(!Rights::allows($account,'O33',['team'=>8,'season'=>6]),'combined scope');
$account->groups=[];
check(!Rights::allows($account,'O33',$scope),'revoked group');
$params['rights_bindings']=[];
check(!Rights::teamAccess($account),'revoked assignment');
$choices=['team'=>[8=>'A',9=>'B'],'season'=>[5=>'Winter',6=>'Summer'],'group'=>[4=>'Test']];
$draft=RightsDraft::start($params);
check(isset($draft['policy']['roles'][17]),'move earlier clone');
RightsDraft::validate(['bindings'=>[['role'=>17]+$captain]]+$draft,$choices);
foreach ([['team'=>[8,9]],['season'=>[5,6]],['team'=>[99]],['season'=>[]]] as $wrong) {
    try {
        RightsDraft::validate(['bindings'=>[['role'=>17]+$wrong+$captain]]+$draft,$choices);
        throw new \LogicException('invalid team scope');
    } catch (\InvalidArgumentException) {}
}
echo "Team permissions: 16 profiles x 35 tasks, inherited and revoked assignments passed\n";
