<?php
use Joomla\CMS\Component\ComponentHelper;
use MateMate\Component\MateMate\Administrator\Shared\CatalogService as C;
require_once __DIR__.'/../../com_matemate/admin/src/Shared/CatalogService.php';
use MateMate\Component\MateMate\Administrator\Shared\InitialRating;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings as M;
use MateMate\Component\MateMate\Administrator\Shared\SeedRating;

check('Initial ratings are provisional, independent and separate from event seeding',static function()use($db){
    $params=ComponentHelper::$params;
    try {
        $data=['first_name'=>'Initial','last_name'=>'Test','dwz'=>1800,'elo'=>1900,'active'=>1];
        $id=S::savePlayer($data);
        $states=M::states([$id])[$id];
        foreach ($states as $system=>$state) {
            [$value,$source]=$system==='openskill' ? [1200,'fixed'] : [1820,'weighted'];
            if ($state['rating']!=$value || !$state['provisional'] || $state['played'] || $state['initial']['source']!==$source) return false;
        }
        $entry=SeedRating::capture((object)['discipline'=>'tandem','rating_policy'=>'{"mode":"auto"}'],S::player($id),$states);
        if ($entry['seed_rating']!=1800 || M::history($id,false)) return false;
        ComponentHelper::$params=['initial_tandem_fixed'=>'1100','initial_chess960_fixed'=>'1150',
            'initial_chess960_mode'=>'classic','initial_tandem_weight'=>'25'];
        $id=S::savePlayer($data);
        if (S::player($id)->tandem_elo!=1100 || S::player($id)->chess960_elo!=1900) return false;
        $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,dwz,elo) VALUES ('dsb','NU8100','Initial',1800,1900)");
        $id=C::create('dsb','NU8100',C::digest(C::search('NU8100')[0]),'Initial','Test');
        $states=M::states([$id])[$id];
        return $states['openskill']['rating']==1875 && $states['glicko2']['rating']==1900
            && $states['openskill']['initial']['inputs']['dwz']===1800
            && $states['openskill']['initial']['weight']===25 && !M::history($id,false);
    } finally { ComponentHelper::$params=$params; }
});
check('Initial rating strategy, fallback order and validation',static function(){
    $params=ComponentHelper::$params;
    try {
        foreach (['fixed'=>1200,'weighted'=>1820,'dwz'=>1800,'classic'=>1900] as $mode=>$target) {
            ComponentHelper::$params=['initial_tandem_mode'=>$mode];
            if (InitialRating::resolve('tandem',['dwz'=>1800,'elo'=>1900],'dsb')['value']!=$target) return false;
        }
        ComponentHelper::$params=['initial_tandem_order'=>'blitz_rapid'];
        if (InitialRating::resolve('tandem',['rapid_elo'=>990,'blitz_elo'=>800],'fide')['value']!=800) return false;
        foreach (['order'=>'rapid_rapid','mode'=>'invalid','weight'=>101,'fixed'=>0] as $key=>$value) {
            ComponentHelper::$params=['initial_tandem_'.$key=>$value];
            try { InitialRating::config('tandem'); return false; } catch (InvalidArgumentException $expected) {}
        }
        return true;
    } finally { ComponentHelper::$params=$params; }
});

