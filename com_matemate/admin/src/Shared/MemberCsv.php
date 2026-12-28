<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

final class MemberCsv
{
    /** Rows contain only server-authorised values. Missing permission on any row fails closed. */
    public static function make(array $fields, array $rows): string
    {
        if (!$fields || !$rows) throw new \DomainException();
        $stream=fopen('php://temp','w+b');
        fwrite($stream,"\xEF\xBB\xBF");
        fputcsv($stream,array_values($fields),';','"','',"\r\n");
        foreach ($rows as $row) {
            if (array_diff_key($fields,$row)) throw new \DomainException();
            $values=[];
            foreach ($fields as $key=>$label) {
                $v=(string)$row[$key];
                $values[]=preg_match('/^[\s\p{Z}\p{C}]*[=+@\-＝＋＠－]|^[\t\r\n]/u',$v)!==0 ? "'".$v : $v;
            }
            fputcsv($stream,$values,';','"','',"\r\n");
        }
        rewind($stream);
        $csv=stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }
}
