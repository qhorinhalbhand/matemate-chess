<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Search keys only. Keep the original text for presentation and persistence. */
final class PlayerSearch
{
    public static function fold(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $text = \Normalizer::normalize($text, \Normalizer::FORM_D) ?: $text;
        } else {
            $text = strtr($text, [
                'ä'=>'a','å'=>'a','ö'=>'o','ü'=>'u','é'=>'e','ñ'=>'n','č'=>'c',
                'ć'=>'c','š'=>'s','ž'=>'z','ή'=>'η','á'=>'a','í'=>'i','ú'=>'u','ó'=>'o',
            ]);
        }
        $text = strtr($text, ['ß'=>'ss','ø'=>'o','đ'=>'d','ł'=>'l','æ'=>'ae','œ'=>'oe','ı'=>'i']);
        return preg_replace('/\p{M}+/u', '', $text) ?? $text;
    }
}
