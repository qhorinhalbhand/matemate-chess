<?php
use MateMate\Component\MateMate\Administrator\Shared\DoubleElimination as DE;
use MateMate\Component\MateMate\Administrator\Shared\Knockout as K;
use MateMate\Component\MateMate\Administrator\Shared\KnockoutDuel as Duel;
use MateMate\Component\MateMate\Administrator\Shared\KnockoutRenderer as Tree;

define('_JEXEC',1);
class TreeStub {
    public const FORMAT_SINGLE_KO_DOUBLE='single_ko_double';
    public static function _($key){return $key;}
    public static function h($s){return htmlspecialchars($s);}
}
class_alias(TreeStub::class,'Joomla\CMS\Language\Text');
class_alias(TreeStub::class,'MateMate\Component\MateMate\Administrator\Shared\MateMateService');
foreach (['Knockout','DoubleElimination','KnockoutDuel','KnockoutRenderer','SingleEngine','PairingEngine','Qualification'] as $class) {
    require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$class.'.php';
}
function check112(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
function leg112(array $entry,string $result,int $round=1): object {
    static $id=0;
    [$white,$black,$meta]=$entry;
    return (object)['id'=>++$id,'white_id'=>$white,'black_id'=>$black,'ko_meta'=>json_encode($meta),'result'=>$result,'round_no'=>$round];
}
$base=Duel::config([],1,'rapid');
foreach ([3,5,6,7,9,13,17,25] as $n) {
    $plan=['seeds'=>range(1,$n),'reseed'=>false,'placements'=>'all','method'=>'rating'];
    $all=$out=[];
    for ($r=1;$r<=ceil(log($n,2));++$r) {
        $draw=K::draw(K::frames($plan,$all,1)[$r-1]['slots']);
        if ($r===1) check112(count($draw['byes'])===2**(int)ceil(log($n,2))-$n,"byes $n");
        $draws=[1=>$draw['pairs']];
        foreach (Duel::places($plan,$all,$r) as $place=>$ids) {
            if (count($ids)>1) $draws[$place]=K::draw(K::slots($ids))['pairs'];
        }
        $used=[];
        foreach ($draws as $place=>$pairs) foreach ($pairs as [$a,$b]) {
            check112($a && $b && !isset($used[$a]) && !isset($used[$b]),"one appearance $r");
            $used[$a]=$used[$b]=1;
            $all[]=leg112(Duel::start($a,$b,$place,$base)[0],'white',$r);
            if ($place===1) $out[$b]=$r;
        }
    }
    $rows=array_map(fn($id)=>(object)['team_id'=>$id],$plan['seeds']);
    $table=K::rank($rows,$out,Duel::places($plan,$all,$r),$plan);
    check112(count($out)===$n-1 && array_column($table,'rank')===range(1,$n),"placement $n");
}
echo "PASS 3, 5, 6, 7, 9, 13, 17, 25 with full placement matches\n";
$plan=['seeds'=>range(1,8),'double'=>'reset','reseed'=>false];
$games=$rounds=$losses=[];
while (($frame=DE::state($plan,$games))['pairs']) {
    $rounds[]=(object)['status'=>'completed'];
    foreach ($frame['pairs'] as [$a,$b]) {
        $grand=$frame['kind']==='GRAND';
        $games[]=leg112(Duel::start($a,$b,1,$base)[0],$grand?'black':'white',count($rounds));
        $losses[]=$grand?$a:$b;
    }
}
$losses=array_count_values($losses);
check112(count($games)===15 && end($frame['frames'])['kind']==='RESET' && $losses[$frame['winner']]===1 && count(array_filter($losses,fn($n)=>$n===2))===7,'D');
echo "PASS D: 15 games including reset, winner ".$frame['winner']."\n";
foreach (['white','black'] as $odds) {
    $rules=Duel::config(['stages'=>[
        ['games'=>2,'time'=>'3+2','rating'=>'blitz'],
        ['mode'=>'armageddon','color'=>'alternate','odds'=>$odds]
    ]],2,'rapid');
    $group=[];
    $batch=Duel::start(1,2,1,$rules);
    foreach (['white','white','draw','draw','draw'] as $index=>$result) {
        if (!$batch) $batch=Duel::next($group,$rules);
        $g=leg112(array_shift($batch),$result);
        check112($g->white_id===1+$index%2 && Duel::meta($g)['stage']===intdiv($index,2),'alternation');
        $group[]=$g;
        $expected=$index===4?$g->{$odds.'_id'}:0;
        check112(Duel::state($group)['winner']===$expected,'E draw odds '.$odds);
    }
    check112($g->result==='draw' && Duel::meta($g)['rating']==='none' && !Duel::next($group,$rules),'real draw preserved');
    $frames=K::frames(['seeds'=>[1,3,4,2],'reseed'=>false],$group,2);
    check112($frames[1]['slots'][0]===$expected,'E advancement');
}
echo "PASS E: 2+2+1, white and black draw odds\n";
$manual=Duel::config(['stages'=>[['mode'=>'decision']]],1,'rapid');
$g=leg112(Duel::start(1,2,1,$manual)[0],'draw');
check112(Duel::state([$g])['manual']===$g->id && !Duel::next([$g],$manual),'manual tie without synthetic game');
$g->ko_meta=json_encode(Duel::meta($g)+['decision'=>'white']);
check112(Duel::state([$g])['winner']===1 && $g->result==='draw','decision separate from score');
$t=(object)['ko_plan'=>json_encode($plan),'format'=>'single_ko'];
$html=Tree::tree($t,$rounds,$games,fn($id)=>'Player '.$id);
check112(str_contains($html,'COM_MATEMATE_KO_RESET') && str_contains($html,'1:0') && str_contains($html,'COM_MATEMATE_KO_OUT'),'double bracket');
foreach ([
    [['mode'=>'decision'],['mode'=>'sudden','repeat'=>true]],
    [['mode'=>'armageddon','odds'=>'other']],
    [['mode'=>'armageddon','color'=>'bid','odds'=>'white']],
] as $invalid) {
    try {
        Duel::config(['stages'=>$invalid],1,'rapid');
        throw new RuntimeException('Invalid decision accepted');
    } catch (InvalidArgumentException $expected) {}
}
echo "PASS manual decision and bracket\n";

if (in_array($argv[1]??'',['de-DE','en-GB'],true)) {
    require __DIR__.'/../com_matemate/admin/src/Shared/KnockoutDuelRenderer.php';
    $lang=parse_ini_file(__DIR__.'/../com_matemate/admin/language/'.$argv[1].'/com_matemate.ini',false,INI_SCANNER_RAW);
    $name=fn($id)=>'Chess Club · Long Name '.$id;
    $tree=Tree::tree((object)['ko_plan'=>json_encode(['seeds'=>[1,3,4,2],'reseed'=>false,'method'=>'rating']),
        'format'=>'single_ko_double'],[(object)['status'=>'open']],$group,$name);
    $large=Tree::tree((object)['ko_plan'=>json_encode(['seeds'=>range(1,25),'reseed'=>false,'method'=>'rating']),
        'format'=>'single_ko'],[(object)['status'=>'open']],[],$name);
    echo '<main><form><select name="format"><option>single_ko</option></select>'
        .strtr(\MateMate\Component\MateMate\Administrator\Shared\KnockoutDuelRenderer::fields().'</form>'.$html.$tree.$large,$lang).'</main>';
}
