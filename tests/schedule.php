<?php
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key) {
            static $strings;
            $strings ??= parse_ini_file(__DIR__.'/../com_matemate/language/de-DE/com_matemate.ini',false,INI_SCANNER_RAW);
            return $strings[$key] ?? $key;
        }
    }
}
namespace Joomla\CMS\Router {
    class Route {public static function _($url,$xhtml=false) {return $url;}}
}
namespace {
    use MateMate\Component\MateMate\Administrator\Shared\PlayingDays as Plan;
    use MateMate\Component\MateMate\Administrator\Shared\Schedule as Editor;
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
    if (($argv[1]??'')==='overview') {
        require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
        $renderer=new MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
        $row=['id'=>1,'event_date'=>'2027-01-08','format'=>'single_swiss','rating_mode'=>'unrated','archived'=>0,'title'=>str_repeat('GrandPrix',16)];
        echo (new ReflectionMethod($renderer,'tournamentTable'))->invoke($renderer,[
            (object)($row+['status'=>'completed','published'=>1]),
            (object)($row+['status'=>'planned','published'=>0])
        ]);
        exit;
    }
    if (($argv[1]??'')==='prizes') {
        require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
        $renderer=new MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
        echo (new ReflectionMethod($renderer,'prizeFields'))->invoke($renderer);
        exit;
    }
    if (($argv[1]??'')==='form') {echo Plan::fields(null); exit;}
    function verify(bool $ok, string $test): void {if (!$ok) throw new RuntimeException($test);}
    function reject(callable $fn): void {
        try {$fn();} catch (InvalidArgumentException $expected) {return;}
        throw new RuntimeException('Invalid schedule accepted');
    }
    if (($argv[1]??'')==='roundtrip') {
        $record=Plan::validate('2027-01-08',stream_get_contents(STDIN));
        echo Plan::fields((object)($record+['format'=>'single_swiss','status'=>'planned','rounds'=>6]));
        exit;
    }
    foreach ([
        ['2027-01-08','19:15',270,'2027-01-08 23:45'],
        ['2027-01-08','19:15',285,'2027-01-09 00:00'],
        ['2027-01-08','19:15',300,'2027-01-09 00:15'],
        ['2027-01-08','19:00',420,'2027-01-09 02:00'],
        ['2027-12-31','23:30',90,'2028-01-01 01:00'],
        ['2027-03-28','01:30',90,'2027-03-28 04:00'],
        ['2027-10-31','01:30',150,'2027-10-31 03:00']
    ] as [$date,$time,$minutes,$expected]) {
        $input=['date'=>$date,'times'=>[$time],'durations'=>[$minutes]];
        $record=(object)(Plan::validate($date,json_encode(['days'=>[$input]]))+['id'=>9,'status'=>'planned','format'=>'single_swiss','rounds'=>1,'title'=>'Night']);
        $day=Editor::read($record)[0];
        verify(($day['durations']??[])===[$minutes],'persist round duration');
        $end=Editor::roundEnd($day,0);
        verify($end->format('Y-m-d H:i')===$expected,'calendar end '.$expected);
        verify(str_contains(Plan::summary($record),substr($expected,11)),'summary end');
        $ics=Editor::calendar($record,1,fn($n)=>'Round '.$n,'Europe/Berlin');
        verify(str_contains($ics,'DTEND:'.gmdate('Ymd\THis\Z',$end->getTimestamp())),'ICS end');
        $copy=$day;
        $copy['durations'][0]++;
        reject(fn()=>Editor::protect([$day],[$copy],[1=>'started']));
    }
    $registration=(object)['event_date'=>'2027-03-28','event_time'=>'01:30','registration_minutes'=>90];
    verify(\MateMate\Component\MateMate\Administrator\Shared\EventDetails::start($registration)->format('H:i')==='04:00','registration DST');
    foreach (['2027-03-28','2027-10-31'] as $date) {
        reject(fn()=>Plan::validate($date,json_encode(['days'=>[['date'=>$date,'times'=>['02:15']]]])));
    }
    foreach ([-1,0,1441,'90',true,1.5] as $len) {
        reject(fn()=>Plan::validate($date,json_encode(['days'=>[['date'=>$date,'times'=>['10:00'],'durations'=>[$len]]]])));
    }
    reject(fn()=>Plan::validate('2027-01-08',json_encode(['days'=>[
        ['date'=>'2027-01-08','times'=>['19:15'],'durations'=>[300]],
        ['date'=>'2027-01-09','times'=>['00:05']]
    ]])));
    $start='2027-01-15';
    $rc2="15-01-2027 2 09:00 -\n16-01-2027 3 10:00\n17-01-2027 2";
    $t=(object)(['status'=>'planned','format'=>'single_swiss','rounds'=>6,'event_date'=>$start]+Plan::validate($start,$rc2));
    if (($argv[1]??'')==='saved') {echo Plan::fields($t); exit;}
    $days=Editor::read($t);
    $encode=fn($days)=>json_encode(['days'=>$days],JSON_THROW_ON_ERROR);
    $save=fn($days)=>Plan::validate($start,$encode($days),$t);
    verify(count($days)===3 && $days[1]['times']===['10:00','',''],'decode');
    verify(Plan::lines((object)$save($days))===$rc2,'lossless round trip');
    verify(!str_contains(Plan::fields($t),'<textarea'),'graphical form');
    $days[0]['internal']='PRIVATE';
    $days[0]['note']='A & B';
    $days[0]['events']=[['name'=>'Break','time'=>'09:30','end'=>'09:45'],['name'=>'PRIVATE','internal'=>true]];
    $days[1]['date']='';
    $edited=(object)($save($days)+(array)$t);
    $html=Plan::summary($edited);
    verify(str_contains($html,'A &amp; B') && str_contains($html,'Break') && !str_contains($html,'PRIVATE'),'visibility');
    verify(Plan::incomplete($edited) && Plan::plan($edited)['unused']===1,'undated and surplus');
    foreach (['2027-02-31',$start,'2027-01-18'] as $date) {
        $copy=$days; $copy[1]['date']=$date; reject(fn()=>$save($copy));
    }
    foreach (['20:60','24:00','08:30','09:00'] as $time) {
        $copy=$days; $copy[0]['times'][1]=$time; reject(fn()=>$save($copy));
    }
    reject(fn()=>$save([['date'=>$start,'times'=>array_fill(0,256,'')]]));
    $changed=$days; $changed[0]['times'][0]='08:00';
    reject(fn()=>Editor::protect($days,$changed,[1=>'done']));
    Editor::protect($days,$changed,[1=>'drawn']);
    $edited->title='Test, Open';
    $edited->id=12;
    $ics=Editor::calendar($edited,6,fn($n)=>'Round '.$n,'Europe/Berlin');
    verify(str_contains($ics,'DTSTART:20270115T080000Z') && str_contains($ics,'DTEND:20270115T084500Z')
        && !str_contains($ics,'PRIVATE') && str_contains($ics,'Test\, Open') && !str_contains($ics,'10:00'),'public ICS');
    echo "PASS: RC2 migration, graphical form, unknown times and dates, visibility, validation and historical locks\n";
}
