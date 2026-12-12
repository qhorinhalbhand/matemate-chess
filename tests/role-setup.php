<?php
/** Provisioning regression test with a Joomla table/DB test double. */
namespace Joomla\CMS\Access { class Access { public static bool $danger=false; public static function checkGroup($group,$action,$asset=null){return self::$danger&&$action==='core.admin';} } }
namespace Joomla\CMS\Table { class Usergroup {public $id;private array $row;public function __construct(private $db){} public function bind($row){$this->row=$row;return true;} public function check(){return true;} public function store(){ $this->id=$this->db->newGroup($this->row);return true;} } }
namespace {
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/RoleSetup.php';
    use MateMate\Component\MateMate\Administrator\Shared\RoleSetup as R;
    final class DB {
        public array $groups=[2=>['id'=>2,'title'=>'Registered','parent_id'=>1,'lft'=>2,'rgt'=>3],8=>['id'=>8,'title'=>'Jugendwart','parent_id'=>2,'lft'=>4,'rgt'=>5]];
        public array $assets=['root.1'=>['id'=>1,'rules'=>'{"core.login.site":{"2":1},"core.admin":{"9":1}}'],'com_matemate'=>['id'=>77,'rules'=>'{"matemate.report":{"2":1}}']];
        private string $q=''; private int $next=20; private ?array $snapshot=null; public bool $failComponentWrite=false; public function transactionStart(){$this->snapshot=[$this->groups,$this->assets];} public function transactionCommit(){$this->snapshot=null;} public function transactionRollback(){if($this->snapshot!==null){[$this->groups,$this->assets]=$this->snapshot;$this->snapshot=null;}}
        public function setQuery($q){$this->q=$q;return $this;} public function quote($v){return "'".str_replace("'","''",$v)."'";}
        public function loadObject(){if(str_contains($this->q,'#__assets')){preg_match("/name = '([^']+)'/",$this->q,$m);return (object)$this->assets[$m[1]];}if(preg_match('/WHERE id = (\d+)/',$this->q,$m))return isset($this->groups[(int)$m[1]])?(object)$this->groups[(int)$m[1]]:null;if(preg_match("/title = '([^']+)'/",$this->q,$m)){foreach($this->groups as $g)if($g['title']===$m[1])return (object)$g;}return null;}
        public function updateObject($table, &$row,$key){if($this->failComponentWrite && $row->id===77)return false;foreach($this->assets as &$a)if($a['id']===$row->id)$a['rules']=$row->rules;return true;}
        public function newGroup($data){$id=$this->next++;$this->groups[$id]=$data+['id'=>$id,'lft'=>$id*2,'rgt'=>$id*2+1];return $id;}
    }
    function user($allow){return new class($allow){public bool $guest=false;function __construct(private bool $allow){}function authorise($a,$c){return $this->allow&&$a==='core.admin'&&$c==='root.1';}};}
    $db=new DB();$failed=0;function check($name,$fn){global $failed;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){++$failed;echo "FAIL: $name: {$e->getMessage()}\n";}}
    check('Non-superuser denied before any change',function()use($db){try{R::provision(user(false),$db);return false;}catch(RuntimeException $e){return count($db->groups)===2;}});
    check('Existing same-name groups never get new grants; new groups have minimal permissions',function()use($db){$out=R::provision(user(true),$db);$root=json_decode($db->assets['root.1']['rules'],true);$rules=json_decode($db->assets['com_matemate']['rules'],true);return count($db->groups)===4&&isset($root['core.login.admin'][20])&&!isset($root['core.login.admin'][21])&&isset($rules['core.edit'][20])&&!isset($rules['core.edit'][21])&&!isset($rules['core.manage'][21])&&isset($rules['matemate.run'][21])&&!isset($rules['matemate.run'][8])&&$rules['matemate.report'][2]===1&&$root['core.admin'][9]===1;});
    check('Repeated provisioning preserves custom existing groups and permissions',function()use($db){$before=$db->assets;R::provision(user(true),$db);return count($db->groups)===4&&$before===$db->assets;});
    check('Dangerous Registered inheritance blocks automatic setup',function(){\Joomla\CMS\Access\Access::$danger=true;$db=new DB();try{R::provision(user(true),$db);return false;}catch(RuntimeException $e){return count($db->groups)===2;}finally{\Joomla\CMS\Access\Access::$danger=false;}});
    check('All three new groups are created and ACL writes rolled back on failure, then retry succeeds',function(){
        $db=new DB();unset($db->groups[8]);$before=[$db->groups,$db->assets];$db->failComponentWrite=true;
        try{R::provision(user(true),$db);return false;}catch(RuntimeException $e){if([$db->groups,$db->assets]!==$before)return false;}
        $db->failComponentWrite=false;$out=R::provision(user(true),$db);$root=json_decode($db->assets['root.1']['rules'],true);$rules=json_decode($db->assets['com_matemate']['rules'],true);
        $ids=array_column($db->groups,'id','title');return $out['created']===array_keys(R::ROLES)&&count($db->groups)===4&&isset($root['core.login.admin'][$ids['Spielleiter']],$root['core.login.admin'][$ids['Jugendwart']])&&!isset($root['core.login.admin'][$ids['Turnierleiter']])&&isset($rules['matemate.run'][$ids['Turnierleiter']])&&!isset($rules['core.edit'][$ids['Jugendwart']]);
    });
    exit($failed?1:0);
}
