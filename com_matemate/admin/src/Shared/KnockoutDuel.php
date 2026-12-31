<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Draw-time rules and immutable game snapshots. Stages restart at zero points. */
require_once __DIR__.'/StrictRules.php';

final class KnockoutDuel
{
    public static function meta(object $game): array
    {
        return empty($game->ko_meta) ? ['place'=>1,'stage'=>0,'rating'=>''] : json_decode($game->ko_meta,true,16,JSON_THROW_ON_ERROR);
    }

    private static function number(mixed $value,int $min,int $max): int
    {
        if (!is_scalar($value) || !ctype_digit((string)$value) || $value<$min || $value>$max) {
            throw new \InvalidArgumentException("K.-o.: Zahl zwischen $min und $max erforderlich.");
        }
        return (int)$value;
    }

    private static function stage(array $input,string $discipline,bool $main): array
    {
        $mode=$main?'aggregate':($input['mode']??'aggregate');
        $arm=$mode==='armageddon';
        $games=self::number($input['games']??1,1,1000);
        $color=$input['color']??($arm?'random':'alternate');
        $rating=(string)($input['rating']??($main?'event':'none'));
        if ($rating==='event') $rating=$discipline;
        $time=trim((string)($input['time']??''));
        if (!in_array($mode,['aggregate','sudden','armageddon'],true)
            || !in_array($color,$arm?['random','manual','higher','lower','bid','alternate']:['alternate','random','same'],true)
            || !in_array($rating,['classic','dwz','rapid','blitz','none','960'],true)
            || ($rating==='960' && $discipline!=='960') || ($arm && $games!==1)
            || strlen($time)>160 || preg_match('/[\x00-\x1f<>]/',$time)) {
            throw new \InvalidArgumentException('Ungültige K.-o.-Stufe, Farbverteilung oder Wertung.');
        }
        $actual=$input['discipline']??'auto';
        if ($actual==='event') $actual=$discipline;
        if ($actual==='auto') {
            $actual=match ($rating) {
                'dwz','classic'=>'classic','rapid','blitz','960'=>$rating,default=>$main?$discipline:'unknown',
            };
            if ((!$main||$time!=='') && $rating==='none' && preg_match('/^[1-9]\d{0,2}\s*\+\s*(0|[1-9]\d{0,2})$/D',$time)) {
                $actual=StrictRules::clock($time);
            }
        }
        if (!in_array($actual,['classic','rapid','blitz','960','unknown'],true)
            || (!$arm && $rating==='960' && $actual!=='960')) {
            throw new \InvalidArgumentException('COM_MATEMATE_DUEL_DISCIPLINE');
        }
        $stage=compact('mode','games','color','rating','time')+['discipline'=>$arm?'armageddon':$actual];
        if ($arm) {
            $stage['odds']=$input['odds']??'black';
            if (!in_array($stage['odds'],['white','black'],true) || ($color==='bid' && $stage['odds']!=='black')) {
                throw new \InvalidArgumentException('COM_MATEMATE_DUEL_ODDS_INVALID');
            }
            foreach (['white'=>300,'black'=>240] as $side=>$default) {
                $stage[$side]=self::number($input[$side]??$default,1,86400);
                $stage[$side.'_inc']=self::number($input[$side.'_inc']??0,0,3600);
                $stage[$side.'_from']=self::number($input[$side.'_from']??1,1,1000);
            }
        }
        return $stage;
    }

    public static function rules(array $input,int $legs,string $discipline): array
    {
        $input['games']=($input['games']??'')===''?$legs:$input['games'];
        $stages=$input['stages']??[['mode'=>'sudden','repeat'=>true]];
        $placements=(string)($input['placements']??'0');
        if (!is_array($stages) || !array_is_list($stages) || !$stages || count($stages)>64
            || !in_array($placements,['0','3','4','8','16','all'],true)) throw new \InvalidArgumentException('Ungültige K.-o.-Regeln.');
        $rules=['main'=>self::stage($input,$discipline,true),'early'=>!empty($input['early']),'placements'=>$placements,'stages'=>[]];
        foreach ($stages as $i=>$entry) {
            if (!is_array($entry)) throw new \InvalidArgumentException('Ungültige Stichkampfstufe.');
            // A director decision ends the preceding stage without an extra game.
            if (($entry['mode']??'')==='decision') {
                if ($i!==count($stages)-1) throw new \InvalidArgumentException('COM_MATEMATE_DUEL_DECISION_INVALID');
                if ($i) $rules['stages'][$i-1]['manualOnTie']=true;
                else $rules['main']['manualOnTie']=true;
                break;
            }
            $stage=self::stage($entry,$discipline,false);
            if (($i===count($stages)-1)!==($stage['mode']==='armageddon'||!empty($entry['repeat']))) {
                throw new \InvalidArgumentException('COM_MATEMATE_DUEL_DECISION_INVALID');
            }
            $rules['stages'][]=$stage;
        }
        return $rules;
    }

