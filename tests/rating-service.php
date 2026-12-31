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
c.execute('ALTER TABLE test_matemate_tournaments ADD COLUMN template_token TEXT')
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
    function createEvent($mode='auto',$rounds=2){
        return S::createTournament(['title'=>'Test','event_date'=>'2026-12-06','format'=>'swiss_fixed','rounds'=>$rounds,'rating_mode'=>$mode],1);
    }
    function seedMatches($tid,$a,$b,$wins){global $db;$date='2026-12-06 12:00:00';
        if(S::tournament($tid)->rating_mode==='openskill') \MateMate\Component\MateMate\Administrator\Shared\ModernRatings::freeze(S::tournament($tid));
        $ids=[];foreach([$a,$b] as $team){$ids[]=$db->insert('teams',['tournament_id'=>$tid,'player1_id'=>$team[0],'player2_id'=>$team[1],'signature'=>implode(':',$team)]);}
        foreach($wins as $i=>$win){$rid=$db->insert('rounds',['tournament_id'=>$tid,'round_no'=>$i+1,'status'=>'completed','created'=>$date]);$db->insert('matches',['tournament_id'=>$tid,'round_id'=>$rid,'match_no'=>1,'team1_id'=>$ids[0],'team2_id'=>$ids[1],'winner_team_id'=>$ids[$win?0:1],'deciding_board'=>1]);}
    }
    function oldEvent($players,$wins){global $db;$tid=createEvent('unrated',1);$db->sql("UPDATE #__matemate_tournaments SET rating_mode='openskill', status='completed', archived=1 WHERE id=?",[$tid]);seedMatches($tid,array_slice($players,0,2),array_slice($players,2,2),$wins);return $tid;}
    try {
        $ids=[];foreach([2400,1400,2200,1600,1500,1500,1500] as $i=>$elo)$ids[]=S::savePlayer(['first_name'=>'P'.$i,'last_name'=>'Test','tandem_elo'=>$elo,'active'=>1]);
        [$a,$b,$c,$d,$e,$f,$g]=$ids;
        require __DIR__.'/integration/round-cases.php';
        oldEvent([$a,$e,$f,$g],array_fill(0,29,true));oldEvent([$b,$e,$f,$g],array_fill(0,100,false));
        check('Archived and unpublished OpenSkill rated matches count; new player has zero',fn()=>S::ratedMatchStats($a)===['played'=>29,'wins'=>29,'losses'=>0]&&S::ratedMatchStats($b)===['played'=>100,'wins'=>0,'losses'=>100]&&S::ratedMatchStats($c)['played']===0);
        $tid=createEvent();S::addParticipants($tid,[$a,$b,$c,$d]);seedMatches($tid,[$a,$b],[$c,$d],[true,false]);
        check('Rated tournament locks mode after first round',function()use($tid){try{S::changeRatingMode($tid,'unrated');return false;}catch(RuntimeException $e){return S::tournament($tid)->rating_mode==='openskill';}});
        check('Finalization records actual OpenSkill games',function()use($tid,$db){
            S::finalizeTournament($tid);
            return count($db->sql("SELECT * FROM #__matemate_rating_history WHERE source_type='openskill' AND tournament_id=?",[$tid])['rows'])===4 && S::tournament($tid)->status==='completed';
        });
        $ratedValue=(float)S::player($a)->tandem_elo;
        $peak=max(2400.0,$ratedValue);
        check('Actual match stats and peak after finalization',function()use($a,$b,$peak){$x=S::playerRatingStats(S::player($a));return $x['played']===31&&$x['wins']===30&&$x['losses']===1&&abs($x['peak']-$peak)<0.01&&S::ratedMatchStats($b)['played']===102;});
        check('Double finalization rejected and Elo unchanged',function()use($tid,$a,$ratedValue){try{S::finalizeTournament($tid);return false;}catch(RuntimeException $e){return (float)S::player($a)->tandem_elo===$ratedValue;}});
        $u=createEvent('auto',1);S::changeRatingMode($u,'unrated');S::addParticipants($u,[$a,$b,$c,$d]);seedMatches($u,[$a,$b],[$c,$d],[true]);
        check('Unrated event finalizes without Elo/history/count changes',function()use($db,$u,$a,$ratedValue){$before=$db->sql('SELECT COUNT(*) AS n FROM #__matemate_rating_history')['rows'][0]['n'];S::finalizeTournament($u);$after=$db->sql('SELECT COUNT(*) AS n FROM #__matemate_rating_history')['rows'][0]['n'];return $before===$after&&(float)S::player($a)->tandem_elo===$ratedValue&&S::ratedMatchStats($a)['played']===31&&S::tournament($u)->status==='completed'&&S::tournamentPlayers($u)[0]->elo_change===null;});
        $planned=createEvent('unrated',1);S::changeRatingMode($planned,'auto');
        check('Switch before first round selects OpenSkill',fn()=>S::tournament($planned)->rating_mode==='openskill');
        $new=[];foreach(range(1,6) as $i)$new[]=S::savePlayer(['first_name'=>'New'.$i,'last_name'=>'Test','tandem_elo'=>1500,'active'=>1]);
        $byeEvent=createEvent('auto',1);
        S::addParticipants($byeEvent,$new);seedMatches($byeEvent,array_slice($new,0,2),array_slice($new,2,2),[true]);
        $byeTeam=$db->insert('teams',['tournament_id'=>$byeEvent,'player1_id'=>$new[4],'player2_id'=>$new[5],'signature'=>implode(':',array_slice($new,4,2))]);
        $rid=(int)S::rounds($byeEvent)[0]->id;$db->insert('byes',['tournament_id'=>$byeEvent,'round_id'=>$rid,'team_id'=>$byeTeam]);
        check('OpenSkill rates actual participants; bye-only players get no rating history or experience',function()use($byeEvent,$new){S::finalizeTournament($byeEvent);return (float)S::player($new[0])->tandem_elo>1500.0&&(float)S::player($new[2])->tandem_elo<1500.0&&(float)S::player($new[4])->tandem_elo===1500.0&&S::ratedMatchStats($new[4])['played']===0;});
        check('Completed event rejects later result correction',function()use($byeEvent){$m=S::matches($byeEvent)[0];try{S::setMatchResult((int)$m->id,(int)$m->team2_id,1,true);return false;}catch(RuntimeException $e){return S::matches($byeEvent)[0]->winner_team_id===$m->winner_team_id;}});
        check('Admin creation form offers both rating modes with auto selected, no manual K input',function(){$prev=Factory::$request;Factory::$request['kind']='tandem';try{$html=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments');}finally{Factory::$request=$prev;}return str_contains($html,'name="rating_mode" id="new_rating_auto" value="auto" checked')&&str_contains($html,'name="rating_mode" id="new_rating_unrated"')&&!str_contains($html,'name="k_factor"');});
        check('Public player profile renders actual new rating statistics',function()use($a,$peak){$html=(new \MateMate\Component\MateMate\Site\Service\SiteRenderer())->render('player',$a);return str_contains($html,'COM_MATEMATE_RATED_GAMES</th><td>31')&&str_contains($html,'COM_MATEMATE_PROFILE_PEAK</th><td>'.round($peak))&&str_contains($html,'Chess960-ELO')&&str_contains($html,'COM_MATEMATE_PROVISIONAL');});
        S::setTournamentFlag($u,'published',1);
        check('Completed unrated event moves into finished tab before manual archival',function()use($u){
            $view=new \MateMate\Component\MateMate\Site\Service\SiteRenderer();
            $link='view=tournament&amp;id='.$u.'"';
            return !str_contains($view->render('tournaments'),$link) && str_contains($view->render('archive'),$link) && str_contains($view->render('archive'),'Ungewertet');
        });
        check('Published unrated event appears as unrated in player history',fn()=>str_contains((new \MateMate\Component\MateMate\Site\Service\SiteRenderer())->render('player',$a),'<td>Tandem-ELO: COM_MATEMATE_PROFILE_UNRATED</td>'));
        $reported=createEvent('unrated',1);S::addParticipants($reported,[$a,$b,$c,$d]);seedMatches($reported,[$a,$b],[$c,$d],[true]);
        $m=S::matches($reported)[0];$db->sql('UPDATE #__matemate_matches SET winner_team_id=NULL WHERE id=?',[$m->id]);S::setTournamentFlag($reported,'published',1);
        check('Result reporting still works and duplicate frontend reports are rejected',function()use($m,$reported){S::setMatchResult((int)$m->id,(int)$m->team2_id,1);try{S::setMatchResult((int)$m->id,(int)$m->team1_id,1);return false;}catch(RuntimeException $e){$x=S::matches($reported)[0];return (int)$x->winner_team_id===(int)$m->team2_id&&$x->deciding_board===null;}});
        // A public event with 4 fixed teams and two rounds, through the real controller.
        $public=createEvent('unrated',2); $eight=array_slice(array_merge($ids,$new),0,8);
        S::addParticipants($public,$eight);
        foreach(array_chunk($eight,2) as $team) S::createFixedTeam($public,$team[0],$team[1]);
        $renderer=new \MateMate\Component\MateMate\Site\Service\SiteRenderer();
        $controller=new \MateMate\Component\MateMate\Site\Controller\DisplayController();
        $draw=function($expected)use($controller,$public){Factory::$messages=[];Factory::$post=['matemate_task'=>'generate_round','confirm_schedule'=>1,'tournament_id'=>$public,'expected_rounds'=>$expected];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
        Factory::$rights=['matemate.pair'];Factory::$guest=false;
        check('Unpublished event cannot be paired through public controller',fn()=>$draw(0)==='error'&&count(S::rounds($public))===0);
        S::setTournamentFlag($public,'published',1);
        Factory::$guest=true;Factory::$rights=['*'];
        check('Guest sees published participants but no draw controls',function()use($renderer,$public){$html=$renderer->render('tournament',$public);return str_contains($html,'Teilnehmer (8)')&&!str_contains($html,'value="generate_round"');});
        check('Guest cannot pair by crafted POST',fn()=>$draw(0)==='error'&&count(S::rounds($public))===0);
        Factory::$guest=false;Factory::$rights=['matemate.report'];
        check('Reporter cannot pair by crafted POST',fn()=>$draw(0)==='error'&&count(S::rounds($public))===0);
        Factory::$rights=['matemate.pair'];
        check('Pairing permission displays first round control',fn()=>str_contains($renderer->render('tournament',$public),'value="generate_round"'));
        \Joomla\CMS\Session\Session::$valid=false;
        check('Invalid CSRF token cannot generate round',fn()=>$draw(0)==='error'&&count(S::rounds($public))===0);
        \Joomla\CMS\Session\Session::$valid=true;
        check('Authorized public draw creates first round',fn()=>$draw(0)==='message'&&count(S::rounds($public))===1);
        check('Open round blocks next draw',fn()=>$draw(1)==='error'&&count(S::rounds($public))===1);
        check('Pairer without report permission sees no result form',fn()=>!str_contains($renderer->render('tournament',$public),'value="submit_result"'));
        check('Public pairings show left and right teams without assigning seats',function()use($renderer,$public){$html=$renderer->render('tournament',$public);return str_contains($html,'Team 1 – links')&&str_contains($html,'Team 2 – rechts')&&str_contains($html,'Team 2 wählt zuerst')&&str_contains($html,'Team 1 wählt danach')&&!str_contains($html,'(Weiß)')&&!str_contains($html,'(Schwarz)');});
        check('Admin pairings explain the same free seating rule',function()use($public){$html=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$public);return str_contains($html,'Team 2 wählt zuerst')&&str_contains($html,'Team 1 wählt danach')&&!str_contains($html,'Spieler 1 (Weiß)');});
        check('Site CSS registered using extension-relative Joomla media URI',function()use($renderer,$public){Factory::$styles=[];$renderer->render('tournament',$public);return (Factory::$styles[0][1]??null)==='com_matemate/site.css';});
        $firstMatch=S::matches($public)[0];
        $report=function($tournamentId)use($controller,$firstMatch){Factory::$messages=[];Factory::$post=['matemate_task'=>'submit_result','tournament_id'=>$tournamentId,'match_id'=>(int)$firstMatch->id,'winner_team_id'=>(int)$firstMatch->team1_id];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
        check('Pairer cannot report results by crafted POST',fn()=>$report($public)==='error'&&S::matches($public)[0]->winner_team_id===null);
        Factory::$rights=['matemate.report'];
        check('Reporter cannot submit a match belonging to another tournament',fn()=>$report($reported)==='error'&&S::matches($public)[0]->winner_team_id===null);
        Factory::$guest=true;
        check('Guest cannot submit a result by crafted POST',fn()=>$report($public)==='error'&&S::matches($public)[0]->winner_team_id===null);
        Factory::$guest=false;
        check('Reporter sees result form with explicit target',function()use($renderer,$public){$html=$renderer->render('tournament',$public);return str_contains($html,'value="submit_result"')&&str_contains($html,'method="post" action=');});
        check('Frontend has two direct submit buttons without board or winner dropdown',function()use($renderer,$public,$firstMatch){$html=$renderer->render('tournament',$public);return str_contains($html,'type="submit" name="winner_team_id" value="'.$firstMatch->team1_id.'"')&&str_contains($html,'type="submit" name="winner_team_id" value="'.$firstMatch->team2_id.'"')&&!str_contains($html,'name="deciding_board"')&&!str_contains($html,'<select name="winner_team_id"');});
        check('Admin has two direct submit buttons without board dropdown',function()use($public,$firstMatch){$savedRights=Factory::$rights;Factory::$rights=['core.manage','core.edit'];$html=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$public);Factory::$rights=$savedRights;return str_contains($html,'type="submit" name="winner_team_id" value="'.$firstMatch->team1_id.'"')&&str_contains($html,'type="submit" name="winner_team_id" value="'.$firstMatch->team2_id.'"')&&!str_contains($html,'name="deciding_board"')&&!str_contains($html,'<select name="winner_team_id"');});
        $postResult=function($winner,$expected=0,$tid=null)use($controller,$firstMatch,$public){Factory::$messages=[];Factory::$post=['matemate_task'=>'submit_result','tournament_id'=>$tid??$public,'match_id'=>(int)$firstMatch->id,'winner_team_id'=>$winner,'expected_winner'=>$expected];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
        $left=(int)$firstMatch->team1_id;$right=(int)$firstMatch->team2_id;
        check('No-board result rejects invalid winner',fn()=>$postResult(999999)==='error'&&S::matches($public)[0]->winner_team_id===null);
        check('No-board POST respects CSRF',function()use($postResult,$left,$public){\Joomla\CMS\Session\Session::$valid=false;try{return $postResult($left)==='error'&&S::matches($public)[0]->winner_team_id===null;}finally{\Joomla\CMS\Session\Session::$valid=true;}});
        check('Direct result POST without board saves winner',fn()=>$postResult($left)==='message'&&(int)S::matches($public)[0]->winner_team_id===$left&&S::matches($public)[0]->deciding_board===null);
        check('Stale open-match form cannot overwrite saved winner',fn()=>$postResult($right)==='error'&&(int)S::matches($public)[0]->winner_team_id===$left);
        check('Current round shows explicit correction button to reporter',function()use($renderer,$public){$html=$renderer->render('tournament',$public);return str_contains($html,'Korrigieren: Team 2 gewinnt')&&!str_contains($html,'gewinnt auf Brett');});
        check('Correction cannot change unpublished tournament',function()use($public,$postResult,$left,$right){S::setTournamentFlag($public,'published',0);try{return $postResult($right,$left)==='error'&&(int)S::matches($public)[0]->winner_team_id===$left;}finally{S::setTournamentFlag($public,'published',1);}});
        check('Authorized reporter corrects result in current round',fn()=>$postResult($right,$left)==='message'&&(int)S::matches($public)[0]->winner_team_id===$right);
        check('Stale correction cannot overwrite a more recent winner',fn()=>$postResult($left,$left)==='error'&&(int)S::matches($public)[0]->winner_team_id===$right);
        // Complete the remaining matches (the first is already reported).
        foreach(S::matches($public) as $match){if($match->winner_team_id!==null)continue;Factory::$messages=[];Factory::$post=['matemate_task'=>'submit_result','tournament_id'=>$public,'match_id'=>(int)$match->id,'winner_team_id'=>(int)$match->team1_id];$controller->display();if((end(Factory::$messages)[1]??'')!=='message')throw new RuntimeException('Result POST failed');}Factory::$post=[];
        Factory::$rights=['matemate.pair'];
        check('Stale round submission rejected even after results entered',fn()=>$draw(0)==='error'&&count(S::rounds($public))===1);
        check('Pairer can generate next round after all results',fn()=>$draw(1)==='message'&&count(S::rounds($public))===2);
        Factory::$rights=['matemate.report'];
        check('Correction of a prior round is blocked',fn()=>$postResult($left,$right)==='error'&&(int)S::matches($public)[0]->winner_team_id===$right);
        $secondRound=S::rounds($public)[1];$adminMatch=S::matches($public,(int)$secondRound->id)[0];
        $adminController=new \MateMate\Component\MateMate\Administrator\Controller\DisplayController();
        $adminPost=function($winner,$expected=0)use($adminController,$adminMatch,$public){Factory::$messages=[];Factory::$post=['matemate_task'=>'set_result','return_view'=>'tournaments','return_id'=>$public,'match_id'=>(int)$adminMatch->id,'winner_team_id'=>$winner,'expected_winner'=>$expected];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
        $adminLeft=(int)$adminMatch->team1_id;$adminRight=(int)$adminMatch->team2_id;
        Factory::$rights=['core.manage'];
        check('Admin without edit permission cannot submit winner',fn()=>$adminPost($adminLeft)==='error'&&S::matches($public,(int)$secondRound->id)[0]->winner_team_id===null);
        Factory::$rights=['core.manage','core.edit'];
        check('Admin submits result without board',fn()=>$adminPost($adminLeft)==='message'&&(int)S::matches($public,(int)$secondRound->id)[0]->winner_team_id===$adminLeft);
        $db->sql('UPDATE #__matemate_matches SET deciding_board=2 WHERE id=?',[$adminMatch->id]);
        check('Old board values are hidden and cleared only when correcting',function()use($adminPost,$adminLeft,$adminRight,$public,$secondRound){$html=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$public);return !str_contains($html,'· Brett 2')&&S::matches($public,(int)$secondRound->id)[0]->deciding_board==2&&$adminPost($adminRight,$adminLeft)==='message'&&S::matches($public,(int)$secondRound->id)[0]->deciding_board===null&&(int)S::matches($public,(int)$secondRound->id)[0]->winner_team_id===$adminRight;});

        Factory::$rights=['*'];
        check('Player directory and Elo ranking render public rows',fn()=>str_contains($renderer->render('players'),'<h2>COM_MATEMATE_PROFILE_DIRECTORY</h2>')&&str_contains($renderer->render('ranking'),'<h2>Tandem-ELO · COM_MATEMATE_PROFILE_RANKING</h2>')&&str_contains($renderer->render('ranking'),(string)round($ratedValue)));
        S::setTournamentFlag($u,'archived',1);
        check('Public archive displays published archived tournament',fn()=>str_contains($renderer->render('archive'),'view=tournament&amp;id='.$u)&&!str_contains($renderer->render('tournaments'),'view=tournament&amp;id='.$u));
        Factory::$rights=['*'];Factory::$request=['view'=>'tournaments'];Factory::$guest=true;
        check('Public controller emits tournament list without login',function()use($controller){ob_start();$controller->display();$html=ob_get_clean();return str_contains($html,'Turnier öffnen')&&str_contains($html,'matemate-chess-icon-64.png') && str_contains($html,'COM_MATEMATE_POWERED_BY');});
        Factory::$guest=false;
        // MonsterDYP must accept incomplete quartets and award individual byes.
        foreach ([5,6,7,8,9,10,11] as $n) {
            check('DYP individual byes with '.$n.' participants',function()use($n,$ids,$new,$renderer){
                $pool=array_slice(array_merge($ids,$new),0,$n);
                $tid=S::createTournament(['title'=>'DYP '.$n,'event_date'=>'2026-12-06','format'=>'monster_dyp','rounds'=>2,'rating_mode'=>'unrated','published'=>1],1);
                S::addParticipants($tid,$pool); S::setTournamentFlag($tid,'published',1);
                $seen=[];
                for($i=0;$i<2;$i++){
                    $before=[];
                    foreach (S::standings($tid) as $row) $before[(int)$row->player->player_id]=$row->points;
                    $rid=S::nextRound($tid);$byes=S::individualByes($rid);$matches=S::matches($tid,$rid);
                    if (json_decode(S::rounds($tid)[$i]->draw_scores,true)!=$before) return false;
                    if(count($byes)!==$n%4||count($matches)!==intdiv($n,4))return false;
                    $all=[];foreach($byes as $bye){$pid=(int)$bye->player_id;if(isset($seen[$pid]))return false;$seen[$pid]=true;$all[]=$pid;}
                    foreach($matches as $m){array_push($all,(int)$m->t1p1,(int)$m->t1p2,(int)$m->t2p1,(int)$m->t2p2);S::setMatchResult((int)$m->id,(int)$m->team1_id,1);}
                    if(count(array_unique($all))!==$n||count($all)!==$n)return false;
                }
                $stand=S::standings($tid);$total=array_sum(array_column($stand,'points'));
                $played=array_sum(array_column($stand,'played'));
                return $total==2*(2*intdiv($n,4)+0.5*($n%4))&&$played===8*intdiv($n,4)&&($n%4===0||str_contains($renderer->render('tournament',$tid),'Freilos:'));
            });
        }
        check('Too many planned DYP rounds block start without writing rounds, then allow reduction',function()use($ids){
            $tid=S::createTournament(['title'=>'DYP limit','event_date'=>'2026-12-06','format'=>'monster_dyp','rounds'=>16,'rating_mode'=>'unrated'],1);
            S::addParticipants($tid,array_slice($ids,0,5));
            try{S::nextRound($tid);return false;}catch(RuntimeException $e){if(!str_contains($e->getMessage(),'5')||S::rounds($tid)||S::tournament($tid)->status!=='planned')return false;}
            S::changeRoundCount($tid,2);return S::nextRound($tid)>0;
        });
        check('DYP bye-only player does not receive Elo or experience; bye has no opponent tie-break',function()use($ids){
            $tid=S::createTournament(['title'=>'Rated DYP','event_date'=>'2026-12-06','format'=>'monster_dyp','rounds'=>1,'rating_mode'=>'auto'],1);
            S::addParticipants($tid,array_slice($ids,0,5));$rid=S::nextRound($tid);$bye=(int)S::individualByes($rid)[0]->player_id;
            $elo=S::player($bye)->tandem_elo;$played=S::ratedMatchStats($bye)['played'];
            $m=S::matches($tid,$rid)[0];S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true);
            $row=S::tournamentStandingForPlayer($tid,$bye);S::finalizeTournament($tid);
            return $row->points===0.5 && (float)$row->buchholz===0.0 && (float)$row->sb===0.0 && $row->played===0 && S::player($bye)->tandem_elo===$elo && S::ratedMatchStats($bye)['played']===$played;
        });
        check('First-round preflight warns in both renderers, including Swiss too few teams',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Too few','event_date'=>'2026-12-06','format'=>'monster_dyp','rounds'=>8,'rating_mode'=>'unrated'],1);
            S::addParticipants($tid,array_slice($ids,0,4));S::setTournamentFlag($tid,'published',1);Factory::$rights=['*'];
            $front=$renderer->render('tournament',$tid);$admin=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$tid);
            $swiss=(object)['format'=>'swiss_fixed','rounds'=>3];
            return str_contains($front,'höchstens 3 Runden')&&!str_contains($front,'value="generate_round"')&&str_contains($admin,'höchstens 3 Runden')&&S::startProblem($swiss,4,2)!==null;
        });
        // Beta 10: older rounds are corrected only with a separate ACL; pairings remain fixed.
        Factory::$rights=['matemate.correct'];
        $late=function($winner,$expected)use($controller,$public,$firstMatch){Factory::$messages=[];Factory::$post=['matemate_task'=>'correct_result','tournament_id'=>$public,'match_id'=>(int)$firstMatch->id,'winner_team_id'=>$winner,'expected_winner'=>$expected];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
        check('Correction-only ACL allows older result and updates standings without redrawing',function()use($late,$left,$right,$public,$renderer){$before=S::standings($public);$rounds=S::rounds($public);$matches=S::matches($public);if($late($left,$right)!=='message')return false;$after=S::standings($public);return (int)S::matches($public)[0]->winner_team_id===$left&&array_column(S::rounds($public),'id')===array_column($rounds,'id')&&array_column(S::matches($public),'id')===array_column($matches,'id')&&json_encode($before)!==json_encode($after)&&str_contains($renderer->render('tournament',$public),'value="correct_result"');});
        check('Reporter cannot use privileged correction POST',function()use($late,$left,$right){Factory::$rights=['matemate.report'];return $late($right,$left)==='error';});
        check('Christmas alias is consistent in participant list, standings, match or bye and history',function()use($renderer){
            $pool=[];for($i=0;$i<5;$i++)$pool[]=S::savePlayer(['first_name'=>'SecretFirst'.$i,'last_name'=>'SecretLast'.$i,'nickname'=>$i===4?'':'Alias'.$i,'active'=>1]);
            $tid=S::createTournament(['title'=>'Alias Cup','format'=>'monster_dyp','rounds'=>1,'rating_mode'=>'unrated','published'=>1,'nickname_only'=>1],1);
            S::addParticipants($tid,$pool);S::nextRound($tid);
            $aliases=\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::eventAliases($tid,S::tournamentPlayers($tid));$alias=$aliases[$pool[4]];
            $html=$renderer->render('tournament',$tid);
            if(str_contains($html,'SecretFirst')||str_contains($html,'SecretLast')||!str_contains($html,'Alias0')||str_contains($html,'Spieler #'.$pool[4])||substr_count($html,S::h($alias))<3||$html!==$renderer->render('tournament',$tid)||S::player($pool[4])->nickname!=='')return false;
            // Toggle name mode without changing the generated nickname or player records.
            S::setTournamentFlag($tid,'nickname_only',0);$full=$renderer->render('tournament',$tid);
            if(!str_contains($full,'SecretFirst4 SecretLast4 ('.S::h($alias).')'))return false;
            S::setTournamentFlag($tid,'nickname_only',1);
            foreach(S::matches($tid) as $m){S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);}
            S::finalizeTournament($tid);
            // Test historical partner display with a second fixed-team event, where the unnamed player always plays.
            $event=S::createTournament(['title'=>'Alias History','format'=>'swiss_fixed','rounds'=>1,'rating_mode'=>'unrated','published'=>1,'nickname_only'=>1],1);
            S::addParticipants($event,array_slice($pool,1));seedMatches($event,[$pool[1],$pool[4]],[$pool[2],$pool[3]],[true]);S::finalizeTournament($event);
            $historicalAlias=\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::eventAliases($event,S::tournamentPlayers($event))[$pool[4]];
            $profile=$renderer->render('player',$pool[1]);
            return str_contains($profile,S::h($historicalAlias))&&!str_contains($profile,'SecretFirst4 SecretLast4');
        });
        check('Completed rated event refuses privileged correction and preserves results and ratings',function()use($renderer,$adminController,$controller){global $db;$pool=[];for($i=0;$i<4;$i++)$pool[]=S::savePlayer(['first_name'=>'Rating'.$i,'last_name'=>'Correction','tandem_elo'=>1500,'active'=>1]);$tid=createEvent('auto',1);S::addParticipants($tid,$pool);seedMatches($tid,array_slice($pool,0,2),array_slice($pool,2,2),[true]);S::setTournamentFlag($tid,'published',1);S::finalizeTournament($tid);$m=S::matches($tid)[0];$old=json_encode([S::matches($tid),S::tournamentPlayers($tid),S::standings($tid),array_map([S::class,'player'],$pool),$db->sql('SELECT * FROM #__matemate_rating_history WHERE tournament_id=?',[$tid])['rows']]);try{S::setMatchResult((int)$m->id,(int)$m->team2_id,1,true,$tid,(int)$m->team1_id,true);return false;}catch(RuntimeException $e){if(!str_contains($e->getMessage(),'abgeschlossener Turniere'))return false;}Factory::$rights=['*'];$html=$renderer->render('tournament',$tid);$admin=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$tid);if(str_contains($html,'value="correct_result"')||str_contains($admin,'value="correct_result"')||str_contains($html,'Korrigieren:')||str_contains($admin,'Korrigieren:'))return false;Factory::$post=['matemate_task'=>'correct_result','tournament_id'=>$tid,'match_id'=>(int)$m->id,'winner_team_id'=>(int)$m->team2_id,'expected_winner'=>(int)$m->team1_id];Factory::$messages=[];$controller->display();Factory::$post=[];if(end(Factory::$messages)[1]!=='error')return false;Factory::$post=['matemate_task'=>'correct_result','return_view'=>'tournaments','return_id'=>$tid,'match_id'=>(int)$m->id,'winner_team_id'=>(int)$m->team2_id,'expected_winner'=>(int)$m->team1_id];Factory::$messages=[];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]==='error'&&$old===json_encode([S::matches($tid),S::tournamentPlayers($tid),S::standings($tid),array_map([S::class,'player'],$pool),$db->sql('SELECT * FROM #__matemate_rating_history WHERE tournament_id=?',[$tid])['rows']]);});
        check('Completed published unrated archive rejects privileged correction; no Elo changes',function()use($controller,$renderer,$ids){$tid=createEvent('unrated',1);$pool=array_slice($ids,0,4);S::addParticipants($tid,$pool);seedMatches($tid,array_slice($pool,0,2),array_slice($pool,2,2),[true]);S::setTournamentFlag($tid,'published',1);S::finalizeTournament($tid);S::setTournamentFlag($tid,'archived',1);$m=S::matches($tid)[0];$elo=S::player($pool[0])->tandem_elo;Factory::$rights=['matemate.correct'];Factory::$post=['matemate_task'=>'correct_result','tournament_id'=>$tid,'match_id'=>(int)$m->id,'winner_team_id'=>(int)$m->team2_id,'expected_winner'=>(int)$m->team1_id];Factory::$messages=[];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]==='error'&&(int)S::matches($tid)[0]->winner_team_id===(int)$m->team1_id&&S::player($pool[0])->tandem_elo===$elo&&(int)S::tournament($tid)->archived===1&&!str_contains($renderer->render('tournament',$tid),'value="correct_result"');});
        check('Admin historical permission is separate from edit rights',function()use($adminController,$public,$firstMatch,$left,$right){$post=function()use($adminController,$public,$firstMatch,$left,$right){Factory::$messages=[];Factory::$post=['matemate_task'=>'correct_result','return_view'=>'tournaments','return_id'=>$public,'match_id'=>(int)$firstMatch->id,'winner_team_id'=>$right,'expected_winner'=>$left];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};Factory::$rights=['core.manage','core.edit'];if($post()!=='error')return false;Factory::$rights=['core.manage','matemate.correct'];return $post()==='message'&&(int)S::matches($public)[0]->winner_team_id===$right;});
        check('Nickname-only control appears for new and existing tournaments',function()use($public){Factory::$rights=['core.manage','core.edit'];$html=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$public);$prev=Factory::$request;Factory::$request['kind']='tandem';
            try{$create=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments');}finally{Factory::$request=$prev;}
            return str_contains($create,'id="new_nickname_only"') && !str_contains($html,'id="new_nickname_only"')&&str_contains($html,'id="edit_nickname_only"')&&str_contains($html,'value="change_nickname_only"');});
        // Reproduce the reported 11-player round: two matches and three byes.
        check('Two-result MonsterDYP round closes only after the final result and finalizes Elo',function()use($db){
            $pool=[];
            for($i=0;$i<11;$i++) $pool[]=S::savePlayer(['first_name'=>'RoundClose'.$i,'last_name'=>'Test','tandem_elo'=>1500,'active'=>1]);
            $tid=S::createTournament(['title'=>'Round close regression','event_date'=>'2026-12-06','format'=>'monster_dyp','rounds'=>1,'rating_mode'=>'auto'],1);
            S::addParticipants($tid,$pool); S::setTournamentFlag($tid,'published',1);
            $rid=S::nextRound($tid); $matches=S::matches($tid,$rid);
            if(count($matches)!==2 || count(S::individualByes($rid))!==3) return false;
            S::setMatchResult((int)$matches[0]->id,(int)$matches[0]->team1_id,1,false,$tid);
            if(S::rounds($tid)[0]->status!=='open' || (int)S::matches($tid,$rid)[1]->winner_team_id!==0) return false;
            S::setMatchResult((int)$matches[1]->id,(int)$matches[1]->team2_id,1,false,$tid);
            if(S::rounds($tid)[0]->status!=='completed' || array_sum(array_column(S::standings($tid),'points'))!==5.5) return false;
            S::finalizeTournament($tid);
            $history=$db->sql('SELECT * FROM #__matemate_rating_history WHERE tournament_id=?',[$tid])['rows'];
            return S::tournament($tid)->status==='completed' && count($history)===8;
        });
        check('Individual event supports draw, forfeit, bye and final lock without tandem rating changes',function()use($ids,$db){
            $tid=S::createTournament(['title'=>'Individual foundation','event_date'=>'2026-12-06','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1,'rating_mode'=>'auto'],1);
            $pool=array_slice($ids,0,5); S::addParticipants($tid,$pool);
            $before=array_map(fn($id)=>S::player($id)->tandem_elo,$pool);
            $rid=S::nextRound($tid); $games=S::singleGames($tid);
            if(count($games)!==2 || count(S::individualByes($rid))!==1 || S::tournament($tid)->discipline!=='rapid') return false;
            S::setSingleResult($tid,(int)$games[0]->id,'draw','',1,true);
            S::setSingleResult($tid,(int)$games[1]->id,'white_forfeit','',1,true);
            $stats=S::standings($tid);
            if(abs(array_sum(array_column($stats,'points'))-3)>0.001 || S::rounds($tid)[0]->status!=='completed') return false;
            S::finalizeTournament($tid);
            try{S::setSingleResult($tid,(int)$games[0]->id,'white','draw',1,true,true);return false;}catch(RuntimeException $e){}
            return S::tournament($tid)->status==='completed' && $before===array_map(fn($id)=>S::player($id)->tandem_elo,$pool) && S::tournamentStandingForPlayer($tid,$pool[0])!==null;
        });
        check('Swiss board numbers and scores survive a result and point adjustment',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Draw history','format'=>'single_swiss','discipline'=>'rapid','rounds'=>2],1);
            $pool=array_slice($ids,0,6);
            S::addParticipants($tid,$pool);
            S::setTournamentFlag($tid,'published',1);
            S::nextRound($tid);
            foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
            S::addPointAdjustment($tid,$pool[5],3.25,'test',1);
            S::nextRound($tid);
            $round=S::rounds($tid)[1];
            $scores=json_decode($round->draw_scores,true);
            $games=array_slice(S::singleGames($tid),3);
            $first=$games[0];
            if (!in_array($pool[5],[$first->white_id,$first->black_id]) || $scores[$pool[5]]<3.25) return false;
            S::setSingleResult($tid,(int)$first->id,'draw','',1,true);
            S::addPointAdjustment($tid,$pool[5],1,'later',1);
            return S::rounds($tid)[1]->draw_scores===$round->draw_scores
                && array_column(array_slice(S::singleGames($tid),3),'board_no','id')===array_column($games,'board_no','id')
                && str_contains($renderer->render('tournament',$tid),' ('.number_format($scores[$pool[5]],2,',','').')');
        });
        check('Single game reporting is public only with permission, CSRF, matching tournament and stale result protection',function()use($ids,$controller,$renderer){
            $tid=S::createTournament(['title'=>'Public rapid','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1],1);
            S::addParticipants($tid,array_slice($ids,0,4)); S::nextRound($tid); $g=S::singleGames($tid)[0];
            S::setTournamentFlag($tid,'published',1);
            $post=function($result,$expected='')use($tid,$g,$controller){Factory::$messages=[];Factory::$post=['matemate_task'=>'single_result','tournament_id'=>$tid,'game_id'=>(int)$g->id,'result'=>$result,'expected_result'=>$expected];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            Factory::$guest=true; Factory::$rights=[];
            if(str_contains($renderer->render('tournament',$tid),'name="result"')||$post('draw')!=='error')return false;
            Factory::$guest=false; Factory::$rights=['matemate.report'];
            if(!str_contains($renderer->render('tournament',$tid),'name="result"'))return false;
            \Joomla\CMS\Session\Session::$valid=false; try{if($post('draw')!=='error')return false;}finally{\Joomla\CMS\Session\Session::$valid=true;}
            if($post('draw')!=='message'||$post('white')!=='error'||$post('white','draw')!=='message')return false;
            S::setTournamentFlag($tid,'published',0);
            if($post('black','white')!=='error')return false;
            Factory::$rights=['*'];
            return S::singleGames($tid)[0]->result==='white';
        });
        check('Single Swiss avoids repeat opponents, validates round count and keeps historical corrections separate',function()use($ids,$controller,$renderer){
            $tid=S::createTournament(['title'=>'Swiss individual','format'=>'single_swiss','discipline'=>'960','rounds'=>6,'rating_mode'=>'unrated'],1);
            S::addParticipants($tid,array_slice($ids,0,4));
            try{S::nextRound($tid);return false;}catch(RuntimeException $e){}
            if(S::rounds($tid))return false;
            S::changeRoundCount($tid,2); S::setTournamentFlag($tid,'published',1);
            S::nextRound($tid);$first=S::singleGames($tid);
            S::setSingleResult($tid,(int)$first[0]->id,'draw','',1,true);
            try{S::nextRound($tid);return false;}catch(RuntimeException $e){}
            S::setSingleResult($tid,(int)$first[1]->id,'white','',1,true);
            $rows=S::standings($tid);$byId=[];foreach($rows as $row)$byId[(int)$row->player->player_id]=$row;
            if($byId[(int)$first[0]->white_id]->sb!==0.25||$byId[(int)$first[1]->black_id]->buchholz!==1.0)return false;
            S::nextRound($tid);$all=S::singleGames($tid);$pairs=[];foreach($all as $g){$p=\MateMate\Component\MateMate\Administrator\Shared\PairingEngine::pairKey($g->white_id,$g->black_id);if(isset($pairs[$p]))return false;$pairs[$p]=true;}
            try{S::setSingleResult($tid,(int)$first[0]->id,'black','draw',1,true);return false;}catch(RuntimeException $e){}
            S::setSingleResult($tid,(int)$first[0]->id,'black','draw',1,true,true);
            try{S::finalizeTournament($tid);return false;}catch(RuntimeException $e){}
            return S::singleGames($tid)[0]->result==='black' && count($all)===4 && str_contains($renderer->render('tournament',$tid),'Chess960');
        });
        check('Individual event administration form, result controls, finalization and separate ACL',function()use($ids,$adminController){
            $tid=S::createTournament(['title'=>'Admin individual','format'=>'single_swiss','discipline'=>'classic','rounds'=>1],1);
            S::addParticipants($tid,array_slice($ids,0,2)); S::nextRound($tid); $g=S::singleGames($tid)[0];
            Factory::$rights=['core.manage'];
            $render=fn()=>(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$tid);
            if(str_contains($render(),'name="result"'))return false;
            $post=function()use($tid,$g,$adminController){Factory::$messages=[];Factory::$post=['matemate_task'=>'single_result','return_view'=>'tournaments','return_id'=>$tid,'game_id'=>(int)$g->id,'result'=>'draw','expected_result'=>''];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            if($post()!=='error')return false;
            Factory::$rights=['core.manage','core.edit'];
            if(!str_contains($render(),'name="result"')||$post()!=='message'||!str_contains($render(),'value="finalize_tournament"'))return false;
            S::finalizeTournament($tid);
            if(str_contains($render(),'name="result"'))return false;
            Factory::$rights=['*'];return true;
        });
        check('Birth date is validated, derives year, can be cleared, and is not public',function()use($renderer){
            $data=['first_name'=>'Birthday','last_name'=>'Test','active'=>1,'birth_date'=>'1966-12-07'];
            $id=S::savePlayer($data);$p=S::player($id);
            if($p->birth_date!=='1966-12-07'||(int)$p->birth_year!==1966)return false;
            foreach(['players','ranking','player'] as $view){$html=$renderer->render($view,$id);if(str_contains($html,'1966-12-07')||str_contains($html,'1966'))return false;}
            $tid=S::createTournament(['title'=>'Private birth data','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1,'published'=>1,'event_date'=>'2026-12-07'],1);
            S::addParticipants($tid,[$id]);$html=$renderer->render('tournament',$tid);if(str_contains($html,'1966'))return false;
            try{S::savePlayer(array_replace($data,['birth_date'=>'1966-02-30']),$id);return false;}catch(InvalidArgumentException $e){}
            S::savePlayer(array_replace($data,['birth_date'=>'','birth_year'=>1966]),$id);$p=S::player($id);
            return $p->birth_date===null&&(int)$p->birth_year===1966;
        });
        check('Prize winners are persisted at finalization and stay unchanged after player edits',function()use($db,$renderer){
            $ids=[];
            foreach([['PrizeOne',1980,'m'],['PrizeTwo',2014,'f'],['PrizeThree',2016,'f'],['PrizeFour',1950,'d']] as [$name,$year,$gender])$ids[]=S::savePlayer(['first_name'=>$name,'last_name'=>'Test','nickname'=>'Alias'.$name,'birth_year'=>$year,'gender'=>$gender,'dwz'=>1600,'active'=>1]);
            $tid=S::createTournament(['title'=>'Prize event','event_time'=>'09:00','tournament_type'=>'single','discipline'=>'rapid','rounds'=>1,'published'=>1,'nickname_only'=>2,'event_date'=>'2026-12-06','prizes'=>['rank1'=>10,'rank2'=>9,'rank3'=>8,'u1'=>7,'u1_age'=>18,'female'=>6]],1);
            S::addParticipants($tid,$ids);S::nextRound($tid);
            foreach(S::singleGames($tid) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            if(str_contains($renderer->render('tournament',$tid),'Preisträger'))return false;
            S::finalizeTournament($tid);$t=S::tournament($tid);$saved=$t->prize_results;
            $a=array_column(json_decode($saved,true),'player_id','key');
            // RC3 shares the top prize among all four tied players, without an ID tiebreak.
            if(json_decode($saved,true)[0]['player_ids']!==$ids||$a['u1']!==null||$a['female']!==null)return false;
            $p=S::player($ids[1]);S::savePlayer(['first_name'=>$p->first_name,'last_name'=>$p->last_name,'nickname'=>$p->nickname,'birth_year'=>1970,'gender'=>'m','dwz'=>1600,'active'=>1],$ids[1]);
            try{S::setPrizeConfig($tid,['rank1'=>1,'rank2'=>2,'rank3'=>3]);return false;}catch(RuntimeException $e){}
            try{S::deleteTournament($tid);return false;}catch(RuntimeException $e){}
            $html=$renderer->render('tournament',$tid);
            return S::tournament($tid)->prize_results===$saved&&str_contains($html,'Preisträger')&&str_contains($html,'Nicht vergeben')&&!str_contains($html,'AliasPrize');
        });
        check('Season reference, group override and frozen age prizes',function(){
            $ids=[];
            foreach ([1966,1967,1968,1980] as $year) {
                $ids[]=S::savePlayer(['first_name'=>'Season'.$year,'last_name'=>'Boundary','birth_year'=>$year,'active'=>1]);
            }
            $tid=S::createTournament(['title'=>'Season','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1,
                'event_date'=>'2026-12-01','event_time'=>'09:00','age_year'=>'2028','age_group'=>20,
                'prizes'=>['rank1'=>10,'rank2'=>9,'rank3'=>8,'o1'=>14,'o1_age'=>60,'u1'=>7,'u1_year'=>2008]],1);
            $t=S::tournament($tid);
            if((int)$t->age_group!==20 || (int)$t->age_year!==2028)return false;
            S::setEventDetails($tid,'2026-12-01','09:00','',ages:['age_year'=>'2027','age_group'=>'0']);
            $t=S::tournament($tid);
            if((int)$t->age_group!==0 || (int)$t->age_year!==2027 || json_decode($t->prize_config,true)['u1_year']!==2008)return false;
            S::addParticipants($tid,$ids);S::nextRound($tid);
            foreach(S::singleGames($tid) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            S::finalizeTournament($tid);
            $saved=S::tournament($tid)->prize_results;
            try{S::setEventDetails($tid,'2026-12-01','09:00','',ages:['age_year'=>2026]);return false;}catch(RuntimeException $e){}
            return json_decode($saved,true)[0]['player_ids']===array_slice($ids,0,2) && S::tournament($tid)->prize_results===$saved;
        });
        check('Tournament details survive edits, public rendering and finalization',function()use($ids,$renderer){
            foreach ([['tournament_type'=>'single'],['event_time'=>'']] as $missing) {
                try { S::createTournament(['title'=>'No start','format'=>'single_swiss']+$missing,1); return false; }
                catch (InvalidArgumentException $expected) {}
            }
            $tid=S::createTournament(['title'=>'Details','format'=>'single_swiss','discipline'=>'classic','event_date'=>'2026-12-09',
                'officials'=>[1=>['name'=>'Arbiter','phone'=>'123secret']],'event_time'=>'18:05','time_control'=>'90 min + 30 sek + 30 min','published'=>1,'rounds'=>1,
                'prizes'=>['rank1'=>14,'rank2'=>13,'rank3'=>12,'rank1_amount'=>'80 €','female'=>11]],1);
            $html=$renderer->render('tournament',$tid);
            if((int)S::tournament($tid)->registration_minutes!==30||str_contains($html,'123secret'))return false;
            foreach(['Arbiter','18:35','18:05','90 min + 30 sek + 30 min','80 €'] as $s)if(!str_contains($html,$s))return false;
            S::setEventDetails($tid,'2026-12-09','','');
            $cleared=S::tournament($tid);
            if($cleared->event_time!==null||$cleared->time_control!==null)return false;
            S::setEventDetails($tid,'2026-12-11','00:00','5+3');
            $t=S::tournament($tid);
            if($t->event_time!=='00:00'||$t->event_date!=='2026-12-11'||$t->time_control!=='5+3')return false;
            S::setPrizeConfig($tid,['rank1'=>14,'rank2'=>13,'rank3'=>12,'rank1_amount'=>'90 €']);
            S::addParticipants($tid,array_slice($ids,0,4));S::nextRound($tid);
            foreach(S::singleGames($tid) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            S::finalizeTournament($tid);
            try{S::setEventDetails($tid,'2027-01-01','','');return false;}catch(RuntimeException $e){}
            return str_contains($renderer->render('tournament',$tid),'90 €')&&S::tournament($tid)->event_time==='00:00';
        });
        check('Unfinished tournament deletion removes its own rounds, games and participants only',function()use($db,$ids){
            $tid=S::createTournament(['title'=>'Delete me','format'=>'single_swiss','rounds'=>1],1);
            S::addParticipants($tid,array_slice($ids,0,3));S::nextRound($tid);
            if(!S::rounds($tid)||!S::singleGames($tid))return false;
            $db->sql('INSERT INTO #__matemate_calendar (title,source_key,payload,revision) VALUES (?,?,?,1)', ['Editorial','tournament:'.$tid,json_encode(['visibility'=>'public','description'=>'Keep me'])]);
            S::deleteTournament($tid);
            $row=$db->sql("SELECT * FROM #__matemate_calendar WHERE title='Editorial'")['rows'][0];
            $editorial=json_decode($row['payload'],true);
            if ($row['source_key']!==null || $row['revision']!=2 || $editorial['visibility']!=='draft' || empty($editorial['archived']) || $editorial['description']!=='Keep me') return false;
            foreach(['single_games','matches','individual_byes','byes','teams','rounds','tournament_players'] as $table)if((int)$db->sql('SELECT COUNT(*) AS n FROM #__matemate_'.$table.' WHERE tournament_id=?',[$tid])['rows'][0]['n']!==0)return false;
            return S::tournament($tid)===null&&S::player($ids[0])!==null;
        });
        check('Frontend shows two next-round buttons and collapses historical rounds',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Round buttons','format'=>'single_swiss','rounds'=>3,'published'=>1],1);S::addParticipants($tid,array_slice($ids,0,4));
            for($i=0;$i<2;$i++){S::nextRound($tid);foreach(S::singleGames($tid) as $g)if($g->result===null)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);}
            Factory::$rights=['matemate.pair'];$html=$renderer->render('tournament',$tid);Factory::$rights=['*'];
            return substr_count($html,'Nächste Runde auslosen')===2&&str_contains($html,'<details class="matemate-round"><summary>Runde 1')&&str_contains($html,'<details class="matemate-round" open><summary>Runde 2');
        });
        check('Beta14 manual round validates coverage, repeat opponents, byes and stale round',function()use($ids){
            $tid=S::createTournament(['title'=>'Manual Swiss','format'=>'single_swiss','rounds'=>3],1);
            [$a,$b,$c,$d,$e]=array_slice($ids,0,5); S::addParticipants($tid,[$a,$b,$c,$d,$e]);
            foreach([[[[$a,$b],[$a,$c]],$e],[[[$a,$b]],$e],[[[$a,$b],[$c,$d]],0]] as [$pairs,$bye]){
                try{S::nextRound($tid,false,0,'manual',$pairs,$bye);return false;}catch(RuntimeException|InvalidArgumentException $x){}
            }
            if(S::rounds($tid))return false;
            $rid=S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]],$e);
            $g=S::singleGames($tid);if(count($g)!==2||(int)$g[0]->white_id!==$a||(int)$g[0]->black_id!==$b||(int)S::individualByes($rid)[0]->player_id!==$e)return false;
            foreach($g as $x)S::setSingleResult($tid,(int)$x->id,'draw','',1,true);
            try{S::nextRound($tid,false,1,'manual',[[$b,$a],[$d,$e]],$c);return false;}catch(RuntimeException|InvalidArgumentException $x){}
            try{S::nextRound($tid,false,0,'random');return false;}catch(RuntimeException $x){}
            return count(S::rounds($tid))===1;
        });
        check('Late entry during open round; random draw preserves history and excludes paused players',function()use($ids){
            $tid=S::createTournament(['title'=>'Late arrivals','format'=>'single_swiss','rounds'=>3],1);
            [$a,$b,$c,$d,$e,$f]=array_slice($ids,0,6);S::addParticipants($tid,[$a,$b,$c,$d]);
            S::nextRound($tid,false,0,'random');$first=S::singleGames($tid);
            if(S::addParticipants($tid,[$e])!==1 || array_column(S::tournamentPlayers($tid),null,"player_id")[$e]->entry_round!=2)return false;
            S::setParticipantActive($tid,$a,false,1);if(S::singleGames($tid)!=$first)return false;
            foreach($first as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            S::setParticipantActive($tid,$a,false,1);S::addParticipants($tid,[$e,$f]);
            $row=S::tournamentStandingForPlayer($tid,$e);if($row->points!=0)return false;
            $rid=S::nextRound($tid,false,1,'random');$all=S::singleGames($tid);$used=[];
            foreach($all as $g)if((int)$g->round_id===$rid){$used[]=(int)$g->white_id;$used[]=(int)$g->black_id;S::setSingleResult($tid,(int)$g->id,'draw','',1,true);}
            foreach(S::individualByes($rid) as $bye)$used[]=(int)$bye->player_id;
            sort($used);$expected=[$b,$c,$d,$e,$f];sort($expected);if($used!==$expected)return false;
            S::setParticipantActive($tid,$a,true,2);$rows=S::standings($tid);
            foreach($rows as $row)if((int)$row->player->player_id===$a&&($row->points!=0.5||(int)$row->player->tournament_active!==1))return false;
            return count(S::rounds($tid))===2&&(int)S::player($a)->active===1;
        });
        check('Beta14 front manual draw needs pair ACL and token, renders controls and saves chosen colors',function()use($ids,$controller,$renderer){
            $tid=S::createTournament(['title'=>'Manual public','format'=>'single_swiss','rounds'=>1,'published'=>1],1);
            [$a,$b,$c,$d]=array_slice($ids,0,4);S::addParticipants($tid,[$a,$b,$c,$d]);
            $post=function()use($controller,$tid,$a,$b,$c,$d){Factory::$messages=[];Factory::$post=['matemate_task'=>'generate_round','confirm_schedule'=>1,'tournament_id'=>$tid,'expected_rounds'=>0,'pairing_mode'=>'manual','manual_pairs'=>[[$b,$a],[$d,$c]]];$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            try{Factory::$guest=false;Factory::$rights=['matemate.report'];if($post()!=='error'||str_contains($renderer->render('tournament',$tid),'name="manual_pairs[0][0]"'))return false;
                Factory::$rights=['matemate.pair'];$html=$renderer->render('tournament',$tid);if(!str_contains($html,'name="manual_pairs[0][0]"')||!str_contains($html,'value="random"'))return false;
                \Joomla\CMS\Session\Session::$valid=false;if($post()!=='error')return false;\Joomla\CMS\Session\Session::$valid=true;
                if($post()!=='message'||$post()!=='error')return false;
                $g=S::singleGames($tid);return count($g)===2&&(int)$g[0]->white_id===$b&&(int)$g[0]->black_id===$a;
            }finally{Factory::$rights=['*'];Factory::$guest=false;\Joomla\CMS\Session\Session::$valid=true;}
        });
        check('Beta14 admin pause ACL, stale state and no change after finalization',function()use($ids,$adminController){
            $tid=S::createTournament(['title'=>'Admin pause','format'=>'single_swiss','rounds'=>1],1);[$a,$b,$c]=array_slice($ids,0,3);S::addParticipants($tid,[$a,$b,$c]);
            $post=function($active,$expected=0)use($tid,$a,$adminController){Factory::$messages=[];Factory::$post=['matemate_task'=>'set_participant_active','return_view'=>'tournaments','return_id'=>$tid,'tournament_id'=>$tid,'player_id'=>$a,'expected_rounds'=>$expected,'active'=>$active];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            try{Factory::$rights=['core.manage'];if($post(0)!=='error')return false;Factory::$rights=['core.manage','core.edit'];if($post(0)!=='message'||$post(1,1)!=='error')return false;
                $h=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$tid);if(!str_contains($h,'Reaktivieren')||str_contains($h,'U-Jahrgänge: Richtung'))return false;
                S::nextRound($tid);$g=S::singleGames($tid);if(count($g)!==1||(int)$g[0]->white_id===$a||(int)$g[0]->black_id===$a)return false;
                S::setSingleResult($tid,(int)$g[0]->id,'draw','',1,true);S::finalizeTournament($tid);return $post(1,1)==='error'&&(int)S::player($a)->active===1;
            }finally{Factory::$rights=['*'];}
        });
        check('Beta14.1 first automatic method locks, manual stays available on later rounds',function()use($ids,$renderer){
            foreach(['swiss'=>'random','random'=>'swiss'] as $mode=>$other){
                $tid=S::createTournament(['title'=>'Locked '.$mode,'format'=>'single_swiss','rounds'=>3,'published'=>1],1);
                S::addParticipants($tid,array_slice($ids,0,4));
                S::nextRound($tid,false,0,$mode);$games=S::singleGames($tid);
                foreach($games as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
                if((S::tournament($tid)->automatic_pairing??'')!==$mode)return false;
                $front=$renderer->render('tournament',$tid);$admin=(new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->render('tournaments',$tid);
                foreach ([$front,$admin] as $html) {
                    // Independent qualification/template selectors may offer Swiss or random.
                    if (!str_contains($html,'name="manual_pairs[0][0]"')
                        || !preg_match('/<select[^>]*name="pairing_mode"[^>]*>(.*?)<\/select>/s',$html,$choices)
                        || !str_contains($choices[1],'<option value="'.$mode.'">')
                        || str_contains($choices[1],'<option value="'.$other.'">')) return false;
                }
                try{S::nextRound($tid,false,1,$other);return false;}catch(RuntimeException $e){}
                if(count(S::rounds($tid))!==1)return false;
                $a=(int)$games[0]->white_id;$b=(int)$games[0]->black_id;$c=(int)$games[1]->white_id;$d=(int)$games[1]->black_id;
                S::nextRound($tid,false,1,'manual',[[$a,$c],[$b,$d]]);
                foreach(S::singleGames($tid) as $g)if($g->result===null)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
                if(S::tournament($tid)->automatic_pairing!==$mode)return false;
                S::nextRound($tid,false,2,$mode);
                if(count(S::rounds($tid))!==3)return false;
            }
            return true;
        });
        check('Beta14.1 manual-first and failed draws do not select an automatic method',function()use($ids){
            $tid=S::createTournament(['title'=>'Manual first','format'=>'single_swiss','rounds'=>3],1);
            [$a,$b,$c,$d]=array_slice($ids,0,4);S::addParticipants($tid,[$a,$b,$c,$d]);
            S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
            if((S::tournament($tid)->automatic_pairing??null)!=='')return false;
            try{S::nextRound($tid,false,1,'random');return false;}catch(RuntimeException $e){}
            if(S::tournament($tid)->automatic_pairing!=='')return false;
            foreach(S::singleGames($tid) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            S::nextRound($tid,false,1,'random');return S::tournament($tid)->automatic_pairing==='random';
        });
        check('Beta14.1 defaults differ by tournament type and explicit name mode wins',function(){
            $t=S::createTournament(['title'=>'Name defaults tandem'],1);$s=S::createTournament(['title'=>'Name defaults single','format'=>'single_swiss'],1);$e=S::createTournament(['title'=>'Explicit names','format'=>'single_swiss','nickname_only'=>0],1);
            $admin=new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer();Factory::$request=['kind'=>'single'];$single=$admin->render('tournaments');Factory::$request=['kind'=>'tandem'];$tandem=$admin->render('tournaments');Factory::$request=[];
            return (int)S::tournament($t)->nickname_only===1&&(int)S::tournament($s)->nickname_only===2&&(int)S::tournament($e)->nickname_only===0&&str_contains($single,'<option value="2" selected>Nur Name')&&str_contains($tandem,'<option value="1" selected>Nur Kampfname');
        });
        check('Beta14.1 participant selection shows private birth year and gender only in administration',function()use($renderer){
            $pid=S::savePlayer(['first_name'=>'PrivateMeta','last_name'=>'Example','birth_date'=>'2014-04-03','gender'=>'f','active'=>1]);
            $admin=new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
            foreach(['single_swiss','monster_dyp'] as $format){
                $tid=S::createTournament(['title'=>'Metadata','format'=>$format,'published'=>1],1);
                $html=$admin->render('tournaments',$tid);if(!str_contains($html,'PrivateMeta Example')||!str_contains($html,'data-born="2014" data-gender="f"')||!str_contains($html,'data-player="'.$pid.'"')||str_contains($html,'2014-04-03'))return false;
                S::addParticipants($tid,[$pid]);$html=$admin->render('tournaments',$tid);$front=$renderer->render('tournament',$tid);
                if(str_contains($html,'data-player="'.$pid.'"')||!str_contains($html,'Jg. 2014 · weiblich')||str_contains($front,'Jg. 2014')||str_contains($front,'2014-04-03')||str_contains($front,'weiblich'))return false;
            }
            return true;
        });
        check('Beta15 DYP pause, late entry and pre-start removal',function()use($ids){
            $tid=S::createTournament(['title'=>'DYP changes','format'=>'monster_dyp','rounds'=>2,'rating_mode'=>'unrated'],1);
            S::addParticipants($tid,array_slice($ids,0,6)); S::removeParticipant($tid,$ids[5]);
            S::nextRound($tid); foreach(S::matches($tid) as $m) S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
            S::setParticipantActive($tid,$ids[0],false,1); S::addParticipants($tid,[$ids[5]],1); S::nextRound($tid);
            foreach(S::matches($tid) as $m) if((int)$m->round_no===2 && in_array($ids[0],[(int)$m->t1p1,(int)$m->t1p2,(int)$m->t2p1,(int)$m->t2p2],true))return false;
            return true;
        });
        check('Beta15 score adjustment and round correction',function()use($ids){
            $tid=S::createTournament(['title'=>'Correction','format'=>'single_swiss','rounds'=>1],1);
            [$a,$b,$c,$d]=array_slice($ids,0,4); S::addParticipants($tid,[$a,$b,$c,$d]); S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
            $games=S::singleGames($tid);$r=S::rounds($tid)[0];
            S::correctSinglePairings($tid,(int)$r->id,[(int)$games[0]->id=>[$a,$c],(int)$games[1]->id=>[$b,$d]],0,S::pairingRevision($games,0));
            S::addPointAdjustment($tid,$a,0.5,'Test',1); $s=S::tournamentStandingForPlayer($tid,$a);
            return (float)$s->points===0.5 && (int)S::singleGames($tid)[0]->black_id===$c;
        });
        check('Beta15 fixed tandem Swiss pauses both partners and admits new complete teams',function()use($ids){
            $tid=S::createTournament(['title'=>'Fixed change','format'=>'swiss_fixed','rounds'=>2,'rating_mode'=>'unrated'],1);
            [$a,$b,$c,$d,$e,$f,$g,$h]=array_slice(array_map('intval',array_column(S::players(true),'id')),0,8);S::addParticipants($tid,[$a,$b,$c,$d,$e,$f]);
            S::createFixedTeam($tid,$a,$b);S::createFixedTeam($tid,$c,$d);S::createFixedTeam($tid,$e,$f);
            S::nextRound($tid);foreach(S::matches($tid) as $m)S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
            S::setParticipantActive($tid,$a,false,1);S::addParticipants($tid,[$g,$h],1);S::createFixedTeam($tid,$g,$h);
            $active=array_map('intval',array_column(S::activeParticipants($tid),'player_id'));
            if(in_array($a,$active,true)||in_array($b,$active,true)||count(S::activeTeams($tid))!==3)return false;
            S::nextRound($tid);return count(S::rounds($tid))===2;
        });
        check('Beta15 round robin preserves existing games, supports pause and reactivation without repeats',function()use($ids){
            $tid=S::createTournament(['title'=>'RR change','format'=>'rr_fixed','rounds'=>3,'rating_mode'=>'unrated'],1);
            [$a,$b,$c,$d,$e,$f,$g,$h]=array_slice(array_map('intval',array_column(S::players(true),'id')),0,8);S::addParticipants($tid,[$a,$b,$c,$d,$e,$f,$g,$h]);
            $teams=[];foreach([[$a,$b],[$c,$d],[$e,$f],[$g,$h]] as [$x,$y])$teams[]=S::createFixedTeam($tid,$x,$y);
            legacyRound($tid,[[$teams[0],$teams[3]],[$teams[1],$teams[2]]],false);foreach(S::matches($tid) as $m)S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
            S::setParticipantActive($tid,$a,false,1);S::nextRound($tid);foreach(S::matches($tid) as $m)if((int)$m->round_no===2){if(in_array($teams[0],[(int)$m->team1_id,(int)$m->team2_id],true))return false;S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);}
            S::setParticipantActive($tid,$a,true,2);while(count(S::rounds($tid))<(int)S::tournament($tid)->rounds){$rid=S::nextRound($tid);foreach(S::matches($tid,$rid) as $m)S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);}
            $keys=[];foreach(S::matches($tid) as $m){$p=[(int)$m->team1_id,(int)$m->team2_id];sort($p);$keys[]=implode(':',$p);}return count($keys)===6&&count(array_unique($keys))===6;
        });
        check('Beta15 rating prize uses registration Rapid ELO and hides priority in public view',function()use($renderer){
            $a=S::savePlayer(['first_name'=>'RatedA','last_name'=>'Test','active'=>1,'dwz'=>2200,'rapid_elo'=>1500]);
            $b=S::savePlayer(['first_name'=>'RatedB','last_name'=>'Test','active'=>1,'dwz'=>1000,'rapid_elo'=>1800]);
            $tid=S::createTournament(['title'=>'Rapid prize','format'=>'single_swiss','discipline'=>'rapid','rounds'=>1,'published'=>1,'prizes'=>['rating1'=>14,'rating1_limit'=>1600]],1);
            S::addParticipants($tid,[$a,$b]); S::savePlayer(['first_name'=>'RatedA','last_name'=>'Test','active'=>1,'dwz'=>2200,'rapid_elo'=>2000],$a);
            S::nextRound($tid,false,0,'manual',[[$a,$b]]);$g=S::singleGames($tid)[0];S::setSingleResult($tid,(int)$g->id,'black','',1,true);S::finalizeTournament($tid);
            $awards=json_decode(S::tournament($tid)->prize_results,true);$html=$renderer->render('tournament',$tid);
            return $awards[0]['player_id']===$a&&str_contains($html,'Wertungspreis bis 1600 Rapid-ELO')&&!str_contains($html,'Preis-Punktwert');
        });
        check('Beta15 point booking is permission protected and public reason escaped',function()use($ids,$adminController,$renderer){
            [$a,$b]=array_slice($ids,0,2);$tid=S::createTournament(['title'=>'Points','format'=>'single_swiss','rounds'=>1,'published'=>1],1);S::addParticipants($tid,[$a,$b]);S::nextRound($tid);
            $post=function()use($adminController,$tid,$a){Factory::$messages=[];Factory::$post=['matemate_task'=>'add_point_adjustment','return_view'=>'tournaments','return_id'=>$tid,'tournament_id'=>$tid,'player_id'=>$a,'points'=>'-0,25','reason'=>'Test & Prüfung'];$adminController->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            Factory::$rights=['core.manage'];if($post()!=='error')return false;Factory::$rights=['*'];if($post()!=='message')return false;
            return str_contains($renderer->render('tournament',$tid),'Test &amp; Prüfung')&&(float)S::tournamentStandingForPlayer($tid,$a)->points===-0.25;
        });
        check('Calendar follows entries until draw, preserves spare dates, and blocks an unconfirmed incomplete start', function() use ($ids){
            $calendar = "09-01-2027 2 09:00 10:00\n16-01-2027 2 13:15 14:30";
            $tid = S::createTournament(['title'=>'Planning fixture','format'=>'single_rr','event_date'=>'2027-01-09',
                'expected_entries'=>6,'round_days'=>$calendar],1);
            $plan = fn()=>\MateMate\Component\MateMate\Administrator\Shared\PlayingDays::plan(S::tournament($tid));
            if ($plan()['forecast'] !== 5 || $plan()['actual'] !== 0) return false;
            $players = array_slice($ids,0,5);
            S::addParticipants($tid,$players);
            if ($plan()['actual'] !== 5 || $plan()['missing'] !== 1) return false;
            try { S::nextRound($tid,confirmSchedule:false); return false; }
            catch (RuntimeException $e) { if (S::rounds($tid) || !str_contains($e->getMessage(),'DAYS_CONFIRM')) return false; }
            S::removeParticipant($tid,end($players));
            if ($plan()['actual'] !== 3 || $plan()['unused'] !== 1) return false;
            S::nextRound($tid,confirmSchedule:false);
            $t = S::tournament($tid);
            $public = \MateMate\Component\MateMate\Administrator\Shared\PlayingDays::summary($t);
            $staff = \MateMate\Component\MateMate\Administrator\Shared\PlayingDays::summary($t,true);
            if ($plan()['provisional'] || count(S::rounds($tid)) !== 3 || str_contains($public,'14:30') || !str_contains($staff,'14:30')) return false;
            return \MateMate\Component\MateMate\Administrator\Shared\PlayingDays::lines($t)===$calendar;
        });
        check('Tandem return legs preserve fixed teams and reverse sides',function(){
            $tid=S::createTournament(['title'=>'Return','format'=>'rr_fixed_double','rating_mode'=>'unrated'],1);
            $players=array_slice(array_map('intval',array_column(S::players(true),'id')),0,8);
            S::addParticipants($tid,$players);
            foreach (array_chunk($players,2) as [$a,$b]) S::createFixedTeam($tid,$a,$b);
            S::nextRound($tid);
            $seen=[];
            foreach (S::matches($tid) as $m) {
                if (isset($seen[$m->team1_id][$m->team2_id]) || $m->team1_id===$m->team2_id) return false;
                $seen[$m->team1_id][$m->team2_id]=true;
            }
            return count(S::rounds($tid))===6 && count($seen)===4 && array_sum(array_map('count',$seen))===12;
        });
        check('Berger seed validation, fixed field, team rest, forfeit and multi-day public view',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Five weekends','format'=>'rr_fixed','published'=>1,'rating_mode'=>'unrated','event_date'=>'2027-01-09','time_control'=>'90 min + 30 sek','round_days'=>"09-01-2027 1\n10-01-2027 1\n17-01-2027 1"],1);
            if((int)S::tournament($tid)->rounds!==0)return false;
            [$a,$b,$c,$d,$e,$f]=array_slice(array_map('intval',array_column(S::players(true),'id')),0,6);
            S::addParticipants($tid,[$a,$b,$c,$d,$e,$f]);
            $teams=[];
            foreach([[$a,$b],[$c,$d],[$e,$f]] as [$x,$y])$teams[]=S::createFixedTeam($tid,$x,$y);
            try{S::setStartNumbers($tid,array_fill_keys($teams,1),'manual');return false;}catch(InvalidArgumentException $expected){}
            S::setStartNumbers($tid,array_combine($teams,[3,1,2]),'manual');
            S::nextRound($tid);
            $matches=S::matches($tid);
            if(count($matches)!==3 || (int)$matches[0]->team1_id!==$teams[2] || (int)$matches[0]->team2_id!==$teams[0])return false;
            try{S::setParticipantActive($tid,$a,false,3);return false;}catch(RuntimeException $expected){}
            try{S::setStartNumbers($tid,[],'random');return false;}catch(RuntimeException $expected){}
            $first=$matches[0];
            S::setMatchResult((int)$first->id,(int)$first->team1_id,1,true,$tid,0,false,true);
            try{S::addParticipants($tid,[$ids[0]],3);return false;}catch(RuntimeException $expected){}
            $html=$renderer->render('tournament',$tid);
            return str_contains($html,'17.01.2027')&&str_contains($html,'Runde 3')&&str_contains($html,'Freilos:')&&count(S::byes((int)S::rounds($tid)[0]->id))===1&&str_contains($html,'COM_MATEMATE_RR_FORFEIT')&&str_contains($html,'COM_MATEMATE_RR_NUMBERS');
        });
        check('Individual round robin and double round robin finish every pairing without scoring idle rounds',function()use($ids,$renderer){
            foreach(['single_rr'=>1,'single_rr_double'=>2] as $format=>$legs){
                $tid=S::createTournament(['title'=>'Individual RR','event_time'=>'09:00','tournament_type'=>'single','format'=>$format,'rounds'=>1,'published'=>1],1);
                if(S::tournament($tid)->format!==$format)return false;
                S::addParticipants($tid,array_slice($ids,0,5));
                $seen=[];
                for($i=0;$i<5*$legs;$i++){
                    if ($i===0) { S::nextRound($tid); if(count(S::rounds($tid))!==5*$legs)return false; }
                    $roundNo=$i+1;$used=[];
                    foreach(S::singleGames($tid) as $g)if((int)$g->round_no===$roundNo){
                        $w=(int)$g->white_id;$b=(int)$g->black_id;if(isset($used[$w])||isset($used[$b]))return false;$used[$w]=$used[$b]=1;
                        $key=$w.':'.$b;$rev=$b.':'.$w;if(isset($seen[$key])||($legs===1&&isset($seen[$rev])))return false;$seen[$key]=1;
                        S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
                    }
                    if(count($used)!==4)return false;
                }
                if(count($seen)!==10*$legs||array_sum(array_column(S::standings($tid),'points'))!==10.0*$legs)return false;
                if($legs===2)foreach(array_keys($seen) as $key){[$w,$b]=explode(':',$key);if(!isset($seen[$b.':'.$w]))return false;}
                try{S::nextRound($tid);return false;}catch(RuntimeException $e){}
                S::finalizeTournament($tid);if(S::tournament($tid)->status!=='completed')return false;
            }return true;
        });
        check('Individual round robin late entry and pause preserve existing opponents and allow finalization',function()use($ids){
            $tid=S::createTournament(['title'=>'Changing RR','format'=>'single_rr'],1);[$a,$b,$c,$d,$e]=array_slice($ids,0,5);S::addParticipants($tid,[$a,$b,$c,$d]);
            legacyRound($tid,[[$a,$d],[$b,$c]],true);foreach(S::singleGames($tid) as $g)S::setSingleResult($tid,(int)$g->id,'white','',1,true);
            S::setParticipantActive($tid,$a,false,1);S::addParticipants($tid,[$e],1);S::nextRound($tid);
            foreach(S::singleGames($tid) as $g)if($g->result===null){if(in_array($a,[(int)$g->white_id,(int)$g->black_id],true))return false;S::setSingleResult($tid,(int)$g->id,'draw','',1,true);}
            S::setParticipantActive($tid,$a,true,2);for($guard=0;S::singleCanDraw(S::tournament($tid))&&$guard<15;$guard++){S::nextRound($tid);foreach(S::singleGames($tid) as $g)if($g->result===null)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);}
            S::finalizeTournament($tid);return count(S::singleGames($tid))===10;
        });
        check('Double Swiss pairs twice with reversed colors and scores two-game byes',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Double Swiss','format'=>'single_swiss_double','rounds'=>2,'published'=>1],1);[$a,$b,$c,$d,$e]=array_slice($ids,0,5);S::addParticipants($tid,[$a,$b,$c,$d,$e]);
            $rid=S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]],$e);$games=S::singleGames($tid);
            if(count($games)!==4||(int)$games[1]->white_id!==$b||(int)$games[1]->black_id!==$a)return false;
            if((float)S::tournamentStandingForPlayer($tid,$e)->points!==2.0)return false;
            $rev=S::pairingRevision($games,$e);S::correctSinglePairings($tid,$rid,[(int)$games[0]->id=>[$a,$c],(int)$games[2]->id=>[$b,$d]],$e,$rev);
            $games=S::singleGames($tid);if((int)$games[1]->white_id!==$c||(int)$games[1]->black_id!==$a)return false;
            foreach($games as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            S::nextRound($tid,false,1,'swiss');foreach(S::singleGames($tid) as $g)if($g->result===null)S::setSingleResult($tid,(int)$g->id,'white','',1,true);
            S::finalizeTournament($tid);return count(S::singleGames($tid))===8&&array_sum(array_column(S::standings($tid),'points'))===12.0&&str_contains($renderer->render('tournament',$tid),'Doppelpartien');
        });
        check('Double round robin correction never treats separate rounds as double Swiss games',function()use($ids){
            $tid=S::createTournament(['title'=>'Correct RR','format'=>'single_rr_double'],1);S::addParticipants($tid,array_slice($ids,0,4));
            [$a,$b,$c,$d]=array_slice($ids,0,4);$rid=legacyRound($tid,[[$a,$d],[$b,$c]],true);$games=S::singleGames($tid);$pairs=[];foreach($games as $g)$pairs[(int)$g->id]=[(int)$g->black_id,(int)$g->white_id];
            S::correctSinglePairings($tid,$rid,$pairs,0,S::pairingRevision($games,0));$changed=S::singleGames($tid);
            foreach($changed as $g)if([(int)$g->white_id,(int)$g->black_id]!==$pairs[(int)$g->id])return false;return true;
        });
        check('Seeded KOs freeze entries, give multiple byes and retain upset lanes',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'Five','format'=>'single_ko','published'=>1],1);
            $field=array_slice($ids,0,5);
            S::addParticipants($tid,$field);
            $rid=S::nextRound($tid);
            $t=S::tournament($tid);
            $plan=json_decode($t->ko_plan,true);
            $seeds=$plan['seeds'];
            $g=S::singleGames($tid);
            $byes=array_map('intval',array_column(S::individualByes($rid),'player_id'));
            if((int)$t->rounds!==3 || count($byes)!==3 || array_diff(array_slice($seeds,0,3),$byes)
                || count($g)!==1 || [(int)$g[0]->white_id,(int)$g[0]->black_id]!==[$seeds[3],$seeds[4]])return false;
            S::setSingleResult($tid,(int)$g[0]->id,'black','',1,true);
            try{S::addParticipants($tid,[$ids[5]],1);return false;}catch(RuntimeException $expected){}
            S::nextRound($tid,false,1);
            $g=S::singleGames($tid);
            if([(int)$g[1]->white_id,(int)$g[1]->black_id]!==[$seeds[4],$seeds[0]])return false;
            foreach(array_slice($g,1) as $game)S::setSingleResult($tid,(int)$game->id,'white','',1,true);
            S::nextRound($tid,false,2);$g=S::singleGames($tid);$final=end($g);
            S::setSingleResult($tid,(int)$final->id,'white','',1,true);
            S::finalizeTournament($tid);
            return count($g)===4 && str_contains($renderer->render('tournament',$tid),'matemate-bracket');
        });
        check('KO rematch uses reversed colors and winner advances; loser never appears again',function()use($ids,$renderer){
            $tid=S::createTournament(['title'=>'KO','format'=>'single_ko','published'=>1],1);[$a,$b,$c,$d]=array_slice($ids,0,4);S::addParticipants($tid,[$a,$b,$c,$d]);
            $rid=S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);$g=S::singleGames($tid);
            S::setSingleResult($tid,(int)$g[0]->id,'draw','',1,true);S::setSingleResult($tid,(int)$g[1]->id,'white','',1,true);$games=S::singleGames($tid);
            if(count($games)!==3||(int)$games[2]->white_id!==$b||(int)$games[2]->black_id!==$a||S::rounds($tid)[0]->status!=='open')return false;
            S::setSingleResult($tid,(int)$games[2]->id,'black','',1,true);
            S::nextRound($tid,false,1,'manual',[[$c,$a]]);$all=S::singleGames($tid);$last=end($all);S::setSingleResult($tid,(int)$last->id,'white','',1,true);
            if(S::singleCanDraw(S::tournament($tid)))return false;S::finalizeTournament($tid);$table=S::standings($tid);
            return (int)$table[0]->player->player_id===$c&&$table[0]->rank===1&&str_contains($renderer->render('tournament',$tid),'COM_MATEMATE_DUEL_STAGE');
        });
        check('Double KO sums two regulation games, then alternates tiebreak colors on a tie',function()use($ids){
            [$a,$b]=array_slice($ids,0,2);$tid=S::createTournament(['title'=>'Double KO','format'=>'single_ko_double'],1);S::addParticipants($tid,[$a,$b]);S::nextRound($tid,false,0,'manual',[[$a,$b]]);$g=S::singleGames($tid);
            if(count($g)!==2||(int)$g[1]->white_id!==$b)return false;foreach($g as $x)S::setSingleResult($tid,(int)$x->id,'white','',1,true);$g=S::singleGames($tid);if(count($g)!==3||(int)$g[2]->white_id!==$a)return false;
            S::setSingleResult($tid,(int)$g[2]->id,'draw','',1,true);$g=S::singleGames($tid);if(count($g)!==4||(int)$g[3]->white_id!==$b)return false;S::setSingleResult($tid,(int)$g[3]->id,'white','',1,true);S::finalizeTournament($tid);
            return (int)S::standings($tid)[0]->player->player_id===$b;
        });
        require __DIR__.'/fixtures/consolation.php';
        require __DIR__.'/fixtures/ko112.php';
        check('KO protects played downstream games, including pairing corrections',function()use($ids){
            [$a,$b,$c,$d]=array_slice($ids,0,4);
            $tid=S::createTournament(['title'=>'KO corrections','format'=>'single_ko'],1);
            S::addParticipants($tid,[$a,$b,$c,$d]);
            $rid=S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
            foreach(S::singleGames($tid) as $x)S::setSingleResult($tid,(int)$x->id,'white','',1,true);
            $g=S::singleGames($tid);
            S::nextRound($tid,false,1,'manual',[[$a,$c]]);
            $all=S::singleGames($tid);$last=end($all);
            S::setSingleResult($tid,(int)$last->id,'black','',1,true);
            try {S::correctSinglePairings($tid,$rid,[(int)$g[0]->id=>[$b,$a],(int)$g[1]->id=>[$d,$c]],0,S::pairingRevision($g,0));return false;}
            catch (RuntimeException $expected) {}
            try {S::setSingleResult($tid,(int)$g[0]->id,'black','white',1,true,true,['confirm'=>1]);return false;}
            catch (RuntimeException $expected) {}
            $all=S::singleGames($tid);$last=end($all);
            return [(int)$last->white_id,(int)$last->black_id,$last->result,$all[0]->result]===[$a,$c,'black','white'];
        });
        check('KO correction requires confirmation and replaces only unplayed follow-up pairings',function()use($ids){
            [$a,$b,$c,$d]=array_slice($ids,0,4);
            $tid=S::createTournament(['title'=>'KO correction','format'=>'single_ko','ko_rules'=>['placements'=>'3']],1);
            S::addParticipants($tid,[$a,$b,$c,$d]);
            S::nextRound($tid,false,0,'manual',[[$a,$b],[$c,$d]]);
            foreach (S::singleGames($tid) as $x) S::setSingleResult($tid,(int)$x->id,'white','',1,true);
            S::nextRound($tid,false,1);
            $g=S::singleGames($tid);
            try {S::setSingleResult($tid,(int)$g[0]->id,'black','white',1,true,true);return false;}
            catch (RuntimeException $expected) {}
            S::setSingleResult($tid,(int)$g[0]->id,'black','white',1,true,true,['confirm'=>1]);
            $after=S::singleGames($tid);
            return count($after)===4 && $after[2]->id!==$g[2]->id && $after[3]->id!==$g[3]->id
                && in_array($b,[$after[2]->white_id,$after[2]->black_id]) && in_array($a,[$after[3]->white_id,$after[3]->black_id]);
        });
        check('KO bidding is single-use and Glicko-2 excludes Armageddon draws',function()use($ids,$db){
            $tid=S::createTournament(['title'=>'KO bid','format'=>'single_ko','discipline'=>'960','ko_rules'=>['stages'=>[['mode'=>'armageddon','color'=>'bid']]]],1);
            $players=[];
            foreach (['One','Two'] as $name) $players[]=S::savePlayer(['first_name'=>$name,'last_name'=>'BidTest','active'=>1]);
            S::addParticipants($tid,$players);
            S::nextRound($tid);
            $main=S::singleGames($tid)[0];
            S::setSingleResult($tid,(int)$main->id,'draw','',1,true);
            $arm=S::singleGames($tid)[1];
            try {S::setSingleResult($tid,(int)$arm->id,'draw','',1,true);return false;}
            catch (RuntimeException $expected) {}
            S::setSingleResult($tid,(int)$arm->id,'assign','',1,true,false,['a'=>180,'b'=>205]);
            try {S::setSingleResult($tid,(int)$arm->id,'assign','',1,true,false,['a'=>190,'b'=>155]);return false;}
            catch (RuntimeException $expected) {}
            S::setSingleResult($tid,(int)$arm->id,'draw','',1,true);
            $after=S::singleGames($tid)[1];
            if ((int)$after->ko_winner!==(int)$arm->white_id || (int)$after->black_id!==(int)$arm->white_id) return false;
            S::finalizeTournament($tid);
            $rows=$db->sql("SELECT games FROM #__matemate_model_history WHERE system='glicko2' AND tournament_id=?",[$tid])['rows'];
            return count($rows)===2 && array_sum(array_column($rows,'games'))===2;
        });
        check('KO bronze inherits final override and Armageddon draws store the Black winner',function()use($ids){
            $tid=S::createTournament(['title'=>'Bronze','format'=>'single_ko','ko_rules'=>['placements'=>'3','overrides'=>['final'=>['games'=>2]],'stages'=>[['mode'=>'armageddon','color'=>'alternate']]]],1);
            S::addParticipants($tid,array_slice($ids,0,4));
            S::nextRound($tid);
            foreach(S::singleGames($tid) as $x)S::setSingleResult($tid,(int)$x->id,'white','',1,true);
            S::nextRound($tid,false,1);
            $all=S::singleGames($tid);
            if(count($all)!==6) return false;
            foreach(array_slice($all,2) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            $all=S::singleGames($tid);
            if(count($all)!==8) return false;
            foreach(array_slice($all,6) as $g)S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
            foreach(array_slice(S::singleGames($tid),6) as $g)if ($g->result!=='draw'||(int)$g->ko_winner!==(int)$g->black_id) return false;
            S::finalizeTournament($tid);
            return true;
        });
        check('Age prize preference defaults on, survives edits and can be restored',function(){
            $data=['first_name'=>'Fixture','last_name'=>'AgePreference','active'=>1];
            $id=S::savePlayer($data);
            if ((int)S::player($id)->age_prizes!==1) return false;
            S::savePlayer($data+['age_prizes'=>0],$id);
            S::savePlayer($data,$id);
            if ((int)S::player($id)->age_prizes!==0) return false;
            S::savePlayer($data+['age_prizes'=>1],$id);
            return (int)S::player($id)->age_prizes===1;
        });
        check('Role-specific frontend management is guarded and supports existing tournament actions',function()use($ids,$controller,$renderer,$adminController){
            $tid=S::createTournament(['title'=>'Role management','format'=>'single_swiss','rounds'=>1,'published'=>0],1);[$a,$b]=array_slice($ids,0,2);
            $post=function($task,$extra=[])use($controller,$tid){Factory::$messages=[];Factory::$post=['matemate_task'=>$task,'return_view'=>'tournaments','return_id'=>$tid,'tournament_id'=>$tid]+$extra;$controller->display();Factory::$post=[];return end(Factory::$messages)[1]??'';};
            Factory::$guest=false;Factory::$rights=['matemate.report'];if($post('add_participants',['player_ids'=>[$a,$b]])!=='error')return false;
            try{$renderer->render('manage',$tid);return false;}catch(RuntimeException $e){if($e->getCode()!==403)return false;}
            Factory::$rights=['matemate.run'];if(!str_contains($renderer->render('manage',$tid),'value="add_participants"'))return false;
            if($post('save_player',['id'=>$a])!=='error'||$post('create_tournament')!=='error'||$post('delete_tournament')!=='error')return false;
            \Joomla\CMS\Session\Session::$valid=false;try{if($post('add_participants',['player_ids'=>[$a,$b]])!=='error')return false;}finally{\Joomla\CMS\Session\Session::$valid=true;}
            if($post('add_participants',['player_ids'=>[$a,$b],'expected_rounds'=>0])!=='message'||count(S::tournamentPlayers($tid))!==2)return false;
            if(!str_contains($renderer->render('manage',$tid),'name="confirm_schedule"'))return false;
            if($post('generate_round',['expected_rounds'=>0])!=='error'||S::rounds($tid))return false;
            if($post('generate_round',['expected_rounds'=>0,'confirm_schedule'=>1])!=='message')return false;
            $g=S::singleGames($tid)[0];if($post('single_result',['game_id'=>(int)$g->id,'result'=>'white'])!=='message')return false;
            if($post('finalize_tournament')!=='message'||S::tournament($tid)->status!=='completed')return false;
            if (str_contains($renderer->render('manage',0),'Role management')
                || str_contains($renderer->render('manage',$tid),'Role management')) return false;
            try{$adminController->display();return false;}catch(RuntimeException $e){if($e->getCode()!==403)return false;}
            Factory::$rights=['core.manage','matemate.organize'];Factory::$request=['view'=>'players'];try{$adminController->display();return false;}catch(RuntimeException $e){if($e->getCode()!==403)return false;}finally{Factory::$request=[];Factory::$rights=['*'];}
            return true;
        });
        check('Player discipline stats count real results, not byes or forfeits; private events excluded publicly',function()use($renderer){
            $a=S::savePlayer(['first_name'=>'Stats','last_name'=>'Alpha','active'=>1,'tandem_elo'=>1500]);$b=S::savePlayer(['first_name'=>'Stats','last_name'=>'Beta','active'=>1,'tandem_elo'=>1500]);
            foreach([['classic',1,'white'],['rapid',1,'draw'],['blitz',1,'white_forfeit'],['960',1,'black'],['rapid',0,'white']] as [$discipline,$public,$result]){
                $tid=S::createTournament(['title'=>'Stats '.$discipline,'format'=>'single_swiss','discipline'=>$discipline,'rounds'=>1,'published'=>$public],1);
                S::addParticipants($tid,[$a,$b]);S::nextRound($tid,false,0,'manual',[[$a,$b]]);$g=S::singleGames($tid)[0];S::setSingleResult($tid,(int)$g->id,$result,'',1,true);S::finalizeTournament($tid);
            }
            $s=S::playerGameStats($a,true);$all=S::playerGameStats($a,false);$html=$renderer->render('player',$a);
            return $s['classic']['wins']===1&&$s['rapid']['draws']===1&&$s['blitz']['played']===0&&$s['960']['losses']===1&&$all['rapid']['wins']===1&&$s['rapid']['wins']===0&&str_contains($html,'Chess960-ELO')&&str_contains($html,'COM_MATEMATE_PROFILE_GAMES')&&str_contains($html,'COM_MATEMATE_PROFILE_NONE')&&str_contains($html,'Tandem-ELO-Verlauf')===false;
        });
        check('Obsolete fixed mode rejected',function(){try{createEvent('fixed');return false;}catch(InvalidArgumentException $expected){return true;}});
        check('Series settings, link limits, publication and finalized standings', function () use ($ids, $renderer) {
            $series = \MateMate\Component\MateMate\Administrator\Shared\SeriesService::class;
            [$a, $b, $absent] = array_slice($ids, 0, 3);
            $sid = $series::save(0, 'Series <test>', 3, 1, 2, '15,14,1', true);
            foreach ([1, 0, 1] as $i => $published) {
                $tid = S::createTournament(['title' => 'Series event '.$i, 'format' => 'single_swiss', 'rounds' => 1,
                    'published' => $published, 'nickname_only' => 1], 1);
                $series::link($sid, $tid);
                if ($i === 2) {
                    continue;
                }
                S::addParticipants($tid, [$a, $b, $absent]);
                S::setParticipantActive($tid, $absent, false, 0);
                S::nextRound($tid, false, 0, 'manual', [[$a, $b]]);
                $game = S::singleGames($tid)[0];
                S::setSingleResult($tid, (int) $game->id, 'white', '', 1, true);
                S::finalizeTournament($tid);
            }
            foreach ([
                fn() => $series::link($sid, $tid),
                fn() => $series::save($sid, 'Series <test>', 2, 0, 2, '15,14,1', true),
            ] as $invalid) {
                try {
                    $invalid();
                    return false;
                } catch (DomainException $expected) {
                }
            }
            $public = $series::results($sid, true);
            $private = $series::results($sid, false);
            $html = $renderer->render('series', $sid);
            $currentList = $renderer->render('serieslist');
            $archiveList = $renderer->render('seriesarchive');
            $series::unlink($sid, $tid);
            $series::save($sid, 'Series <test>', 2, 0, 4, '20,10', false);
            $updated = $series::results($sid, false);
            return count($public['events']) === 1 && count($private['events']) === 2
                && $public['rows'][$a]['total'] === 17 && $private['rows'][$a]['total'] === 34
                && !isset($public['rows'][$absent]) && !isset($private['rows'][$absent])
                && $private['names'][$a] === trim(S::player($a)->first_name.' '.S::player($a)->last_name)
                && $public['names'][$a] !== $private['names'][$a]
                && $public['names'][$a] === \MateMate\Component\MateMate\Administrator\Shared\TournamentRules::eventAliases(
                    (int)array_key_first($public['events']), S::tournamentPlayers((int)array_key_first($public['events'])))[$a]
                && str_contains($html, S::h($public['names'][$a]))
                && str_contains($html, 'Series &lt;test&gt;') && !str_contains($html, 'Series event 1')
                && str_contains($html, 'view=tournament&amp;id='.$tid.'">Series event 2</a>')
                && str_contains($html, 'COM_MATEMATE_SERIES_STATS 1 2 2')
                && str_contains($currentList, 'view=series&amp;id='.$sid.'">Series &lt;test&gt;</a>')
                && !str_contains($archiveList, 'Series &lt;test&gt;') && $series::results($sid, true) === null
                && $updated['rows'][$a]['total'] === 48
                && S::tournament($tid)->status === 'planned';
        });
        check('Series management requires organizer ACL and CSRF on direct POST', function () use ($adminController, $controller) {
            $series = \MateMate\Component\MateMate\Administrator\Shared\SeriesService::class;
            $count = count($series::all());
            $post = ['matemate_task'=>'series_save', 'title'=>'Role test', 'planned'=>'1', 'drops'=>'0', 'bonus'=>'0', 'placement_points'=>'15'];
            try {
                Factory::$post = $post;
                Factory::$rights = ['core.manage', 'matemate.run', 'core.edit'];
                $adminController->display();
                if (count($series::all()) !== $count) return false;
                Factory::$rights = ['core.manage', 'matemate.organize'];
                \Joomla\CMS\Session\Session::$valid = false;
                $adminController->display();
                if (count($series::all()) !== $count) return false;
                \Joomla\CMS\Session\Session::$valid = true;
                $controller->display();
                if (count($series::all()) !== $count) return false;
                $adminController->display();
                return count($series::all()) === $count + 1;
            } finally {
                \Joomla\CMS\Session\Session::$valid = true;
                Factory::$rights = ['*'];
                Factory::$post = [];
            }
        });
        check('Series archive is reversible, publication filtered and protected by organizer ACL and CSRF', function () use ($adminController) {
            $series = \MateMate\Component\MateMate\Administrator\Shared\SeriesService::class;
            $id = $series::save(0, 'Archive test', 1, 0, 0, '15', true);
            $listed = static fn(bool $archived): bool => in_array($id, array_map('intval', array_column($series::publishedList($archived), 'id')), true);
            try {
                if (!$listed(false) || $listed(true)) return false;
                Factory::$post = ['matemate_task' => 'series_archive', 'series_id' => $id];
                Factory::$rights = ['core.manage', 'matemate.run'];
                $adminController->display();
                if (!$listed(false)) return false;
                Factory::$rights = ['core.manage', 'matemate.organize'];
                \Joomla\CMS\Session\Session::$valid = false;
                $adminController->display();
                if (!$listed(false)) return false;
                \Joomla\CMS\Session\Session::$valid = true;
                $adminController->display();
                $adminController->display();
                if (!$listed(true) || $listed(false) || !$series::results($id, true)) return false;
                $series::save($id, 'Archive test', 1, 0, 0, '15', false);
                if ($listed(true) || $listed(false) || $series::results($id, true) !== null) return false;
                $series::save($id, 'Archive test', 1, 0, 0, '15', true);
                if (!$listed(true)) return false;
                Factory::$post['matemate_task'] = 'series_unarchive';
                $adminController->display();
                return $listed(false) && !$listed(true);
            } finally {
                \Joomla\CMS\Session\Session::$valid = true;
                Factory::$rights = ['*'];
                Factory::$post = [];
            }
        });
        check('Chess960 estimate only at creation, never updates an existing model',static function(){
            $data=['first_name'=>'New','last_name'=>'Estimate','active'=>1,'rapid_elo'=>1910,'estimate_960'=>1,'elo'=>1830];
            $pid=S::savePlayer($data);
            S::savePlayer(['rapid_elo'=>2010]+$data,$pid);
            return S::player($pid)->chess960_elo==1830 && S::player($pid)->rapid_elo==2010;
        });
        require __DIR__.'/fixtures/initial106.php';
        require __DIR__.'/fixtures/profiles101.php';
        require __DIR__.'/fixtures/rankings.php';
        require __DIR__.'/fixtures/rotation.php';
        require __DIR__.'/fixtures/openings.php';
        require __DIR__.'/fixtures/venues.php';
        require __DIR__.'/fixtures/venue-access.php';
        check('Venue snapshots and series defaults',static fn()=>venueScenario('sample'));
        require __DIR__.'/fixtures/privacy.php';
        require __DIR__.'/fixtures/catalog-refresh.php';
        require __DIR__.'/fixtures/registration-ratings.php';
        require __DIR__.'/fixtures/modern-ratings.php';
        check('New rated tandem and Chess960 events choose independent engines',function(){
            return S::tournament(S::createTournament(['title'=>'OS','format'=>'monster_dyp'],1))->rating_mode==='openskill'
                && S::tournament(S::createTournament(['title'=>'G2','format'=>'single_swiss','discipline'=>'960','rating_mode'=>'auto'],1))->rating_mode==='glicko2';
        });
        check('RC4 fixed pairs withdraw together and Monster-DYP excludes only the player',function(){
            foreach(['swiss_fixed','monster_dyp'] as $format){
                $tid=S::createTournament(['title'=>'Withdrawal team','format'=>$format,'rounds'=>2,'rating_mode'=>'unrated'],1);
                $pool=array_slice(array_map('intval',array_column(S::players(true),'id')),0,12);
                S::addParticipants($tid,$pool);
                if($format==='swiss_fixed') foreach(array_chunk($pool,2) as [$a,$b]) S::createFixedTeam($tid,$a,$b);
                S::nextRound($tid);
                foreach(S::matches($tid) as $m) S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
                S::withdrawPlayer($tid,$pool[0],1,\MateMate\Component\MateMate\Administrator\Shared\Withdrawal::revision(S::tournament($tid)),'test',1);
                $out=array_slice($pool,0,$format==='swiss_fixed'?2:1);
                $rid=S::nextRound($tid);
                $seen=array_column(S::individualByes($rid),'player_id');
                foreach(S::matches($tid,$rid) as $m) array_push($seen,$m->t1p1,$m->t1p2,$m->t2p1,$m->t2p2);
                if(array_intersect($out,$seen) || count($seen)<8)return false;
            }
            return true;
        });
        require __DIR__.'/integration/chess115.php';
        check('RC4 withdrawal after draw, undo, stale revision, future Swiss and 960 rounds',function(){
            foreach(['rapid','960'] as $discipline){
                $tid=S::createTournament(['title'=>'Withdrawal','format'=>'single_swiss','discipline'=>$discipline,'rounds'=>3],1);
                $pool=[];
                for($i=0;$i<6;$i++) $pool[]=S::savePlayer(['first_name'=>'Withdraw'.$discipline.$i,'last_name'=>'Trial','active'=>1]);
                S::addParticipants($tid,$pool);
                S::nextRound($tid,false,0,'random');
                $first=S::singleGames($tid);
                $id=$pool[0];
                $revision=fn()=>\MateMate\Component\MateMate\Administrator\Shared\Withdrawal::revision(S::tournament($tid));
                $old=$revision();
                S::withdrawPlayer($tid,$id,1,$old,'internal',1);
                if(S::singleGames($tid)!=$first || count(S::activeParticipants($tid))!==5)return false;
                try{S::withdrawPlayer($tid,$id,1,$old,'',1);return false;}catch(RuntimeException){}
                try{S::setParticipantActive($tid,$id,true,1);return false;}catch(RuntimeException){}
                S::withdrawPlayer($tid,$id,1,$revision(),'correction',1);
                if(count(S::activeParticipants($tid))!==6)return false;
                S::withdrawPlayer($tid,$id,1,$revision(),'final',1);
                foreach($first as $game) S::setSingleResult($tid,(int)$game->id,'draw','',1,true);
                $rid=S::nextRound($tid,false,1,'random');
                foreach(S::singleGames($tid) as $g) if($g->round_id==$rid && in_array($id,[$g->white_id,$g->black_id])) return false;
                if(in_array($id,array_column(S::individualByes($rid),'player_id')))return false;
                try{S::withdrawPlayer($tid,$id,2,$revision(),'late',1);return false;}catch(RuntimeException){}
            }
            return true;
        });
        require __DIR__.'/integration/registration115.php';
        require __DIR__.'/fixtures/calendar-settings.php';
        require __DIR__.'/integration/phase-service.php';
    } catch(Throwable $e){++$failed;echo 'FAIL: fixture/service setup: '.$e->getMessage()."\n";}
    exit($failed?1:0);
}
