<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CatalogService as C;
use MateMate\Component\MateMate\Administrator\Shared\CatalogPanel;
use Joomla\CMS\Factory;
use Joomla\CMS\TestInput;
require_once __DIR__.'/../../com_matemate/admin/src/Shared/CatalogService.php';

check('Combined catalog refresh keeps local and internal values, rolls back failures', function() use ($db) {
    $data = ['first_name'=>'Example','last_name'=>'Test','active'=>1,'blitz_elo'=>1400,'club'=>'Local'];
    $one = S::savePlayer($data);
    $two = S::savePlayer($data + ['birth_date'=>'1999-02-20']);
    $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,dwz,elo,birth_date,birth_year,club) VALUES
        ('dsb','NU111','Example',1590,1770,NULL,2001,'SC Example'),
        ('fide','222','Example',0,1880,'2000-02-29',2000,''),
        ('fide','333','Example',0,1660,NULL,2001,'')");
    $db->sql("INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES
        (?,'dsb','NU111'),(?,'fide','222'),(?,'fide','333')",[$one,$one,$two]);
    $db->sql("CREATE TRIGGER refresh_failure BEFORE UPDATE ON test_matemate_players
        WHEN NEW.id=$two BEGIN SELECT RAISE(ABORT,'synthetic failure'); END");
    try {
        C::refreshAll();
        return false;
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(),'synthetic failure') || S::player($one)->club!=='Local') return false;
    } finally {
        $db->sql("DROP TRIGGER refresh_failure");
    }
    if (C::refreshAll()!==2 || C::refreshAll()!==0) return false;
    $p = S::player($one);
    $q = S::player($two);
    return $p->dwz==1590 && $p->elo==1880 && $p->blitz_elo==1400 && $p->birth_date==='2000-02-29'
        && $p->birth_year==2000 && $p->club==='SC Example' && $q->birth_date==='1999-02-20'
        && $q->birth_year==1999 && $q->club==='Local' && $q->elo==1660;
});

require_once __DIR__.'/../../com_matemate/admin/src/Shared/CatalogPanel.php';

check('Club selection, repeated import, cross-source identity conflicts and local protection', function() use ($db) {
    $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,first_name,last_name,club,club_id,fide_id,dwz) VALUES
        ('dsb','NU21','Club, One','One','Club','Club Test','A1111','550',1505),
        ('dsb','NU22','Club, Two','Two','Club','Club Test','A1111','',1506),
        ('dsb','NU23','Club, Three','Three','Club','Club Test','A1111','',1507),
        ('dsb','A1111-7','Club, Four','Four','Club','Club Test','A1111','',1507),
        ('dsb','NU25','Club, Five','Five','Club','Club Test','A1111','',1507),
        ('dsb','NU26','Club, Six','Six','Club','Club Test','A2222','',1507),
        ('fide','550','Club, One','One','Club','Club Test','','',0)");
    $db->sql("INSERT INTO #__matemate_catalog_clubs VALUES ('dsb','NU21','A2222','Club Test')");
    S::savePlayer(['first_name'=>'Five','last_name'=>'Club','active'=>1]);
    $clubs = C::clubs('dsb','Club Test');
    if (count($clubs)!==2 || count(C::clubs('dsb','A1111'))!==1 || count(C::members('dsb',$clubs[1]))!==2) return false;
    $app=Factory::getApplication();
    $input=new TestInput(['club_search'=>'Club Test','club_source'=>'dsb']);
    $html=CatalogPanel::render($app->getIdentity(),$input,0);
    if (!preg_match('/name="club_key" value="([^"]+)"/',$html,$match)) return false;
    $input=new TestInput(['club_key'=>$match[1],'club_source'=>'dsb']);
    $html=CatalogPanel::render($app->getIdentity(),$input,0);
    if (!str_contains($html,'data-club-import') || !str_contains($html,'NU21') || str_contains($html,'NU26')) return false;
    $rows = C::members('dsb',$clubs[0]);
    $digest = C::clubDigest($rows);
    $run = fn($ids,$update=false)=>C::importClub('dsb',$clubs[0],$digest,$ids,$update);
    try { $run(['NU26']); return false; } catch (DomainException $ok) {}
    if ($run(['NU21'])!==[1,0,0,0] || $run(['NU22','NU23'])!==[2,0,0,0]) return false;
    if ($run(array_column($rows,'external_id'))!==[0,0,3,2]) return false;
    $id = (int)C::search('NU21')[0]->player_id;
    if (S::player($id)->tandem_elo!=1505 || S::player($id)->chess960_elo!=1505) return false;
    C::unlink($id,'fide','550');
    try { C::create('fide','550',C::digest(C::search('550')[0]),'One','Club'); return false; }
    catch (DomainException $ok) {}
    C::link($id,'fide','550',false);
    $db->sql("UPDATE #__matemate_players SET nickname='Local',elo=2000,tandem_elo=1777,chess960_elo=1888,dwz=1234 WHERE id=$id");
    if ($run(['NU21'],true)!==[0,1,0,0]) return false;
    $p=S::player($id);
    if ($p->dwz!=1505 || $p->elo!=2000 || $p->nickname!=='Local' || $p->tandem_elo!=1777 || $p->chess960_elo!=1888) return false;
    $fide=C::clubs('fide','Test')[0];
    if (C::importClub('fide',$fide,C::clubDigest(C::members('fide',$fide)),['550'],false)!==[0,0,1,0]) return false;
    $db->sql("UPDATE #__matemate_catalog SET fide_id='550' WHERE external_id='NU22'");
    try { $run(['NU22'],true); return false; } catch (DomainException $ok) {}
    return C::importClub('dsb',$clubs[0],C::clubDigest(C::members('dsb',$clubs[0])),['NU22'],true)===[0,0,0,1];
});

