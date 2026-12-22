<?php
namespace Joomla\CMS\Router;
class Route {public static function _($uri,$x){return $uri;}}
namespace Joomla\CMS\HTML;
class HTMLHelper {public static function _($key){return '';}}
namespace Joomla\CMS\Session;
class Session {public static bool $valid=true; public static function checkToken($method){return self::$valid;}}
namespace Joomla\CMS;
class Factory {
    public static array $data=[], $state=[];
    public static string $lang='de-DE';
    public $post;
    public static function getApplication(){return new self;}
    public static function getContainer(){return new self;}
    public function getLanguage(){return $this;}
    public function getTag(){return self::$lang;}
    public function getInput(){$this->post=$this;return $this;}
    public function getSession(){return $this;}
    public function set($key,$val){self::$state[$key]=$val;}
    public function getCmd($key,$default=''){return self::$data[$key]??$default;}
    public function getString($key,$default=''){return self::$data[$key]??$default;}
    public function getInt($key,$default=0){return (int)(self::$data[$key]??$default);}
    public function get($key,$default=null,$type=null){return $type?(self::$data[$key]??$default):(self::$state[$key]??$this);}
    public function createCacheController(...$args){return $this;}
    public function clean(){}
    public function enqueueMessage($text){}
    public function loadUserById($id){return new User($id);}
}
class User {
    public function __construct(public int $id){}
    public function authorise($a,$c){return $this->id===1;}
    public function getAuthorisedGroups(){return [5];}
}
namespace MateMate\Component\MateMate\Administrator\Shared;
use Joomla\CMS\Factory;
use Joomla\CMS\User;
class MateMateService {
    public static string $params='{}';
    public static function db(){return new self;}
    public function setQuery($query){return $this;}
    public function loadResult(){return self::$params;}
    public function loadObjectList(){return [(object)['id'=>1,'label'=>'Admin'],(object)['id'=>5,'label'=>'Guest <test>']];}
    public function quote($v){if ($v!==self::$params && strlen($v)>2 && str_contains($v,'rights_')) self::$pending??=$v;return $v;}
    public static ?string $pending=null;
    public function execute(){self::$params=self::$pending;self::$pending=null;}
    public function getAffectedRows(){return 1;}
}
require __DIR__.'/../com_matemate/admin/src/Shared/TaskRights.php';
require __DIR__.'/../com_matemate/admin/src/Shared/RightsPanel.php';
$user=new User(1);
foreach (['de-DE','en-GB'] as $lang) {
    Factory::$lang=$lang;
    foreach (['roles','users','groups','matrix','effective'] as $pane) {
        Factory::$data=['pane'=>$pane];
        $html=RightsPanel::render($user);
        if (!str_contains($html,'data-mm-settings') || str_contains($html,'JSON') || str_contains($html,'Guest <test>')) throw new \LogicException($pane);
        if (isset($argv[1]) && $pane==='matrix') file_put_contents($argv[1],$html);
    }
}
function perform(string $operation,array $payload=[]): void {
    global $user;
    Factory::$data=$payload+['operation'=>$operation,'section'=>'rights','revision'=>hash('sha256',MateMateService::$params)];
    RightsPanel::save($user,new Factory);
}
perform('assign',['complete'=>1,'pane'=>'users','subject'=>5,'role'=>7,'tournament'=>['5'],'omit'=>['E16']]);
if (isset(json_decode(MateMateService::$params,true)['rights_bindings'])) throw new \LogicException('auto activation');
try {perform('activate',['confirm'=>1]); throw new \LogicException('bypassed review');} catch (\RuntimeException) {}
Factory::$data=['review'=>1];
if (!str_contains(RightsPanel::render($user),'Activate for all accounts')) throw new \LogicException('review');
perform('activate',['confirm'=>1]);
if ((json_decode(MateMateService::$params,true)['rights_bindings'][0]['omit']??[])!==['E16']) throw new \LogicException('omissions lost');
perform('restore',['confirm'=>1]);
if (isset(json_decode(MateMateService::$params,true)['rights_bindings'])) throw new \LogicException('restore');
perform('clone',['role'=>9,'name'=>'Captain example']);
perform('assign',['complete'=>1,'pane'=>'groups','subject'=>5,'role'=>16,'team'=>['1'],'season'=>['5'],'omit'=>['O09']]);
Factory::$data=['review'=>1];
RightsPanel::render($user);
perform('activate',['confirm'=>1]);
$binding=json_decode(MateMateService::$params,true)['rights_bindings'][0];
if ($binding['role']!==16 || $binding['team']!==[1] || $binding['season']!==[5]) throw new \LogicException('captain pair');
perform('remove',['assignment'=>0,'confirm'=>1]);
Factory::$data=['review'=>1];
RightsPanel::render($user);
perform('activate',['confirm'=>1]);
if ((json_decode(MateMateService::$params,true)['rights_bindings']??null)!==[]) throw new \LogicException('last assignment');
echo "Panel lifecycle passed\n";
