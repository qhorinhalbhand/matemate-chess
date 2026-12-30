<?php
use MateMate\Component\MateMate\Administrator\Shared\{PhaseEngine as P,Knockout,Ranking};

define('_JEXEC',1);
spl_autoload_register(static function(string $name): void {
    $path=__DIR__.'/../com_matemate/admin/src/Shared/'.basename(str_replace('\\','/',$name)).'.php';
    if (is_file($path)) require_once $path;
});

function checkPhase(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}

function phaseReject(callable $run): void
{
    try { $run(); } catch (InvalidArgumentException|DomainException $e) { return; }
    throw new RuntimeException('Invalid phase state accepted');
}

function game112(int $w,int $b,?string $result): object
{
    static $serial=0;
    return (object)['id'=>++$serial,'white_id'=>$w,'black_id'=>$b,'result'=>$result];
}

function playGroup(array $ids,string $system='rr',array $carry=[],array $draw=[],int $limit=3): array
{
    global $players;
    $games=$byes=[];
    for ($i=0;$i<=20;$i++) {
        $state=P::group($ids,$players,$games,$byes,$system,$limit,Ranking::STANDARD,$carry);
        if ($state['complete']) {
            checkPhase($i===$state['rounds'] && !$state['next'],'Group completion');
            return [$state['rows'],$games,$byes,$i];
        }
        if ($bye=$state['next']['bye']) $byes[$bye]=($byes[$bye]??0)+1;
        foreach ($state['next']['pairs'] as [$w,$b]) {
            $games[]=game112($w,$b,in_array($w,$draw,true)&&in_array($b,$draw,true)?'draw':($w<$b?'white':'black'));
        }
    }
    throw new RuntimeException('Group never ended');
}

function playBracket(array $ids,int $expectedGames,int $expectedByes): array
{
    global $players;
    $games=[];
    for ($i=0;$i<10;$i++) {
        $state=P::knockout($ids,$players,$games,true);
        if ($state['complete']) {
            checkPhase(count($games)===$expectedGames+1,'Bracket game count incl. replay');
            checkPhase(array_column($state['rows'],'rank')===[1,2,3,4,...array_fill(0,count($ids)-4,5)],'Bronze and shared places');
            return [$state['rows'],$games];
        }
        $next=$state['next'];
        checkPhase(count($next['byes'])===($i?0:$expectedByes),'No repeated byes');
        if ($i===1) checkPhase($next['pairs']===[[$games[0]->black_id,$games[0]->white_id]],'Only drawn game replayed, swapped');
        foreach ($next['pairs'] as $j=>[$w,$b]) {
            $games[]=game112($w,$b,!$games?'draw':($w<$b?'white':'black'));
            checkPhase(P::knockout($ids,$players,[...array_slice($games,0,-1),game112($w,$b,null)],true)['next']===null,'Open board');
        }
    }
    throw new RuntimeException('Bracket never ended');
}

$players=[];
foreach (range(1,24) as $id) $players[$id]=(object)['player_id'=>$id,'entry_dwz'=>2000-$id];
checkPhase(class_exists(P::class),'Missing phase engine');
foreach ([[8,2,[4,4]],[12,3,[4,4,4]],[13,3,[5,4,4]],[16,4,[4,4,4,4]],[18,4,[5,5,4,4]],[24,4,[6,6,6,6]]] as [$n,$count,$sizes]) {
    foreach (['snake','random','rating'] as $method) {
        $groups=P::assign(range(1,$n),$count,$method);
        $all=array_merge(...$groups);
        sort($all);
        $actual=array_map('count',$groups);
        rsort($actual);
        checkPhase($all===range(1,$n) && $actual===$sizes,'Group sizes and coverage');
    }
}
checkPhase(P::assign(range(1,12),3,'snake')===[[1,6,7,12],[2,5,8,11],[3,4,9,10]],'Snake');
checkPhase(P::assign(range(1,4),2,'manual',[1=>0,2=>1,3=>1,4=>0])===[[1,4],[2,3]],'Manual');
phaseReject(fn()=>P::assign([1,1,3,4],2,'snake'));
phaseReject(fn()=>P::assign(range(1,4),2,'manual',[1=>0,2=>1,3=>1]));
[$rows,$double]=playGroup(range(1,5),'double');
checkPhase(count($double)===20 && $rows[0]->points===8.0,'Double RR');
checkPhase(count(P::carry([1,2,3],$double,'first'))===3 && count(P::carry([1,2,3],$double,'all'))===6,'Partial/full carry');
[, $swiss,$byes]=playGroup(range(1,7),'swiss');
checkPhase(count($swiss)===9 && count($byes)===3,'Swiss bye fairness');
// Every cross-half edge is exhausted. Two residual triangles have no perfect matching.
$exhausted=[];
foreach ([1,2,3] as $a) foreach ([4,5,6] as $b) $exhausted[]=game112($a,$b,'draw');
$blocked=P::group(range(1,6),$players,$exhausted,[],'swiss',4,['points']);
checkPhase($blocked['blocked'] && !$blocked['complete'] && !$blocked['next'] && count($blocked['rows'])===6,'Blocked Swiss table remains visible');

