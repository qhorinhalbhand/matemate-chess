<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Projection only. Keep the organiser's decision separate from derived results. */
trait ScheduleLinks
{
    private static function uid(array $item, array &$used): string
    {
        $id=$item['uid']??'u'.bin2hex(random_bytes(10));
        self::check(is_string($id) && preg_match('/^(?:u[a-f0-9]{20}|d\d{1,3}(?:-e\d{1,3})?)$/D',$id) && !isset($used[$id]));
        $used[$id]=true;
        return $id;
    }

    public static function resolve(array $event,array $games,string $roundState): string
    {
        $kind=$event['kind'];
        $manual=$event['state'];
        $groups=[];
        foreach ($games as $g) {
            $key=PairingEngine::pairKey((int)$g->white_id,(int)$g->black_id);
            $groups[$key][]=$g;
        }
        $played=$open=$pending=0;
        foreach ($groups as $group) {
            if (!empty($event['duel']) && $event['duel']!==(int)$group[0]->id) continue;
            $place=KnockoutDuel::meta($group[0])['place'];
            if ($kind==='third' && $place!==3 || $kind==='placement' && $place<=1
                || $kind==='game' && $place>1 && empty($event['duel'])) continue;
            $found=false;
            foreach ($group as $i=>$g) {
                $m=KnockoutDuel::meta($g);
                if (($kind==='game' && $m['stage']!==0)
                    || ($kind==='armageddon' && ($m['mode']??'')!=='armageddon')
                    || ($kind==='tie' && (!$m['stage'] || ($m['mode']??'')==='armageddon'))
                    || (!empty($event['stage']) && $m['stage']!==$event['stage'])
                    || (!empty($event['leg']) && ($m['game']??$i+1)!==$event['leg'])) continue;
                $found=true;
                if ($g->result===null) $open++;
                else $played++;
            }
            if (!$found && $roundState!=='done' && !empty($group[0]->ko_meta)
                && !KnockoutDuel::state($group)['winner']) $pending++;
        }
        if ($played) return $open || $pending ? 'started' : 'done';
        if ($manual==='cancelled') return $manual;
        if ($open) return 'required';
        return !$pending && ($roundState==='done' || $groups) ? 'omitted' : $manual;
    }

    private static function boards(object $t): array
    {
        $single=MateMateService::isSingle($t);
        $games=$single ? MateMateService::singleGames($t->id) : MateMateService::matches($t->id);
        $plan=json_decode($t->ko_plan??'{}',true);
        $boards=$counts=[];
        foreach ($games as $g) {
            $r=(int)$g->round_no;
            if (!$single) {
                $a=(int)$g->team1_id;
                $b=(int)$g->team2_id;
                $key=PairingEngine::pairKey($a,$b);
                $leg=$counts[$r][$key]=($counts[$r][$key]??0)+1;
                $main=$plan['games']??1;
                $tie=$leg>$main;
                $meta=['game'=>$tie?$leg-$main:$leg,'games'=>$tie?($plan['tie_games']??1):$main,
                    'stage'=>(int)$tie,'place'=>$plan['places'][$r][$key]??1,'early'=>$plan['early']??false];
                $g=(object)['id'=>$g->id,'white_id'=>$a,'black_id'=>$b,'ko_meta'=>json_encode($meta),
                    'result'=>!$g->winner_team_id?null:((int)$g->winner_team_id===$a?'white':'black')];
            }
            $boards[$r][]=$g;
        }
        return $boards;
    }

    public static function linked(object $t,array $states): array
    {
        $days=self::read($t);
        if (!$states || !array_column($days,'events')) return $days;
        $boards=self::boards($t);
        $q=json_decode($t->ko_rules??'{}',true)['qual']??[];
        $childStates=null;
        foreach ($days as &$day) {
            if (empty($day['events'])) continue;
            foreach ($day['events'] as &$e) {
                $r=$e['round'];
                if (!$r) continue;
                $state=$states[$r]??'';
                $e['manual']=$e['state'];
                if ($e['kind']==='consolation') {
                    if ($childStates===null) {
                        $child=MateMateService::consolationChild((int)$t->id);
                        $childStates=$child && $child->published && !$child->archived ? self::states($child) : [];
                    }
                    if (isset($childStates[$r])) $e['state']=$childStates[$r]==='drawn'?'required':$childStates[$r];
                } elseif ($e['kind']==='playoff') {
                    if (!empty($t->ko_plan)) $e['state']=empty($q['results'])?'omitted':'done';
                    elseif ($state==='done' && str_starts_with($q['tie']??'','play_')) {
                        $play=Qualification::playoff(MateMateService::standings($t->id),$q);
                        $e['state']=isset($play['pair'])?(empty($q['results'])?'required':'started'):(empty($q['results'])?'omitted':'done');
                    }
                } elseif ($e['kind']==='reset' && $r>(int)$t->rounds) {
                    $e['state']='omitted';
                } else {
                    $e['state']=self::resolve($e,$boards[$r]??[],$state);
                }
                if ($e['manual']==='cancelled' && !in_array($e['state'],['started','done'],true)) $e['state']='cancelled';
            }
            unset($e);
        }
        return $days;
    }

    private static function conflicts(array $days,?object $t): void
    {
        $boards=$participants=[];
        if (!empty($t->id) && $t->status!=='planned' && array_column($days,'events')) {
            $boards=self::boards($t);
            foreach ($boards as $round=>$games) foreach ($games as $g) {
                $participants[$round][$g->id]=[(int)$g->white_id,(int)$g->black_id];
            }
        }
        $scheduled=[];
        foreach ($days as $day) {
            if (!$day['date']) continue;
            $busy=[];
            foreach ($day['events']??[] as $e) {
                if (!$e['time'] || !$e['round'] || $e['state']==='cancelled') continue;
                $id=$e['duel']??0;
                $round=$e['round'];
                $people=$participants[$round][$id]??[];
                if ($id && isset($boards[$round])) self::check((bool)$people,'phase');
                $key=$round.'-'.$id.'-'.(in_array($e['kind'],['third','placement','consolation'],true)?$e['kind']:'main');
                $start=$day['date'].$e['time'];
                $end=$day['date'].($e['end']?:$e['time'].':01');
                $order=match($e['kind']) {
                    'game'=>[1,0,$e['leg']??0], 'tie'=>[2,$e['stage']??0,$e['leg']??0],
                    'armageddon'=>[3,0,0], default=>[0,0,0],
                };
                foreach ($scheduled[$key]??[] as [$a,$b,$rank]) {
                    self::check(($start>=$b || $end<=$a) && (!$rank[0] || !$order[0] || $rank===$order
                        || (($rank<$order)===($a<$start))),'badtime');
                }
                $scheduled[$key][]=[$start,$end,$order];
                $tables=1;
                foreach ($busy as [$a,$b,$ids]) {
                    if ($start>=$b || $end<=$a) continue;
                    self::check(!array_intersect($people,$ids),'badtime');
                    $tables++;
                }
                if (!empty($day['capacity'])) self::check($tables<=$day['capacity'],'capacity');
                $busy[]=[$start,$end,$people];
            }
        }
    }
}

