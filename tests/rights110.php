<?php
namespace Joomla\CMS\Component;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
define('_JEXEC',1);
class ComponentHelper {
    public static array $bindings=[];
    public static function getParams($component){return new self;}
    public function get($key,$default=null){return self::$bindings;}
}
class Account {
    public bool $guest=false;
    public array $groups=[10,20];
    public function getAuthorisedGroups(){return $this->groups;}
    public function authorise($action,$asset){return in_array($action,['matemate.run','core.manage'],true);}
}
require __DIR__.'/../com_matemate/admin/src/Shared/Rights.php';
function verify(bool $ok,string $label){if(!$ok)throw new \RuntimeException($label);}
verify(count(Rights::matrix())===220,'rows');
foreach(Rights::matrix() as $code=>$row){
    verify(preg_match('/^[A-O][0-9]{2}$/D',$code) && count($row['roles'])===15,$code);
    foreach($row['roles'] as $scope) verify(in_array($scope,str_split('+-PIAJTES'),true),$code);
}
$u=new Account;
function check(string $id,bool $expected,array $context=[]){
    global $u;
    verify(Rights::allows($u,$id,$context)===$expected,$id.json_encode($context));
}
ComponentHelper::$bindings=[['group'=>10,'role'=>7,'tournament'=>[1]],['group'=>20,'role'=>11,'tournament'=>[2]]];
foreach(['E15','E16'] as $id){check($id,true,['tournament'=>1]);check($id,false,['tournament'=>2]);check($id,false);}
check('E08',true,['tournament'=>2]);check('E09',false,['tournament'=>2]);check('B06',false);
ComponentHelper::$bindings=[['group'=>10,'role'=>8,'tournament'=>[3]]];
check('E14',false,['tournament'=>3]);check('E12',true,['tournament'=>3]);
ComponentHelper::$bindings[0]['delegate']=true;
check('E14',true,['tournament'=>3]);
ComponentHelper::$bindings=[['group'=>10,'role'=>4]];
check('B05',true);check('M06',true);check('N08',false);check('O27',false);
ComponentHelper::$bindings=[['group'=>10,'role'=>5,'tournament'=>[7]]];
check('E15',true,['tournament'=>7]);check('E15',false,['tournament'=>8]);check('B07',false,['player'=>7]);
ComponentHelper::$bindings=[['group'=>10,'role'=>13]];
check('L09',false);check('L09',true,['import'=>'player']);check('L12',false,['import'=>'series']);
check('ZZZ',false);
echo "Matrix and scope checks passed\n";
