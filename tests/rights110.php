<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
class MateMateService {
    public static bool $published=true;
    public static function h(string $s){return htmlspecialchars($s);}
    public static function tournamentPlayers($id,$t){
        return [(object)['id'=>1,'player_id'=>23,'snapshot_first'=>'Private','snapshot_last'=>'Surname','snapshot_nickname'=>'Hidden',
            'public_visibility'=>'hidden','public_first_name'=>'Private','birth_date'=>'2000-05-01','entry_dwz'=>1337],
            (object)['id'=>2,'player_id'=>24,'snapshot_first'=>'Other','snapshot_last'=>'Visible','snapshot_nickname'=>'Ace','public_visibility'=>'full']];
    }
    public static function visibleRounds($id){return [(object)['round_no'=>1,'id'=>9]];}
    public static function roundPhase($r){return 'running';}
    public static function isSingle($t){return true;}
    public static function singleGames($id){return [(object)['round_id'=>9,'id'=>8,'white_id'=>23,'black_id'=>24,'board_no'=>3,'result'=>''],
        (object)['round_id'=>9,'id'=>10,'white_id'=>23,'black_id'=>24,'board_no'=>4,'result'=>'black']];}
    public static function tournament(int $tid): object {
        return (object)['published'=>self::$published,'status'=>'active','archived'=>0,'discipline'=>'960'];
    }
}
class BergerSchedule {public static function reportRound($t,$rounds){return 1;}}
class SingleRenderer {public static function form($task,$id,$url,$admin){return '<form data-task="'.$task.'">';}}
namespace Joomla\CMS\Component;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
define('_JEXEC',1);
class ComponentHelper {
    public static array $bindings=[], $policy=[];
    public static function getParams($component){return new self;}
    public function get($key,$default=null){return $key==='rights_bindings'?self::$bindings:self::$policy;}
}
class Account {
    public bool $guest=false; public int $id=23;
    public array $groups=[10,20];
    public function getAuthorisedGroups(){return $this->groups;}
    public function authorise($action,$asset){return in_array($action,['matemate.run','core.manage'],true);}
}
require __DIR__.'/../com_matemate/admin/src/Shared/Rights.php';
function verify(bool $ok,string $label){if(!$ok)throw new \RuntimeException($label);}
// Keep the signed-off 15-column annex intact. Check new rights independently.
$annex=str_replace("\r\n","\n",file_get_contents(__DIR__.'/../com_matemate/admin/src/Shared/rights-1.1.tsv'));
$annex=preg_replace('/^(D1[34]|O29|O3[0-5]|P\d\d)\t.*\n/m','',$annex);
verify(hash('sha256',preg_replace('/\t[^\t\n]+$/m','',$annex))==='6058f87710481d71f87dc3d6b91a04d9b951cb12d613a4286537d2e379ea0160','approved annex');
verify(count(Rights::matrix())===246,'rows');
foreach(Rights::matrix() as $code=>$row){
    verify(preg_match('/^[A-P][0-9]{2}$/D',$code) && count($row['roles'])===16,$code);
    foreach($row['roles'] as $scope) verify(in_array($scope,str_split('+-PIAJTES'),true),$code);
}
$u=new Account;
foreach(range(2,15) as $role){
    ComponentHelper::$bindings=[['group'=>10,'role'=>$role,'tournament'=>[44]]];
    check('D13',in_array($role,[2,3,4,5,7,8,13]),['tournament'=>44]);
    check('D14',in_array($role,[2,3,4,5,7,13]),['tournament'=>44]);
    if(in_array($role,[5,7,8])) check('D13',false,['tournament'=>45]);
}
function check(string $id,bool $expected,array $context=[]){
    global $u;
    verify(Rights::allows($u,$id,$context)===$expected,$id.json_encode($context));
}
ComponentHelper::$bindings=[['group'=>10,'role'=>7,'tournament'=>[1]],['group'=>20,'role'=>11,'tournament'=>[2]]];
foreach(['F01','F02','F03','F04','F05','F06'] as $id){check($id,true,['tournament'=>1]);check($id,false,['tournament'=>2]);}
foreach(['E15','E16','E18'] as $id){check($id,true,['tournament'=>1]);check($id,false,['tournament'=>2]);check($id,false);}
check('E08',true,['tournament'=>2]);check('E09',false,['tournament'=>2]);check('B06',false);
ComponentHelper::$bindings=[['group'=>10,'role'=>8,'tournament'=>[3]]];
check('E14',false,['tournament'=>3]);check('E12',true,['tournament'=>3]);
ComponentHelper::$bindings[0]['delegate']=true;
check('E14',true,['tournament'=>3]);
ComponentHelper::$bindings=[['group'=>10,'role'=>4]];
check('B05',true);check('M06',false);check('N08',false);check('O27',false);
ComponentHelper::$bindings=[['group'=>10,'role'=>5,'tournament'=>[7]]];
check('E15',true,['tournament'=>7]);check('E15',false,['tournament'=>8]);check('B07',false,['player'=>7]);
ComponentHelper::$bindings=[['group'=>10,'role'=>13]];
check('L09',false);check('L09',true,['import'=>'player']);check('L12',false,['import'=>'series']);
check('ZZZ',false);
check('E15',false,['tournament'=>9]);
verify(Rights::sources($u,'E15',['tournament'=>9],[['group'=>10,'role'=>7,'tournament'=>[9]]])!==[],'preview');
check('E15',false,['tournament'=>9]);
require_once __DIR__.'/../com_matemate/admin/src/Shared/TaskRights.php';
$post=new class {
    public array $values=['return_id'=>9,'tournament_id'=>9];
    public function getInt($key,$default=0){return (int)($this->values[$key]??$default);}
    public function getCmd($key,$default=''){return $this->values[$key]??$default;}
    public function getString($key,$default=''){return $this->values[$key]??$default;}
    public function get($key,$default,$filter){return $this->values[$key]??$default;}
};
ComponentHelper::$bindings=[['group'=>10,'role'=>11,'tournament'=>[9]]];
foreach (['single_result','set_result'] as $task) {
    $dispatch=fn()=>\MateMate\Component\MateMate\Administrator\Shared\TaskRights::check($u,$task,$post,true);
    $dispatch();
    \MateMate\Component\MateMate\Administrator\Shared\MateMateService::$published=false;
    try {$dispatch(); throw new \LogicException('Unpublished');}
    catch (\RuntimeException $e){verify($e->getCode()===403,'Unpublished');}
    \MateMate\Component\MateMate\Administrator\Shared\MateMateService::$published=true;
    foreach (['return_id'=>10,'tournament_id'=>10,'expected_result'=>'white','expected_winner'=>2,'forfeit'=>1,'result'=>'assign','duel'=>['reason'=>'x']] as $key=>$value) {
        $old=$post->values;
        $post->values[$key]=$value;
        try {$dispatch(); throw new \LogicException($key);}
        catch (\RuntimeException $e){verify($e->getCode()===403,$key);}
        $post->values=$old;
    }
}
foreach (['PublicIdentity','TournamentRules','EventDesk'] as $file) require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$file.'.php';
$desk=\MateMate\Component\MateMate\Administrator\Shared\EventDesk::render($u,(object)['id'=>9,'status'=>'active'],'#');
foreach (['Private','Surname','Hidden','2000-05-01','1337','Visible','input name="reason"','expected_result'] as $field) verify(!str_contains($desk,$field),$field);
verify(substr_count($desk,'<form')===1 && str_contains($desk,'Tisch 3') && str_contains($desk,'Ace'),'helper projection');
// The scoped director can work with positions without edit, results or backend permissions.
ComponentHelper::$bindings=[['group'=>10,'role'=>7,'tournament'=>[9],'omit'=>['C03','D02','D13','E08','A04','C01']]];
check('C03',false,['tournament'=>9]);
check('A04',false);
check('E18',true,['tournament'=>9]);
verify(\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::canFrontendTask($u,'change_position'),'Frontend E18');
$positionTask=fn()=>\MateMate\Component\MateMate\Administrator\Shared\TaskRights::check($u,'change_position',$post,true);
$positionTask();
$desk=\MateMate\Component\MateMate\Administrator\Shared\EventDesk::render($u,(object)['id'=>9,'status'=>'active','discipline'=>'960'],'#');
verify(!str_contains($desk,'Tisch 3'),'E18 is not E08');
foreach ([10,9] as $tid) {
    $post->values['tournament_id']=$tid;
    \MateMate\Component\MateMate\Administrator\Shared\MateMateService::$published=$tid!==9;
    try {$positionTask();throw new \LogicException('Unassigned or unpublished position');}
    catch (\RuntimeException $e){verify($e->getCode()===403,'E18 scope');}
}
\MateMate\Component\MateMate\Administrator\Shared\MateMateService::$published=true;
ComponentHelper::$policy=['version'=>2,'roles'=>[]];
foreach (Rights::PROFILES as $role=>$label) {
    ComponentHelper::$bindings=[['group'=>10,'role'=>$role]];
    foreach (Rights::matrix() as $code=>$row) {
        check($code,(!in_array($code,['M02','M03','M04','M05','M06','M07'],true) || $role===2) && $role!==1 && !$row['planned'] && $row['roles'][$role]==='+');
    }
}
ComponentHelper::$policy=['version'=>2,'roles'=>[16=>['base'=>7,'name'=>'Lead','changes'=>['E16'=>'-']]]];
ComponentHelper::$bindings=[['user'=>23,'role'=>16,'tournament'=>[2]],['user'=>24,'role'=>7,'tournament'=>[2]]];
check('E15',true,['tournament'=>2]);check('E16',false,['tournament'=>2]);
check('E15',false,['tournament'=>3]);
ComponentHelper::$bindings=[['group'=>10,'role'=>6,'area'=>[1]]];
check('H04',true,['draft'=>true,'owner'=>23,'area'=>1]);
check('H04',false,['draft'=>true,'owner'=>24,'area'=>1]);
check('H06',false,['draft'=>true,'owner'=>23,'area'=>1]);
ComponentHelper::$bindings=[['group'=>10,'role'=>5,'area'=>[1],'tournament'=>[2]]];
foreach(['N04','N05','N06','N07'] as $c){check($c,false);check($c,true,['area'=>1]);check($c,false,['tournament'=>2]);}
ComponentHelper::$bindings=[['group'=>10,'role'=>12]];
check('H17',true);check('H18',true);check('A03',true);
verify(\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::canManagePlayers($u)===false,'calendar only');
ComponentHelper::$bindings=[['user'=>23,'role'=>13]];
verify(\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::canManagePlayers($u),'central access');
echo "Matrix and scope checks passed\n";
