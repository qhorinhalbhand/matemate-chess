<?php
namespace Joomla\CMS\Language {
    class Text { public static function _($key) { return $key; } }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    class DrawScores { public static function label($round,$id) { return " ($id)"; } }
    class MateMateService {
        public static int $loads=0;
        public static function db() { return new self(); }
        public function setQuery($query) { return $this; }
        public function loadRow() { return [1]; }
        public static function tournament($id) {
            return (object)['id'=>$id,'published'=>0,'status'=>'running','nickname_only'=>2,'title'=>'Test','rounds'=>3,'time_control'=>'5+3'];
        }
        public static function rounds($id) {
            return [(object)['id'=>1,'round_no'=>1,'status'=>'open','phase'=>'running']];
        }
        public static function tournamentPlayers($id,$t) {
            self::$loads++;
            return [(object)['id'=>1,'player_id'=>1,'snapshot_first'=>'Alex','snapshot_last'=>'Test','snapshot_nickname'=>'A'],
                (object)['id'=>2,'player_id'=>2,'snapshot_first'=>'Sam','snapshot_last'=>'Private','snapshot_nickname'=>'Secret',
                    'public_visibility'=>'first','public_first_name'=>'Sam','birth_date'=>'2000-01-01']];
        }
        public static function isSingle($t) { return true; }
        public static function singleGames($id) {
            return [(object)['round_id'=>1,'board_no'=>2,'white_id'=>1,'black_id'=>2,'result'=>'white','reported_by'=>7123]];
        }
        public static function individualByes($id) { return []; }
        public static function visibleStandings($id) {
            return [(object)['rank'=>1,'player'=>(object)['player_id'=>1],'points'=>1]];
        }
    }
}
namespace {
    use MateMate\Component\MateMate\Site\Service\Presentation;
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/TournamentRules.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/BergerSchedule.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/PublicIdentity.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/SingleEngine.php';
    require __DIR__.'/../com_matemate/site/src/Service/Presentation.php';

    function check(bool $ok, string $test): void {
        if (!$ok) throw new RuntimeException($test);
        echo "PASS: $test\n";
    }
    $user = new class {
        public int $id = 123;
        public bool $guest = false;
        public array $rights = [];
        public function authorise($action,$asset) { return $asset==='com_matemate' && in_array($action,$this->rights,true); }
    };
    foreach ([[],['matemate.report'],['core.manage']] as $rights) {
        $user->rights=$rights;
        foreach ([false,true] as $live) {
            try {
                Presentation::response($user,42,$live,null);
                throw new RuntimeException('Unexpected access');
            } catch (RuntimeException $e) {
                check($e->getCode()===403,'ACL before tournament lookup '.($live?'poll':'page'));
            }
        }
    }
    foreach ([['matemate.run'],['matemate.organize'],['core.manage','core.edit'],['core.admin']] as $rights) {
        $user->rights=$rights;
        check(Presentation::allowed($user),'director or administrator');
    }
    $input=new class {
        public string $revision='';
        public function getInt($key,$default=0) { return $default; }
        public function getCmd($key,$default='') { return $key==='mode'?'combined':$this->revision; }
    };
    $json=Presentation::response($user,42,true,$input);
    $feed=json_decode($json,true,512,JSON_THROW_ON_ERROR);
    check($feed['panels'][0]['rows'][0]===[2,'Alex Test (1)','Sam (2)','1:0'],'authorized unpublished pairings with privacy and scores');
    check($feed['panels'][1]['rows'][0]===[1,'Alex Test',1],'combined standings');
    check(!preg_match('/Private|Secret|7123|2000-01-01/',$json),'no personal or reporting metadata');
    $input->revision=$feed['revision'];
    check(Presentation::response($user,42,true,$input)==='{}' && \MateMate\Component\MateMate\Administrator\Shared\MateMateService::$loads===1,'skip unchanged snapshot');
    $user->guest=true;
    check(!Presentation::allowed($user),'guest denied');
    $t=(object)['status'=>'running'];
    $one=(object)['round_no'=>1,'phase'=>'running','status'=>'open'];
    $two=(object)['round_no'=>2,'phase'=>'draft','status'=>'open'];
    check(Presentation::selectRound($t,[$one,$two],0)===$one,'ignore draft');
    check(!Presentation::selectRound($t,[$one,$two],2),'reject draft by number');
    check(Presentation::automatic($t,$one)==='pairs','live pairings');
    $one->phase='ended';
    check(Presentation::automatic($t,$one)==='standings','between rounds');
    $two->phase='published';
    check(Presentation::selectRound($t,[$one,$two],0)===$two,'follow publication');
    $t->rr_start_order='[1,2]';
    $one->phase='published';
    check(Presentation::selectRound($t,[$one,$two],0)===$one,'first open scheduled round');
    $t->status='completed';
    check(Presentation::automatic($t,$two)==='final','automatic prizes');
}
