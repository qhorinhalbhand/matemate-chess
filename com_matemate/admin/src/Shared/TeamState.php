<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

require_once __DIR__.'/TeamRounds.php';
require_once __DIR__.'/PhaseEngine.php';
require_once __DIR__.'/Knockout.php';

/** One versioned competition. Only the current round may accept input. */
final class TeamState
{
    private static function check(bool $valid): void
    {
        if (!$valid) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
    }

    public static function start(array $options): array
    {
        $cfg=array_replace([
            'groups'=>2,'quota'=>1,'system'=>'rr','boards'=>4,'lineup'=>'relative','rounds'=>5,
            'pattern'=>'alternating','seats'=>'team','custom'=>'','reverse'=>false,'points'=>[2,1,0],
            'chain'=>['berlin','manual'],'order'=>['mp','bp','bh_mp','sb_mp'],
        ],$options);
        self::check(in_array($cfg['system'],['rr','double','swiss','ko','group_ko','group_final'],true)
            && is_int($cfg['rounds']) && $cfg['rounds']>0 && $cfg['rounds']<=255
            && is_array($cfg['chain']) && $cfg['chain'] && !array_diff($cfg['chain'],['berlin','manual','replay','armageddon'])
            && array_is_list($cfg['chain']) && end($cfg['chain'])==='manual'
            && count(array_unique($cfg['chain']))===count($cfg['chain']));
        if (!empty($cfg['tandem'])) {
            $cfg=array_replace($cfg,['boards'=>1,'lineup'=>'fixed','pattern'=>'same','seats'=>'team',
                'reverse'=>false,'chain'=>['manual'],'points'=>[1,0.5,0],'order'=>['mp','bh_mp','sb_mp','direct']]);
        }
        $n=$cfg['boards'];
        $layout=TeamBoards::layout($n,$cfg['pattern'],$cfg['seats'],$cfg['reverse'],$cfg['custom']);
        TeamBoards::lineup([],$n,$cfg['lineup'],[]);
        TeamBoards::score($layout,array_fill(0,$n,null),$cfg['points']);
        Ranking::validate((object)['format'=>'team_boards'],$cfg['order'],[]);
        return ['cfg'=>$cfg,'teams'=>[],'rounds'=>[],'winner'=>null];
    }

    public static function entries(array $values,bool $keepGaps): array
    {
        $ids=[];
        self::check(array_is_list($values));
        foreach ($values as $value) {
            self::check(is_string($value));
            if (trim($value)==='') {
                if ($keepGaps) $ids[]=0;
                continue;
            }
            self::check(preg_match('/(?:^| · #)([1-9][0-9]*)$/D',trim($value),$matches)===1);
            $ids[]=(int)$matches[1];
        }
        self::check($ids!==[] || !$keepGaps);
        return $ids;
    }

    public static function copyIds(array $roster): array
    {
        $key=static fn(array $p)=>[($p['role']??'')==='reserve',(int)($p['order']??0)];
        uasort($roster,static fn($a,$b)=>$key($a)<=>$key($b));
        return array_map('intval',array_keys($roster));
    }

    public static function roster(array $s,int $id,string $name,array $ids): array
    {
        if (!empty($s['cfg']['tandem'])) self::check(count($ids)===2 && (!$s['rounds'] || ($s['teams'][$id]['ids']??null)===$ids));
        $name=trim(strip_tags($name));
        self::check($s['winner']===null && $name!=='' && mb_strlen($name)<=120 && $id>0
            && (isset($s['teams'][$id]) || (!$s['rounds'] && $id===count($s['teams'])+1))
            && array_is_list($ids) && count(array_unique($ids))===count($ids));
        foreach ($ids as $pid) self::check(is_int($pid) && $pid>0);
        foreach ($s['teams'] as $other=>$team) {
            if ($other!==$id) self::check(!array_intersect($team['ids'],$ids) && mb_strtolower($name)!==mb_strtolower($team['name']));
        }
        $s['teams'][$id]=compact('name','ids');
        return $s;
    }

    public static function formation(array $s,array $pool,array $groups): array
    {
        self::check(!$s['teams'] && !$s['rounds'] && array_is_list($groups)
            && count($groups)>=2 && count($groups)<=count($pool));
        foreach ($groups as $i=>$group) {
            self::check(is_array($group) && $group && !array_diff($group,$pool));
            $s=self::roster($s,$i+1,'Team '.($i+1),$group);
        }
        return $s;
    }

    public static function history(array $s): array
    {
        $history=[];
        foreach (array_slice($s['rounds'],$s['offset']??0) as $r=>$matches) {
            foreach ($matches as $m) $history[]=[$m['a'],$m['b'],$m['score'],$r+1];
        }
        return $history;
    }

