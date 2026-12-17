<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

final class ReleaseInfo
{
    public const VERSION = '1.0.1';

    /** Local release snapshot. Only an explicit release retires a planned entry. */
    private const PLAN = [
        ['PROFILES','1.0.1','1.0.1'], ['EVENTS','1.0.1','1.0.1'],
        ['BACKUP','1.1.0',null], ['CALENDAR','1.1.0',null],
        ['GROUPS','1.2.0',null], ['LEAGUE','1.3.0',null],
        ['ANALYSIS','1.4.0',null], ['DUTCH','1.5.0',null], ['FUTURE','2.0.0',null],
    ];

    public static function render(): string
    {
        $text = static fn(string $key): string => htmlspecialchars(Text::_('COM_MATEMATE_RELEASE_'.$key), ENT_QUOTES, 'UTF-8');
        $version=explode('-',self::VERSION)[0];
        $status=$version===self::VERSION?'Stable':'Release Candidate';
        $current=$planned='';
        foreach (self::PLAN as [$key,$target,$released]) {
            if ($released===$version) $current.='<li>'.self::VERSION.' – '.$text($key).'</li>';
            elseif (!$released) $planned.='<li>'.(version_compare($target,$version,'>')?$target:$text('PENDING')).' – '.$text($key).'</li>';
        }
        return '<details class="matemate-section matemate-release"><summary>Version '.self::VERSION.' '.$status.' · '.$text('PLAN').'</summary>'
            .'<ul>'.$current.'</ul><strong>'.$text('OUTLOOK').'</strong><ul>'.$planned.'</ul></details>';
    }
}
