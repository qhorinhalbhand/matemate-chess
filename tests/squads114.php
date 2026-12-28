<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
define('_JEXEC',1);
foreach (['SquadForms','SquadRules','Squads'] as $name) require __DIR__.'/../com_matemate/admin/src/Shared/'.$name.'.php';

final class Rights {
    public static array $deny=[];
    public static function allows($user,$code,$scope):bool{return !in_array($code,self::$deny,true);}
}
final class TestStorage {
    public array $saved=[];
    public function updateObject($table,$o,$key){$this->saved[$o->id]=json_decode($o->payload,true,64,JSON_THROW_ON_ERROR);}
}
function expect114($value,$msg){if (!$value) throw new \RuntimeException($msg);}
function attempt114($data,$input,$allow=true){
    $ref=new \ReflectionClass(Squads::class);
    $s=$ref->newInstanceWithoutConstructor();
    $db=new TestStorage();
    foreach (['rows'=>$data,'db'=>$db,'user'=>(object)['id'=>10],'stamp'=>'test','de'=>true] as $key=>$v)
        $ref->getProperty($key)->setValue($s,$v);
    try {$ref->getMethod('applyLeague')->invoke($s,$input+['entry'=>'4','stamp'=>'test']);}
    catch (\DomainException $ex){if ($allow) throw $ex;return [];}
    expect114($allow,'Unexpected success');
    return $db->saved[4];
}
$row=['id'=>4,'team'=>1,'season'=>2,'group'=>'A','number'=>1,'boards'=>4,'first'=>1,'stage'=>'approved','versions'=>[['roster'=>[8=>[]],'since'=>'2026-09-10']],'title'=>'Club','roster'=>[8=>[]],'system'=>'list','profile'=>'regional','lowest'=>false];
$data=['team'=>[1=>['title'=>'Club','youth'=>0,'number'=>1]],'entry'=>[4=>$row,5=>['id'=>5,'group'=>'B']+$row],
    'season'=>[2=>['year'=>2026,'title'=>'Test','end'=>'2027-07-01']],
    'fixture'=>[['entry'=>5,'date'=>'2026-11-01','line'=>[8],'requests'=>[]]]];
$revoke=['action113'=>'revoke','reason'=>'Correction','sure'=>'1'];
$result=attempt114($data,$revoke);
expect114(!$result['versions'] && !empty($result['revoked']),'preserve withdrawn version');
$data['entry'][5]['group']='A';
attempt114($data,$revoke,false);
$data['fixture'][0]['line']=[];
$data['fixture'][0]['requests']=[8=>['entry'=>4]];
attempt114($data,$revoke,false);
Rights::$deny=['O06'];
unset($data['fixture']);
attempt114($data,$revoke,false);
Rights::$deny=[];
$data['entry']=[4=>['stage'=>'draft','versions'=>[]]+$row];
$edit=['action113'=>'settings','team'=>'1','season'=>'2','group'=>'A','title'=>'League','class'=>'A','boards'=>'2','level'=>'1','rulesDate'=>'2026-07-01','deadline'=>'2026-09-10','profile'=>'custom','system'=>'squad','sure'=>'1'];
$result=attempt114($data,$edit);
expect114($result['system']==='squad' && $result['profile']==='custom' && $result['roster'][8]['rank']===1,'change structure');
attempt114($data,['sure'=>'0']+$edit,false);
attempt114($data,['profile'=>'regional']+$edit,false);
attempt114($data,['stamp'=>'stale']+$edit,false);
echo "PASS RC4 scope, dependencies, edit, confirmation, ACL, stale writes\n";

$locked=[5=>[],7=>['protected'=>true]];
expect114(SquadRules::preserves($locked,[5,7,9]),'append');
expect114(!SquadRules::preserves($locked,[7,5]),'swap');
expect114(!SquadRules::preserves($locked,[5]),'delete');
