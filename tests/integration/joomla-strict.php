<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;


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

if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',(new JConfig())->host)) exit(2);
$suffix=bin2hex(random_bytes(5));

use MateMate\Component\MateMate\Administrator\Shared\StrictRules as R;
function blocked4(callable $fn): bool {
    try {$fn();} catch (InvalidArgumentException|RuntimeException $e) {return true;}
    return false;
}
$players=[];
for ($i=0;$i<6;$i++) $players[]=S::savePlayer(['first_name'=>'Strict'.$i,'last_name'=>$suffix,'active'=>1]);
$tid=S::createTournament(['title'=>'Strict '.$suffix,'format'=>'single_rr','time_control'=>'10+5','discipline'=>'rapid','published'=>1],1);
S::setRuleMode($tid,'strict',true,R::revision(S::tournament($tid)));
$t=S::tournament($tid);
verify(R::active($t),'Switch while planned');
S::addParticipants($tid,array_slice($players,0,4));
verify(blocked4(fn()=>S::setStartNumbers($tid,[],'random')),'No multiple drawings of lots');
verify(blocked4(fn()=>S::setEventDetails($tid,'2027-01-03','10:00','5+0')),'No change of discipline via time');
$rid=S::nextRound($tid,false,0,'swiss',[],0,true,true);
verify(!S::visibleRounds($tid),'Strict schedule stays private until publication');
S::roundAction($tid,$rid,'reset',S::roundRevision($tid,$rid),0,0,1);
verify(!S::rounds($tid) && !S::singleGames($tid),'Strict private schedule can be redrawn');
$rid=S::nextRound($tid,false,0);
verify(blocked4(fn()=>S::roundAction($tid,$rid,'reset',S::roundRevision($tid,$rid),0,0,1)),'Strict published schedule protected');
verify(count(S::singleGames($tid))===6 && count(S::rounds($tid))===3,'Full schedule frozen');
verify(blocked4(fn()=>S::setRuleMode($tid,'club',true,R::revision(S::tournament($tid)))),'No rules downgrade');
verify(blocked4(fn()=>S::addPointAdjustment($tid,$players[0],1,'test',1)),'Strict adjustment blocked');
verify(blocked4(fn()=>S::setRanking($tid,['points'=>'active'],true,1,hash('sha256',$t->ranking_config))),'Strict ranking locked');
foreach (S::singleGames($tid) as $game) S::setSingleResult($tid,(int)$game->id,'draw','',1,true);
$game=S::singleGames($tid)[0];
verify(blocked4(fn()=>S::setSingleResult($tid,(int)$game->id,'white','draw',1,true,true)),'Reason required');
S::setSingleResult($tid,(int)$game->id,'white','draw',1,true,true,['reason'=>'Fixture correction']);
verify(count(json_decode(S::singleGames($tid)[0]->result_audit,true))===2,'Before/after audit');
S::finalizeTournament($tid);
verify(array_column(S::standings($tid),'rank')===[1,2,2,4],'Confirmed tied places');
$cup=S::createTournament(['title'=>'Mixed '.$suffix,'format'=>'single_ko','discipline'=>'classic','published'=>1,'ko_rules'=>['stages'=>[
 ['games'=>1,'discipline'=>'rapid','rating'=>'none','time'=>'15+10'],['games'=>1,'discipline'=>'blitz','rating'=>'none','time'=>'3+2'],['mode'=>'armageddon']
]]],1);
S::addParticipants($cup,array_slice($players,4));
S::nextRound($cup);
for ($i=0;$i<4;$i++) {
    $game=S::singleGames($cup)[$i];
    S::setSingleResult($cup,(int)$game->id,'draw','',1,true);
}
S::finalizeTournament($cup);
$stats=S::playerGameStats($players[4]);
foreach (['classic','rapid','blitz','armageddon'] as $type) verify($stats[$type]['draws']===1,$type.' draw');
verify(count(S::playerTournamentHistory($players[4])[0]->gameFacts)===4,'Mixed history');
