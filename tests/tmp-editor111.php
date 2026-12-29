<?php
/**
 * Integration-style service tests using the real service and schema, a tiny
 * Joomla database API adapter, and Python's in-memory SQLite. MySQL DDL is
 * translated; FOR UPDATE is stripped because SQLite cannot test InnoDB locks.
 * Run: php tests/rating-service.php (requires python3).
 */
namespace Joomla\Database { interface DatabaseInterface {} }
namespace Joomla\CMS\Component {
    class ComponentHelper {
        public static array $params = [];
        public static function getParams($component){return new class {
            public function get($name,$default){return ComponentHelper::$params[$name]??$default;}
        };}
    }
}
namespace Joomla\CMS {
    class TestInput {public $post; public function __construct(private array $values=[],?array $post=null){if($post!==null)$this->post=new self($post);}public function getInt($k,$d=0){return (int)($this->values[$k]??$d);}public function getFloat($k,$d=0){return (float)($this->values[$k]??$d);}public function getString($k,$d=''){return (string)($this->values[$k]??$d);}public function getCmd($k,$d=''){return (string)($this->values[$k]??$d);}public function get($k,$d=null,$filter=null){return $this->values[$k]??$d;}public function getMethod(){return Factory::$post?'POST':'GET';}}
    class Factory {
        public static $db; public static array $styles = [];
        public static function getContainer(){return new class {public function get($id){return Factory::$db;}};}
        public static array $rights = ['*']; public static bool $guest = false; public static array $request = [], $post = [], $messages = []; public static string $redirect = '';
        public static function getApplication(){return new class {
            public function getLanguage(){return new class {public function getTag(){return 'de-DE';}};}
            public function getDocument(){return new class {public function setTitle($title){} public function getWebAssetManager(){return new class {public function registerAndUseScript(...$args){} public function registerAndUseStyle(...$args){Factory::$styles[]=$args;}};}};}
            public function getIdentity(){return new class {public function authorise($a,$c){return in_array('*',Factory::$rights)||in_array($a,Factory::$rights);} public bool $guest; public int $id=5; public function __construct(){$this->guest=Factory::$guest;}};}
            public function getInput(){return new TestInput(Factory::$request,Factory::$post);}
            public function enqueueMessage($message,$type='message'){Factory::$messages[]=[$message,$type];}
            public function redirect($url){Factory::$redirect=$url;}
        };}
        public static function getDate(){return new class {public function toSql(){return '2026-12-06 12:00:00';} public function format($fmt){return '2026-12-06';}};}
    }
}
namespace Joomla\CMS\Form {
    class Form {
        private \SimpleXMLElement $xml;
        public function __construct(string $name) {}
        public function setDatabase(\Joomla\Database\DatabaseInterface $db) {}
        public function load(string $xml) { $this->xml=new \SimpleXMLElement($xml); }
        public function getLabel(string $key) { return (string)$this->xml->field['label']; }
        public function getInput(string $key) { return '<input name="'.$this->xml->field['name'].'">'; }
    }
}
namespace Joomla\CMS\MVC\Controller { class BaseController {} }
namespace Joomla\CMS\Session { class Session {public static bool $valid=true; public static function checkToken($method){return self::$valid;}} }
namespace Joomla\CMS\HTML { class HTMLHelper {public static function _($name){return '<input type="hidden" name="test-token" value="1">';}} }
namespace Joomla\CMS\Language { class Text {public static function _($key){
        if (str_starts_with($key,'COM_MATEMATE_NAV_')) {
            static $strings;
            $strings??=parse_ini_file(__DIR__.'/../com_matemate/language/de-DE/com_matemate.ini',false,INI_SCANNER_RAW);
            return $strings[$key]??$key;
        }
        return $key;
    } public static function sprintf($key,...$args){return $key.' '.implode(' ', $args);}} }
