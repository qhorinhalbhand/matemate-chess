<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;
require_once __DIR__.'/PhaseEngine.php';

/** One tournament lock, one result ledger. Round IDs identify independent group streams. */
trait PhaseOperations
{
    private static function phaseGuard(bool $ok): void
    {
        if (!$ok) throw new \RuntimeException(Text::_('COM_MATEMATE_PHASE_INVALID'));
    }

    public static function phaseEligible(object $t): bool
    {
        return $t->format==='single_swiss' && in_array($t->discipline,['classic','rapid','blitz'],true)
            && !StrictRules::active($t) && empty($t->ko_plan) && empty($t->archived)
            && in_array($t->status,['planned','active'],true);
    }

    public static function phaseRevision(object $t): string
    {
        return hash('sha256',json_encode([$t->phase_plan??null,array_column(self::tournamentPlayers((int)$t->id,$t),'player_id')],JSON_THROW_ON_ERROR));
    }

    public static function phaseState(object $t): array
    {
        $tid=(int)$t->id;
        $plan=json_decode($t->phase_plan,true,64,JSON_THROW_ON_ERROR);
        $people=array_column(self::tournamentPlayers($tid),null,'player_id');
        $games=$byes=$prelim=$play=$pool=$final=$carried=[];
        foreach (self::singleGames($tid) as $game) {
            $r=$plan['map'][$game->round_id];
            $game->round_no=$r['local'];
            $games[$game->round_id][]=$game;
            if ($r['stage']==='pool') $prelim[]=$game;
            if ($r['stage']==='tie') $play[$r['group']][$r['rank']][]=$game;
            else $streams[$r['stage']][$r['group']][]=$game;
        }
        foreach ($plan['map'] as $r) foreach ($r['byes'] as $id) {
            $byes[$r['stage']][$r['group']][$id]=($byes[$r['stage']][$r['group']][$id]??0)+1;
        }
        $ready=$plan['started'];
        foreach ($plan['pools'] as $i=>$ids) {
            $pool[$i]=PhaseEngine::group($ids,$people,$streams['pool'][$i]??[],$byes['pool'][$i]??[],
                $plan['system'],$plan['short'][$i]??$plan['swiss'],$plan['criteria']);
            $ready=$ready && $pool[$i]['complete'];
        }
        $tables=array_column($pool,'rows');
        $transition=null;
        $decisions=$plan['decisions'];
        if ($ready) {
            $transition=PhaseEngine::transition($tables,$plan['quota'],$plan['mode'],$decisions);
            foreach ($transition['ties'] as $tie) {
                ['group'=>$i,'rank'=>$rank,'ids'=>$ids]=$tie;
                $p=PhaseEngine::playoff($ids,$play[$i][$rank]??[]);
                if (isset($p['ids'])) $decisions[$i][$rank]=$p['ids'];
                else $pending[$i][$rank]=$p['pair'];
            }
            $transition=PhaseEngine::transition($tables,$plan['quota'],$plan['mode'],$decisions);
            $transition['pending']=$pending??[];
        }
        $complete=(bool)$plan['finals'];
        foreach ($plan['finals'] as $i=>$ids) {
            $actual=$streams['final'][$i]??[];
            $carried[$i]=PhaseEngine::carry($ids,$prelim,$plan['carry']);
            $final[$i]=$plan['mode']==='ko'
                ?PhaseEngine::knockout($ids,$people,$actual,$plan['bronze'])
                :PhaseEngine::group($ids,$people,$actual,[],$plan['system']==='double' && $plan['carry']==='all'?'double':'rr',0,$plan['last'],$carried[$i]);
            $complete=$complete && $final[$i]['complete'];
        }
        $rows=PhaseEngine::overall($tables,array_column($final,'rows'));
        return compact('plan','pool','final','transition','complete','rows','games','decisions','carried','play');
    }

