<?php
namespace Joomla\CMS\Component {
    class ComponentHelper { public static string $logo='';
        public static function getParams($component) { return new self(); }
        public function get($name,$default) { return $name==='rights_bindings'?$default:self::$logo; } }
}
namespace Joomla\CMS\Uri {
    class Uri { public static function root($pathOnly) { return '/chess'; } }
}
namespace Joomla\CMS\Language {
    class Text { public static function _($key) { return $key; } }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    class DrawScores { public static function label($round,$id) { return " ($id)"; } }
    class MateMateService {
        public static int $loads=0;
        public static string $plan='';
        public static string $status='running';
        public static array $awards=[];
        public static array $phase=[], $ko=[], $fixtures=[];
        public static function phaseState($t) { return self::$phase; }
        public static function db() { return new self(); }
        public function setQuery($query) { return $this; }
        public function loadRow() { return [1]; }
        public static function tournament($id) {
            return (object)['discipline'=>self::$plan?'960':'','opening_plan'=>self::$plan,'id'=>$id,'published'=>0,'status'=>self::$status,'prize_results'=>json_encode(self::$awards),'nickname_only'=>2,'title'=>'Test','rounds'=>3,'time_control'=>'5+3',
                'phase_plan'=>self::$phase?json_encode(self::$phase['plan']):null,'ko_plan'=>self::$ko?json_encode(self::$ko):null];
        }
        public static function rounds($id) {
            if (self::$fixtures) return array_map(static fn($g)=>(object)['id'=>$g->round_id,'round_no'=>$g->round_no,
                'status'=>$g->status??'completed','phase'=>($g->status??'')==='open'?'published':'ended'],self::$fixtures);
            return [(object)['id'=>1,'round_no'=>1,'status'=>'open','phase'=>'running'],
                (object)['id'=>2,'round_no'=>2,'status'=>'open','phase'=>'draft']];
        }
        public static function tournamentPlayers($id,$t) {
            self::$loads++;
            return [(object)['id'=>1,'player_id'=>1,'snapshot_first'=>'Alex','snapshot_last'=>'Test','snapshot_nickname'=>'A','entry_dwz'=>1950,'seed_source'=>'dwz'],
                (object)['id'=>2,'player_id'=>2,'snapshot_first'=>'Sam','snapshot_last'=>'Private','snapshot_nickname'=>'Secret',
                    'public_visibility'=>'first','public_first_name'=>'Sam','birth_date'=>'2000-01-01']];
        }
        public static function isSingle($t) { return ($t->kind??'single')==='single'; }
        public static function isDyp($t) { return ($t->kind??'')==='dyp'; }
        public static function isRandom($t) { return false; }
        public static function activeTeams($id) { return array_fill(0,8,null); }
        public static function byes($id) { return [(object)['team_id'=>3]]; }
        public static function matches($tid,$rid) {
            return [(object)['team1_id'=>1,'team2_id'=>2,'forfeit'=>0],
                    (object)['team1_id'=>2,'team2_id'=>1,'forfeit'=>0],
                    (object)['team1_id'=>4,'team2_id'=>5,'forfeit'=>1]];
        }
        public static function singleGames($id) {
            if (self::$fixtures) return self::$fixtures;
            if ($id===43) return [
                (object)['round_id'=>2,'white_id'=>1,'black_id'=>2,'result'=>'white'],
                (object)['round_id'=>2,'white_id'=>2,'black_id'=>1,'result'=>''],
                (object)['round_id'=>2,'white_id'=>3,'black_id'=>4,'result'=>'white_forfeit'],
                (object)['round_id'=>1,'white_id'=>3,'black_id'=>4,'result'=>'white']
            ];
            return [(object)['round_id'=>1,'round_no'=>1,'board_no'=>2,'white_id'=>1,'black_id'=>2,'result'=>'white','reported_by'=>7123,
                'ko_meta'=>self::$ko?'{"place":3,"stage":1,"mode":"armageddon"}':null],
                (object)['round_id'=>2,'round_no'=>2,'board_no'=>99,'white_id'=>1,'black_id'=>2,'result'=>'black']];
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
    define('JPATH_ROOT',__DIR__.'/../com_matemate/media');
    require __DIR__.'/../com_matemate/admin/src/Shared/RatingEngine.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/RatingRenderer.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/Branding.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/TournamentRules.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/BergerSchedule.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/PublicIdentity.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/SingleEngine.php';
    require __DIR__.'/../com_matemate/admin/src/Shared/ParticipantInfo.php';
    require __DIR__.'/../com_matemate/site/src/Service/Presentation.php';

    function check(bool $ok, string $test): void {
        if (!$ok) throw new RuntimeException($test);
        echo "PASS: $test\n";
    }
    $user = new class {
        public int $id = 123;
        public bool $guest = false;
        public array $rights = [], $media=[];
        public function authorise($action,$asset) { return ($asset==='com_media' && in_array($action,$this->media,true)) || $asset==='com_matemate' && in_array($action,$this->rights,true); }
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
        public string $image='', $revision='', $mode='combined';
        public function getString($key,$default='') { return $this->image; }
        public int $ratings=0;
        public function getInt($key,$default=0) { return $key==='ratings'?$this->ratings:$default; }
        public function getCmd($key,$default='') { return $key==='mode'?$this->mode:$this->revision; }
    };
    $json=Presentation::response($user,42,true,$input);
    $feed=json_decode($json,true,512,JSON_THROW_ON_ERROR);
    check($feed['panels'][0]['rows'][0]===[2,'Alex Test (1)','Sam (2)','1:0'],'authorized unpublished pairings with privacy and scores');
    check($feed['panels'][1]['rows'][0]===[1,'Alex Test',1],'combined standings');
    check(!preg_match('/Private|Secret|7123|2000-01-01/',$json),'no personal or reporting metadata');
    $input->revision=$feed['revision'];
    check(Presentation::response($user,42,true,$input)==='{}' && \MateMate\Component\MateMate\Administrator\Shared\MateMateService::$loads===1,'skip unchanged snapshot');
    $input->mode='awards';
    $panels=static fn()=>json_decode(Presentation::response($user,42,true,$input),true)['panels'];
    $service=\MateMate\Component\MateMate\Administrator\Shared\MateMateService::class;
    $input->mode='participants';
    check($panels()[0]['rows']===[[1,'Alex Test'],[2,'Sam']],'sequential participant numbers with privacy');
    $input->mode='awards';
    $input->ratings=1;
    $input->mode='participants';
    check($panels()[0]['rows']===[[1,'Alex Test','1950'],[2,'Sam','–']],'compact numeric rating without detailed source and private scores');
    $input->ratings=0;
    $input->mode='awards';
    $info=\MateMate\Component\MateMate\Administrator\Shared\ParticipantInfo::class;
    $event=(object)['id'=>42];
    $entries=array_fill(0,16,(object)['tournament_active'=>1]);
    check($info::counts($event,$entries,null)['boards']===8,'16 players need eight boards');
    $entries[]=(object)['tournament_active'=>1];
    $entries[]=(object)['tournament_active'=>0];
    $counts=$info::counts($event,$entries,null);
    check($counts['boards']===8 && $counts['byes']===1 && $counts['inactive']===1,'odd Swiss estimate excluding inactive');
    $event->kind='fixed';
    check($info::counts($event,$entries,null)['boards']===8,'eight active teams');
    $event->kind='dyp';
    check($info::counts($event,$entries,null)['boards']===8,'four DYP matches');
    $actual=$info::counts($event,$entries,(object)['id'=>2]);
    check($actual['boards']===2 && $actual['byes']===1,'one played tandem match, one forfeit and a team bye');
    check($info::counts((object)['id'=>43],$entries,(object)['id'=>2])['boards']===1,'return legs share a board and forfeits use none');
    $service::$awards=[['label'=>'Shared','player_ids'=>[1,2]],['label'=>'Open','player_id'=>null]];
    check($panels()[0]['title']==='COM_MATEMATE_SCREEN_STANDINGS','no prizes before completion');
    $service::$status='completed';
    $awards=$panels();
    check(count($awards)===1 && $awards[0]['rows']===[
        ['Shared','Alex Test',1,1],['Shared','Sam','–','–'],['Open','–','–','–']
    ],'ceremony displays frozen ties with private names and available rank and points');
    foreach (['auto','final'] as $mode) {
        $input->mode=$mode;
        check(count($panels())===2 && $panels()[0]===$awards[0],'awards before standings in '.$mode);
    }
    $service::$awards=[];
    $input->mode='awards';
    check(count($panels())===1 && $panels()[0]['title']==='COM_MATEMATE_SCREEN_FINAL','no empty ceremony');
    $logo=static fn()=>json_decode(Presentation::response($user,42,true,$input),true)['logo'];
    $base='images/branding/matemate-chess-icon-';
    \Joomla\CMS\Component\ComponentHelper::$logo=$base.'64.png';
    $input->image=$base.'128.png#joomlaImage://local-images/';
    check($logo()==='/chess/'.$base.'64.png','no custom override without Joomla media permissions');
    foreach (['core.manage','core.create'] as $permission) {
        $user->media=[$permission];
        check($logo()==='/chess/'.$base.'128.png','event media override for '.$permission);
    }
    foreach (['https://example.org/a.png','images/../logo.png','images/test.svg','images/missing.png'] as $invalid) {
        $input->image=$invalid;
        check($logo()==='','ignore unsafe or missing logo');
    }
    require_once __DIR__.'/../com_matemate/admin/src/Shared/Chess960.php';
    $service::$status='running';
    $plan=['mode'=>'round','revision'=>2,'released'=>[],'numbers'=>[1=>869]];
    $service::$plan=json_encode($plan);
    $input->mode='auto';
    $input->revision='';
    $poll=static fn()=>json_decode(Presentation::response($user,42,true,$input),true);
    $pending=$poll();
    check(isset($pending['board']['pending']) && !str_contains(json_encode($pending),'QRBBKRNN'),'pending position is private');
    $input->revision=$pending['revision'];
    $plan['released'][1]=true;
    $service::$plan=json_encode($plan);
    $released=$poll();
    check($released['revision']!==$input->revision && $released['board']['number']===869 && str_ends_with($released['board']['position'],'/QRBBKRNN'),'release alone refreshes the screen');
    $input->revision='';
    foreach(['pairs'=>1,'combined'=>2,'position'=>0,'pairs960'=>1] as $mode=>$tables) {
        $input->mode=$mode;
        $snapshot=$poll();
        check(count($snapshot['panels'])===$tables && $snapshot['board']['number']===869,'board independent of paginated tables '.$mode);
    }
    require_once __DIR__.'/../com_matemate/admin/src/Shared/Knockout.php';
    require_once __DIR__.'/../com_matemate/admin/src/Shared/KnockoutDuel.php';
    require_once __DIR__.'/../com_matemate/admin/src/Shared/DoubleElimination.php';
    require_once __DIR__.'/../com_matemate/admin/src/Shared/Qualification.php';
    require_once __DIR__.'/../com_matemate/admin/src/Shared/PairingEngine.php';
    $service::$plan='';
    $input->mode='combined';
    $service::$phase=['plan'=>['started'=>true,'labels'=>['Alfa','Beta'],'mode'=>'ko','pools'=>[[1],[2]],'finals'=>[],
        'map'=>[1=>['stage'=>'pool','group'=>1,'local'=>2,'places'=>[]]],'quota'=>[1,1]],
        'pool'=>[['rows'=>$service::visibleStandings(42)],['rows'=>[(object)['rank'=>1,'player'=>(object)['player_id'=>2],'points'=>3]]]],
        'transition'=>['qualified'=>[1,2],'ties'=>[]],'final'=>[],'complete'=>false];
    $phase=$poll();
    check(count($phase['panels'])===3 && str_contains($phase['panels'][0]['title'],'Beta'),'Local pool pairings and both standings');
    check($phase['panels'][2]['rows'][0]===[1,'✓ Sam',3] && !str_contains(json_encode($phase),'Private'),'Qualifiers use public names');
    $service::$phase['transition']=['qualified'=>[],'ties'=>[['ids'=>[2]]]];
    $input->mode='standings';
    check($poll()['panels'][1]['rows'][0][1]==='? Sam','Unresolved qualification');
    $service::$phase['plan']['started']=false;
    check(!str_contains(json_encode($poll()),'Alfa'),'Group previews are private');
    $input->mode='bracket';
    $service::$phase['plan']['started']=true;
    $service::$phase['plan']['finals']=[[1,2]];
    foreach (['draw','white'] as $i=>$result) {
        $service::$phase['plan']['map'][$i+1]=['stage'=>'final','local'=>$i+1,'group'=>0,'places'=>[1]];
        $service::$fixtures[]=(object)['id'=>$i+1,'round_no'=>$i+1,'round_id'=>$i+1,'board_no'=>1,
            'white_id'=>$i+1,'black_id'=>2-$i,'result'=>$result];
    }
    $replay=$poll()['panels'];
    check(str_contains($replay[0]['title'],'STAGE_2') && str_contains($replay[0]['title'],'DUEL_STAGE')
        && str_contains($replay[1]['title'],'STAGE_2'),'Final and reversed-colour replay');
    $input->mode='auto';
    foreach ($service::$fixtures as $i=>$fixture) {
        $service::$phase['plan']['map'][$i+1]=['stage'=>'pool','local'=>1,'group'=>$i,'places'=>[]];
        $fixture->status='open';
    }
    check(count($poll()['panels'])===4,'All open group rounds rotate with the standings');
    $service::$fixtures[1]->status='completed';
    check(count($poll()['panels'])===3,'Earlier open group remains on screen');
    $input->mode='bracket';
    $service::$phase=[];
    $service::$ko=['seeds'=>[1,2],'double'=>'reset','reseed'=>false];
    foreach (['white','black','white'] as $i=>$result) $service::$fixtures[$i]=(object)['id'=>$i+1,'round_no'=>$i+1,
        'round_id'=>$i+1,'board_no'=>1,'white_id'=>1,'black_id'=>2,'result'=>$result];
    check(array_column($poll()['panels'],'title')===['COM_MATEMATE_KO_RESET 3','COM_MATEMATE_KO_GRAND 2','COM_MATEMATE_KO_UPPER 1'],'Double elimination stages');
    $service::$fixtures=[];
    $service::$ko=['seeds'=>[1,2],'offset'=>0];
    $input->mode='bracket';
    $bracket=$poll()['panels'];
    check(count($bracket)===1 && str_contains($bracket[0]['title'],'DUEL_BRONZE') && str_contains($bracket[0]['title'],'ARMAGEDDON'),'Only published knockout games with decision stage');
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
