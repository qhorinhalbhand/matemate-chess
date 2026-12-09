<?php
namespace Joomla\CMS\Language { class Text {public static function _($key){return $key;}} }
/** Executes the real administrator player renderer with a tiny Joomla/DB test double. */
namespace Joomla\CMS {
    class Factory { public static function getApplication(){return new class {
        function getDocument(){return new class {function addStyleSheet($path){}};}
        function getIdentity(){return new class {function authorise($a,$c){return true;}};}
    };} }
}
namespace Joomla\CMS\HTML { class HTMLHelper {public static function _($name){return '<input type="hidden" name="test-token" value="1">';}} }
namespace Joomla\CMS\Router { class Route {public static function _($url,$x=true){return $url;}} }
namespace Joomla\CMS\Uri { class Uri {public static function root($x=false){return '';}} }
namespace Tandem\Component\Tandem\Administrator\Shared {
    class TandemService {
        public static function h($x){return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');}
        public static function players($active=false){return [(object)['id'=>1,'first_name'=>'Test','last_name'=>'Spieler','nickname'=>'<script>','dwz'=>1842,'tandem_elo'=>'2200.00','active'=>1]];}
        public static function playerGameStats($id,$public){return array_fill_keys(['tandem','classic','rapid','blitz','960'],['events'=>0,'played'=>0,'wins'=>0,'draws'=>0,'losses'=>0]);}
        public static function playerRatingStats($p){return ['peak'=>2400,'played'=>31,'wins'=>20,'losses'=>11,'k'=>24,'status'=>'Etabliert'];}
        public static function player($id){return self::players()[0];}
    }
}
namespace {
    define('_JEXEC',1);
    require __DIR__.'/../com_tandem/admin/src/Shared/RatingEngine.php';
    require __DIR__.'/../com_tandem/admin/src/Service/AdminRenderer.php';
    $renderer=new \Tandem\Component\Tandem\Administrator\Service\AdminRenderer();
    $html=$renderer->render('players',1);
    $checks=[
        'whole-number Elo in player table'=>str_contains($html,'<td>2200</td>'),
        'integer Elo in edit field'=>str_contains($html,'value="2200"'),
        'nickname escaped'=>str_contains($html,'&lt;script&gt;') && !str_contains($html,'<script>'),
        'player experience statistics'=>str_contains($html,'Gewertete Begegnungen') && str_contains($html,'Etabliert') && str_contains($html,'2400'),
        'player list uses full width and collapsible form'=>str_contains($html,'tandem-player-fields') && str_contains($html,'tandem-player-list') && str_contains($html,'<details class="tandem-player-editor" open>') && str_contains($renderer->render('players'),'<details class="tandem-player-editor">'),
        'primary actions use solid buttons'=>!str_contains($html,'btn-outline-primary') && str_contains($html,'btn-primary'),
    ];
    foreach($checks as $name=>$ok) echo ($ok?'PASS: ':'FAIL: ').$name."\n";
    exit(in_array(false,$checks,true)?1:0);
}
