<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

/** Presentation only. Never convert the timezone of a calendar date. */
final class DisplayDate
{
    public static function format(): string
    {
        $format=class_exists(ComponentHelper::class)?ComponentHelper::getParams('com_matemate')->get('date_format'):'';
        return in_array($format,['d-m-y','d-m-Y','d.m.y','d.m.Y'],true)?$format:'d-m-y';
    }

    private static function date(string $iso): ?\DateTimeImmutable
    {
        $date=substr($iso,0,10);
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date,new \DateTimeZone('UTC'));
        return $d && $date===$d->format('Y-m-d')?$d:null;
    }

    private static function localised(\DateTimeImmutable $day,string $pattern): string
    {
        $app=class_exists(Factory::class)?Factory::getApplication():null;
        $locale=$app && method_exists($app,'getLanguage')?$app->getLanguage()->getTag():'de-DE';
        return \IntlDateFormatter::formatObject($day,$pattern,$locale);
    }

    public static function compact(string $iso,bool $weekday=false): string
    {
        $d=self::date($iso);
        return $d?($weekday?self::localised($d,'EEE').', ':'').$d->format(self::format()):$iso;
    }

    public static function full(string $iso): string
    {
        $d=self::date($iso);
        if (!$d) return $iso;
        $app=class_exists(Factory::class)?Factory::getApplication():null;
        $en=$app && method_exists($app,'getLanguage') && str_starts_with($app->getLanguage()->getTag(),'en');
        return self::localised($d,$en?'EEEE, dd MMMM yyyy':'EEEE, dd. MMMM yyyy');
    }

    public static function month(string $iso): string
    {
        $d=self::date(substr($iso,0,7).'-01');
        return $d?self::localised($d,'MMMM yyyy'):$iso;
    }

    public static function weekday(string $iso,bool $short=false): string
    {
        $d=self::date($iso);
        return $d?self::localised($d,$short?'EEEEEE':'EEEE'):$iso;
    }
}
