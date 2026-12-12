<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

final class ReleaseInfo
{
    public const VERSION = '1.0.0-rc.1';

    public static function render(): string
    {
        $text = static fn(string $key): string => htmlspecialchars(Text::_('COM_MATEMATE_RELEASE_'.$key), ENT_QUOTES, 'UTF-8');
        return '<details class="matemate-section matemate-release"><summary>Version '.self::VERSION.' · '.$text('PLAN').'</summary><ul>'
            .'<li>'.self::VERSION.' – '.$text('RC1').'</li><li>1.0.0 RC2 – '.$text('RC2').'</li>'
            .'<li>1.0.0 – '.$text('STABLE').'</li></ul></details>';
    }
}