    public static function draw(array $s): array
    {
        self::check(!$s['rounds'] && $s['winner']===null);
        foreach ($s['teams'] as $team) self::check((bool)$team['ids']);
        $n=count($s['teams']);
        self::check($s['cfg']['system']!=='swiss' || $s['cfg']['rounds']<=$n-1+$n%2);
        if (str_starts_with($s['cfg']['system'],'group_')) {
            $count=$s['cfg']['groups'];
            self::check($count>=2 && $s['cfg']['quota']>0 && $s['cfg']['quota']<=intdiv($n,$count));
            $s['pools']=PhaseEngine::assign(array_keys($s['teams']),$count,'snake');
        }
        return self::next($s,array_keys($s['teams']));
    }

    public static function tables(array $s): array
    {
        $cfg=$s['cfg'];
        $history=self::history($s);
        $tables=[];
        foreach ($s['pools']??[$s['finalists']??array_keys($s['teams'])] as $ids) {
            $games=array_filter($history,static fn($m)=>in_array($m[0],$ids,true));
            $table=TeamBoards::table($ids,$games,$cfg['order'],$cfg['system']==='double'?2:1);
            if ($cfg['system']==='ko') {
                $rank=[];
                foreach (array_slice($s['rounds'],$s['offset']??0) as $matches) {
                    $place=count($matches)+1;
                    foreach ($matches as $match) {
                        if (!$match['b']) continue;
                        $side=self::outcome($s,$match);
                        if (is_int($side)) $rank[$match[$side?'a':'b']]=$place;
                    }
                }
                foreach ($table as $team) $team->rank=$rank[$team->team_id]??1;
                usort($table,static fn($a,$b)=>$a->rank<=>$b->rank);
            }
            $tables[]=$table;
        }
        return $tables;
    }

    private static function poolPairs(array $s): array
    {
        $pairs=[];
        foreach ($s['pools'] as $ids) {
            $round=count($s['rounds']);
            if ($round>=count($ids)-1+count($ids)%2) continue;
            $history=array_filter(self::history($s),static fn($m)=>in_array($m[0],$ids,true));
            array_push($pairs,...TeamRounds::pair($ids,'rr',$history));
        }
        return $pairs;
    }

    private static function next(array $s,array $ids): array
    {
        $cfg=$s['cfg'];
        $n=$cfg['boards'];
        $pairs=isset($s['pools'])?self::poolPairs($s):TeamRounds::pair($ids,$cfg['system'],self::history($s),$cfg['order']);
        $round=[];
        foreach ($pairs as [$a,$b]) {
            if (!$b) {
                $round[]=compact('a','b')+['score'=>TeamRounds::bye($cfg['system']==='swiss'?$cfg['points'][0]:0,0)];
                continue;
            }
            $players=[];
            foreach ([$a,$b] as $id) {
                $roster=$s['teams'][$id]['ids'];
                if ($cfg['lineup']==='random') shuffle($roster);
                $players[]=!empty($cfg['tandem'])?$roster:TeamBoards::lineup($roster,$n,$cfg['lineup'],array_slice($roster,0,$n));
            }
            $layout=TeamBoards::layout($n,$cfg['pattern'],$cfg['seats'],$cfg['reverse'],$cfg['custom']);
            $results=array_fill(0,$n,null);
            $score=TeamBoards::score($layout,$results,$cfg['points']);
            $round[]=compact('a','b','players','layout','results','score');
        }
        $s['rounds'][]=$round;
        return $s;
    }

    public static function lineup(array $s,int $index,int $side,array $ids): array
    {
        $r=array_key_last($s['rounds']);
        self::check(empty($s['cfg']['tandem']) && $s['winner']===null && !empty($s['rounds'][$r][$index]['b']) && in_array($side,[0,1],true));
        $m=&$s['rounds'][$r][$index];
        $id=$m[$side?'b':'a'];
        $players=TeamBoards::lineup($s['teams'][$id]['ids'],$s['cfg']['boards'],$s['cfg']['lineup'],$ids);
        foreach ($m['results'] as $i=>$value) self::check($value===null || $players[$i]===$m['players'][$side][$i]);
        $m['players'][$side]=$players;
        $used=[];
        foreach ($s['rounds'][$r] as $match) {
            foreach ($match['players']??[] as $team) foreach (array_filter($team) as $player) {
                self::check(!isset($used[$player]));
                $used[$player]=true;
            }
        }
        return $s;
    }

