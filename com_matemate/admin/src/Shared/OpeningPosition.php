<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

foreach (['Board','FEN','Move','Square','NotImplementedException','ParseException','RulesException'] as $class) {
    require_once __DIR__.'/Onspli/'.$class.'.php';
}

/** The preview and write path use the same local rules engine. */
final class OpeningPosition
{
    /** FIDE repetition identity excludes the clocks and unusable en passant targets. */
    private static function identity(Onspli\FEN $position): string
    {
        $ep=$position->get_en_passant();
        $short=$position->export_short();
        if ($ep==='-') return $short;
        $rank=$ep[1]==='6'?'5':'4';
        foreach ([-1,1] as $offset) {
            $file=chr(ord($ep[0])+$offset);
            if ($file>='a' && $file<='h' && strtoupper($position->get_square($file.$rank))==='P'
                && $position->is_legal_move($file.'x'.$ep)) return $short;
        }
        return substr($short,0,-2).'-';
    }

    /** Infer the unique source from the validated board delta without changing the vendored engine. */
    private static function uci(Onspli\FEN $before, Onspli\FEN $after, string $san): string
    {
        $white=$before->get_active_color()==='w';
        if ($san[0]==='O') {
            $rank=$white?'1':'8';
            return 'e'.$rank.(str_starts_with($san,'O-O-O')?'c':'g').$rank;
        }
        $expand=static fn($fen)=>strtr($fen->get_board(),['/'=>'','1'=>'.','2'=>'..','3'=>'...','4'=>'....',
            '5'=>'.....','6'=>'......','7'=>'.......','8'=>'........']);
        $old=$expand($before);
        $new=$expand($after);
        for ($i=0;$i<64;$i++) {
            if ($old[$i]!=='.' && $new[$i]==='.' && ($old[$i]===strtoupper($old[$i]))===$white) {
                return 'abcdefgh'[$i%8].(8-intdiv($i,8)).strtolower(str_replace('=','',substr(rtrim($san,'+#'),str_contains($san,'=')?-4:-2)));
            }
        }
        throw new \LogicException('Missing origin');
    }

    public static function parse(string $moves,string $notation='auto'): array
    {
        $position=new Onspli\FEN();
        $steps=[];
        $key=$line='';
        $ply=1;
        $error='';
        $notation=$notation ?: 'auto';
        if (!in_array($notation,['auto','de','en'],true) || mb_strlen($moves)>2000 || !mb_check_encoding($moves,'UTF-8')) {
            return ['fen'=>$position->export(),'ply'=>1,'notation'=>'auto','error'=>'…','key'=>'','position'=>$position->export_short(),'steps'=>[]];
        }
        $moves=preg_replace('/(?<!\S)(\d+\.{3}|\d+\.)/u','$1 ',trim($moves));
        $number='';
        $ep=false;
        foreach (preg_split('/\s+/u',$moves,-1,PREG_SPLIT_NO_EMPTY) as $token) {
            $error=$token;
            if (preg_match('/^(\d+)(\.{3}|\.)$/D',$token,$match)) {
                if ($number!=='' || (int)$match[1]!==intdiv($ply+1,2) || ($match[2]==='.')!==($ply%2===1)) break;
                $number=$token;
                $ep=false;
                continue;
            }
            if ($ep && preg_match('/^e\.?p\.?$/iD',$token)) {
                $line.=' '.$token;
                $steps[$ply-2]['moves']=$line;
                $error='';
                $ep=false;
                continue;
            }
            if ($notation==='auto' && preg_match('/[SLTDNBRQP]/',$token,$match)) {
                $notation=str_contains('SLTD',$match[0])?'de':'en';
            }
            $san=str_replace(['0','–','×'],['O','-','x'],rtrim($token,'!?'));
            if ($notation==='de') {
                if (preg_match('/[NQRP]/u',$san)) break;
                $san=strtr($san,'SLTDB','NBRQP');
            }
            $san=preg_replace('/([a-h][1-8])-(?=[a-h][1-8])/','$1',$san);
            $san=preg_replace('/([18])([QRBN])([+#]?)$/','$1=$2$3',$san);
            if (!preg_match('/^(?:O-O(?:-O)?|[KQRBN][a-h]?[1-8]?x?[a-h][1-8]|P?(?:[a-h][1-8]|[a-h][1-8]?x)?[a-h][1-8](?:=[QRBN])?)[+#]?$/D',$san)) break;
            $ep=preg_match('/^P?[a-h][1-8]?x([a-h][36])/',$san,$capture) && $capture[1]===$position->get_en_passant();
            try {
                $next=clone $position;
                $next->move($san);
                if (str_ends_with($san,'+') && !$next->is_check()) break;
                if (str_ends_with($san,'#') && !$next->is_mate()) break;
            } catch (Onspli\RulesException|Onspli\ParseException) {
                break;
            }
            $line.=($line===''?'':' ').($ply%2?intdiv($ply+1,2).'. ':'').$token;
            $key.=($key===''?'':' ').self::uci($position,$next,$san);
            $steps[]=['moves'=>$line,'fen'=>$next->export(),'position'=>self::identity($next),'key'=>$key];
            $position=$next;
            $number=$error='';
            $ply++;
        }
        return ['fen'=>$position->export(),'ply'=>$ply,'notation'=>$notation,'error'=>$error,
            'key'=>$key,'position'=>$steps[$ply-2]['position']??$position->export_short(),'steps'=>$steps];
    }
}