// A. Four groups, top two cross into an eight-person bracket, bronze and final.
$tables=[];
foreach (P::assign(range(1,16),4,'rating') as $ids) $tables[]=playGroup($ids)[0];
$next=P::transition($tables,2,'ko');
$seeds=$next['groups'][0];
foreach (Knockout::draw(Knockout::slots($seeds))['pairs'] as [$a,$b]) checkPhase($a%4!==$b%4,'Crossing');
[$final,$games]=playBracket($seeds,8,0);
$overall=P::overall($tables,[$final]);
checkPhase(count($overall)===16 && $overall[0]->player->player_id===1 && $overall[8]->rank===9 && $overall[12]->rank===13,'A overall');
$two=P::transition(array_slice($tables,0,2),2,'ko');
checkPhase(Knockout::draw(Knockout::slots($two['groups'][0]))['pairs']===[[1,6],[2,5]],'Two-group crossing');
checkPhase(count(P::transition($tables,2,'placement')['groups'])===4,'Rank pools');
checkPhase(array_map('count',P::transition($tables,1,'split')['groups'])===[4,12],'Main / secondary');

// B. Three four-person groups. Carry three encounters without creating new games.
$tables=$pre=[];
foreach (P::assign(range(1,12),3,'rating') as $ids) {
    [$rows,$games]=playGroup($ids);
    $tables[]=$rows;
    array_push($pre,...$games);
}
$ids=P::transition($tables,2,'final')['groups'][0];
$carry=P::carry($ids,$pre,'all');
[$rows,$new]=playGroup($ids,'rr',$carry);
checkPhase(count($carry)===3 && count($new)===12 && $rows[0]->played===5 && $rows[0]->points===5.0,'B unique games');
checkPhase(count(P::overall($tables,[$rows]))===12,'B overall');

// C. 5/4/4. Tied second and third in the first pool, playoff, two bracket byes.
$tables=$lengths=[];
foreach (P::assign(range(1,13),3,'rating') as $ids) {
    [$rows,,,$rounds]=playGroup($ids,'rr',[],[4,7]);
    $tables[]=$rows;
    $lengths[]=$rounds;
}
checkPhase($lengths===[5,3,3],'Independent lengths');
$next=P::transition($tables,2,'ko');
checkPhase($next['ties']===[['group'=>0,'rank'=>2,'ids'=>[4,7]]] && !$next['groups'],'C no technical tiebreak');
$unaffected=P::transition($tables,3,'final');
checkPhase(!$unaffected['ties'] && count($unaffected['qualified'])===9,'Both tied entrants qualify for RR');
$order3=$contests=[];
while (count($contests)<10) {
    $duel=P::playoff([4,7,10],$contests);
    if (isset($duel['ids'])) { $order3=$duel['ids']; break; }
    [$a,$b]=$duel['pair'];
    $contests[]=game112($a,$b,$a>$b?'white':'black');
}
checkPhase($order3===[10,7,4],'Three-way playoff orders all ranks');
phaseReject(fn()=>P::transition($tables,2,'ko',[[2=>[4,4]]]));
$duel=P::playoff([4,7],[game112(4,7,'draw')]);
checkPhase($duel['pair']===[7,4],'Playoff reversal');
$order=P::playoff([4,7],[game112(4,7,'draw'),game112(7,4,'white')])['ids'];
$next=P::transition($tables,2,'ko',[[2=>$order]]);
checkPhase(in_array(7,$next['qualified'],true) && !in_array(4,$next['qualified'],true),'Playoff decides qualification');
$seeds=$next['groups'][0];
[$final,$games]=playBracket($seeds,6,2);
$overall=P::overall($tables,[$final]);
checkPhase(count($overall)===13,'C overall');
checkPhase(array_slice(array_column($overall,'rank'),6)===[7,7,7,10,10,10,13],'Playoff loser joins third-placed cohort');
$games[1]->result=$games[1]->result==='white'?'black':'white';
for ($i=0;$i<2;$i++) phaseReject(fn()=>P::knockout($seeds,$players,$games,true));
echo "Phase simulations A, B and C passed.\n";
