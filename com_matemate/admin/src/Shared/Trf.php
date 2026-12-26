<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

/** TRF16 fixed byte positions. No inferred federation, birth date or national rating. */
final class Trf
{
    public static function supported(object $t): bool
    {
        return $t->status==='completed' && in_array($t->discipline,['classic','rapid','blitz'],true)
            && in_array($t->format,['single_swiss','single_rr','single_rr_double'],true)
            && empty($t->ko_plan);
    }

    private static function ascii(string $value): string
    {
        $value=strtr($value,['Đ'=>'D','đ'=>'d','ß'=>'ss','ä'=>'ae','ö'=>'oe','ü'=>'ue','Ä'=>'Ae','Ö'=>'Oe','Ü'=>'Ue']);
        if(class_exists(\Normalizer::class)) $value=\Normalizer::normalize($value,\Normalizer::FORM_D);
        $value=preg_replace('/\p{Mn}+/u','',$value);
        return trim(preg_replace('/[^ -~]/u','?', $value));
    }

    public static function build(object $t,array $players,array $standings,array $games,array $roundByes,array $links): string
    {
        $fail=static fn()=>throw new \DomainException('COM_MATEMATE_TRF_INVALID');
        if(!self::supported($t) || !$players || count($players)>9999 || !$roundByes) $fail();
        $order=json_decode($t->rr_start_order??'[]',true) ?: array_keys($players);
        $numbers=[];
        foreach(array_values($order) as $index=>$pid){
            if(!isset($players[$pid]) || isset($numbers[$pid])) $fail();
            $numbers[$pid]=$index+1;
        }
        if(count($numbers)!==count($players)) $fail();
        $stats=[];
        foreach(array_values($standings) as $i=>$row) $stats[$row->player->player_id]=[$row->points,$i+1];
        $cells=[];
        foreach($roundByes as $r=>$byes){
            if(count($byes)>1) $fail();
            foreach($byes as $pid){
                if(!isset($numbers[$pid])) $fail();
                $cells[$r][$pid]='0000 - U';
            }
        }
        foreach($games as $g){
            $r=$g->round_no;
            $w=$g->white_id; $b=$g->black_id;
            if(!isset($roundByes[$r],$numbers[$w],$numbers[$b]) || $w==$b || isset($cells[$r][$w]) || isset($cells[$r][$b])) $fail();
            $score=match($g->result){
                'white'=>'10','black'=>'01','draw'=>'==','white_forfeit'=>'+-','black_forfeit'=>'-+','double_forfeit'=>'--',default=>$fail()
            };
            $cells[$r][$w]=sprintf('%4d w %s',$numbers[$b],$score[0]);
            $cells[$r][$b]=sprintf('%4d b %s',$numbers[$w],$score[1]);
        }
        $lines=['012 '.self::ascii($t->title),'042 '.str_replace('-','/',$t->event_date),'062 '.count($players),
            '092 '.$t->format,'122 '.self::ascii($t->time_control??'')];
        foreach($numbers as $pid=>$no){
            $p=$players[$pid];
            $name=self::ascii($p->snapshot_last.', '.$p->snapshot_first);
            $rating=$p->{'entry_'.$t->discipline.'_elo'}??0;
            $id=$links[$pid]??'';
            if(!isset($stats[$pid]) || !preg_match('/^[0-9]{0,11}$/D',$id) || $rating>9999) $fail();
            [$points,$rank]=$stats[$pid];
            $score=number_format($points,1,'.','');
            if(strlen($score)>4 || (float)$score!=(float)$points) $fail();
            $line=sprintf('001 %4d      %-33.33s %4s     %11s            %4s %4d',$no,$name,$rating?:'',$id,$score,$rank);
            for($r=1;$r<=count($roundByes);$r++){
                if(!isset($roundByes[$r])) $fail();
                $line.='  '.($cells[$r][$pid]??'0000 - Z');
            }
            $lines[]=$line;
        }
        return implode("\r\n",$lines)."\r\n";
    }
}
