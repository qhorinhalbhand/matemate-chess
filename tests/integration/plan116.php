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

use MateMate\Component\MateMate\Administrator\Shared\OpeningBook as B;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan as P;
$players=[];
for ($i=1;$i<=20;$i++) {
    $players[]=S::savePlayer(['first_name'=>'Plan'.$i,'last_name'=>$suffix,'active'=>1,'elo'=>1200+10*$i]);
}
$selected=[];
foreach (['Gambit'=>'1. d4 d5 2. c4','English'=>'1. c4 e5','Sicilian'=>'1. e4 c5',
    'French'=>'1. e4 e6','Italian'=>'1. e4 e5 2. Nf3 Nc6 3. Bc4'] as $name=>$line) {
    B::save(0,$name.' '.$suffix,$line,'','en');
    $selected[]=(int)$db->setQuery('SELECT id FROM #__matemate_openings WHERE name='.$db->quote($name.' '.$suffix))->loadResult();
}
$base=['title'=>'Opening116 '.$suffix,'discipline'=>'opening','published'=>1];
$tid=S::createTournament($base+['format'=>'single_swiss','rounds'=>5,'opening_config'=>['source'=>'selected','selected'=>$selected]],1);
S::addParticipants($tid,$players);
B::save($selected[0],'Modified '.$suffix,'1. b4','','en');
foreach ($selected as $id) B::remove($id);
$positions=[];
for ($n=1;$n<=5;$n++) {
    S::nextRound($tid,false,$n-1,'swiss',[],0,true,$n===1);
    $round=S::rounds($tid)[$n-1];
    if ($n===1) {
        verify(!P::snapshot(S::tournament($tid),$round) && empty($round->opening_text),'No exposure in draft');
        S::roundAction($tid,$round->id,'publish',S::roundRevision($tid,$round->id),0,0,1);
        $round=S::rounds($tid)[0];
    }
    $item=P::snapshot(S::tournament($tid),$round);
    verify($item && !str_contains($item['name'],'Modified') && $round->opening_text===$item['name'].' · '.$item['moves'],'Frozen round '.$n);
    $positions[]=$item['fen'];
    echo $tid.' #'.$n.' '.$round->opening_text.' '.$item['fen']."\n";
    foreach (S::singleGames($tid) as $game) {
        if ((int)$game->round_id===(int)$round->id) S::setSingleResult($tid,(int)$game->id,'draw','',1,true);
    }
}
verify(count(array_unique($positions))===5,'Five distinct frozen opening positions');
S::finalizeTournament($tid);
$double=S::createTournament(['title'=>'OpeningDouble116 '.$suffix,'format'=>'single_swiss_double','rounds'=>1,
    'opening_config'=>['source'=>'catalog','ranges'=>'C20-C99','release'=>'manual','limit'=>3]]+$base,1);
S::addParticipants($double,array_slice($players,0,4));
S::nextRound($double);
$round=S::rounds($double)[0];
verify(count(S::singleGames($double))===4 && !P::snapshot(S::tournament($double),$round),'Both colours share a secret round');
$revision=fn()=>P::read(S::tournament($double))['revision'];
S::setOpening($double,$revision(),$round->id,'redraw','');
S::setOpening($double,$revision(),$round->id,'publish','');
verify(P::snapshot(S::tournament($double),$round)['ply']<=3,'Manual release');
foreach (S::singleGames($double) as $game) S::setSingleResult($double,(int)$game->id,'draw','',1,true);
S::finalizeTournament($double);
