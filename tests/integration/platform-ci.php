<?php
// Restricted to disposable CI sites with synthetic records.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || $argc !== 5) exit(2);
[, $site, $expected, $engine, $mode] = $argv;
require $site.'/configuration.php';
$c = new JConfig();
if ($c->db !== 'mmci'.str_replace('.','',$expected) || $c->host!=='localhost'
    || !in_array($c->dbprefix,['ci_','chain_','up_'],true)) exit(2);
define('_JEXEC',1);
require $site.'/libraries/src/Version.php';
$v = \Joomla\CMS\Version::MAJOR_VERSION.'.'.\Joomla\CMS\Version::MINOR_VERSION.'.'.\Joomla\CMS\Version::PATCH_VERSION;
$db = new mysqli($c->host,$c->user,$c->password,$c->db);
$version = $db->query('SELECT VERSION()')->fetch_row()[0];
$actual = $db->query("SELECT @@version_comment")->fetch_row()[0];
if ($engine!=='mysql' || $db->server_version<80013 || !preg_match('/^\d+\.\d+\.\d+(?:-|$)/',$version)) exit(3);
echo "Joomla $v / PHP ".PHP_VERSION." / $actual $version\n";
if ($v !== $expected || PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 5) exit(3);
$table = $c->dbprefix.'extensions';
$plugin = " WHERE type='plugin' AND folder='behaviour' AND element='compat6'";
if ($mode === 'disable') $db->query("UPDATE $table SET enabled=0".$plugin);
$rows = $db->query("SELECT enabled FROM $table".$plugin)->fetch_all();
if (count($rows)!==1 || (int)$rows[0][0]!==0) throw new RuntimeException('Unexpected compat6 status');
echo "behaviour/compat6 enabled=0\n";
if ($mode === 'disable') exit;
$prefix = $c->dbprefix.'matemate_';
$tables = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND LEFT(TABLE_NAME,".strlen($prefix).")='$prefix' ORDER BY TABLE_NAME")->fetch_all();
if ($mode==='verify' && (int)$db->query("SELECT COUNT(*) FROM {$prefix}migrations WHERE migration_id='chess960_initial_107'")->fetch_row()[0]!==1) {
    throw new RuntimeException('Missing migration marker');
}
if (!$tables) throw new RuntimeException('No tables');
// Compare functional schema, ignoring generated names, counters and physical column order.
if ($mode==='schema') {
    foreach ($tables as [$name,$storage]) {
        if (!preg_match('/^[a-z0-9_]+$/D',$name)) exit(4);
        $ddl=$db->query("SHOW CREATE TABLE `$name`")->fetch_row()[1];
        $parts=explode("\n",str_replace($prefix,'mm_',$ddl));
        array_shift($parts);
        $options=preg_replace('/ AUTO_INCREMENT=\d+/','',array_pop($parts));
        $parts=array_map(static fn($part)=>preg_replace('/CONSTRAINT `[^`]+` FOREIGN KEY/','FOREIGN KEY',rtrim(trim($part),',')),$parts);
        sort($parts,SORT_STRING);
        echo substr($name,strlen($prefix))." $options\n".implode("\n",$parts)."\n";
    }
    exit;
}
if ($c->dbprefix==='up_' && in_array($mode,['snapshot','compare'],true)) {
    $where=" WHERE element='com_matemate' AND type='component'";
    if ($mode==='snapshot') {
        $db->query("UPDATE $table SET params=JSON_SET(IF(JSON_VALID(params),params,JSON_OBJECT()),'$.qa_preserve','club')".$where);
    }
    $params=json_decode($db->query("SELECT params FROM $table".$where)->fetch_row()[0],true);
    if (($params['qa_preserve']??'')!=='club') throw new RuntimeException('Lost component settings');
    foreach (['user_usergroup_map','assets'] as $kind) {
        $query=$kind==='assets' ? "SELECT name,rules FROM {$c->dbprefix}assets WHERE name='com_matemate'" :
            "SELECT user_id,group_id FROM {$c->dbprefix}user_usergroup_map ORDER BY user_id,group_id";
        echo $kind.' '.hash('sha256',serialize($db->query($query)->fetch_all())).PHP_EOL;
    }
}
$file=$site.'.columns.json';
$baseline=$mode==='compare' ? json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR) : [];
foreach ($tables as [$name,$storage]) {
    if ($storage!=='InnoDB' || !preg_match('/^[a-z0-9_]+$/D',$name)) throw new RuntimeException('Table mismatch');
    if ($mode==='snapshot') {
        $baseline[$name]=array_column($db->query("SHOW COLUMNS FROM $name")->fetch_all(MYSQLI_ASSOC),'Field');
    }
    if (!isset($baseline[$name])) continue;
    $fields=implode(',',array_map(static fn($field)=>chr(96).str_replace(chr(96),str_repeat(chr(96),2),$field).chr(96),$baseline[$name]));
    $records=$db->query("SELECT $fields FROM $name")->fetch_all();
    $hashes=array_map(static fn($row)=>hash('sha256',serialize($row)), $records);
    sort($hashes,SORT_STRING);
    echo "$name ".hash('sha256',implode('',$hashes))."\n";
}
if ($mode==='snapshot' && !file_put_contents($file,json_encode($baseline,JSON_THROW_ON_ERROR))) exit(4);
