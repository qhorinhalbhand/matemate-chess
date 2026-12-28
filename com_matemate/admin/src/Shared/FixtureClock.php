<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

/** Estimate elapsed minutes for parallel boards at 60 full moves, both sides. */
final class FixtureClock
{
    // These expressions are also consumed by the JavaScript preview.
    public const RULES=[
        '^([1-9]\d{0,2})(?:min(?:utes?|uten)?\.?)?(?:\+(\d{1,3})(?:s|sec|sek|seconds?|sekunden)?)?(?:\+(\d{1,3})min)?$',
        '^((?:[1-9]\d{0,2}/[1-9]\d{0,2}\+)+)(\d{1,3})/(?:rest|sd)(?:\+(\d{1,3})(?:s|sec|sek)?)?$'
    ];

    public static function estimate(string $control): int
    {
        $text=preg_replace('/\s+/u','',strtolower($control));
        if (preg_match('~'.self::RULES[0].'~D',$text,$m)) {
            $minutes=(int)$m[1]+(int)($m[2]??0)+(int)($m[3]??0);
        } elseif (preg_match('~'.self::RULES[1].'~D',$text,$m)) {
            $minutes=(int)($m[3]??0);
            $moves=0;
            foreach (explode('+',rtrim($m[1],'+')) as $stage) {
                [$base,$limit]=explode('/',$stage);
                if ($moves<=60) $minutes+=(int)$base;
                $moves+=(int)$limit;
            }
            if ($moves<=60) $minutes+=(int)$m[2];
        } else return 0;
        return $minutes<=720 ? 2*$minutes : 0;
    }

    public static function suggestions(): string
    {
        $html='<datalist id="club-clocks" data-rules="'.htmlspecialchars(json_encode(self::RULES,JSON_THROW_ON_ERROR),ENT_QUOTES).'">';
        foreach (['60 min','90 min','120 min','60 min + 30 s','90 min + 30 s','90/40 + 30/Rest + 30 s',
            '100/40 + 50/20 + 15/Rest + 30 s','15+10','5+3'] as $control) $html.='<option value="'.$control.'"></option>';
        return $html.'</datalist>';
    }
}
