<?php
namespace Tandem\Component\Tandem\Administrator\Shared;
\defined('_JEXEC') or die;

/** Prize priority is independent of chess points and rating. */
final class PrizeEngine
{
    public const DEFAULTS = ['rank1'=>10,'rank2'=>9,'rank3'=>8];
    public const KEYS = ['rank1','rank2','rank3','u1','u2','u3','o1','o2','female'];
    public static function validate(array $input): array
    {
        $out=[]; $used=[]; $groups=[];
        foreach(self::KEYS as $key){
            $required=str_starts_with($key,'rank');
            $raw=$input[$key]??($required?self::DEFAULTS[$key]:0);
            if(!is_scalar($raw)||!preg_match('/^\d{1,2}$/D',(string)$raw)) throw new \InvalidArgumentException('Ungültiger Preis-Punktwert.');
            $value=(int)$raw;
            if(!$required && $value===0) continue;
            if($value<1||$value>10||isset($used[$value])) throw new \InvalidArgumentException('Preis-Punktwerte müssen eindeutig sein und zwischen 1 und 10 liegen.');
            $used[$value]=true; $out[$key]=$value;
            if($key[0]==='u'||$key[0]==='o'){
                $age=$input[$key.'_age']??0;
                if(!is_scalar($age)||!preg_match('/^\d{1,3}$/D',(string)$age)||(int)$age<1||(int)$age>120) throw new \InvalidArgumentException('Altersgrenze muss zwischen 1 und 120 liegen.');
                $group=$key[0].(int)$age;
                if(isset($groups[$group])) throw new \InvalidArgumentException('Eine Altersgruppe darf nur einmal vergeben werden.');
                $groups[$group]=true;$out[$key.'_age']=(int)$age;
            }
        }
        return $out;
    }
    public static function label(string $key,array $config): string
    {
        if(str_starts_with($key,'rank')) return substr($key,4).'. Platz';
        if($key==='female') return 'Beste Spielerin';
        return 'Beste Person '.($key[0]==='u'?'U':'Ü').(int)($config[$key.'_age']??0);
    }
    /** $people is an ordered, unique list of individual participants. */
    public static function allocate(array $config,array $people,int $year): array
    {
        if(!$config)return [];
        $config=self::validate($config);$prizes=[];$awarded=[];$out=[];
        foreach(self::KEYS as $key)if(isset($config[$key]))$prizes[$key]=$config[$key];
        arsort($prizes,SORT_NUMERIC);
        foreach($prizes as $key=>$value){
            $winner=null;
            $start=str_starts_with($key,'rank')?(int)substr($key,4)-1:0;
            foreach(array_slice($people,$start) as $p){
                $id=(int)$p->id;if(isset($awarded[$id]))continue;
                $birth=(int)($p->birth_year??0);$age=$year-$birth;
                if($key==='female'&&($p->gender??'')!=='f')continue;
                if($key[0]==='u'&&($birth<1900||$age<0||$age>=$config[$key.'_age']))continue;
                if($key[0]==='o'&&($birth<1900||$age<0||$age<=$config[$key.'_age']))continue;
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
