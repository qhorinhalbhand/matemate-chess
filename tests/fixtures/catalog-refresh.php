<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CatalogService as C;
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
