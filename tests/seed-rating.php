<?php
use MateMate\Component\MateMate\Administrator\Shared\SeedRating as Seed;
require __DIR__.'/../com_matemate/admin/src/Shared/SeedRating.php';

function expectSeed(string $discipline,array $values,string $source,int $rating,array $policy=[],int $manual=0,bool $strict=false): void
{
    $event=(object)['discipline'=>$discipline,'rating_policy'=>Seed::policy($policy,$strict)];
    $result=Seed::resolve($event,(object)$values,$manual);
    if ($result['seed_source']!==$source || (int)$result['seed_rating']!==$rating) {
        throw new RuntimeException(json_encode([$event,$result,$source,$rating]));
    }
}
$all=['entry_dwz'=>1400,'entry_classic_elo'=>1500,'entry_rapid_elo'=>1600,'entry_blitz_elo'=>1700];
foreach (['classic'=>'classic dwz rapid blitz','rapid'=>'rapid classic dwz blitz','blitz'=>'blitz classic rapid dwz',
          '960'=>'dwz classic rapid blitz','tandem'=>'dwz classic blitz rapid'] as $d=>$order) {
    $values=$all+['entry_elo'=>1500,'entry_chess960_elo'=>1500];
    foreach(explode(' ',$order) as $key){
        $field=$key==='dwz'?'entry_dwz':'entry_'.$key.'_elo';
        expectSeed($d,$values,$key,$values[$field],[],1220);
        $values[$field]=0;
    }
    expectSeed($d,$values,'manual',1220,[],1220);
    expectSeed($d,$values,'default',1200);
}
expectSeed('960',$all+['entry_chess960_elo'=>1720,'seed_internal'=>'played'],'960',1720);
expectSeed('tandem',$all+['entry_elo'=>1670,'seed_internal'=>'estimate'],'estimate',1670);
expectSeed('rapid',['entry_dwz'=>1800],'missing',0,['mode'=>'discipline']);
expectSeed('rapid',['entry_dwz'=>1800],'manual',1234,['mode'=>'classic'],1234);
expectSeed('rapid',$all,'dwz',1400,['mode'=>'dwz']);
expectSeed('rapid',$all,'blitz',1700,['mode'=>'custom','order'=>['blitz','dwz']]);
expectSeed('rapid',['entry_dwz'=>1800],'missing',0,['mode'=>'dwz'],0,true);
expectSeed('rapid',['entry_dwz'=>1800],'manual',1480,[],1480,true);
expectSeed('blitz',['entry_dwz'=>-2,'entry_rapid_elo'=>5001],'default',810,['default'=>810]);
echo "PASS tournament seeding priorities, strict mode and missing values\n";
