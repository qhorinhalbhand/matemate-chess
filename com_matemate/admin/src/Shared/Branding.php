<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

final class Branding
{
    public static function admin(bool $dashboard): string
    {
        if (!$dashboard) {
            return '<span class="matemate-brand matemate-brand-compact">' . self::product('icon', false) . '</span>';
        }

        return '<div class="matemate-brand matemate-brand-dashboard">' . self::product('wordmark', false)
            . '<div><strong>' . self::escape(Text::_('COM_MATEMATE_TAGLINE')) . '</strong><br>'
            . self::escape(Text::_('COM_MATEMATE_SLOGAN')) . '</div></div>';
    }

    public static function frontend(string $position): string
    {
        if (!in_array($position, ['header', 'footer'], true)) {
            return '';
        }

        $params = ComponentHelper::getParams('com_matemate');
        $html = '';
        if ($position === 'header' && (int) $params->get('show_organizer', 0) === 1) {
            $name = trim((string) $params->get('organizer_name', ''));
            $logo = self::localLogo((string) $params->get('organizer_logo', ''));
            if ($name !== '' || $logo !== '') {
                $html .= '<div class="matemate-brand-organizer">';
                if ($logo !== '') {
                    $alt = $name === '' ? Text::_('COM_MATEMATE_ORGANIZER_LOGO') : '';
                    $html .= '<img src="' . self::escape($logo) . '" alt="' . self::escape($alt) . '">';
                }
                $html .= self::escape($name) . '</div>';
            }
        }

        if ($position === $params->get('product_position', 'footer')) {
            $powered = (int) $params->get('show_powered_by', 1) === 1;
            $product = self::product((string) $params->get('product_logo', 'icon'), $powered);
            if ($powered) {
                $product .= '<span>' . self::escape(Text::_('COM_MATEMATE_POWERED_BY')) . '</span>';
            }
            if ($product !== '') {
                $html .= '<div class="matemate-brand-product">' . $product . '</div>';
            }
        }

        return $html === '' ? '' : '<div class="matemate-brand matemate-brand-' . $position . '">' . $html . '</div>';
    }

    private static function product(string $type, bool $decorative): string
    {
        $base = self::escape(Uri::root(true) . '/media/com_matemate/images/branding/matemate-chess-');
        $alt = $decorative ? '' : self::escape(Text::_('COM_MATEMATE'));

        return match ($type) {
            'wordmark' => '<img class="matemate-brand-wordmark" src="' . $base . 'wordmark.png" width="1342" height="288" alt="' . $alt . '">',
            'icon' => '<img class="matemate-brand-icon" src="' . $base . 'icon-64.png" srcset="' . $base . 'icon-128.png 2x" width="32" height="32" alt="' . $alt . '">',
            default => '',
        };
    }

    private static function localLogo(string $value): string
    {
        // Joomla's media selector appends a #joomlaImage:// metadata fragment.
        $path = rawurldecode(explode('#', $value, 2)[0]);
        if (!preg_match('~^images/(?:[\pL\pN _.-]+/)*[\pL\pN _.-]+\.(?:png|jpe?g|gif|webp|avif)$~iuD', $path)
            || preg_match('~/(?:\.|\.\.)/~', $path)) {
            return '';
        }

        $file = realpath(JPATH_ROOT . '/' . $path);
        $images = realpath(JPATH_ROOT) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        if (!$file || !str_starts_with($file, $images) || !is_file($file) || !@getimagesize($file)) {
            return '';
        }

        return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
