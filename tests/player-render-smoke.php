<?php
namespace Joomla\CMS\Language { class Text {public static function _($key){return $key;}} }
namespace Joomla\CMS\Component {
    class ComponentHelper {
        public static array $navigation=[];
        public static function getParams($component) {
            return new class {
                public function get($key,$default=null) { if (isset(ComponentHelper::$navigation[$key])) return ComponentHelper::$navigation[$key]; return $key==='initial_chess960_fixed'?1250:$default; }
            };
        }
    }
}
/** Executes the real administrator player renderer with a tiny Joomla/DB test double. */
namespace Joomla\CMS {
    class Factory {
        public static bool $admin=true;
        public static array $query=[];
        public static function getApplication(){return new class {
        function getInput(){return new class {
            function getCmd($key,$default=null){return $default;}
            function getString($key,$default=null){return $default;}
            function getInt($key,$default=null){return Factory::$query[$key]??$default;}
        };}
        function getDocument(){return new class {function getWebAssetManager(){return $this;} function registerAndUseScript(...$args){} function registerAndUseStyle(...$args){}};}
        function getIdentity(){return new class {function authorise($a,$c){return Factory::$admin || $a!=="core.admin";}};}
    };} }
}
namespace Joomla\CMS\HTML { class HTMLHelper {public static function _($name){return '<input type="hidden" name="test-token" value="1">';}} }
namespace Joomla\CMS\Router { class Route {public static function _($url,$x=true){return $url;}} }
namespace Joomla\CMS\Uri { class Uri {public static function root($x=false){return '';}} }
namespace MateMate\Component\MateMate\Administrator\Shared {
    class ModernRatings {
        public static function states(array $ids):array {
            return [1=>['openskill'=>self::state(1,'openskill'),'glicko2'=>self::state(1,'glicko2')]];
        }
        public static function state(int $id,string $system):array {
            return ['rating'=>$system==='openskill'?2200.136:1654.7,'uncertainty'=>120,'provisional'=>$system==='glicko2',
                'played'=>12,'last_played'=>'2026-09-11','mu'=>42.5,'sigma'=>3,'rd'=>120,'volatility'=>0.06];
        }
        public static function history(int $id,bool $public):array {
            return [(object)['title'=>$public?'Public':'<Private>','system'=>'glicko2','algorithm'=>'glicko-test',
                'before_state'=>'{"rating":1600,"uncertainty":140}','after_state'=>'{"rating":1654.7,"uncertainty":120}',
                'games'=>3,'created'=>'2026-09-11','tournament_id'=>9]];
        }
    }
    class MateMateService {
        public static function db(){return new class {
            private string $sql;
            public function setQuery($sql){$this->sql=$sql;return $this;}
            public function loadColumn(){if ($this->sql==='SELECT id FROM #__matemate_members') return [1]; throw new \LogicException($this->sql);}
            public function loadObjectList(){
                if (str_contains($this->sql,'FROM #__matemate_catalog_status')) return [];
                if (str_contains($this->sql,'FROM #__matemate_players')) return MateMateService::players();
                if (str_contains($this->sql,'FROM #__matemate_catalog_links') || str_contains($this->sql,'FROM #__matemate_external_history')) return [];
                throw new \LogicException($this->sql);
            }
        };}
        public static function h($x){return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');}
        public static function players($active=false){return [(object)['id'=>1,'membership_status'=>'unknown','first_name'=>'Test','last_name'=>'Spieler','nickname'=>'<script>','dwz'=>1842,'tandem_elo'=>'2200.00','active'=>1]];}
        public static function playerGameStats($id,$public){return array_fill_keys(['tandem','classic','rapid','blitz','960','opening'],['events'=>0,'played'=>0,'wins'=>0,'draws'=>0,'losses'=>0]);}
        public static function playerRatingStats($p){return ['chess960'=>['peak'=>1820,'played'=>3,'wins'=>1,'losses'=>1,'draws'=>1],'peak'=>2400,'played'=>31,'wins'=>20,'losses'=>11,'k'=>24,'status'=>'Etabliert'];}
        public static function player($id){return self::players()[0];}
    }
}
namespace {
    define('_JEXEC',1);
    require_once __DIR__.'/../com_matemate/admin/src/Shared/PlayerSearch.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/RatingEngine.php';
    require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
    $renderer=new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
    $html=$renderer->render('players',1);
    \Joomla\CMS\Factory::$query=['duplicate'=>0];
    $zero=$renderer->render('players',1);
    \Joomla\CMS\Factory::$admin=false;
    \Joomla\CMS\Factory::$query=['duplicate'=>2];
    $limited=$renderer->render('players',1);
    \Joomla\CMS\Factory::$query=[];
    require __DIR__.'/../com_matemate/site/src/Service/SiteRenderer.php';
    $site=new \MateMate\Component\MateMate\Site\Service\SiteRenderer();
    $tabs=new \ReflectionMethod($site,'overviewTabs');
    foreach ([['auto',[],4],['off',[],0],['custom',[],0],['custom',['archive'],1]] as [$mode,$items,$count]) {
        \Joomla\CMS\Component\ComponentHelper::$navigation=['tabs_mode'=>$mode,'tabs_items'=>$items];
        $links=$tabs->invoke($site,'archive');
        if (substr_count($links,'<a ')!==$count || (!$count && $links!==''))
            throw new \RuntimeException("Navigation $mode");
    }
    \Joomla\CMS\Component\ComponentHelper::$navigation=[];