    public static function config(array $input,int $legs,string $discipline): array
    {
        foreach (['stages','overrides'] as $key) {
            if (is_string($input[$key]??null)) {
                if (trim($input[$key])==='') unset($input[$key]);
                else {
                    $input[$key]=json_decode($input[$key],true,12);
                    if (!is_array($input[$key])) throw new \InvalidArgumentException('K.-o.: JSON prüfen.');
                }
            }
        }
        $overrides=$input['overrides']??[];
        if (!is_array($overrides)) throw new \InvalidArgumentException('Ungültige Rundeneinstellungen.');
        unset($input['overrides']);
        $rules=self::rules($input,$legs,$discipline);
        if (!empty($input['qualification'])) $rules['qual']=Qualification::config($input);
        $rules['cohort']=$input['cohort']??'shared';
        if (!in_array($rules['cohort'],['shared','seed'],true)) throw new \InvalidArgumentException('Ungültige Gruppenwertung.');
        $rules['double']=$input['double']??'';
        if (!in_array($rules['double'],['','single','reset'],true) || ($rules['double'] && $rules['placements']!=='0')) {
            throw new \InvalidArgumentException('Doppel-K.-o. hat eine eigene Platzierungslogik.');
        }
        foreach ($overrides as $key=>$override) {
            if (!is_array($override) || !preg_match('/^(?:[1-9]\d?|preliminary|last(?:256|128|64|32|16)|quarter|semi|placement|bronze|final|upper|lower|grand|reset)$/D',(string)$key)) throw new \InvalidArgumentException('Ungültige K.-o.-Runde.');
            $rules['overrides'][$key]=self::rules($override+$input,$legs,$discipline);
        }
        return $rules;
    }

    public static function forRound(array $rules,int $number,int $total,int $place,int $entries=0,string $kind=''): array
    {
        $overrides=$rules['overrides']??[];
        if ($place===3 && isset($overrides['bronze'])) return $overrides['bronze'];
        if ($place>1 && isset($overrides['placement'])) return $overrides['placement'];
        if (!empty($rules['double'])) {
            $phase=strtolower($kind);
            if (isset($overrides[$phase])) return $overrides[$phase];
            if ($number===$total || ($rules['double']==='reset' && $number===$total-1)) {
                return $overrides['final']??$overrides[$number]??$rules;
            }
        } else {
            $key=Knockout::roundKey($number,$total,$entries);
            $phase=['PRELIMINARY'=>'preliminary',2=>'final',4=>'semi',8=>'quarter'][$key]??'last'.$key;
            if (isset($overrides[$phase])) return $overrides[$phase];
        }
        return $overrides[$number]??$rules;
    }

    private static function batch(int $w,int $b,int $place,int $stage,int $game,array $spec,bool $early): array
    {
        $out=[];
        do {
            $out[]=[$w,$b,compact('stage','game','place','early')+$spec];
            [$w,$b]=[$b,$w];
        } while (!$early && $spec['mode']==='aggregate' && ++$game<=$spec['games']);
        return $out;
    }

    public static function start(int $w,int $b,int $place,array $rules): array
    {
        return self::batch($w,$b,$place,0,1,$rules['main'],$rules['early']);
    }

    /** Display from the first pairing's perspective. Keep the actual colours in storage. */
    public static function summary(array $group): array
    {
        $state=self::state($group);
        $a=(int)$group[0]->white_id;
        $b=(int)$group[0]->black_id;
        $stages=[];
        $number=static fn(float $n)=>$n==floor($n)?(string)(int)$n:(($n>=1?(string)(int)$n:'').'½');
        $score=static fn($x,$y)=>$number($x).':'.$number($y);
        foreach ($group as $game) {
            if (in_array((int)$game->id,$state['obsolete'],true)) continue;
            $m=self::meta($game);
            $i=(int)$m['stage'];
            $stages[$i]??=['meta'=>$m,'points'=>[0,0],'scores'=>[],'colours'=>[],'total'=>'–'];
            $row=&$stages[$i];
            $white=(int)$game->white_id===$a;
            $row['colours'][]=$white?'○':'●';
            if ($game->result===null) {
                $row['scores'][]='–';
                continue;
            }
            $points=SingleEngine::scores($game->result);
            [$x,$y]=$white?$points:array_reverse($points);
            $row['scores'][]=$score($x,$y);
            $row['points'][0]+=$x;
            $row['points'][1]+=$y;
            $row['total']=$score(...$row['points']);
        }
        return $state+compact('a','b','stages');
    }

