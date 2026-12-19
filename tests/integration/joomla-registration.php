<?php
/** After joomla-matemate.php, run on the same disposable local installation.
 * php tests/integration/joomla-registration.php /path/to/joomla --synthetic-local-test [http://127.0.0.1:PORT]
 * Each run creates two new synthetic players and a rated tournament.
 */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\PlayerPicker;
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine;
use MateMate\Component\MateMate\Administrator\Shared\AgeClass;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

if (PHP_SAPI!=='cli' || ($argv[2]??'')!=='--synthetic-local-test' || !is_file(($argv[1]??'').'/configuration.php')) exit(2);
$baseUrl=$argv[3]??null;
if ($baseUrl!==null && !preg_match('~^http://127\.0\.0\.1:[0-9]+$~D',$baseUrl)) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$container=Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$container->get(Joomla\Console\Application::class);
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Service/AdminRenderer.php';
$db=$container->get(DatabaseInterface::class);
function verify(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}

$run=bin2hex(random_bytes(4));
$title='Synthetic Chess960 '.$run;
$tid=S::createTournament(['title'=>$title,'format'=>'single_swiss','discipline'=>'960','rounds'=>1,
    'nickname_only'=>2,'rating_mode'=>'glicko2','prizes'=>['rating1'=>14,'rating1_limit'=>1600]],1);
$event=S::tournament($tid);
$ids=[];
foreach ([['Zulu',1923.6,0],['Alpha',1470.4,2999]] as [$last,$rating,$mirror]) {
    $id=S::savePlayer(['first_name'=>'Synthetic '.$run,'last_name'=>$last,'active'=>1,'chess960_elo'=>$rating,
        'dwz'=>2200,'elo'=>2300,'rapid_elo'=>2400,'blitz_elo'=>2500,'tandem_elo'=>2600]);
    $db->setQuery('UPDATE #__matemate_players SET chess960_elo='.(int)$mirror.' WHERE id='.$id)->execute();
    $states=ModernRatings::states([$id])[$id];
    $player=S::player($id);
    $snapshot=(object)\MateMate\Component\MateMate\Administrator\Shared\SeedRating::capture($event,$player,$states);
    $row=PlayerPicker::row($player,AgeClass::year($event),$snapshot->{RatingRenderer::seedField($event)});
    verify(RatingRenderer::seedField($event)==='seed_rating' && $snapshot->seed_source==='estimate'
        && str_starts_with(RatingRenderer::seedValue($event,$snapshot),round($rating).' · ')
        && str_contains($row,'data-rating="'.round($rating).'"'),'Admin selection uses Glicko-2 with profile value '.$mirror);
    $ids[]=$id;
}
[$high,$low]=$ids;
S::addParticipants($tid,[$low,$high]);
$rows=S::tournamentPlayers($tid,$event);
verify(array_map('intval',array_column($rows,'player_id'))===$ids
    && array_map('intval',array_column($rows,'entry_chess960_elo'))===[1924,1470],
    'Saved seeds and descending roster agree with both preview values');
S::nextRound($tid);
$game=S::singleGames($tid)[0];
S::setSingleResult($tid,(int)$game->id,$game->white_id==$high?'white':'black','',1,true);
S::finalizeTournament($tid);
$awards=array_column(json_decode(S::tournament($tid)->prize_results,true),'player_id','key');
verify((int)$awards['rating1']===$low,'Chess960 prize uses saved registration value');
verify(ModernRatings::history($high,true)===[],'Unpublished model history stays private');
if ($baseUrl!==null) {
    $profileUrl=$baseUrl.'/index.php?option=com_matemate&tmpl=component&view=player&id='.$high;
    $privateHtml=file_get_contents($profileUrl);
    verify($privateHtml!==false && str_contains($privateHtml,"Synthetic ".$run." Zulu") && !str_contains($privateHtml,$title),'Guest cannot see the private rated tournament');
}
S::setTournamentFlag($tid,'published',1);
$history=ModernRatings::history($high,true);
verify(count($history)===1 && $history[0]->system==='glicko2','Published tournament has one public Glicko-2 history entry');
$before=json_decode($history[0]->before_state,true)['rating'];
$after=json_decode($history[0]->after_state,true)['rating'];
verify(abs($before-1923.6)<0.00001 && $after>$before,'Model history retains actual before and after values');
if ($baseUrl!==null) {
    $html=file_get_contents($profileUrl);
    verify(str_contains($html,'Chess960-ELO: '.RatingRenderer::change($before,$after)),'Public profile displays before, after and signed difference');
    $html=file_get_contents($baseUrl.'/index.php?option=com_matemate&tmpl=component&view=tournament&id='.$tid);
    verify((bool)preg_match('~bei Anmeldung</th>.*?Zulu.*?<td>1924 · [^<]+</td>.*?Alpha.*?<td>1470 · [^<]+</td>~s',$html),
        'Public roster retains sorted entry ratings after finalization');
}
echo 'Joomla '.JVERSION.'; synthetic tournament '.$tid.PHP_EOL;