    private static function phasePreview(object $t,array $data): array
    {
        $people=self::tournamentPlayers((int)$t->id,$t);
        $ids=array_column($people,'player_id');
        $n=(int)($data['count']??0);
        $mode=$data['mode']??'';
        $system=$data['system']??'';
        $method=$data['method']??'';
        $swiss=(int)($data['swiss']??3);
        $bronze=!empty($data['bronze']);
        $carry=$mode==='ko'?'none':($data['carry']??'none');
        self::phaseGuard($n>=2 && $n<=64 && count($ids)===count(self::activeParticipants((int)$t->id))
            && in_array($mode,['final','ko','placement','split'],true) && in_array($system,['rr','double','swiss'],true)
            && in_array($carry,['none','first','all'],true) && $swiss>=1 && $swiss<=99);
        $pools=PhaseEngine::assign($ids,$n,$method,$data['manual']??[]);
        $criteria=Ranking::config($t)['active'];
        $last=array_values(array_filter($data['last']??[]));
        $last=$last?Ranking::validate($t,$last,[])['active']:$criteria;
        $limit=0;
        foreach ($pools as $i=>$members) {
            $label=trim(strip_tags($data['labels'][$i]??''));
            $labels[]=$label===''?($i<26?chr(65+$i):(string)($i+1)):mb_substr($label,0,50);
            $q=(int)(($data['limits'][$i]??'')!==''?$data['limits'][$i]:($data['quota']??2));
            $size=count($members);
            self::phaseGuard($q>0 && $q<=$size);
            $quota[]=$q;
            $rounds=$size-1+$size%2;
            $limit+=$system==='swiss'?min($swiss,$rounds):$rounds*($system==='double'?2:1);
        }
        $qual=array_sum($quota);
        $limit+=($system==='double' && $carry==='all'?2:1)*match($mode){
            'ko'=>(int)ceil(log($qual,2)),
            'placement'=>max(array_map('count',$pools))*($n-1+$n%2),
            'split'=>count($ids),
            default=>$qual-1+$qual%2,
        };
        self::phaseGuard(count(array_unique($labels))===$n && $limit<=255);
        return compact('labels','quota','mode','system','method','swiss','bronze','carry','pools','criteria','last')
            +['map'=>[],'started'=>false,'decisions'=>[],'finals'=>[],'log'=>[]];
    }

    private static function phaseSave(int $tid,array $plan,int $user,string $op,array $details=[]): void
    {
        $date=Factory::getDate()->toSql();
        $plan['log'][]=[$op,$date,$user,$details];
        $update=['id'=>$tid,'phase_plan'=>json_encode($plan,JSON_THROW_ON_ERROR),'modified'=>$date];
        if ($plan['started']) $update+=['status'=>'active','rounds'=>max(1,count($plan['map']))];
        self::update('tournaments',(object)$update);
    }