    public static function revision(array $s,int $index,int $board): string
    {
        $r=array_key_last($s['rounds']);
        $m=$s['rounds'][$r][$index]??[];
        self::check(isset($m['layout'][$board]));
        return hash('sha256',json_encode([$r,$index,$board,$m['a'],$m['b'],$m['players'],
            $m['layout'][$board],$m['results'][$board],$m['decision']??null],JSON_THROW_ON_ERROR));
    }

    public static function result(array $s,int $index,int $board,?string $value): array
    {
        $r=array_key_last($s['rounds']);
        self::check($s['winner']===null && isset($s['rounds'][$r][$index]['layout'][$board]));
        $m=&$s['rounds'][$r][$index];
        self::check(empty($m['playoffs']));
        if (!empty($s['cfg']['tandem'])) self::check(in_array($value,[null,'white','black','white_forfeit','black_forfeit'],true));
        $white=$m['layout'][$board]['firstWhite']?0:1;
        if ($value!==null) {
            if (!$m['players'][$white][$board]) self::check(in_array($value,['black_forfeit','double_forfeit'],true));
            if (!$m['players'][1-$white][$board]) self::check(in_array($value,['white_forfeit','double_forfeit'],true));
        }
        unset($m['decision']);
        $m['results'][$board]=$value;
        $m['score']=TeamBoards::score($m['layout'],$m['results'],$s['cfg']['points']);
        return $s;
    }

    public static function outcome(array $s,array $match): int|string|null
    {
        if (!$match['b']) return 0;
        $score=$match['score'];
        if ($score['open']) return null;
        $side=TeamBoards::decision($score,[]);
        if (is_int($side)) return $side;
        foreach ($s['cfg']['chain'] as $method) {
            if ($method==='berlin') {
                $side=TeamBoards::decision($score,['berlin']);
                if (is_int($side)) return $side;
            } elseif ($method==='manual') {
                return $match['decision']['side']??'manual';
            } elseif (isset($match['playoffs'][$method])) {
                $score=$match['playoffs'][$method]['score'];
                $side=TeamBoards::decision($score,[]);
                if (is_int($side)) return $side;
                if ($method==='armageddon' && $match['playoffs'][$method]['results'][0]==='draw') return 1;
            } else return $method;
        }
        return null;
    }

    public static function playoff(array $s,int $index,array $results): array
    {
        $r=array_key_last($s['rounds']);
        self::check($s['winner']===null && $s['cfg']['system']==='ko' && !empty($s['rounds'][$r][$index]['b']));
        $m=&$s['rounds'][$r][$index];
        $method=self::outcome($s,$m);
        self::check(in_array($method,['replay','armageddon'],true));
        $layout=$method==='armageddon'?TeamBoards::layout(1,'same','team'):$m['layout'];
        foreach ($layout as $i=>$board) {
            if ($method==='replay') $layout[$i]['firstWhite']=!$board['firstWhite'];
            $w=$layout[$i]['firstWhite']?0:1;
            $value=$results[$i]??null;
            self::check(in_array($value,['white','draw','black','white_forfeit','black_forfeit','double_forfeit'],true));
            if (!$m['players'][$w][$i]) self::check(in_array($value,['black_forfeit','double_forfeit'],true));
            if (!$m['players'][1-$w][$i]) self::check(in_array($value,['white_forfeit','double_forfeit'],true));
        }
        $score=TeamBoards::score($layout,$results,$s['cfg']['points']);
        $m['playoffs'][$method]=compact('layout','results','score');
        return $s;
    }

    public static function decide(array $s,int $index,int $side,string $reason): array
    {
        $reason=trim(strip_tags($reason));
        $r=array_key_last($s['rounds']);
        self::check($s['winner']===null && $s['cfg']['system']==='ko' && in_array($side,[0,1],true)
            && !empty($s['rounds'][$r][$index]['b']) && $reason!=='' && mb_strlen($reason)<=255);
        $m=&$s['rounds'][$r][$index];
        $method=self::outcome($s,$m);
        self::check($method==='manual' && !isset($m['decision']));
        $m['decision']=compact('method','reason','side');
        return $s;
    }