    $directory=(new ReflectionMethod($site,'directory'))->invoke($site,true);
    $new = $renderer->render('players');
    $checks=[
        'admin can compare without a duplicate or with zero'=>str_contains($html,'name="duplicate"') && $zero===$html,
        'restricted user cannot compare'=>str_contains($limited,'name="public_visibility"') && !str_contains($limited,'name="duplicate"'),
        'visibility selectors share a responsive row'=>str_contains($html,'matemate-player-visibility'),
        'visibility revision only when editing'=>preg_match('/name="visibility_revision" value="[a-f0-9]{64}"/',$html) && !str_contains($new,'name="visibility_revision"'),
        'independent public settings'=>str_contains($html,'name="show_directory"') && str_contains($html,'name="show_ranking"'),
        'visibility filters and bulk'=>str_contains($new,'data-filter="directory"') && str_contains($new,'data-filter="ranking"') && str_contains($new,'name="visibility[1]"'),
        'independent defaults for new players'=>str_contains($new,'name="original_tandem_elo" value="1200"')
            && str_contains($new,'name="chess960_elo" type="number" value=""')
            && str_contains($new,'aria-describedby="estimate-960"')
            && !str_contains($new,'name="original_chess960_elo"'),
        'Chess960 peak and draws'=>str_contains($html,'1820')&&str_contains($html,'COM_MATEMATE_PROFILE_DRAWS'),
        'ranking filter controls'=>str_contains($directory,'name="mm_age"')&&str_contains($directory,'name="mm_regular"'),
        'aligned labelled player flags'=>str_contains($html,'class="form-check-input" type="checkbox" name="age_prizes"') && str_contains($html,'class="form-check-label" for="age_prizes"') && str_contains($html,'class="form-check-input" type="checkbox" name="active"'),
        'privacy selector defaults full'=>str_contains($html,'name="public_visibility"') && str_contains($html,'value="full" selected'),
        'independent ranking tables and provisional marker'=>str_contains($directory,'Chess960-ELO') && str_contains($directory,'1655?') && !str_contains($directory,'2200?'),
        'deliberate uncertainty resets'=>str_contains($html,'name="reset_tandem"') && str_contains($html,'name="reset_chess960"') && !str_contains($html,'name="reset_tandem" checked'),
        'model details and escaped history'=>str_contains($html,'42.5') && str_contains($html,'0.06') && str_contains($html,'&lt;Private&gt;') && str_contains($html,'glicko-test'),
        'modern modes labelled'=>str_contains(\MateMate\Component\MateMate\Administrator\Shared\RatingEngine::modeLabel('glicko2'),'Chess960-ELO'),
        'profile status and source filters'=>str_contains($html,'data-filter="membership"') && str_contains($html,'data-dsb="unlinked"')
            && str_contains($html,'data-filter="fide"') && str_contains($html,'name="permit_status"') && !str_contains($html,'name="eligible_from"') && str_contains($html,'name="joined_on"'),
        'live player filters'=>str_contains($html,'data-picker="players"') && str_contains($html,'data-filter="age"') && str_contains($html,'data-player="1"'),
        'whole-number Elo in player table'=>str_contains($html,'<td>2200</td>'),
        'integer Elo in edit field'=>str_contains($html,'value="2200"'),
        'nickname escaped'=>str_contains($html,'&lt;script&gt;') && !str_contains($html,'<script>'),
        'player experience statistics'=>str_contains($html,'COM_MATEMATE_RATED_GAMES') && str_contains($html,'COM_MATEMATE_ESTABLISHED') && str_contains($html,'2400'),
        'player list uses full width and collapsible form'=>str_contains($html,'matemate-player-fields') && str_contains($html,'matemate-player-list') && str_contains($html,'<details class="matemate-player-editor" open>') && str_contains($renderer->render('players'),'<details class="matemate-player-editor">'),
        'primary actions use solid buttons'=>!str_contains($limited,'btn-outline-primary') && str_contains($limited,'btn-primary'),
    ];
    define('JPATH_ROOT',__DIR__);
    $protected=$renderer->render('players');
    $checks['dormant membership respects protection even with register off']=str_contains($protected,'data-permit="" data-membership=""')
        && !str_contains($protected,'name="members[1]"') && !str_contains($renderer->render('players',1),'name="permit_status"');
    foreach($checks as $name=>$ok) echo ($ok?'PASS: ':'FAIL: ').$name."\n";
    exit(in_array(false,$checks,true)?1:0);
}
