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
        foreach ($states as $state) {
            if ($state['rating']!=1200 || !$state['provisional'] || $state['played'] || $state['initial']['source']!=='fixed') return false;
        }
        $entry=SeedRating::capture((object)['discipline'=>'tandem','rating_policy'=>'{"mode":"auto"}'],S::player($id),$states);
        if ($entry['seed_rating']!=1800 || M::history($id,false)) return false;
        ComponentHelper::$params=['initial_tandem_fixed'=>'1100','initial_chess960_fixed'=>'1150',
            'initial_chess960_mode'=>'classic','initial_tandem_weight'=>'25'];
        $id=S::savePlayer($data);
        if (S::player($id)->tandem_elo!=1100 || S::player($id)->chess960_elo!=1150) return false;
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
