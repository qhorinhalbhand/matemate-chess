<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

use Joomla\CMS\Language\Text;

final class ReleaseInfo
{
    public const VERSION = '1.0.0-beta19';

    public static function render(): string
    {
        $text = static fn(string $key): string => htmlspecialchars(Text::_('COM_TANDEM_RELEASE_'.$key), ENT_QUOTES, 'UTF-8');
        return '<details class="tandem-section tandem-release"><summary>Version '.self::VERSION.' · '.$text('PLAN').'</summary><ul>'
            .'<li>'.self::VERSION.' – '.$text('BETA19').'</li><li>1.0.0 RC1 – '.$text('RC1').'</li>'
            .'<li>1.0.0 – '.$text('STABLE').'</li></ul></details>';
    }
}
