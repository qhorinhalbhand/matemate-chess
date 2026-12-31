<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

require_once __DIR__.'/TeamRounds.php';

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
            'system'=>'rr','boards'=>4,'lineup'=>'relative','rounds'=>5,
            'pattern'=>'alternating','seats'=>'team','custom'=>'','reverse'=>false,'points'=>[2,1,0],
            'chain'=>['berlin','manual'],'order'=>['mp','bp','bh_mp','sb_mp'],
        ],$options);
        self::check(in_array($cfg['system'],['rr','double','swiss','ko'],true)
            && is_int($cfg['rounds']) && $cfg['rounds']>0 && $cfg['rounds']<=255
            && is_array($cfg['chain']) && $cfg['chain'] && !array_diff($cfg['chain'],['berlin','manual','replay','armageddon'])
            && count(array_unique($cfg['chain']))===count($cfg['chain']));
        $n=$cfg['boards'];
        $layout=TeamBoards::layout($n,$cfg['pattern'],$cfg['seats'],$cfg['reverse'],$cfg['custom']);
        TeamBoards::lineup([],$n,$cfg['lineup'],[]);
        TeamBoards::score($layout,array_fill(0,$n,null),$cfg['points']);
        Ranking::validate((object)['format'=>'team_boards'],$cfg['order'],[]);
        return ['cfg'=>$cfg,'teams'=>[],'rounds'=>[],'winner'=>null];
    }

    public static function copyIds(array $roster): array
    {
        $key=static fn(array $p)=>[($p['role']??'')==='reserve',(int)($p['order']??0)];
        uasort($roster,static fn($a,$b)=>$key($a)<=>$key($b));
        return array_map('intval',array_keys($roster));
    }

    public static function roster(array $s,int $id,string $name,array $ids): array
    {
        $name=trim(strip_tags($name));
        self::check($s['winner']===null && $name!=='' && mb_strlen($name)<=120 && $id>0
            && (isset($s['teams'][$id]) || (!$s['rounds'] && $id===count($s['teams'])+1))
            && array_is_list($ids) && count(array_unique($ids))===count($ids));
        foreach ($ids as $pid) self::check(is_int($pid) && $pid>0);
        foreach ($s['teams'] as $other=>$team) {
            if ($other!==$id) self::check(!array_intersect($team['ids'],$ids) && $name!==$team['name']);
        }
        $s['teams'][$id]=compact('name','ids');
        return $s;
    }

    public static function history(array $s): array
    {
        $history=[];
        foreach ($s['rounds'] as $r=>$matches) {
            foreach ($matches as $m) $history[]=[$m['a'],$m['b'],$m['score'],$r+1];
        }
        return $history;
    }

    public static function draw(array $s): array
    {
        self::check(!$s['rounds'] && $s['winner']===null);
        $n=count($s['teams']);
        self::check($s['cfg']['system']!=='swiss' || $s['cfg']['rounds']<=$n-1+$n%2);
        return self::next($s,array_keys($s['teams']));
    }

    private static function next(array $s,array $ids): array
    {
        $cfg=$s['cfg'];
        $n=$cfg['boards'];
        $pairs=TeamRounds::pair($ids,$cfg['system'],self::history($s),$cfg['order']);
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
                $players[]=TeamBoards::lineup($roster,$n,$cfg['lineup'],array_slice($roster,0,$n));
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
        self::check($s['winner']===null && !empty($s['rounds'][$r][$index]['b']) && in_array($side,[0,1],true));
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

    public static function decide(array $s,int $index,int $side,string $reason): array
    {
        $reason=trim(strip_tags($reason));
        $r=array_key_last($s['rounds']);
        self::check($s['winner']===null && $s['cfg']['system']==='ko' && in_array($side,[0,1],true)
            && !empty($s['rounds'][$r][$index]['b']) && $reason!=='' && mb_strlen($reason)<=255);
        $m=&$s['rounds'][$r][$index];
        $method=TeamBoards::decision($m['score'],$s['cfg']['chain']);
        self::check(is_string($method) && !isset($m['decision']));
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
                else $title.=' · Berlin '.implode(':',$m['score']['berlin']);
                $rows=[];
                foreach ($m['layout']??[] as $i=>$board) {
                    $w=$board['firstWhite']?0:1;
                    $label=static fn($side)=>($id=$m['players'][$side][$i])?$name($id):'–';
                    $rows[]=[($i+1).' / '.$board['seat'],$label($w),$label(1-$w),$labels[$m['results'][$i]??'']];
                }
                $panels[]=['title'=>$title,'head'=>['# / ↔','♔','♚','±'],'rows'=>$rows];
            }
            if (!$history) break;
        }
        $cfg=$s['cfg'];
        $rows=[];
        foreach (TeamBoards::table(array_keys($teams),self::history($s),$cfg['order'],$cfg['system']==='double'?2:1) as $team) {
            $row=[$team->rank,$teams[$team->team_id]['name']];
            foreach ($cfg['order'] as $key) $row[]=$team->$key??'–';
            $rows[]=$row;
        }
        $title='Teams';
        foreach ($s['winners']??[] as $winner) $title.=' · 🏆 '.$teams[$winner]['name'];
        $panels[]=['title'=>$title,'head'=>['#','Team',...$cfg['order']],'rows'=>$rows];
        return $panels;
    }

    public static function advance(array $s): array
    {
        self::check($s['winner']===null && count($s['rounds'])>0);
        $cfg=$s['cfg'];
        $ids=array_keys($s['teams']);
        $qualified=[];
        foreach ($s['rounds'][array_key_last($s['rounds'])] as $match) {
            self::check(!$match['score']['open']);
            if ($cfg['system']!=='ko') continue;
            $side=$match['b']?TeamBoards::decision($match['score'],$cfg['chain']):0;
            if (is_string($side) && ($match['decision']['method']??null)===$side) $side=$match['decision']['side'];
            self::check(is_int($side));
            $qualified[]=$match[$side?'b':'a'];
        }
        if ($cfg['system']==='ko') {
            if (count($qualified)>1) return self::next($s,$qualified);
            $s['winners']=$qualified;
        } else {
            $legs=$cfg['system']==='double'?2:1;
            $limit=$cfg['system']==='swiss'?$cfg['rounds']:(count($ids)-1+count($ids)%2)*$legs;
            if (count($s['rounds'])<$limit) return self::next($s,$ids);
            $rows=TeamBoards::table($ids,self::history($s),$cfg['order'],$legs);
            $s['winners']=array_column(array_filter($rows,static fn($r)=>$r->rank===1),'team_id');
        }
        $s['winner']=count($s['winners'])===1?$s['winners'][0]:0;
        return $s;
    }
}
