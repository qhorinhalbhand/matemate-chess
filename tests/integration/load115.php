<?php
/** Disposable isolated MySQL benchmark. Deliberately restricted to a dedicated scratch schema. */
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\{MateMateService as S,SeriesService as Series,Chess960,Archive,HistoryTransfer,ArchiveZip,RegistrationDesk,Documents,Withdrawal};
use MateMate\Component\MateMate\Site\Service\Presentation;
if (PHP_SAPI!=='cli' || ($argv[2]??'')!=='--synthetic-local-test') exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$c=new JConfig();
if ($c->db!=='mmci115load'||$c->user!=='mmci115load'||$c->dbprefix!=='ci_'||$c->host!=='127.0.0.1:43335') exit(2);
$container=Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$container->get(Joomla\Console\Application::class);
$db=$container->get(Joomla\Database\DatabaseInterface::class);
$shared=JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/';
foreach (['MateMateService','Archive','ArchiveZip','PlayerTransfer','HistoryTransfer','RegistrationDesk','SeriesService','Documents','ParticipantInfo'] as $file) require_once $shared.$file.'.php';
require_once JPATH_BASE.'/components/com_matemate/src/Service/Presentation.php';
function ensureLoad($value,string $label):void {if(!$value)throw new RuntimeException($label);}
function measureLoad(string $label,callable $work):mixed {
    global $db;
    memory_reset_peak_usage();
    $before=$db->getCount();
    $start=hrtime(true);
    $value=$work();
    printf("%s\t%.2f\t%d\t%.2f\n",$label,(hrtime(true)-$start)/1e6,$db->getCount()-$before,memory_get_peak_usage()/1048576);
    return $value;
}
ensureLoad((string)$db->setQuery("SELECT enabled FROM #__extensions WHERE folder='behaviour' AND element='compat6'")->loadResult()==='0','compat6');
$user=$container->get(Joomla\CMS\User\UserFactoryInterface::class)->loadUserByUsername('ciuser');
Factory::$application->loadIdentity($user);
echo "PHP ".PHP_VERSION." Joomla ".JVERSION." MySQL ".$db->getVersion()." compat6=0\n";
$phase=$argv[3]??'all';
$seed=$db->setQuery('SELECT COUNT(*) FROM #__matemate_players')->loadResult();
if ($phase==='all') ensureLoad(!$seed,'Fresh scratch database required');
if (!$seed) {
    $from=1;
    foreach([100,500,2000] as $n) {
        $values=[];
        for ($i=$from;$i<=$n;$i++) $values[]="('Test$i','Synthetic',UTC_TIMESTAMP(),UTC_TIMESTAMP())";
        $db->setQuery('INSERT INTO #__matemate_players (first_name,last_name,created,modified) VALUES '.implode(',',$values))->execute();
        $from=$n+1;
        ensureLoad(count(measureLoad("players $n",fn()=>S::players()))===$n,'count');
    }
}
$players=array_map('intval',$db->setQuery('SELECT id FROM #__matemate_players ORDER BY id')->loadColumn());
if (in_array($phase,['all','games'],true)) {
    $sid=Series::save(0,'PSV Triathlon',3,1,1,'10,7,5,4,3,2,1',true);
    foreach(['blitz'=>'3+2','rapid'=>'15+5','960'=>'10+3'] as $discipline=>$time){
        $n=$discipline==960?5:3;
        $id=S::createTournament(['title'=>'Triathlon '.$discipline,'format'=>'single_swiss','discipline'=>(string)$discipline,
            'rounds'=>$n,'time_control'=>$time,'rating_mode'=>'unrated','published'=>1,'mode960'=>'round'],1);
        Series::link($sid,$id);
        S::addParticipants($id,array_slice($players,0,20));
        if($n===5)S::set960($id,1,1,'set',869);
        measureLoad("complete $discipline",function()use($id,$n,$players){
            for ($i=0;$i<$n;$i++){
                $rid=S::nextRound($id,true,$i);
                if($n===5 && $i===1) S::withdrawPlayer($id,$players[0],2,Withdrawal::revision(S::tournament($id)),'QA',1);
                foreach(S::singleGames($id) as $game)if($game->round_id==$rid) {
                    S::setSingleResult($id,(int)$game->id,'draw','',1,true);
                    if($game->board_no==1)S::setSingleResult($id,(int)$game->id,'white','draw',1,true);
                }
            }
            S::finalizeTournament($id);
        });
    }
    $table=measureLoad('series results',fn()=>Series::results($sid,true));
    ensureLoad(count($table['events'])===3 && count($table['rows'])===20,'events and players');
    foreach($table['rows'] as $row)ensureLoad(count(array_filter(array_column($row['events'],'counted')))===2,'drop');
    $positions=Chess960::releases(S::tournament($id));
    ensureLoad(count(array_unique($positions))===5 && $positions[1]===869,'five releases');
    echo "Triathlon OK ".json_encode($positions)."\n";
}
if(in_array($phase,['all','load'],true)){
    foreach ([16,32,64,128,256] as $n) {
        $id=S::createTournament(['title'=>"Load $n",'format'=>'single_swiss','discipline'=>'960','rounds'=>5,
            'mode960'=>'round','time_control'=>'10+3','rating_mode'=>'unrated','published'=>1],1);
        measureLoad("add $n",fn()=>S::addParticipants($id,array_slice($players,0,$n)));
        measureLoad("pair $n",fn()=>S::nextRound($id,true,0));
        ensureLoad(count(S::singleGames($id))===$n/2,'pairs');
        ensureLoad(count(measureLoad("standings $n",fn()=>S::standings($id)))===$n,'table');
    }
}