    /** Derive the winner from actual results, independently of any cached ko_winner. */
    public static function state(array $group,int $legs=1): array
    {
        $winner=$deciding=$balance=$manual=0;
        $open=false;
        $obsolete=[];
        $a=(int)$group[0]->white_id;
        $b=(int)$group[0]->black_id;
        foreach ($group as $i=>$g) {
            if ($winner) {
                if ($g->result!==null) throw new \DomainException('Korrektur würde eine bereits gespielte Folgepartie im Duell entwerten.');
                $obsolete[]=(int)$g->id;
                continue;
            }
            if ($g->result===null) {$open=true;continue;}
            if ($open) throw new \DomainException('Zuerst die vorangehende Partie im Duell eintragen.');
            $m=self::meta($g)+['games'=>$legs,'game'=>$i+1,'mode'=>'aggregate','early'=>false];
            if ($m['game']===1) $balance=0;
            [$w,$z]=SingleEngine::scores($g->result);
            $balance+=($w-$z)*((int)$g->white_id===$a?1:-1);
            $remaining=$m['games']-$m['game'];
            if ($m['mode']==='armageddon' && $g->result==='draw') {
                $winner=($m['odds']??'black')==='white'?(int)$g->white_id:(int)$g->black_id;
            } elseif (!$remaining && $balance==0 && !empty($m['manualOnTie'])) {
                $manual=(int)$g->id;
                $winner=match ($m['decision']??'') {
                    'white'=>(int)$g->white_id,'black'=>(int)$g->black_id,default=>0,
                };
            } elseif ($balance!=0 && (!$remaining || $m['mode']==='sudden' || ($m['early'] && abs($balance)>$remaining))) {
                $winner=$balance>0?$a:$b;
            }
            if ($winner) $deciding=(int)$g->id;
        }
        return compact('winner','deciding','open','obsolete','manual');
    }

    public static function next(array $group,array $rules,?array $state=null): array
    {
        $state??=self::state($group);
        if ($state['open'] || $state['winner'] || !empty($state['manual'])) return [];
        $last=end($group);
        $m=self::meta($last);
        [$w,$b]=[(int)$last->black_id,(int)$last->white_id];
        $game=$m['game']+1;
        $stage=$m['stage'];
        if ($game>$m['games']) {$stage++;$game=1;}
        $spec=$stage ? $rules['stages'][min($stage,count($rules['stages']))-1] : $rules['main'];
        if ($game===1 && ($spec['color']==='same' || ($spec['color']==='random' && random_int(0,1)))) [$w,$b]=[$b,$w];
        return self::batch($w,$b,$m['place'],$stage,$game,$spec,!$stage && $rules['early']);
    }

    public static function pending(array $meta): bool
    {
        return ($meta['mode']??'')==='armageddon' && in_array($meta['color'],['manual','higher','lower','bid'],true) && empty($meta['assigned']);
    }

    public static function assign(object $game,array $input): array
    {
        $m=self::meta($game);
        if (!self::pending($m)) throw new \RuntimeException('Farbwahl gesperrt.');
        $a=(int)$game->white_id;
        $b=(int)$game->black_id;
        if ($m['color']==='bid') {
            $x=self::number($input['a']??'',1,$m['black']);
            $y=self::number($input['b']??'',1,$m['black']);
            $black=$x===$y ? [$a,$b][random_int(0,1)] : ($x<$y?$a:$b);
            $m['bids']=[$a=>$x,$b=>$y];
            $m['black']=min($x,$y);
        } else {
            $black=(int)($input['black']??0);
            if (!in_array($black,[$a,$b],true)) throw new \InvalidArgumentException('Schwarzspieler wählen.');
        }
        $m['assigned']=true;
        return [$black===$a?$b:$a,$black,$m];
    }

    /** Placement groups at the start of round N, keyed by first available rank.
     * Each group splits into winners (including implicit byes) and losers.
     * This consumes at most the remaining main rounds, even with partial fields. */
    public static function places(array $plan,array $games,int $round): array
    {
        $limit=$plan['placements']??'0';
        if (!$limit || $round<=1) return [];
        $byRound=$buckets=[];
        foreach ($games as $g) if ((int)$g->round_no<$round) $byRound[(int)$g->round_no][]=$g;
        $size=count(Knockout::slots($plan['seeds']));
        for ($r=1;$r<$round;$r++) {
            $size=intdiv($size,2);
            $losers=[];
            foreach (SingleEngine::knockoutGroups($byRound[$r]??[]) as $group) {
                $winner=self::state($group)['winner'];
                if (!$winner) break 2;
                $g=$group[0];
                $place=self::meta($g)['place'];
                $losers[$place][]=(int)$g->white_id===$winner?(int)$g->black_id:(int)$g->white_id;
            }
            foreach ($buckets as $key=>$ids) {
                if (empty($losers[$key])) continue;
                $buckets[$key]=array_values(array_diff($ids,$losers[$key]));
                $buckets[$key+count($buckets[$key])]=$losers[$key];
            }
            if ($size>=2 && ($limit==='all'||$size<(int)$limit) && isset($losers[1])) $buckets[$size+1]=$losers[1];
        }
        return $buckets;
    }
}