check('Catalog creation uses every fallback once, preserving models on repeated adoption',static function()use($db){
    foreach ([[950,0,0,0,950],[0,1750,0,0,1750],[0,0,980,1100,980],[0,0,0,1190,1190],[0,0,0,0,1200]] as $i=>$row) {
        [$dwz,$elo,$rapid,$blitz,$expected]=$row;
        $key='NU820'.$i;
        $db->sql("INSERT INTO #__matemate_catalog (source,external_id,name,dwz,elo,rapid_elo,blitz_elo)
            VALUES ('dsb',?,'Example',?,?,?,?)",[$key,$dwz,$elo,$rapid,$blitz]);
        $adopt=static fn()=>C::create('dsb',$key,C::digest(C::search($key)[0]),'Example','Test'.$i);
        $id=$adopt();
        $states=M::states([$id]);
        foreach ($states[$id] as $state) {
            if ($state['rating']!=$expected || !$state['provisional'] || $state['played']) return false;
        }
        $db->sql("UPDATE #__matemate_catalog SET dwz=2100 WHERE external_id=?",[$key]);
        C::link($id,'dsb',$key,true);
        if ($adopt()!==$id || M::states([$id])!==$states || M::history($id,false) || S::player($id)->dwz!=2100) return false;
    }
    return true;
});
check('Chess107 manual creation, explicit override and profile updates',static function(){
    $data=['first_name'=>'Manual','last_name'=>'Chess','active'=>1];
    foreach ([[1767,1699,0,0,1753],[950,0,0,0,950],[0,1700,0,0,1700],[0,0,1600,1450,1600],[0,0,0,1450,1450],[0,0,0,0,1200]] as $row) {
        [$dwz,$elo,$rapid_elo,$blitz_elo,$expected]=$row;
        $id=S::savePlayer($data+compact('dwz','elo','rapid_elo','blitz_elo'));
        S::savePlayer($data+['dwz'=>2000],$id);
        if (S::player($id)->chess960_elo!=$expected || M::state($id,'glicko2')['rating']!=$expected || M::history($id,false)) return false;
    }
    $id=S::savePlayer($data+['chess960_elo'=>1200,'dwz'=>1850]);
    return M::state($id,'glicko2')['initial']['source']==='manual' && S::player($id)->chess960_elo==1200;
});

check('Chess960 migration protects played, reserved, manual, ambiguous and historical ratings and runs once',static function()use($db){
    $db->sql('CREATE TABLE #__matemate_migrations (migration_id TEXT PRIMARY KEY)');
    $data=['first_name'=>'Legacy','last_name'=>'Chess','active'=>1,'dwz'=>1500,'estimate_960'=>1];
    foreach (['auto','missing','manual','ambiguous','played','reserved','history','revision','unchanged','fixed','frozen','unknown'] as $name) {
        $id=$ids[$name]=S::savePlayer($name==='manual' ? ['chess960_elo'=>1500,'estimate_960'=>0]+$data : $data);
        $db->sql('UPDATE #__matemate_players SET dwz=?,elo=? WHERE id=?', $name==='unchanged' ? [1500,1500,$id] : [1800,1900,$id]);
        $where=" WHERE player_id=$id AND `system`='glicko2'";
        $model=M::state($id,'glicko2');
        unset($model['provisional']);
        if ($name==='played') $model['played']=1;
        if ($name==='ambiguous') unset($model['initial']);
        if ($name==='fixed') $model['initial']=['source'=>'fixed','value'=>1500,'origin'=>'manual'];
        if ($name==='unknown') $model['initial']['source']='unknown';
        $db->sql("UPDATE #__matemate_ratings SET model=?".$where,[json_encode($model)]);
        if ($name==='missing') $db->sql("DELETE FROM #__matemate_ratings".$where);
        if ($name==='ambiguous' || $name==='fixed') $db->sql("UPDATE #__matemate_players SET automatic_960=0 WHERE id=$id");
        if ($name==='reserved' || $name==='revision') $db->sql("UPDATE #__matemate_ratings SET $name=1".$where);
        if ($name==='frozen') $db->sql("INSERT INTO #__matemate_rating_starts (player_id,tournament_id,`system`,revision,before_state,parameters) VALUES ($id,999999,'glicko2',0,'{}','{}')");
        if ($name==='history') $db->sql("INSERT INTO #__matemate_model_history (player_id,`system`,algorithm,games,before_state,after_state,change_value,parameters,created) VALUES ($id,'glicko2','manual',0,'{}','{}',0,'{}',UTC_TIMESTAMP())");
    }
    $before=M::states($ids);
    require_once __DIR__.'/../../com_matemate/admin/src/Shared/Chess960Migration.php';
    $run=static fn()=>\MateMate\Component\MateMate\Administrator\Shared\Chess960Migration::run($db);
    $run();
    $after=M::states($ids);
    foreach ($ids as $name=>$id) {
        if ($after[$id]['openskill']!==$before[$id]['openskill']) return false;
        if (in_array($name,['auto','missing','fixed'],true)) {
            $state=$after[$id]['glicko2'];
            if ($state['rating']!=1820 || !$state['provisional'] || $state['played'] || M::history($id,false)
                || S::playerRatingStats(S::player($id))['chess960']['peak']!=1820) return false;
        } elseif ($name!=='unchanged' && $after[$id]!==$before[$id]) return false;
    }
    $db->sql('UPDATE #__matemate_players SET dwz=1000 WHERE id='.$ids['unchanged']);
    $run();
    return M::states($ids)===$after;
});
