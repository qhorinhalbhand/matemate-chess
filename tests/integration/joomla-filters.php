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
Factory::$application->loadIdentity(new \Joomla\CMS\User\User());
$year = (int)date('Y');
$ids = [];
foreach ([
    ['Éva','Žižek','Königsstraße',18,'f','Testverein104','full'],
    ['Åke','Møller','Läufer104',19,'m','Testverein104','full'],
    ['Đina','Šarić','Česká104',65,'f','Testverein104','full'],
    ['Robin','Unbekannt104','',0,'d','','full'],
    ['Hidden104','NeverPublic104','AliasPrivate104',18,'f','SecretClub104','hidden'],
    ['First104','SurnamePrivate104','FirstAlias104',18,'f','SecretClub104','first'],
] as $i=>[$first,$last,$nick,$age,$gender,$club,$visibility]) {
    $ids[]=S::savePlayer(['first_name'=>$first,'last_name'=>$last,'nickname'=>$nick,'active'=>1,
        'birth_year'=>$age ? $year-$age : 0,'gender'=>$gender,'club'=>$club,'public_visibility'=>$visibility,
        'dwz'=>1400+$i,'rapid_elo'=>1911+$i,'tandem_elo'=>1611+$i]);
}
$events=[];
foreach (['single_swiss'=>'rapid','monster_dyp'=>'tandem'] as $format=>$discipline) {
    $tid=S::createTournament(['title'=>'Filter '.$format,'format'=>$format,'discipline'=>$discipline,
        'event_date'=>($year+1).'-01-10','event_time'=>'18:00','age_year'=>$year,'age_group'=>18,
        'rounds'=>3,'rating_mode'=>'unrated','published'=>1],1);
    verify((int)S::tournament($tid)->age_year===$year,'Season reference year saved');
    verify(S::addParticipants($tid,[$ids[3],$ids[3]])===1 && S::addParticipants($tid,[$ids[3]])===0,'No duplicate registration');
    $input = new \Joomla\Input\Input();
    $input->post->set('tournament_id',$tid);
    $input->post->set('player_ids',[$ids[0]]);
    $input->post->set('picker_start',1);
    try {
        \MateMate\Component\MateMate\Administrator\Shared\TournamentActions::execute('add_participants',$input);
        throw new RuntimeException('Partial player selection accepted');
    } catch (InvalidArgumentException $expected) {
        verify(count(S::tournamentPlayers($tid))===1,'Incomplete submission rejected atomically');
    }
    $events[]=$tid;
}
echo json_encode(compact('ids','events','year'), JSON_THROW_ON_ERROR).PHP_EOL;
