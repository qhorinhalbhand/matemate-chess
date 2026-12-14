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
$players=[];
for ($i=0;$i<10;$i++) $players[]=S::savePlayer(['first_name'=>'Fixture'.$i,'last_name'=>$suffix,'active'=>1]);
$tid=S::createTournament(['title'=>'Team Cup '.$suffix,'format'=>'team_ko','ko_rules'=>['games'=>3,'placements'=>'all']],1);
S::addParticipants($tid,$players);
$teams=[];
foreach (array_chunk($players,2) as [$a,$b]) $teams[]=S::createFixedTeam($tid,$a,$b);
for ($n=0;$n<3;$n++) {
    $rid=$n?S::nextRound($tid,false,$n):S::nextRound($tid,false,0,'manual',['seeding'=>'manual','seeds'=>array_combine($teams,range(1,5))]);
    foreach (S::matches($tid,$rid) as $m) S::setMatchResult((int)$m->id,min($m->team1_id,$m->team2_id),1,true,$tid);
}
S::finalizeTournament($tid);
verify(array_column(S::standings($tid),'rank')===[1,2,3,4,5] && count(S::matches($tid))===15,'Team knockout, three legs and third place');
verify((int)S::standings($tid)[0]->team_id===$teams[0],'Top seed wins');

foreach (['swiss'=>2,'rr'=>3] as $kind=>$offset) {
    $tid=S::createTournament(['title'=>'Hybrid Team '.$kind.$suffix,'format'=>'team_ko',
        'ko_rules'=>['qualification'=>$kind,'qual_rounds'=>2,'cut'=>2]],1);
    S::addParticipants($tid,array_slice($players,0,8));
    foreach (array_chunk(array_slice($players,0,8),2) as [$a,$b]) S::createFixedTeam($tid,$a,$b);
    for ($i=0;$i<=$offset;$i++) {
        $rid=S::nextRound($tid,false,$i);
        foreach (S::matches($tid,$rid) as $m) S::setMatchResult((int)$m->id,min($m->team1_id,$m->team2_id),1,true,$tid);
    }
    S::finalizeTournament($tid);
    verify(count(S::matches($tid))===$offset*2+1 && S::standings($tid)[1]->rank===2,'Tandem qualification '.$kind);
}