namespace Joomla\CMS\Router { class Route {public static function _($url,$x=true){return $url;}} }
namespace Joomla\CMS\Uri { class Uri {public static function root($x=false){return '';}} }
namespace {
    use Joomla\CMS\Factory;
    use Joomla\CMS\Component\ComponentHelper;
    use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/UpdateGuard.php';
    require __DIR__.'/../com_matemate/admin/src/Service/UpdatePanel.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
    require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
    require __DIR__.'/../com_matemate/site/src/Service/SiteRenderer.php';
    require __DIR__.'/../com_matemate/site/src/Controller/DisplayController.php';
    require __DIR__.'/../com_matemate/admin/src/Controller/DisplayController.php';
    // The local PHP CLI has no mbstring; this ASCII-only fixture can use basic strings.
    if (!function_exists('mb_substr')) {function mb_substr($s,$start,$len){return substr($s,$start,$len);}}
    if (!function_exists('mb_strtoupper')) {function mb_strtoupper($s){return strtoupper($s);}}
    final class QueryDouble {
        private $select='*',$from='',$joins=[],$where=[],$order='',$group='';
        public function select($s){$this->select=$s;return $this;}
        public function from($s){$this->from=$s;return $this;}
        public function join($type,$s){$this->joins[]="$type JOIN $s";return $this;}
        public function where($s){$this->where[]=$s;return $this;}
        public function order($s){$this->order=$s;return $this;}
        public function group($s){$this->group=$s;return $this;}
        public function __toString(){return 'SELECT '.$this->select.' FROM '.$this->from.' '.implode(' ',$this->joins).($this->where?' WHERE '.implode(' AND ',$this->where):'').($this->group?' GROUP BY '.$this->group:'').($this->order?' ORDER BY '.$this->order:'');}
    }
    final class DbDouble implements \Joomla\Database\DatabaseInterface {
        private $process,$pipes,$query;
        public function __construct(){
            $python=<<<'PY'
import json,sys,sqlite3,re
c=sqlite3.connect(':memory:', isolation_level=None)
c.row_factory=sqlite3.Row
c.create_function('GREATEST', -1, max)
c.create_function('UTC_TIMESTAMP', 0, lambda: '2026-12-12 12:00:00')
s=open(sys.argv[1]).read().replace('#__','test_')
s=re.sub(r'(?:BIG)?INT UNSIGNED NOT NULL AUTO_INCREMENT', 'INTEGER PRIMARY KEY AUTOINCREMENT', s)
s=re.sub(r'(?m)^  PRIMARY KEY \(`id`\),?\n','',s)
s=re.sub(r'(?m)^  KEY [^\n]+\n','',s)
s=re.sub(r'(?m)^  UNIQUE KEY `[^`]+` (\([^\n]+?\)),?$',r'  UNIQUE \1,',s)
s=re.sub(r',\s*\) ENGINE=[^;]+;', '\n);',s)
s=re.sub(r'\) ENGINE=[^;]+;', ');',s)
c.executescript(s)
c.execute('CREATE TABLE test_matemate_calendar(id INTEGER PRIMARY KEY, title TEXT, source_key TEXT UNIQUE, payload TEXT, revision INTEGER)')
c.execute('CREATE TABLE test_matemate_categories(id INTEGER PRIMARY KEY, title TEXT, section TEXT, payload TEXT)')
for line in sys.stdin:
 try:
  q=json.loads(line); cur=c.execute(q['sql'],q.get('args',[])); rows=[dict(r) for r in cur.fetchall()] if cur.description else []
  print(json.dumps({'rows':rows,'last':cur.lastrowid}),flush=True)
 except Exception as e: print(json.dumps({'error':str(e)}),flush=True)
PY;
            $this->process=proc_open(['python3','-u','-c',$python,__DIR__.'/../com_matemate/admin/sql/install.mysql.utf8.sql'],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','php://stderr','a']],$this->pipes);
            if(!is_resource($this->process))throw new RuntimeException('Python SQLite test process could not start');
        }
        public function __destruct(){foreach($this->pipes as $p)if(is_resource($p))fclose($p);if(is_resource($this->process))proc_close($this->process);}
        public function sql(string $sql,array $args=[]): array {
            // SQLite has no MySQL connection locks. Exercise contention separately on MySQL.
            if (preg_match('/^SELECT (?:GET|RELEASE)_LOCK\(/',$sql)) return ['rows'=>[[1]]];
            $sql=str_replace('#__','test_',$sql);$sql=preg_replace('/\s+FOR UPDATE\s*$/i','',$sql);
            fwrite($this->pipes[0],json_encode(['sql'=>$sql,'args'=>$args],JSON_THROW_ON_ERROR)."\n");
            $line=fgets($this->pipes[1]); if($line===false)throw new RuntimeException('SQLite test process exited');
            $r=json_decode($line,true,512,JSON_THROW_ON_ERROR);if(isset($r['error']))throw new RuntimeException($r['error'].' SQL: '.$sql);return $r;
        }
        public function createQuery(){return new QueryDouble();}
        public function getPrefix(){return 'test_';}
        public function loadAssocList($key=null,$column=null){$rows=$this->sql($this->query)['rows'];return $key===null?$rows:array_column($rows,$column,$key);}
        public function quoteName($n,$a=null){return '`'.$n.'`'.($a?' AS `'.$a.'`':'');}
        public function quote($v){return "'".str_replace("'","''",$v)."'";}
        public function setQuery($q){$this->query=(string)$q;return $this;}
        public function execute(){return $this->sql($this->query);}
        public function loadObjectList(){return array_map(fn($x)=>(object)$x,$this->sql($this->query)['rows']);}
        public function loadObject(){return $this->loadObjectList()[0]??null;}
        public function loadResult(){return array_values($this->sql($this->query)['rows'][0]??[])[0]??null;}
        public function insertObject($table,&$obj,$key='id'){$a=(array)$obj;unset($a[$key]);$r=$this->sql('INSERT INTO '.$this->quoteName($table).' ('.implode(',',array_map(fn($x)=>$this->quoteName($x),array_keys($a))).') VALUES ('.implode(',',array_fill(0,count($a),'?')).')',array_values($a));$obj->$key=$r['last'];}
        public function updateObject($table,&$obj,$key='id',$nulls=false){$a=(array)$obj;$id=$a[$key];unset($a[$key]);if(!$nulls)$a=array_filter($a,fn($x)=>$x!==null);$this->sql('UPDATE '.$this->quoteName($table).' SET '.implode(',',array_map(fn($x)=>$this->quoteName($x).'=?',array_keys($a))).' WHERE '.$this->quoteName($key).'=?',[...array_values($a),$id]);}
        public function transactionStart(){$this->sql('BEGIN');}
        public function transactionCommit(){$this->sql('COMMIT');}
        public function transactionRollback(){$this->sql('ROLLBACK');}
        public function insert($table,$a){$obj=(object)$a;$this->insertObject('#__matemate_'.$table,$obj);return (int)$obj->id;}
    }
    function legacyRound(int $tid,array $pairs,bool $single): int {
        global $db;
        $rid=$db->insert('rounds',['tournament_id'=>$tid,'round_no'=>1,'status'=>'open','created'=>'2026-01-01 12:00:00']);
        foreach($pairs as $i=>[$a,$b]) {
            $common=['tournament_id'=>$tid,'round_id'=>$rid];
            if($single) $db->insert('single_games',$common+['board_no'=>$i+1,'white_id'=>$a,'black_id'=>$b]);
            else $db->insert('matches',$common+['match_no'=>$i+1,'team1_id'=>$a,'team2_id'=>$b,'note'=>'']);
        }
        $db->sql("UPDATE #__matemate_tournaments SET status='active',rounds=3 WHERE id=?",[$tid]);
        return $rid;
    }
    $db=Factory::$db=new DbDouble();
    $failed=0;
    function check($label,$test){global $failed;try{if(!$test())throw new RuntimeException('unexpected result');echo "PASS: $label\n";}catch(Throwable $e){++$failed;echo "FAIL: $label: {$e->getMessage()}\n";}}
require __DIR__.'/fixtures/calendar-settings.php';
}
