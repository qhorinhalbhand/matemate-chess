<?php
\defined('_JEXEC') or die;

// Loaded from the incoming ZIP before any application code. Keep PHP 8.3 syntax.
return static function (array $policy, string $joomla, string $php, string $db, string $version): bool {
    return in_array($db, ['mysql', 'mariadb'], true)
        && preg_match('/^'.$policy['joomla'].'/D', $joomla) === 1
        && version_compare($php, $policy['php'], '>=')
        && preg_match('/^\d+\.\d+\.\d+/', $version, $parts)
        && version_compare($parts[0], $policy[$db], '>=');
};
