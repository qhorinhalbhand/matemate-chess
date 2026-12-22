<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

foreach (['Board','FEN','Move','Square','NotImplementedException','ParseException','RulesException'] as $class) {
    require_once __DIR__.'/Onspli/'.$class.'.php';
}

/** The preview and write path use the same local rules engine. */
final class OpeningPosition
{
    public static function parse(string $moves,string $notation='auto'): array
    {
        $position=new Onspli\FEN();
        $ply=1;
        $error='';
        $notation=$notation ?: 'auto';
        if (!in_array($notation,['auto','de','en'],true) || mb_strlen($moves)>2000 || !mb_check_encoding($moves,'UTF-8')) {
            return ['fen'=>$position->export(),'ply'=>1,'notation'=>'auto','error'=>'…'];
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
            $position=$next;
            $number=$error='';
            $ply++;
        }
        return ['fen'=>$position->export(),'ply'=>$ply,'notation'=>$notation,'error'=>$error];
    }
}
