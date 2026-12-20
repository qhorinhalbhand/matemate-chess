<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings as M;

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

// This replaces both catalogs. Refuse to touch populated installations.
if (S::players() || $db->setQuery('SELECT COUNT(*) FROM #__matemate_catalog')->loadResult()) {
    throw new RuntimeException('Run on a fresh isolated fixture only.');
}
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/CatalogService.php';
use MateMate\Component\MateMate\Administrator\Shared\CatalogService as C;
function feed(string $source, string $body): int
{
    $file=tmpfile();
    try {
        fwrite($file,$body);
        fflush($file);
        return C::replace($source,stream_get_meta_data($file)['uri']);
    } finally {
        fclose($file);
    }
}
$id=S::savePlayer(['first_name'=>'Demo','last_name'=>'Mate','active'=>1,'rapid_elo'=>1670,'blitz_elo'=>1300,'estimate_960'=>1]);
$start=M::states([$id]);
verify($start[$id]['glicko2']['rating']==1670,'Explicit one-time Chess960 estimate');
$tid=S::createTournament(['title'=>'Winter Open','format'=>'single_swiss','discipline'=>'rapid','published'=>1,
    'event_date'=>'2027-01-03','event_time'=>'18:45','time_control'=>'90 min +30 sek +30 min',
    'prizes'=>['rank1'=>14,'rank2'=>13,'rank3'=>12,'rank1_amount'=>'50 EUR','female'=>10,'female_amount'=>'Voucher']],1);
S::addParticipants($tid,[$id]);
$csv="ID,ZPS,Mgl-Nr,Name,DWZ,Geburtsjahr,Geschlecht,FIDE-Elozahl\n12345,A1000,007,\"Test, Sample\",1510,1997,W,1660\n";
$csv .= "12345,B9999,003,\"Test, Sample\",1510,1997,W,1660\n";
$xml='<playerslist><player><fideid>123</fideid><name>Test Sample</name><rating>2000</rating>'
    .'<rapid_rating>2100</rapid_rating><blitz_rating>0</blitz_rating></player></playerslist>';
verify(feed('dsb',$csv)===1 && feed('fide',$xml)===1 && count(C::search('Test'))===2,'Separate DSB and FIDE feeds');
$secondary=C::clubs('dsb','B9999');
verify(count($secondary)===1 && C::members('dsb',$secondary[0])[0]->external_id==='NU12345','Secondary club membership retained');
C::link($id,'dsb','NU12345',false);
verify(C::importClub('dsb',$secondary[0],C::clubDigest(C::members('dsb',$secondary[0])),['NU12345'],false)===[0,0,1,0],
    'Club adoption skips linked identity on second membership');
verify(S::player($id)->dwz==0,'Link alone does not write ratings');
C::link($id,'dsb','NU12345',true);
C::link($id,'fide','123',true,C::digest(C::search('123')[0], S::player($id)));
$p=S::player($id);
verify($p->dwz==1510 && $p->elo==2000 && $p->rapid_elo==2100 && $p->blitz_elo==1300,'Selective non-zero import');
verify(M::states([$id])===$start && S::tournamentPlayers($tid)[0]->entry_rapid_elo==1670,'Internal ratings and registration frozen');
$failed=false;
try { feed('dsb',$csv."12345,A1000,007,Duplicate,1550,1997,W,1660\n"); } catch (Throwable $e) { $failed=true; }
verify($failed && C::search('NU12345')[0]->dwz==1510 && count(C::links($id))===2,'Duplicate ID transaction rolled back');
$old=C::digest(C::search('123')[0], S::player($id));
feed('fide',str_replace('2100','2200',$xml));
$failed=false;
try { C::link($id,'fide','123',true,$old); } catch (DomainException $e) { $failed=true; }
verify($failed && S::player($id)->rapid_elo==2100,'Stale approval refused');
C::unlink($id,'fide','123');
verify(count(C::links($id))===1 && S::player($id)->elo==2000,'Unlink leaves profile unchanged');
$row=C::search('123')[0];
$newId=C::create('fide','123',C::digest($row),'Sample','Test');
verify($newId!==$id && S::player($newId)->rapid_elo==2200 && count(C::links($newId))===1,'Create profile and link atomically');
verify(C::create('fide','123',C::digest($row),'Sample','Test')===$newId,'Repeat adoption opens existing profile');
$failed=false;
try { C::link($id,'fide','123',false); } catch (DomainException $e) { $failed=true; }
verify($failed && count(C::links($id))===1,'Unique external identity');
C::clear('fide');
verify(!C::search('123') && C::search('NU12345') && C::links($newId)[0]->external_id==='123'
    && S::player($newId)->rapid_elo==2200,'Clear selected catalog preserves profiles, links and other source');
C::unlink($id,'dsb','NU12345');
$row=C::search('NU12345')[0];
$dsbId=C::create('dsb','NU12345',C::digest($row),$row->first_name,$row->last_name);
$p=S::player($dsbId);
verify($p->first_name==='Sample' && $p->last_name==='Test' && $p->gender==='f' && $p->birth_year==1997
    && $p->dwz==1510 && $p->elo==1660, 'DSB adoption with profile fields and cross-listed Elo');
feed('dsb',"ID,Name,DWZ,Geburtsdatum,Verein\n12345,Test,1580,12.02.1997,Testclub\n");
feed('fide',str_replace('<rating>2000','<birthday>1994</birthday><rating>2190',$xml));
verify(C::refreshAll()===2 && !C::refreshAll(),'Bulk refresh changes only linked profiles, once');
$p=S::player($dsbId);
verify($p->club==='Testclub' && $p->birth_date==='1997-02-12' && $p->dwz==1580
    && S::player($newId)->elo==2190 && S::player($newId)->birth_year==1994
    && S::player($id)->dwz==1510 && S::tournamentPlayers($tid)[0]->entry_rapid_elo==1670,'Bulk fields and snapshot');
feed('dsb',$csv);
C::refreshAll();
verify(S::player($dsbId)->birth_date==='1997-02-12' && S::player($dsbId)->club==='Testclub','Keep precise date and missing club');
if (class_exists(\MateMate\Component\MateMate\Administrator\Shared\InitialRating::class)) {
    foreach ([$dsbId=>1540,$newId=>2000] as $pid=>$expected) {
        foreach (['openskill','glicko2'] as $system) {
            $state=M::state($pid,$system);
            verify($state['rating']==$expected && $state['initial']['value']==$expected && $state['provisional']
                && !$state['played'] && !M::history($pid,false),'One-time catalog rating after refresh '.$system);
        }
    }
}
echo 'Joomla '.JVERSION.PHP_EOL;