    /** Controller checks task rights and token before entering the transaction. */
    public static function phaseAction(int $tid,int $user,array $data,bool $public=false): void
    {
        self::transactional(static function() use($tid,$user,$data,$public) {
            $t=self::lockTournament($tid);
            self::phaseGuard(self::phaseEligible($t) && (!$public || $t->published)
                && self::phaseRevision($t)===($data['revision']??null));
            $op=$data['op']??'';
            $rounds=self::rounds($tid);
            $plan=json_decode(($t->phase_plan??'')?:'[]',true,64,JSON_THROW_ON_ERROR);
            $i=(int)($data['group']??-1);
            $rank=(int)($data['rank']??0);
            $details=[];
            if ($op==='preview') {
                self::phaseGuard(!$rounds && empty($plan['started']));
                $plan=self::phasePreview($t,$data);
            } elseif ($op==='cancel') {
                self::phaseGuard(!$rounds && $plan && !$plan['started']);
                self::update('tournaments',(object)['id'=>$tid,'phase_plan'=>'']);
                return;
            } elseif ($op==='start') {
                self::phaseGuard(!$rounds && $plan && !$plan['started'] && (!PlayingDays::incomplete($t)||!empty($data['confirm'])));
                ModernRatings::freeze($t);
                $plan['started']=true;
            } else {
                self::phaseGuard(!empty($plan['started']));
                $state=self::phaseState($t);
                $tr=$state['transition'];
                $stage=$plan['finals']?'final':'pool';
                if ($op==='shorten') {
                    self::phaseGuard($stage==='pool' && !empty($state['pool'][$i]['blocked']) && !empty($data['confirm']));
                    $plan['short'][$i]=count(array_filter($plan['map'],fn($r)=>$r['group']===$i && $r['stage']==='pool'));
                    self::phaseGuard($plan['short'][$i]>0);
                    $details=[$i,$plan['short'][$i]];
                } elseif ($op==='advance') {
                    self::phaseGuard($stage==='pool' && !empty($tr['groups']) && !$tr['ties']);
                    $plan['finals']=$tr['groups'];
                    if (isset($data['order'])) {
                        self::phaseGuard($plan['mode']==='ko');
                        $plan['finals'][0]=self::phaseOrder($plan['finals'][0],$data['order']);
                    }
                    $details=$plan['finals'];
                } elseif ($op==='revert') {
                    self::phaseGuard($stage==='final' && !in_array('final',array_column($plan['map'],'stage'),true) && !empty($data['confirm']));
                    $plan['finals']=[];
                } elseif ($op==='undo') {
                    $rid=(int)($data['round']??0);
                    $r=$plan['map'][$rid]??null;
                    self::phaseGuard($r && !empty($data['confirm']) && !array_filter($state['games'][$rid]??[],fn($g)=>$g->result!==null));
                    self::phaseIndependent($plan,$r);
                    foreach (['single_games','individual_byes','rounds'] as $table) {
                        $col=$table==='rounds'?'id':'round_id';
                        self::db()->setQuery("DELETE FROM #__matemate_$table WHERE tournament_id=$tid AND $col=$rid")->execute();
                    }
                    unset($plan['map'][$rid]);
                    $details=[$rid,$r];
                } elseif ($op==='decide') {
                    $reason=mb_substr(trim(strip_tags($data['reason']??'')),0,400);
                    self::phaseGuard($stage==='pool' && $reason!=='' && isset($tr['pending'][$i][$rank]) && empty($state['play'][$i][$rank]));
                    foreach ($tr['ties'] as $tie) if ($tie['group']===$i && $tie['rank']===$rank) {
                        $plan['decisions'][$i][$rank]=self::phaseOrder($tie['ids'],$data['order']??[]);
                    }
                    $details=[$i,$rank,$reason,$plan['decisions'][$i][$rank]];
                } else {
                    if ($op==='play') {
                        self::phaseGuard($stage==='pool' && isset($tr['pending'][$i][$rank]));
                        $stage='tie';
                        $draw=['pairs'=>[$tr['pending'][$i][$rank]]];
                    } else {
                        self::phaseGuard($op==='next' && isset($state[$stage][$i]['next']));
                        $draw=$state[$stage][$i]['next'];
                        $rank=0;
                    }
                    $local=1;
                    foreach ($plan['map'] as $r) if ($r['stage']===$stage && $r['group']===$i && $r['rank']===$rank) ++$local;
                    $group=$i;
                    $places=$draw['places']??[];
                    $byes=$draw['byes']??array_values(array_filter([$draw['bye']??0]));
                    $number=1+max([0,...array_column($rounds,'round_no')]);
                    self::phaseGuard($number<=255 && !empty($draw['pairs']));
                    $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$number,'status'=>'open','created'=>Factory::getDate()->toSql()]);
                    $plan['map'][$rid]=compact('stage','group','local','rank','places','byes');
                    foreach ($draw['pairs'] as $j=>[$w,$b]) self::insert('single_games',(object)[
                        'tournament_id'=>$tid,'round_id'=>$rid,'board_no'=>$j+1,'white_id'=>$w,'black_id'=>$b]);
                    foreach ($byes as $id) self::insert('individual_byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'player_id'=>$id]);
                    $details=[$rid,$plan['map'][$rid]];
                }
            }
            self::phaseSave($tid,$plan,$user,$op,$details);
        });
    }

    private static function phaseOrder(array $ids,array $order): array
    {
        $values=array_map('intval',array_values($order));
        self::phaseGuard(count($ids)===count($values) && !array_diff($ids,$values));
        return $values;
    }

    /** Require explicit undo of dependent draws, never delete a played game. */
    private static function phaseIndependent(array $plan,array $r): void
    {
        if ($r['stage']!=='final') self::phaseGuard(!$plan['finals']);
        foreach ($plan['map'] as $other) {
            if ($other['group']!==$r['group']) continue;
            if ($r['stage']==='pool') self::phaseGuard($other['stage']!=='tie');
            if ($other['stage']===$r['stage'] && $other['rank']===$r['rank']) self::phaseGuard($other['local']<=$r['local']);
        }
    }

    private static function phaseCorrection(object $t,object $game,string $result,string $expected,int $user,bool $historical,array $options): void
    {
        $plan=json_decode($t->phase_plan,true,64,JSON_THROW_ON_ERROR);
        $r=$plan['map'][$game->round_id];
        self::phaseGuard(!$t->archived && $result!=='assign' && ($result!=='double_forfeit' ||
            ($r['stage']!=='tie' && !($r['stage']==='final' && $plan['mode']==='ko'))));
        if ($game->result===null) return;
        $reason=mb_substr(trim(strip_tags($options['reason']??'')),0,400);
        self::phaseGuard($historical && !empty($options['confirm']) && $reason!=='' && $expected===$game->result);
        self::phaseIndependent($plan,$r);
        if ($r['stage']==='pool') unset($plan['decisions'][$r['group']]);
        self::phaseSave((int)$t->id,$plan,$user,'correct',[$game->id,$expected,$result,$reason]);
    }
}
