<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
use function Joomla\CMS\Component\check;
class MateMateService {
    public static array $entries=[];
    public static function db(){return new self;}
    public function setQuery($query){return $this;}
    public function loadColumn(){return array_map('json_encode',self::$entries);}
}
require __DIR__.'/team-rights.php';
$today=gmdate('Y-m-d');
$appointment=['start'=>$today,'end'=>$today,'deputy'=>6,'accounts'=>['deputy'=>23],'grant'=>['deputy'=>true]];
$entry=['stage'=>'active','leaders'=>[$appointment]]+$scope;
MateMateService::$entries=[$entry];
Rights::clearAppointments();
$check=fn()=>Rights::allows($account,'O03',$scope);
check($check() && Rights::teamAccess($account),'automatic deputy');
foreach (['O01','O02','O06','O27','N08','A03','B03'] as $code) check(!Rights::allows($account,$code,$scope),$code);
check(!Rights::allows($account,'O03',['team'=>7]+$scope),'foreign team');
check(!Rights::allows($account,'O03',['season'=>7]+$scope),'foreign season');
$params['rights_policy']['roles'][9]=['base'=>9,'name'=>'Restricted','changes'=>['O09'=>'-']];
check(!Rights::allows($account,'O09',$scope),'role restriction');
unset($params['rights_policy']['roles'][9]);
MateMateService::$entries=[['leaders'=>[['omit'=>['O09']]+$appointment]]+$entry];
Rights::clearAppointments();
check(!Rights::allows($account,'O09',$scope),'delegation ceiling');
$params['rights_policy']['version']=1;
check(!$check() && !Rights::teamAccess($account),'inactive permissions');
$params['rights_policy']['version']=2;
foreach ([['stage'=>'closed'],['leaders'=>[['grant'=>[]]+$appointment]],['leaders'=>[['revoked'=>true]+$appointment]],['leaders'=>[['end'=>'2000-01-01']+$appointment]],['leaders'=>[['start'=>'2200-01-01']+$appointment]]] as $change) {
    MateMateService::$entries=[$change+$entry];
    Rights::clearAppointments();
    check(!$check(),'inactive');
}
$params['rights_bindings']=[['role'=>9,'user'=>23,'team'=>[8],'season'=>[5]]];
check($check(),'manual survives');
echo "Leadership passed\n";
