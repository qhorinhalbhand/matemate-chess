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
        public $columns=['id'=>1,'k_factor'=>1]; public $queries=[]; public $sql=''; public bool $byeTable=false;
        function replacePrefix($s){return str_replace('#__','test_',$s);}
        function quoteName($s){return '`'.$s.'`';}
        function getTableColumns($s){if($s!=='test_tandem_tournaments')throw new \RuntimeException('wrong table');return $this->columns;}
        function setQuery($s){$this->sql=$s;return $this;}
        function execute(){if(str_starts_with($this->sql,'CREATE TABLE IF NOT EXISTS `#__tandem_individual_byes`')){$this->byeTable=true;return;}if(!preg_match('/^ALTER TABLE `test_tandem_tournaments` ADD COLUMN `(rating_mode|rating_policy)` /',$this->sql,$m)||isset($this->columns[$m[1]]))throw new \RuntimeException('unexpected SQL: '.$this->sql);$this->queries[]=$this->sql;$this->columns[$m[1]]=1;}
    }
    $db=new SchemaDouble(); \Joomla\CMS\Factory::$db=$db;
    $installer=require __DIR__.'/../com_tandem/script.php'; $adapter=new \Joomla\CMS\Installer\InstallerAdapter();
    $installer->postflight('update',$adapter);
    $ok=$db->byeTable && count($db->queries)===2 && isset($db->columns['rating_mode'],$db->columns['rating_policy']) && str_contains($db->queries[0],"DEFAULT 'fixed'");
    echo ($ok?'PASS':'FAIL').": Existing events keep fixed K and two new columns are added.\n";
    $installer->postflight('update',$adapter); $again=count($db->queries)===2;
    echo ($again?'PASS':'FAIL').": Migration is idempotent.\n";
    $installer->postflight('install',$adapter); $fresh=count($db->queries)===2;
    echo ($fresh?'PASS':'FAIL').": Existing columns are not re-added on installation.\n";
    exit($ok&&$again&&$fresh?0:1);
}
