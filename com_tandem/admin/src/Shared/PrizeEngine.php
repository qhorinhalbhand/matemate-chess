<?php
namespace Tandem\Component\Tandem\Administrator\Shared;
\defined('_JEXEC') or die;

/** Prize priority is independent of chess points and rating. */
final class PrizeEngine
{
    public const DEFAULTS = ['rank1'=>10,'rank2'=>9,'rank3'=>8];
    public const KEYS = ['rank1','rank2','rank3','u1','u2','u3','o1','o2','female'];
    /** Legacy U-age thresholds are converted using the event year, never the current year. */
    public static function validate(array $input, ?string $eventDate = null): array
    {
        $out=[]; $used=[]; $groups=[];
        $legacy = false;
        foreach (['u1','u2','u3'] as $key) {
            if (!empty($input[$key]) && !isset($input[$key.'_year']) && isset($input[$key.'_age'])) $legacy = true;
        }
        $direction = $input['u_direction'] ?? ($legacy ? 'after' : 'before');
        if (!in_array($direction, ['before','after'], true)) throw new \InvalidArgumentException('Ungültige Jahrgangsrichtung.');
        $out['u_direction']=$direction;
        foreach(self::KEYS as $key){
            $required=str_starts_with($key,'rank');
            $raw=$input[$key]??($required?self::DEFAULTS[$key]:0);
            if(!is_scalar($raw)||!preg_match('/^\d{1,2}$/D',(string)$raw)) throw new \InvalidArgumentException('Ungültiger Preis-Punktwert.');
            $value=(int)$raw;
            if(!$required && $value===0) continue;
            if($value<1||$value>10||isset($used[$value])) throw new \InvalidArgumentException('Preis-Punktwerte müssen eindeutig sein und zwischen 1 und 10 liegen.');
            $used[$value]=true; $out[$key]=$value;
            if($key[0]==='u'){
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
        if($key==='female') return 'Beste Spielerin';
        if($key[0]==='u')return 'Beste Person U-Jahrgang '.(($config['u_direction']??'before')==='after'?'ab ':'bis ').(int)($config[$key.'_year']??0);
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
            $winner=null;
            $start=str_starts_with($key,'rank')?(int)substr($key,4)-1:0;
            foreach(array_slice($people,$start) as $p){
                $id=(int)$p->id;if(isset($awarded[$id]))continue;
                $birth=(int)($p->birth_year??0);
                $birthDate=(string)($p->birth_date??'');
                if($key==='female'&&($p->gender??'')!=='f')continue;
                if($key[0]==='u'){
                    if($birth<1900||$birth>$year||($birthDate!==''&&$birthDate>$eventDate))continue;
                    $cutoff=$config[$key.'_year'];
                    if($config['u_direction']==='after'?$birth<$cutoff:$birth>$cutoff)continue;
                }
                if($key[0]==='o'){
                    if($birth<1900||$birth>$year)continue;
                    // Without a full birth date, December 31 is the latest possible birthday.
                    // This is a conservative eligibility check, not a stored invented date.
                    $birthday=$birthDate!==''?substr($birthDate,5):'12-31';
                    $age=$year-$birth-(substr($eventDate,5)<$birthday?1:0);
                    if($age<$config[$key.'_age'])continue;
                }
                $winner=$id;$awarded[$id]=true;break;
            }
            $out[]=['key'=>$key,'label'=>self::label($key,$config),'value'=>$value,'player_id'=>$winner];
        }
        return $out;
    }
    public static function render(object $t,callable $name): string
    {
        if($t->status!=='completed')return '';
        $rows=json_decode((string)($t->prize_results??''),true);
        if(!is_array($rows)||!$rows)return '';
        $html='<section class="tandem-section"><h3>Preisträger</h3><div class="tandem-table-wrap"><table class="tandem-table table"><thead><tr><th>Preis</th><th>Preis-Punktwert</th><th>Preisträger</th></tr></thead><tbody>';
        foreach($rows as $r)$html.='<tr><td>'.TandemService::h($r['label']).'</td><td>'.(int)$r['value'].'</td><td>'.($r['player_id']===null?'Nicht vergeben':$name((int)$r['player_id'])).'</td></tr>';
        return $html.'</tbody></table></div></section>';
    }
}