if(in_array($phase,['all','search'],true)){
    $id=S::createTournament(['title'=>'Registration','format'=>'single_swiss','discipline'=>'rapid','published'=>1],1);
    foreach(['dsb','fide'] as $source){
        $db->setQuery("INSERT IGNORE INTO #__matemate_catalog (source,external_id,name,first_name,last_name,club)
            SELECT '$source',CONCAT('9',p.id,LPAD(q.id,2,'0')),CONCAT('Sample',p.id,', Test',q.id),CONCAT('Test',q.id),CONCAT('Sample',p.id),'Synthetic'
            FROM #__matemate_players p CROSS JOIN #__matemate_players q WHERE q.id<=25")->execute();
    }
    echo 'Catalog '.$db->setQuery('SELECT COUNT(*) FROM #__matemate_catalog')->loadResult()."\n";
    foreach(['Test1999','Sample1999','9199925'] as $q){
        $found=measureLoad("search $q",fn()=>RegistrationDesk::search($user,$id,$q,'all'));
        ensureLoad(count($found),'search');
    }
}
if(in_array($phase,['all','backup'],true)){
    $sid=(int)$db->setQuery('SELECT MAX(id) FROM #__matemate_series')->loadResult();
    $id=(int)$db->setQuery("SELECT MAX(id) FROM #__matemate_tournaments WHERE discipline='960' AND status='completed'")->loadResult();
    $positions=Chess960::releases(S::tournament($id));
    ensureLoad(count($positions)===5,'snapshot');
    $rows=Archive::rows($db);
    $history=measureLoad('export',fn()=>ArchiveZip::write(HistoryTransfer::select($rows,'series',$sid),'series'));
    $data=ArchiveZip::read($history,'series');
    measureLoad('import',fn()=>HistoryTransfer::apply($db,$data,'series',hash('sha256',serialize($rows))));
    $before=Archive::rows($db);
    measureLoad('checkpoint',fn()=>Archive::checkpoint($db));
    $bytes=Archive::load($db,array_key_first(Archive::history($db)));
    $copy=measureLoad('inspect',fn()=>Archive::inspect($db,$bytes));
    echo 'Backup bytes '.strlen($bytes)."\n";
    $db->setQuery("UPDATE #__matemate_tournaments SET opening_plan=NULL WHERE id=$id")->execute();
    $after=Archive::rows($db);
    ensureLoad(!Chess960::releases(S::tournament($id)),'changed');
    measureLoad('restore',fn()=>Archive::restore($db,$copy,hash('sha256',serialize($after))));
    ensureLoad($before===Archive::rows($db),'exact restore');
    ensureLoad($positions===Chess960::releases(S::tournament($id)),'five positions restored');
    ensureLoad(count(Series::results($sid,true)['rows'])===20,'series after restore');
    echo "Restore OK ".json_encode($positions)."\n";
}
if(in_array($phase,['all','screen'],true)){
    $id=(int)$db->setQuery("SELECT MAX(id) FROM #__matemate_tournaments WHERE title='Load 256'")->loadResult();
    $input=new Joomla\Input\Input(['mode'=>'pairs960']);
    $payload=measureLoad('screen',fn()=>Presentation::response($user,$id,true,$input));
    $response=json_decode($payload,true,512,JSON_THROW_ON_ERROR);
    $input->set('revision',$response['revision']);
    ensureLoad(measureLoad('poll',fn()=>Presentation::response($user,$id,true,$input))==='{}','poll');
    measureLoad('boards',function(){for($n=0;$n<960;$n++)ensureLoad(Documents::board(Chess960::board($n))!=='','board');});
}
