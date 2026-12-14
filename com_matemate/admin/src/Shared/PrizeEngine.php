<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

/** Prize priority is independent of chess points and rating. */
final class PrizeEngine
{
    public const DEFAULTS = ['rank1'=>10,'rank2'=>9,'rank3'=>8];
    public const NEW_TOURNAMENT_DEFAULTS = ['rank1'=>14,'rank2'=>13,'rank3'=>12];
    public const KEYS = ['rank1','rank2','rank3','u1','u2','u3','o1','o2','female','rating1','rating2','rating3','rating4','rating5'];
    /** Legacy U-age thresholds are converted using the event year, never the current year. */
    public static function validate(array $input, ?string $eventDate = null): array
    {
        $out=[]; $used=[]; $groups=[];
        // User clarified U means born in or after the cutoff year. Old direction flags are ignored.
        $out['u_direction']='after';
        if (!empty($input['share_ties'])) $out['share_ties']=1;
        foreach(self::KEYS as $key){
            $required=str_starts_with($key,'rank');
            $raw=$input[$key]??($required?self::DEFAULTS[$key]:0);
            if(!is_scalar($raw)||!preg_match('/^\d{1,2}$/D',(string)$raw)) throw new \InvalidArgumentException('Ungültiger Preis-Punktwert.');
            $value=(int)$raw;
            if(!$required && $value===0) continue;
            if($value<1||$value>14||isset($used[$value])) throw new \InvalidArgumentException('Preis-Punktwerte müssen eindeutig sein und zwischen 1 und 14 liegen.');
            $used[$value]=true; $out[$key]=$value;
            $choice = $input[$key.'_choice'] ?? 0;
            if (!is_scalar($choice) || !ctype_digit((string)$choice)) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
            if ($choice) $out[$key.'_choice'] = (int)$choice;
            $amount = EventDetails::plain($input[$key.'_amount'] ?? '', 60);
            if ($amount !== '') $out[$key.'_amount'] = $amount;
            if(str_starts_with($key,'rating')){
                $limit=$input[$key.'_limit']??0;
                if(!is_scalar($limit)||!preg_match('/^\d{1,4}$/D',(string)$limit)||(int)$limit<1||(int)$limit>5000)throw new \InvalidArgumentException('Ungültige Wertungsgrenze.');
                $out[$key.'_limit']=(int)$limit;
            } elseif($key[0]==='u'){
                if (!isset($input[$key.'_year']) && isset($input[$key.'_age'])) {
                    $age=self::ageLimit($input[$key.'_age']);
                    if ($eventDate===null) { $out[$key.'_age']=$age; $group='u-age'.$age; }
                    else { $birth=(int)substr($eventDate,0,4)-$age+1; $out[$key.'_year']=$birth; $group='u'.$birth; }
                } else {
                    $rawYear=$input[$key.'_year']??'';
                    if(!is_scalar($rawYear)||!preg_match('/^\d{4}$/D',(string)$rawYear)||(int)$rawYear<1900||(int)$rawYear>9999) throw new \InvalidArgumentException('Bitte einen vierstelligen U-Jahrgang ab 1900 angeben.');
                    $birth=(int)$rawYear;$out[$key.'_year']=$birth;$group='u'.$birth;
                }
                if(isset($groups[$group])) throw new \InvalidArgumentException('Eine Altersgruppe darf nur einmal vergeben werden.');
                $groups[$group]=true;
            } elseif($key[0]==='o') {
                $age=self::ageLimit($input[$key.'_age']??0);$group='o'.$age;
                if(isset($groups[$group])) throw new \InvalidArgumentException('Eine Altersgruppe darf nur einmal vergeben werden.');
                $groups[$group]=true;$out[$key.'_age']=$age;
            }
        }
        $source=(string)($input['rating_source']??'dwz');
        if(!in_array($source,['dwz','elo'],true))throw new \InvalidArgumentException('Ungültige Wertungsquelle.');
        if(array_filter(array_keys($out),static fn($k)=>str_starts_with($k,'rating'))) $out['rating_source']=$source;
        return $out;
    }
    private static function ageLimit($age): int
    {
        if(!is_scalar($age)||!preg_match('/^\d{1,3}$/D',(string)$age)||(int)$age<1||(int)$age>120) throw new \InvalidArgumentException('Altersgrenze muss zwischen 1 und 120 liegen.');
        return (int)$age;
    }
    public static function label(string $key,array $config): string
    {
        if(str_starts_with($key,'rank')) return substr($key,4).'. Platz';
        if(str_starts_with($key,'rating'))return 'Wertungspreis bis '.(int)$config[$key.'_limit'];
        if($key==='female') return 'Beste Spielerin';
        if($key[0]==='u')return 'Beste Person U-Jahrgang ab '.(int)($config[$key.'_year']??0);
        return 'Beste Person Ü'.(int)($config[$key.'_age']??0);
    }
    /** $people is an ordered, unique list of individual participants. */
    public static function allocate(array $config,array $people,int|string $eventDate): array
    {
        if(!$config)return [];
        // A year-only caller is treated conservatively as January 1.
        if (is_int($eventDate)) $eventDate=sprintf('%04d-01-01',$eventDate);
        $year=(int)substr($eventDate,0,4);
        $config=self::validate($config,$eventDate);$prizes=[];$awarded=[];$out=[];
        foreach(self::KEYS as $key)if(isset($config[$key]))$prizes[$key]=$config[$key];
        arsort($prizes,SORT_NUMERIC);
        foreach($prizes as $key=>$value){
            $tied=[]; $bestRank=null;
            $start=str_starts_with($key,'rank')?(int)substr($key,4)-1:0;
            // Never cut a tied group in half at the nominal prize boundary.
            while ($start>0 && isset($people[$start]->prize_rank)
                && $people[$start-1]->prize_rank===$people[$start]->prize_rank) $start--;
            foreach(array_slice($people,$start) as $p){
                $id=(int)$p->id;if(isset($awarded[$id]))continue;
                if (in_array($key[0], ['u','o'], true) && !(int)($p->age_prizes ?? 1)) continue;
                $birth=(int)($p->birth_year??0);
                $birthDate=(string)($p->birth_date??'');
                if(str_starts_with($key,'rating')&&((float)($p->prize_rating??0)<=0||(float)$p->prize_rating>$config[$key.'_limit']))continue;
                if($key==='female'&&($p->gender??'')!=='f')continue;
                if($key[0]==='u'){
                    if($birth<1900||$birth>$year||($birthDate!==''&&$birthDate>$eventDate))continue;
                    $cutoff=$config[$key.'_year'];
                    if($birth<$cutoff)continue;
                }
                if($key[0]==='o'){
                    if($birth<1900||$birth>$year)continue;
                    // Without a full birth date, December 31 is the latest possible birthday.
                    // This is a conservative eligibility check, not a stored invented date.
                    $birthday=$birthDate!==''?substr($birthDate,5):'12-31';
                    $age=$year-$birth-(substr($eventDate,5)<$birthday?1:0);
                    if($age<$config[$key.'_age'])continue;
                }
                $rank=$p->prize_rank??$id;
                if ($bestRank!==null && $rank!==$bestRank) break;
                $bestRank=$rank;
                $tied[]=$id;
            }
            $choice=$config[$key.'_choice']??0;
            if (in_array($choice,$tied,true)) $tied=[$choice];
            foreach ($tied as $id) $awarded[$id]=true;
            $award=['key'=>$key,'label'=>self::label($key,$config),'value'=>$value,'player_id'=>count($tied)===1?$tied[0]:null];
            if (count($tied)>1) $award['player_ids']=$tied;
            if (isset($config[$key.'_amount'])) $award['amount']=$config[$key.'_amount'];
            $out[]=$award;
        }
        return $out;
    }
    public static function render(object $t,callable $name,bool $showValue=true): string
    {
        if($t->status!=='completed')return '';
        $rows=json_decode((string)($t->prize_results??''),true);
        if(!is_array($rows)||!$rows)return '';
        usort($rows,static fn($a,$b)=>(int)$b['value']<=>(int)$a['value']);
        $html='<section class="matemate-section"><h3>Preisträger</h3><div class="matemate-table-wrap"><table class="matemate-table table"><thead><tr><th>Preis</th>'.($showValue?'<th>Preis-Punktwert</th>':'').'<th>Preisträger/-in</th></tr></thead><tbody>';
        foreach($rows as $r)$html.='<tr><td>'.MateMateService::h($r['label'].(isset($r['amount'])?' · '.$r['amount']:'')).'</td>'.($showValue?'<td>'.(int)$r['value'].'</td>':'').'<td>'.(isset($r['player_ids']) ? implode(' / ',array_map($name,$r['player_ids'])) : ($r['player_id']===null?'Nicht vergeben':$name((int)$r['player_id']))).'</td></tr>';
        return $html.'</tbody></table></div></section>';
    }
}
