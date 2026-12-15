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


use MateMate\Component\MateMate\Administrator\Shared\Ranking;
$ids=[];
for ($i=0;$i<18;$i++) $ids[]=S::savePlayer(['first_name'=>'Club'.$i,'last_name'=>$suffix,'active'=>1,'tandem_elo'=>1200+40*$i,'rapid_elo'=>1350+30*$i]);
foreach (['single_swiss'=>[16],'monster_classic'=>[13,16],'monster_balanced'=>[14,17],'monster_dyp'=>[15,18]] as $format=>$sizes) {
    foreach ($sizes as $n) {
        $single=$format==='single_swiss';
        $tid=S::createTournament(['title'=>'Club '.$suffix.' '.$format.' '.$n,'format'=>$format,'rounds'=>7,
            'discipline'=>$single?'rapid':'tandem','time_control'=>$single?'10+3':'5+0','rating_mode'=>'unrated','published'=>1],1);
        S::addParticipants($tid,array_slice($ids,0,$n));
        $t=S::tournament($tid);
        verify(Ranking::config($t)['active']===($single?Ranking::STANDARD:Ranking::MONSTER),"Criteria $format $n");
        $previous=[];
        for ($i=0;$i<7;$i++) {
            $rid=S::nextRound($tid,false,$i);
            if ($single) {
                foreach (S::singleGames($tid) as $g) if ($g->round_id==$rid) {
                    S::setSingleResult($tid,$g->id,'white','',1,true);
                    if (!$i) S::setSingleResult($tid,$g->id,'draw','white',1,true,true);
                }
            } else {
                $byes=array_column(S::individualByes($rid),'player_id');
                verify(count($byes)===$n%4 && !array_intersect($byes,$previous),"Byes $i");
                $previous=$byes;
                foreach (S::matches($tid,$rid) as $m) {
                    S::setMatchResult($m->id,$m->team1_id,1,true,$tid);
                    if (!$i) S::setMatchResult($m->id,$m->team2_id,1,true,$tid,$m->team1_id,true);
                }
            }
        }
        S::finalizeTournament($tid);
        $rows=S::standings($tid);
        verify(count($rows)===$n && array_sum(array_column($rows,'points'))==7*$n/2 && S::tournament($tid)->status==='completed',"Seven rounds $format $n");
    }
}
