<?php
// Restricted to disposable CI sites with synthetic records.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || $argc !== 5) exit(2);
[, $site, $expected, $engine, $mode] = $argv;
require $site.'/configuration.php';
$c = new JConfig();
if ($c->db !== 'mmci'.str_replace('.','',$expected) || $c->host!=='localhost'
    || !in_array($c->dbprefix,['ci_','up_','rc_'],true)) exit(2);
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
echo "behaviour/compat6 enabled=0 ($mode)\n";
if ($mode === 'disable') exit;
$prefix = $c->dbprefix.'matemate_';
$tables = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND LEFT(TABLE_NAME,".strlen($prefix).")='$prefix' ORDER BY TABLE_NAME")->fetch_all();
if ($mode==='verify' && (int)$db->query("SELECT COUNT(*) FROM {$prefix}migrations WHERE migration_id='chess960_initial_107'")->fetch_row()[0]!==1) {
    throw new RuntimeException('Missing migration marker');
}
if (!$tables) throw new RuntimeException('No tables');
foreach ($tables as [$name,$storage]) {
    if ($storage!=='InnoDB' || !preg_match('/^[a-z0-9_]+$/D',$name)) throw new RuntimeException('Table mismatch');
    if ($mode==='snapshot') {
        // Compare every pre-existing column, including season overrides on 1.0.5.
        $added = [
            'rounds'=>['phase','edit_no','draw_scores'],
            'players'=>['automatic_960'],
            'tournament_players'=>['seed_rating','seed_source','seed_manual','seed_internal','seed_audit'],
        ][$suffix=substr($name,strlen($prefix))]??[];
        if ($c->dbprefix==='rc_') $added=[];
        if (in_array($suffix,['venues','migrations'],true)) continue;
        if (in_array($suffix,['series','tournaments'],true)) {
            $added[]='venue_snapshot';
            $columns=$db->query("SHOW COLUMNS FROM $name LIKE 'venue_snapshot'");
            if ($columns->num_rows && $db->query("SELECT COUNT(*) FROM $name WHERE venue_snapshot IS NOT NULL")->fetch_row()[0]) {
                throw new RuntimeException('Retroactive venue');
            }
        }
        if ($added) {
            $columns = array_column($db->query("SHOW COLUMNS FROM $name")->fetch_all(MYSQLI_ASSOC), 'Field');
            $old = array_diff($columns,$added);
            if ($suffix==='rounds' && in_array('phase',$columns,true) &&
                $db->query("SELECT COUNT(*) FROM $name WHERE phase IS NOT NULL OR draw_scores IS NOT NULL OR edit_no<>0")->fetch_row()[0]) {
                throw new RuntimeException('Retroactive changes to legacy rounds');
            }
            $fields = implode(',',array_map(static fn($field)=>chr(96).str_replace(chr(96),str_repeat(chr(96),2),$field).chr(96),$old));
            $digest = hash('sha256',serialize($db->query("SELECT $fields FROM $name ORDER BY id")->fetch_all()));
        } elseif ($c->dbprefix==='rc_' && $name===$prefix.'players') {
            // Column defaults can change without rewriting any stored player value.
            $digest=hash('sha256',serialize($db->query("SELECT * FROM $name ORDER BY id")->fetch_all()));
        } else {
            $digest = $db->query("CHECKSUM TABLE $name")->fetch_row()[1];
        }
        if ($digest===null) throw new RuntimeException('Missing checksum');
        echo "$name $digest\n";
    }
}
