<?php
use MateMate\Component\MateMate\Administrator\Shared\Trf;
require_once __DIR__.'/../com_matemate/admin/src/Shared/Trf.php';
$t=(object)['title'=>'Winter','format'=>'single_swiss','discipline'=>'rapid','event_date'=>'2026-12-01','status'=>'completed'];
$p=[];
foreach(['Müller','Groß','Schröder','Đorđević','Jovanović','Šarić','Živković','Çelik'] as $i=>$name)
    $p[$i+1]=(object)['snapshot_last'=>$name,'snapshot_first'=>'Test','player_id'=>$i+1,'entry_rapid_elo'=>1777];
$rank=array_map(fn($player)=>(object)['player'=>$player,'points'=>1.5],$p);
$g=[(object)['round_no'=>1,'white_id'=>1,'black_id'=>2,'result'=>'white_forfeit'],(object)['round_no'=>2,'white_id'=>1,'black_id'=>3,'result'=>'draw']];
$data=Trf::build($t,$p,$rank,$g,[1=>[3],2=>[]],[1=>'12345']);
$lines=array_values(array_filter(explode("\r\n",$data),fn($l)=>str_starts_with($l,'001')));
if(count($lines)!==8 || substr($lines[0],91)!=="   2 w +     3 w =" || trim(substr($lines[0],57,11))!=='12345'
    || substr($lines[2],91)!=="0000 - U     1 b =" || substr($lines[1],91)!=="   1 b -  0000 - Z" || strlen($lines[0])!==109) throw new Exception($data);
$t->format='monster_dyp';
try{Trf::build($t,$p,$rank,$g,[],[]);throw new Exception('Tandem');}catch(DomainException){}
echo "PASS TRF16\n";
