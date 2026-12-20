<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings as M;

use MateMate\Component\MateMate\Administrator\Shared\Chess960Migration;

if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--synthetic-local-test' || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$container = Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application = $container->get(Joomla\Console\Application::class);
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
$db = $container->get(DatabaseInterface::class);
function verify(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
$mode=$argv[3]??'fresh';
$fixture='SyntheticChess107';
$find=static fn()=>$db->setQuery("SELECT id,first_name FROM #__matemate_players WHERE last_name='$fixture'")->loadAssocList('first_name','id');
if ($mode==='before') {
    verify(!$find(),'Fixture names available on disposable site');
    foreach (['auto','manual','missing','ambiguous','played','history','same'] as $name) {
        $data=['first_name'=>$name,'last_name'=>$fixture,'dwz'=>1500,'active'=>1,'estimate_960'=>$name!=='manual'];
        if ($name==='manual') $data['chess960_elo']=1500;
        $id=S::savePlayer($data);
        verify(M::state($id,'glicko2')['rating']==1500,'Legacy start '.$name);
        if ($name!=='same') $db->setQuery("UPDATE #__matemate_players SET dwz=1800,elo=1900 WHERE id=$id")->execute();
        $where=" WHERE player_id=$id AND `system`='glicko2'";
        if ($name==='missing') $db->setQuery("DELETE FROM #__matemate_ratings".$where)->execute();
        if ($name==='ambiguous') {
            $db->setQuery("UPDATE #__matemate_players SET automatic_960=0 WHERE id=$id")->execute();
            $db->setQuery("UPDATE #__matemate_ratings SET model=JSON_REMOVE(model,'$.initial')".$where)->execute();
        }
        if ($name==='played') $db->setQuery("UPDATE #__matemate_ratings SET model=JSON_SET(model,'$.played',1)".$where)->execute();
        if ($name==='history') $db->setQuery("INSERT INTO #__matemate_model_history (player_id,`system`,algorithm,games,before_state,after_state,change_value,parameters,created)
            VALUES ($id,'glicko2','manual',0,'{}','{}',0,'{}',UTC_TIMESTAMP())")->execute();
    }
    exit;
}
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Chess960Migration.php';
verify($db->setQuery("SELECT COUNT(*) FROM #__matemate_migrations WHERE migration_id='chess960_initial_107'")->loadResult()==1,'Migration recorded');
if ($mode==='fresh') {
    $id=S::savePlayer(['first_name'=>'Fresh','last_name'=>$fixture,'dwz'=>1767,'elo'=>1699,'active'=>1]);
    verify(M::state($id,'glicko2')['rating']==1753 && M::state($id,'openskill')['rating']==1200,'Automatic start on fresh install');
    S::deletePlayer($id);
    exit;
}
$ids=$find();
verify($mode==='after' && count($ids)===7,'Upgrade fixtures found');
foreach ($ids as $name=>$id) {
    $expected=in_array($name,['auto','missing'],true)?1820:1500;
    $state=M::state((int)$id,'glicko2');
    verify($state['rating']==$expected && S::player((int)$id)->chess960_elo==$expected && $state['provisional']
        && $state['played']===(int)($name==='played') && M::state((int)$id,'openskill')['rating']==1200
        && count(M::history((int)$id,false))===(int)($name==='history'),'Safe migration '.$name);
}
$db->setQuery("UPDATE #__matemate_players SET dwz=950 WHERE id=".(int)$ids['same'])->execute();
verify(Chess960Migration::run($db)===[] && M::state((int)$ids['same'],'glicko2')['rating']==1500,'Migration stays complete after external change');
foreach ($ids as $id) S::deletePlayer((int)$id);
