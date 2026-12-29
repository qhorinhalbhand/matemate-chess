<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

final class UpdateGuard
{
    public const SESSION = 'com_matemate.update.approval';
    public const SITE = 'https://qhorinhalbhand.github.io/matemate-chess/updates/';
    public const CHANNELS = ['stable'=>self::SITE.'stable.xml', 'rc'=>self::SITE.'rc.xml'];

    public static function allowed(object $user): bool
    {
        return !empty($user->id) && $user->authorise('core.admin', 'com_matemate')
            && $user->authorise('core.manage', 'com_installer');
    }

    public static function preview(string $version): bool
    {
        return str_contains($version, '-rc.') || preg_match('/^1[.]1[.][1-7]$/D', $version) === 1;
    }

    public static function release(string $version): bool
    {
        return (bool)preg_match('/^\d+\.\d+\.\d+(?:-rc\.[1-9]\d*)?$/D', $version);
    }

    public static function upgrade(string $from, string $to): bool
    {
        return self::release($from) && self::release($to) && version_compare($to, $from, '>');
    }

    public static function grant(int $user, string $from, string $to, array $events, int $now): array
    {
        return compact('user','from','to','events') + ['expires'=>$now + 300];
    }

    public static function valid(?array $grant, int $user, string $from, string $to, array $events, int $now): bool
    {
        $expires = $grant['expires'] ?? 0;
        return $expires > $now && $expires <= $now + 300
            && $grant === self::grant($user, $from, $to, $events, $expires - 300);
    }

    public static function active(DatabaseInterface $db): array
    {
        return $db->setQuery("SELECT id,title FROM #__matemate_tournaments WHERE status='active' ORDER BY id")->loadAssocList('id','title');
    }

    // One connection-scoped mutex across both controllers and installer, independent of DDL commits.
    public static function lock(DatabaseInterface $db, string $scope = 'write'): void
    {
        $key = self::key($db, $scope);
        if ((int)$db->setQuery("SELECT GET_LOCK($key, 0)")->loadResult() !== 1) {
            throw new \DomainException(Text::_('COM_MATEMATE_UPDATE_BUSY'));
        }
    }

    public static function unlock(DatabaseInterface $db, string $scope = 'write'): void
    {
        $key = self::key($db, $scope);
        $db->setQuery("SELECT RELEASE_LOCK($key)")->loadResult();
    }

    private static function key(DatabaseInterface $db, string $scope): string
    {
        return "CONCAT('matemate:',MD5(CONCAT(DATABASE(),".$db->quote(':'.$db->getPrefix().':'.$scope).')))';
    }

    // Detect corruption, missing and additional files. Authenticity requires a trusted external source.
    public static function intact(string $source): bool
    {
        $source = rtrim($source, '/\\');
        $index = $source.'/SHA256SUMS.json';
        if (!is_file($index) || is_link($index)) return false;
        $checksums = json_decode(file_get_contents($index), true);
        if (!$checksums || !is_array($checksums)) return false;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $name = str_replace('\\','/',substr($file->getPathname(),strlen($source)+1));
            if ($name === 'SHA256SUMS.json') continue;
            if ($file->isLink() || !$file->isFile() || !isset($checksums[$name])
                || $checksums[$name] !== hash_file('sha256',$file->getPathname())) return false;
            unset($checksums[$name]);
        }
        return !$checksums;
    }
}
