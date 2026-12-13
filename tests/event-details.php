<?php
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key) {
            $strings = parse_ini_file(__DIR__.'/../com_matemate/language/de-DE/com_matemate.ini',false,INI_SCANNER_RAW);
            return $strings[$key] ?? $key;
        }
    }
}
namespace {
    use MateMate\Component\MateMate\Administrator\Shared\EventDetails as E;
    use MateMate\Component\MateMate\Administrator\Shared\PrizeEngine as P;
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
    function expect(bool $ok): void { if (!$ok) throw new RuntimeException('Unexpected event details'); }
    require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
    $renderer = new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
    $fields = new ReflectionMethod($renderer, 'eventFields');
    foreach (['tandem'=>'5+0','rapid'=>'15+10','classic'=>'90/40 + 30/Rest + 30 s','blitz'=>'3+2','960'=>'10+5'] as $discipline=>$example) {
        $event = (object)['id'=>5,'event_date'=>'2026-03-10','event_time'=>'13:45','time_control'=>'A & B'];
        $form = $fields->invoke($renderer, (string)$discipline, $event);
        expect(str_contains($form,'value="13:45"') && str_contains($form,'value="A &amp; B"'));
        expect(str_contains($form,$example) && substr_count($form,'<option') >= 1);
    }
    expect(str_contains($fields->invoke($renderer,"opening",$event),"90+30"));
    $single = (new ReflectionMethod($renderer,'eventFields'))->invoke($renderer,'single',(object)['event_date'=>'2026-12-09','id'=>1]);
    expect(str_contains($single,'data-discipline="960"') && str_contains($single,'data-discipline="classic"'));
    foreach (['u1'=>['u1_year'=>2010], 'o1'=>['o1_age'=>60]] as $key=>$limit) {
        $people = [(object)['id'=>1,'birth_year'=>$key==='u1'?2011:1945,'age_prizes'=>0],
                   (object)['id'=>2,'birth_year'=>$key==='u1'?2011:1945]];
        expect(P::allocate([$key=>14]+$limit,$people,2026)[0]['player_id']===2);
    }
    $control = '90 min + 30 sek + 30 min';
    expect(E::validate('00:00',$control) === ['event_time'=>'00:00','time_control'=>$control]);
    expect(E::validate('','') === ['event_time'=>null,'time_control'=>null]);
    foreach ([['24:00',''],['12:60',''],['8:00',''],['','<script>'],['',str_repeat('x',161)]] as $args) {
        try { E::validate(...$args); throw new RuntimeException('Invalid details accepted'); }
        catch (InvalidArgumentException $expected) {}
    }
    $c=P::validate(['rank1'=>14,'rank2'=>13,'rank3'=>12,'rank1_amount'=>'50 € & Pokal','female'=>11,'rating1'=>7,'rating1_limit'=>1600]);
    $t=(object)['event_date'=>'2026-01-02','status'=>'planned','discipline'=>'rapid','prize_config'=>json_encode($c)];
    $form = (new ReflectionMethod($renderer,'prizeFields'))->invoke($renderer,$t);
    expect(str_contains($form,'name="prizes[rank1_amount]" value="50 € &amp; Pokal"') && substr_count($form,'_amount]')===14);
    $html=E::offers($t);
    expect(str_contains($html,'50 € &amp; Pokal') && str_contains($html,'Beste Spielerin') && str_contains($html,'Rapid-ELO'));
    expect(!str_contains($html,'14') && !str_contains($html,'11') && substr_count($html,'<li>')===5);
    expect(P::allocate($c,[],2026)[0]['amount']==='50 € & Pokal');
    foreach ([['invalid'], '<b>50</b>', str_repeat('ä',61)] as $amount) {
        try { P::validate(['rank1_amount'=>$amount]); throw new RuntimeException('Invalid amount accepted'); }
        catch (InvalidArgumentException $expected) {}
    }
    echo "PASS: local time, multistage control and public prize offers\n";
}
