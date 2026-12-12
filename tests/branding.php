<?php
namespace Joomla\CMS\Component {
    class ComponentHelper {
        public static array $params = [];
        public static function getParams($component) { return new self(); }
        public function get($key, $default) { return self::$params[$key] ?? $default; }
    }
}
namespace Joomla\CMS\Language {
    class Text {
        public static array $strings;
        public static function _($key) { return self::$strings[$key] ?? $key; }
    }
}
namespace Joomla\CMS\Uri { class Uri { public static function root($pathOnly = false) { return '/chess'; } } }
namespace {
    use Joomla\CMS\Component\ComponentHelper as Config;
    use Joomla\CMS\Language\Text;
    use MateMate\Component\MateMate\Administrator\Shared\Branding;

    function checkBrand(bool $ok, string $message): void {
        if (!$ok) throw new RuntimeException($message);
    }

    $base = dirname(__DIR__) . '/com_matemate';
    require $base . '/admin/src/Shared/Branding.php';
    $xml = simplexml_load_file($base . '/admin/config.xml');
    foreach (['show_organizer'=>'0', 'product_logo'=>'icon', 'product_position'=>'footer', 'show_powered_by'=>'1'] as $name=>$default) {
        $field = $xml->xpath("//fieldset[@name='branding']/field[@name='$name']");
        checkBrand(count($field) === 1 && (string)$field[0]['default'] === $default, "Default for $name");
    }
    foreach (['en-GB', 'de-DE'] as $lang) {
        foreach (["admin/language/$lang/com_matemate.sys.ini", "admin/language/$lang/com_matemate.ini", "language/$lang/com_matemate.ini"] as $file) {
            Text::$strings = parse_ini_file("$base/$file", false, INI_SCANNER_RAW);
            checkBrand(Text::$strings['COM_MATEMATE'] === 'MateMate Chess', $file);
            if ($file === "admin/language/$lang/com_matemate.ini") {
                $fields = $xml->xpath('//fieldset[@name="branding"]');
                checkBrand(count($fields) === 1, 'Branding fieldset');
                foreach ($fields[0]->xpath('.//@label|.//@description|.//option') as $key) {
                    if (str_starts_with((string)$key, 'COM_MATEMATE_')) checkBrand(isset(Text::$strings[(string)$key]), (string)$key);
                }
                checkBrand(str_contains(Branding::admin(true), 'matemate-chess-wordmark.png') && str_contains(Branding::admin(true), 'Good games. Great mates.'), 'dashboard');
                checkBrand(str_contains(Branding::admin(false), 'icon-64.png') && !str_contains(Branding::admin(false), 'wordmark'), 'compact');
            }
        }
        checkBrand(Branding::frontend('header') === '', 'empty header');
        $default = Branding::frontend('footer');
        checkBrand(str_contains($default, '/chess/media/com_matemate/images/branding/matemate-chess-icon-64.png') && str_contains($default, 'Powered by MateMate Chess'), 'defaults');
    }

    Config::$params = ['product_logo'=>'none', 'show_powered_by'=>'0', 'organizer_name'=>'Secret', 'organizer_logo'=>'images/logo.png'];
    checkBrand(Branding::frontend('header') . Branding::frontend('footer') === '', 'fully disabled');
    Config::$params['show_powered_by'] = '1';
    checkBrand(!str_contains(Branding::frontend('footer'), '<img') && str_contains(Branding::frontend('footer'), 'Powered by'), 'text alone');
    define('JPATH_ROOT', sys_get_temp_dir() . '/matemate-' . bin2hex(random_bytes(6)));
    mkdir(JPATH_ROOT . '/images', 0700, true);
    $file = JPATH_ROOT . '/images/Club logo.png';
    try {
        file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        Config::$params = ['show_organizer'=>1, 'organizer_name'=>'<Club & Co>', 'organizer_logo'=>'images/Club logo.png#joomlaImage://local-images/Club logo.png?width=1&height=1', 'product_logo'=>'wordmark', 'product_position'=>'header', 'show_powered_by'=>0];
        $header = Branding::frontend('header');
        checkBrand(str_contains($header, '/chess/images/Club%20logo.png') && !str_contains($header, 'joomlaImage'), 'local media');
        checkBrand(str_contains($header, '&lt;Club &amp; Co&gt;') && strpos($header, '&lt;Club') < strpos($header, 'wordmark') && !str_contains($header, 'Powered by') && Branding::frontend('footer') === '', 'order and escaping');
        Config::$params['organizer_logo'] = 'images/Club%20logo.png';
        checkBrand(str_contains(Branding::frontend('header'), '/chess/images/Club%20logo.png'), 'encoded local media');
        foreach (['icon', 'wordmark', 'none'] as $mode) {
            foreach (['header', 'footer'] as $position) {
                foreach ([0, 1] as $powered) {
                    foreach ([0, 1] as $club) {
                        Config::$params['product_logo'] = $mode;
                        Config::$params['product_position'] = $position;
                        Config::$params['show_powered_by'] = $powered;
                        Config::$params['show_organizer'] = $club;
                        foreach (['header', 'footer'] as $slot) {
                            $html = Branding::frontend($slot);
                            $selected = $slot === $position;
                            checkBrand(substr_count($html, 'Club%20logo.png') === ($slot === 'header' ? $club : 0), 'club position');
                            checkBrand(substr_count($html, 'Powered by') === ($selected ? $powered : 0), 'attribution position');
                            checkBrand(substr_count($html, '<img class="matemate-brand-') === (int) ($selected && $mode !== 'none'), 'logo position');
                        }
                    }
                }
            }
        }
        Config::$params['show_powered_by'] = 0;
        Config::$params['product_logo'] = 'none';
        Config::$params['organizer_name'] = '';
        foreach (['https://example.org/a.png', '//example.org/x.png', 'images/../images/Club logo.png', 'images/%2e%2e/a.png', 'images/a.svg', 'images/missing.png', 'data:image/png;base64,abc'] as $bad) {
            Config::$params['organizer_logo'] = $bad;
            checkBrand(Branding::frontend('header') === '', $bad);
        }
    } finally {
        unlink($file);
        rmdir(JPATH_ROOT . '/images');
        rmdir(JPATH_ROOT);
    }
    echo "Branding OK\n";
}
