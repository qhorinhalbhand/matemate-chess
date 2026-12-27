<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Read-only snapshot. Club entries are never joined to a mutable upstream identifier. */
final class EcoCatalog
{
    public static function all(): array
    {
        $entries=[];
        foreach (file(__DIR__.'/Eco/lines.tsv',FILE_IGNORE_NEW_LINES) as $line) {
            [$eco,$name,$moves,$node]=explode("\t",$line);
            $id=hash('sha256',$eco."\t".$name."\t".$moves);
            $variant=explode(': ',$name,2)[1]??'';
            $entries[]=(object)(compact('id','eco','name','moves','node','variant')+['notation'=>'en']);
        }
        return $entries;
    }

    public static function picker(): string
    {
        $rows=array_map(static fn($entry)=>[$entry->eco,$entry->name,$entry->moves],self::all());
        return '<details class="mb-3" data-eco-picker open><summary class="h4">'.DirectoryTable::label('catalog').'</summary>'
            .'<p>'.DirectoryTable::label('catalog_hint').'</p><label class="d-block">'.DirectoryTable::label('catalog_search')
            .'<input type="search" class="form-control" data-eco-search autocomplete="off"></label>'
            .'<div class="d-flex gap-2 my-2 align-items-center flex-wrap"><output data-eco-count aria-live="polite"></output>'
            .'<button type="button" class="btn btn-secondary" data-eco-prev>'.DirectoryTable::label('catalog_prev').'</button>'
            .'<button type="button" class="btn btn-secondary" data-eco-next>'.DirectoryTable::label('catalog_next').'</button></div>'
            .'<div class="list-group text-break" data-eco-results></div>'
            .'<template>'.MateMateService::h(json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)).'</template></details>';
    }

    /** Expand the shared prefix tree only for the requested entry. */
    public static function parse(object $entry): array
    {
        static $nodes=null;
        $nodes??=file(__DIR__.'/Eco/positions.tsv',FILE_IGNORE_NEW_LINES);
        $line=[];
        for ($node=(int)$entry->node;$node>0;) {
            [$parent,$uci,$fen,$ep]=explode("\t",$nodes[$node-1]);
            $line[]=[$uci,$fen,$ep];
            $node=(int)$parent;
        }
        $tokens=explode(' ',$entry->moves);
        $steps=[];
        $key=$moves='';
        $i=0;
        foreach (array_reverse($line) as $index=>[$uci,$fen,$ep]) {
            $key.=($index?' ':'').$uci;
            $moves.=($index?' ':'').($index%2?'':$tokens[$i++].' ').$tokens[$i++];
            $parts=explode(' ',$fen);
            $position=implode(' ',[$parts[0],$parts[1],$parts[2],$ep]);
            $steps[]=compact('moves','fen','position','key');
        }
        return ['fen'=>$fen,'ply'=>count($steps)+1,'notation'=>'en','error'=>'',
            'key'=>$key,'position'=>$position,'steps'=>$steps];
    }
}
