<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

/** One colour control for events, occurrences, categories and team fixtures. */
final class CalendarPalette
{
    private const SWATCHES=[
        '#2563eb'=>['Blau','Blue'],'#16a34a'=>['Grün','Green'],'#dc2626'=>['Rot','Red'],'#ea580c'=>['Orange','Orange'],
        '#9333ea'=>['Violett','Violet'],'#ca8a04'=>['Gold','Gold'],'#db2777'=>['Pink','Pink'],'#64748b'=>['Grau','Grey'],
    ];

    public static function assets(object $wa): void
    {
        $wa->registerAndUseStyle('com_matemate.palette','com_matemate/palette.css',['version'=>'auto']);
        $wa->registerAndUseScript('com_matemate.palette','com_matemate/palette.js',['version'=>'auto'],['defer'=>true]);
    }

    public static function render(string $name,string $label,string $value,bool $de,string $inherited=''): string
    {
        $value=preg_match('/^#[a-fA-F0-9]{6}$/D',$value)?strtolower($value):'';
        $auto=$de?'Automatisch':'Automatic';
        $custom=$de?'Eigene Farbe':'Custom colour';
        $fallback=preg_match('/^#[a-fA-F0-9]{6}$/D',$inherited)?$inherited:'#697480';
        $html='<div class="mm-cc-paint" data-cc-paint data-fallback="'.$fallback.'"><label>'.htmlspecialchars($label)
            .'<input class="form-control" type="text" name="'.htmlspecialchars($name).'" pattern="#[a-fA-F0-9]{6}" maxlength="7" placeholder="'.$auto.'" value="'.$value.'"></label>'
            .'<input type="color" aria-label="'.$custom.'" title="'.$custom.'" value="'.($value?:$fallback).'">'
            .'<button type="button" class="btn btn-sm btn-secondary" aria-pressed="'.($value?'false':'true').'" data-cc-auto-color>'.$auto.'</button>'
            .'<div class="mm-swatches" role="group" aria-label="'.htmlspecialchars($label).'">';
        foreach (self::SWATCHES as $hex=>$names) {
            $title=$names[$de?0:1];
            $html.='<button type="button" data-preset="'.$hex.'" style="--swatch:'.$hex.'" aria-label="'.$title.'" title="'.$title
                .'" aria-pressed="'.($value===$hex?'true':'false').'"></button>';
        }
        return $html.'</div></div>';
    }
}