    /** Display data only. Callers apply current player visibility before returning names. */
    public static function panels(array $s,callable $name,bool $history=false): array
    {
        $labels=[''=>'–','white'=>'1:0','draw'=>'½:½','black'=>'0:1','white_forfeit'=>'+:−','black_forfeit'=>'−:+','double_forfeit'=>'−:−'];
        $panels=[];
        $teams=$s['teams'];
        foreach (array_reverse($s['rounds'],true) as $round=>$matches) {
            foreach ($matches as $m) {
                $title='R'.($round+1).' · '.$teams[$m['a']]['name'].' – '.($teams[$m['b']]['name']??'–');
                $title.=' · '.implode(':',$m['score']['bp']);
                if ($m['score']['open']>0) $title.=' …';
                elseif (empty($s['cfg']['tandem'])) $title.=' · Berlin '.implode(':',$m['score']['berlin']);
                foreach ($m['playoffs']??[] as $method=>$play) $title.=' · '.$method.' '.implode(':',$play['score']['bp']);
                if ($s['cfg']['system']==='ko' && $round>=($s['offset']??0) && is_int($side=self::outcome($s,$m)))
                    $title.=' · ✓ '.$teams[$m[$side?'b':'a']]['name'];
                $rows=[];
                foreach ($m['layout']??[] as $i=>$board) {
                    $w=$board['firstWhite']?0:1;
                    $label=static fn($side)=>!empty($s['cfg']['tandem'])?implode(' + ',array_map($name,$m['players'][$side])):(($id=$m['players'][$side][$i])?$name($id):'–');
                    $seat=($s['cfg']['seats']==='fixed'?$m['a'].'.':'').$board['seat'];
                    $row=[($i+1).' / '.$seat,$label($w),$label(1-$w),$labels[$m['results'][$i]??'']];
                    if (empty($s['cfg']['tandem'])) $row[]=$board['firstWhite']===$board['firstNear']?'♔':'♚';
                    $rows[]=$row;
                }
                foreach ($m['playoffs']??[] as $method=>$play) {
                    foreach ($play['layout'] as $i=>$board) {
                        $w=$board['firstWhite']?0:1;
                        $player=static fn($side)=>($id=$m['players'][$side][$i])?$name($id):'–';
                        $rows[]=[$method.' '.($i+1),$player($w),$player(1-$w),$labels[$play['results'][$i]],$board['firstWhite']===$board['firstNear']?'♔':'♚'];
                    }
                }
                $panels[]=['title'=>$title,'head'=>!empty($s['cfg']['tandem'])?['#','A','B','±']:['# / ↔','♔','♚','±','↓'],'rows'=>$rows];
            }
            if (!$history) break;
        }
        $cfg=$s['cfg'];
        foreach (self::tables($s) as $group=>$table) {
            $rows=[];
            foreach ($table as $team) {
                $row=[$team->rank,$teams[$team->team_id]['name']];
                foreach ($cfg['order'] as $key) $row[]=$team->$key??'–';
                $rows[]=$row;
            }
            $title='Teams'.(isset($s['pools'])?' · '.($group+1):'');
            foreach ($s['winners']??[] as $winner) $title.=' · 🏆 '.$teams[$winner]['name'];
            $panels[]=['title'=>$title,'head'=>['#','Team',...$cfg['order']],'rows'=>$rows,'table'=>true];
        }
        return $panels;
    }

    public static function advance(array $s,array $decisions=[]): array
    {
        self::check($s['winner']===null && count($s['rounds'])>0);
        $cfg=$s['cfg'];
        $ids=$s['finalists']??array_keys($s['teams']);
        $qualified=[];
        foreach ($s['rounds'][array_key_last($s['rounds'])] as $match) {
            self::check(!$match['score']['open']);
            if ($cfg['system']!=='ko') continue;
            $side=self::outcome($s,$match);
            self::check(is_int($side));
            $qualified[]=$match[$side?'b':'a'];
        }
        if (isset($s['pools'])) {
            if (self::poolPairs($s)) return self::next($s,$ids);
            $mode=$cfg['system']==='group_ko'?'ko':'final';
            $transition=PhaseEngine::transition(self::tables($s),$cfg['quota'],$mode,$decisions);
            self::check(!$transition['ties']);
            $s['initialPools']=$s['pools'];
            $s['offset']=count($s['rounds']);
            $s['decisions']=$decisions;
            unset($s['pools']);
            $s['cfg']['system']=$mode==='ko'?'ko':'rr';
            $s['finalists']=$transition['groups'][0];
            return self::next($s,$s['finalists']);
        }
        if ($cfg['system']==='ko') {
            if (count($qualified)>1) return self::next($s,$qualified);
            $s['winners']=$qualified;
        } else {
            $legs=$cfg['system']==='double'?2:1;
            $limit=$cfg['system']==='swiss'?$cfg['rounds']:(count($ids)-1+count($ids)%2)*$legs;
            if (count($s['rounds'])-($s['offset']??0)<$limit) return self::next($s,$ids);
            $rows=TeamBoards::table($ids,self::history($s),$cfg['order'],$legs);
            $s['winners']=array_column(array_filter($rows,static fn($r)=>$r->rank===1),'team_id');
        }
        $s['winner']=count($s['winners'])===1?$s['winners'][0]:0;
        return $s;
    }
}
