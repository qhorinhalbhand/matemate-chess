<?php
namespace Joomla\CMS\Language {
    final class Text { public static function _($key){return $key;} }
}
namespace {
    use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan as P;
    define('_JEXEC',1);
    require_once __DIR__.'/../com_matemate/admin/src/Shared/OpeningBook.php';
    function checkPlan(bool $pass, string $test):void {
        if (!$pass) throw new Exception($test);
    }
    function blocked(callable $run):void {
        try {$run();} catch (DomainException) {return;}
        throw new Exception('Invalid plan accepted');
    }
    checkPlan(class_exists(P::class),'OpeningPlan missing');
    $library=[];
    foreach ([1=>'1. d4 d5 2. c4',2=>'1. e4 e5',3=>'1. c4 d5 2. d4',4=>'1. d4 Nf6',5=>'1. e2-e4 e7-e5'] as $id=>$moves) {
        $library[]=(object)['id'=>$id,'name'=>'Test '.$id,'notation'=>'en','moves'=>$moves,'eco'=>in_array($id,[2,5])?'B20':'C00'];
    }
    $make=fn($n,$config=[])=>P::create($config,$n,$library);
    blocked(fn()=>$make(4));
    blocked(fn()=>$make(3,['source'=>'selected','selected'=>[2,5,1]]));
    blocked(fn()=>$make(3,['source'=>'eco','ranges'=>'C00-C12,C00']));
    blocked(fn()=>$make(2,['source'=>'eco','ranges'=>'C00-B20']));
    blocked(fn()=>$make(2,['method'=>'manual','manual'=>[1=>1]]));
    blocked(fn()=>$make(2,['method'=>'manual','manual'=>[1=>1,2=>3]]));
    blocked(fn()=>$make(2,['method'=>'manual','manual'=>[1=>1,2=>4],'limit'=>1]));
    checkPlan(count(json_decode($make(3,['source'=>'eco','ranges'=>'B20,C00-C19, C00']),true)['pool'])===5,'Overlap');
    $make(7,['source'=>'selected','selected'=>[1],'unique'=>false]);
    $t=(object)['discipline'=>'opening','rounds'=>3,'opening_plan'=>$make(3,['method'=>'mixed','manual'=>[2=>1,3=>4],'release'=>'manual'])];
    $r=(object)['round_no'=>1,'phase'=>'draft'];
    $t->opening_plan=P::draw($t,1,false);
    checkPlan(!P::snapshot($t,$r) && P::snapshot($t,$r,true)['position']===json_decode($t->opening_plan,true)['pool'][2]['position'],'Future reservation');
    blocked(fn()=>P::change($t,$r,'set','3'));
    blocked(fn()=>P::change($t,$r,'publish',''));
    $r->phase='published';
    checkPlan(!P::snapshot($t,$r),'Manual release');
    $t->opening_plan=P::change($t,$r,'publish','');
    $copy=P::snapshot($t,$r);
    checkPlan($copy['released'] && $copy['side']==='w','Published');
    blocked(fn()=>P::change($t,$r,'redraw',''));
    blocked(fn()=>P::change($t,$r,'set','1'));
    $t->opening_plan=P::draw($t,1,true);
    checkPlan(P::snapshot($t,$r)===$copy,'Reset pairing');
    $t->opening_plan=$make(3,['frequency'=>'fixed','method'=>'manual','manual'=>[1=>1],'limits'=>[1=>3]]);
    $t->opening_plan=P::draw($t,1,true);
    $first=P::snapshot($t,$r);
    $t->opening_plan=P::draw($t,2,true);
    checkPlan(P::snapshot($t,(object)['round_no'=>2])===$first && $first['side']==='b','Fixed opening');
    $t->opening_plan=$make(1,['limit'=>1]);
    $t->opening_plan=P::draw($t,1,false);
    $before=P::snapshot($t,$r,true);
    $t->opening_plan=P::change($t,$r,'redraw','');
    checkPlan($before['position']!==P::snapshot($t,$r,true)['position'],'Redraw');
    $t->opening_plan=P::change($t,$r,'set','1');
    $t->opening_plan=P::automatic($t,$r);
    $line=P::snapshot($t,$r);
    checkPlan($line['moves']==='1. d4' && $line['side']==='b' && $library[0]->moves==='1. d4 d5 2. c4','Half move');
    $r->opening_text='RC5 · 1. d4 d5 2. c4';
    $t->opening_plan='{"2":"legacy"}';
    checkPlan(P::snapshot($t,$r)['side']==='b','Legacy');
    $r->opening_text='Defence 1. d4 d5';
    checkPlan(P::snapshot($t,$r)['side']==='w' && P::snapshot($t,$r)['name']==='Defence 1. d4 d5','RC5 manual text');
    $r->opening_text='Historische Ansage';
    checkPlan(P::snapshot($t,$r)['name']===$r->opening_text && P::snapshot($t,$r)['fen']==='','Legacy announcement');
    $t->opening_plan=$make(2,['frequency'=>'fixed']);
    $t->opening_plan=P::draw($t,1,true);
    $t->opening_plan=P::draw($t,2,false);
    $r->round_no=2;
    checkPlan(P::automatic($t,$r)===$t->opening_plan,'Publishing a second draft preserves fixed line');
    $t->opening_plan=$make(2,['frequency'=>'fixed','release'=>'manual']);
    $t->opening_plan=P::draw($t,1,true);
    $t->opening_plan=P::draw($t,2,true);
    blocked(fn()=>P::change($t,$r,'set','1'));
    blocked(fn()=>P::change($t,$r,'redraw',''));
    $t->opening_plan=P::change($t,$r,'publish','');
    checkPlan(P::snapshot($t,$r)===P::snapshot($t,(object)['round_no'=>1]),'One manual release covers a fixed tournament');
    $t->discipline='960';
    checkPlan(P::snapshot($t,$r)===null,'960');
    echo "Opening plan OK\n";
}
