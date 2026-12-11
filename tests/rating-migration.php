<?php
/** Exercises the actual installer hook with a minimal MySQL metadata test double. */
namespace Joomla\Database { interface DatabaseInterface {} }
namespace Joomla\CMS\Installer {
    class InstallerAdapter {}
    interface InstallerScriptInterface {
        public function preflight(string $type, InstallerAdapter $adapter): bool;
        public function install(InstallerAdapter $adapter): bool;
        public function update(InstallerAdapter $adapter): bool;
        public function uninstall(InstallerAdapter $adapter): bool;
        public function postflight(string $type, InstallerAdapter $adapter): bool;
    }
}
namespace Joomla\CMS {
    class Factory {
        public static $db;
        public static function getContainer(){return new class {function get($x){return Factory::$db;}};}
    }
}
namespace {
    define('_JEXEC',1);
    class SchemaDouble implements \Joomla\Database\DatabaseInterface {
        public $columns=['id'=>1,'k_factor'=>1]; public $playerColumns=['id'=>1]; public $catalogColumns=[]; public $matchColumns=[]; public $participantColumns=['id'=>1]; public $queries=[]; public $sql=''; public bool $byeTable=false; public bool $singleTable=false; public string $rules='{"tandem.report":{"2":1},"core.edit":{"7":1}}'; public int $ruleWrites=0;
        function replacePrefix($s){return str_replace('#__','test_',$s);}
        function quoteName($s){return '`'.$s.'`';}
        function getTableColumns($s){if($s==='test_tandem_matches')return $this->matchColumns;if($s==='test_tandem_catalog')return $this->catalogColumns;if($s==='test_tandem_tournament_players')return $this->participantColumns;if($s==='test_tandem_players')return $this->playerColumns;if($s!=='test_tandem_tournaments')throw new \RuntimeException('wrong table');return $this->columns;}
        function loadObjectList(){if(str_contains($this->sql,"#__tandem_ratings"))return [];throw new RuntimeException($this->sql);}
        function loadObject(){if(str_contains($this->sql,'#__usergroups'))return (object)['id'=>7];if(str_contains($this->sql,'#__assets'))return (object)['id'=>42,'rules'=>$this->rules];throw new \RuntimeException('unexpected query: '.$this->sql);}
        function updateObject($table,&$row,$key,$nulls=false){if($table!=='#__assets'||$row->id!==42)throw new \RuntimeException('wrong ACL asset');$this->rules=$row->rules;$this->ruleWrites++;}
        function setQuery($s){$this->sql=$s;return $this;}
        function execute(){if(str_contains($this->sql,'test_tandem_matches') && str_contains($this->sql,'forfeit')){if($this->matchColumns)throw new \RuntimeException('duplicate forfeit');$this->matchColumns=['forfeit'=>1];return;}
            if(preg_match('/^ALTER TABLE `test_tandem_catalog` ADD COLUMN `(first_name|last_name|birth_year|gender)` /',$this->sql,$m)){
                if(isset($this->catalogColumns[$m[1]]))throw new \RuntimeException('duplicate catalog column');
                $this->catalogColumns[$m[1]]=1;return;
            }
            if(str_starts_with($this->sql,'CREATE TABLE IF NOT EXISTS `#__tandem_individual_byes`')){$this->byeTable=true;return;}if(str_starts_with($this->sql,'CREATE TABLE IF NOT EXISTS `#__tandem_single_games`')){$this->singleTable=true;return;}if(preg_match('/^ALTER TABLE `test_tandem_tournament_players` ADD COLUMN `(tournament_active|entry_round|entry_classic_elo|entry_rapid_elo|entry_blitz_elo|entry_chess960_elo|point_adjustments)` /',$this->sql,$m)){if(isset($this->participantColumns[$m[1]]))throw new \RuntimeException('duplicate participant column');$this->participantColumns[$m[1]]=1;$this->queries[]=$this->sql;return;}if(preg_match('/^ALTER TABLE `test_tandem_players` ADD COLUMN `(birth_year|birth_date|gender|elo|rapid_elo|blitz_elo|chess960_elo)` /',$this->sql,$m)){if(isset($this->playerColumns[$m[1]]))throw new \RuntimeException('duplicate player column');$this->playerColumns[$m[1]]=1;$this->queries[]=$this->sql;return;}if(!preg_match('/^ALTER TABLE `test_tandem_tournaments` ADD COLUMN `(rating_mode|rating_policy|nickname_only|automatic_pairing|discipline|prize_config|prize_results|event_time|time_control|rr_start_order|round_days|base_minutes)` /',$this->sql,$m)||isset($this->columns[$m[1]]))throw new \RuntimeException('unexpected SQL: '.$this->sql);$this->queries[]=$this->sql;$this->columns[$m[1]]=1;}
    }
    $db=new SchemaDouble(); \Joomla\CMS\Factory::$db=$db;
    $installer=require __DIR__.'/../com_tandem/script.php'; $adapter=new \Joomla\CMS\Installer\InstallerAdapter();
    $installer->postflight('update',$adapter);
    $ok=count($db->catalogColumns)===4 && $db->byeTable && $db->singleTable && count($db->queries)===26 && isset($db->columns['rating_mode'],$db->columns['rating_policy'],$db->columns['nickname_only'],$db->columns['discipline'],$db->columns['automatic_pairing']) && str_contains($db->queries[0],"DEFAULT 'fixed'");
    echo ($ok?'PASS':'FAIL').": Existing events keep fixed K and twenty-six new columns are added.\n";
    $rules=json_decode($db->rules,true);
    $grant=($rules['tandem.correct'][7]??null)===1 && ($rules['tandem.report'][2]??null)===1 && $db->ruleWrites===1;
    echo ($grant?'PASS':'FAIL').": Administrator receives correction right; existing permissions preserved.\n";
    unset($rules['tandem.correct']); $db->rules=json_encode($rules); // Administrator removed grant.
    $installer->postflight('update',$adapter); $again=count($db->queries)===26 && $db->ruleWrites===1 && !isset(json_decode($db->rules,true)['tandem.correct']);
    echo ($again?'PASS':'FAIL').": Migration is idempotent.\n";
    $installer->postflight('install',$adapter); $fresh=count($db->queries)===26;
    echo ($fresh?'PASS':'FAIL').": Existing columns are not re-added on installation.\n";
    exit($ok&&$grant&&$again&&$fresh?0:1);
}