check('Club import requires create permission and explicit confirmation', function() {
    $post=['matemate_task'=>'catalog_club','catalog_source'=>'dsb','catalog_confirm'=>1];
    foreach (['core.create',''] as $deny) {
        $user=new class($deny) {
            public function __construct(private string $deny){}
            public function authorise($action,$component){return $action!==$this->deny;}
        };
        if (!$deny) $post['catalog_confirm']=0;
        try { CatalogPanel::execute($user,new TestInput([],$post)); return false; }
        catch (DomainException $e) { if (!str_ends_with($e->getMessage(),$deny?'DENIED':'INVALID')) return false; }
    }
    return true;
});
check('Review ratings, stale previews, missing data and membership', function() use ($db) {
    $id = S::savePlayer(['first_name'=>'Review','last_name'=>'Sample','active'=>1,'dwz'=>1600,
        'joined_on'=>'2024-02-29','membership_status'=>'trial','eligible_from'=>'2025-01-31','birth_date'=>'2001-02-03']);
    $p = S::player($id);
    if ($p->membership_status!=='trial' || $p->joined_on!=='2024-02-29' || $p->eligible_from!=='2025-01-31') return false;
    $db->sql("INSERT INTO #__matemate_catalog_links VALUES (?, 'dsb','NU999'),(?, 'fide','999')",[$id,$id]);
    $rows = C::review();
    if ($rows[$id]['status']['dsb']!=='missing') return false;
    $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,dwz,elo,rapid_elo,birth_year) VALUES
        ('dsb','NU999','Review',1500,0,0,1998),('fide','999','Review',0,1780,1200,1999)");
    $review = C::review()[$id];
    $keys = array_keys($review['changes']);
    if (in_array('dsb.birth_year',$keys) || !in_array('dsb.dwz',$keys)) return false;
    $run = fn()=>C::applySelection([$id=>$keys],[$id=>$review['digest']]);
    $db->sql("UPDATE #__matemate_catalog SET dwz=1450 WHERE external_id='NU999'");
    try { $run(); return false; } catch (DomainException $ok) {}
    $db->sql("UPDATE #__matemate_catalog SET dwz=1500 WHERE external_id='NU999'");
    if ($run()!==1) return false;
    $p = S::player($id);
    if ($p->dwz!=1500 || $p->elo!=1780 || $p->rapid_elo!=1200 || $p->birth_date!=='2001-02-03') return false;
    $db->sql("UPDATE #__matemate_catalog SET dwz=0 WHERE external_id='NU999'");
    return !isset(C::review()[$id]['changes']['dsb.dwz'])
        && count($db->sql("SELECT * FROM #__matemate_external_history WHERE player_id=? AND source!='manual'",[$id])['rows'])===3;
});
check('Duplicate comparison refuses a source with rating history',function() use ($db) {
    $data=['first_name'=>'Same','last_name'=>'Person','active'=>1];
    $a=S::savePlayer($data);
    $b=S::savePlayer($data);
    $pair=C::compare($a,$b);
    if (!$pair || C::compare($a,$a)) return false;
    $db->sql("UPDATE #__matemate_players SET club='Changed' WHERE id=?",[$b]);
    if ($pair['digest']===C::compare($a,$b)['digest']) return false;
    $db->sql("UPDATE #__matemate_ratings SET revision=1 WHERE player_id=?",[$b]);
    return C::compare($a,$b)===null;
});
check('Selected changes and audit log roll back together', function() use ($db) {
    $ids=[];
    foreach ([910,920] as $n) {
        $id=S::savePlayer(['first_name'=>'Row','last_name'=>(string)$n,'active'=>1]);
        $ids[]=$id;
        $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,dwz) VALUES ('dsb',?,'Sample',?)",["NU$n",$n]);
        $db->sql("INSERT INTO #__matemate_catalog_links (player_id,source,external_id) VALUES (?,'dsb',?)",[$id,"NU$n"]);
    }
    $review=C::review();
    $selection=$digests=[];
    foreach ($ids as $id) {
        $selection[$id]=['dsb.dwz'];
        $digests[$id]=$review[$id]['digest'];
    }
    $db->sql("CREATE TRIGGER reject_review BEFORE UPDATE ON test_matemate_players
        WHEN NEW.id=$id BEGIN SELECT RAISE(ABORT,'review failure'); END");
    try { C::applySelection($selection,$digests); return false; }
    catch (RuntimeException $e) { if (!str_contains($e->getMessage(),'review failure')) return false; }
    finally { $db->sql('DROP TRIGGER reject_review'); }
    foreach ($ids as $id) {
        if (S::player($id)->dwz || $db->sql('SELECT id FROM #__matemate_external_history WHERE player_id=?',[$id])['rows']) return false;
    }
    return true;
});
