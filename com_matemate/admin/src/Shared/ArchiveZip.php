<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use ZipArchive;

/** Fixed two-entry envelope. Never extract paths supplied by an upload. */
final class ArchiveZip
{
    public const LIMIT = 12582912;

    public const SNAPSHOT_LIMIT = 48 * 1048576;

    private static function limit(string $kind,string $key): int
    {
        return $kind==='snapshot' && $key!=='' ? self::SNAPSHOT_LIMIT : self::LIMIT;
    }

    public static function check(bool $valid): void
    {
        if (!$valid) throw new DomainException('COM_MATEMATE_DATA_INVALID');
    }

    private static function manifest(string $json, string $kind, string $key): array
    {
        $snapshot = $kind === 'snapshot';
        self::check($snapshot === ($key !== ''));
        return [
            'format'=>1, 'component'=>ReleaseInfo::VERSION, 'kind'=>$kind,
            'bytes'=>strlen($json), 'sha256'=>hash('sha256',$json),
            'local'=>$snapshot ? hash_hmac('sha256',ReleaseInfo::VERSION."\0".$json,$key) : null,
        ];
    }

    public static function write(array $data, string $kind, string $key=''): string
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        self::check(strlen($json) <= self::limit($kind,$key));
        $tmp = tempnam(sys_get_temp_dir(),'mm');
        self::check($tmp !== false);
        try {
            $zip = new ZipArchive();
            self::check($zip->open($tmp,ZipArchive::OVERWRITE) === true);
            self::check($zip->addFromString('manifest.json',json_encode(self::manifest($json,$kind,$key),JSON_THROW_ON_ERROR)));
            self::check($zip->addFromString('rows.json',$json));
            self::check($zip->close());
            $bytes = file_get_contents($tmp);
            self::check(is_string($bytes) && strlen($bytes) <= self::limit($kind,$key));
            return $bytes;
        } finally {
            unset($zip);
            unlink($tmp);
        }
    }

    public static function read(string $bytes, string $kind, string $key=''): array
    {
        self::check(strlen($bytes) <= self::limit($kind,$key) && str_starts_with($bytes,"PK\x03\x04"));
        $tmp = tempnam(sys_get_temp_dir(),'mm');
        self::check($tmp !== false);
        try {
            self::check(file_put_contents($tmp,$bytes) === strlen($bytes));
            $zip = new ZipArchive();
            self::check($zip->open($tmp,ZipArchive::RDONLY | ZipArchive::CHECKCONS) === true && $zip->numFiles === 2);
            foreach (['manifest.json'=>1024,'rows.json'=>self::limit($kind,$key)] as $entry=>$limit) {
                $stat = $zip->statName($entry);
                self::check($stat && $stat['size'] <= $limit && !$stat['encryption_method']);
                $content = $zip->getFromName($entry,$limit+1);
                self::check(is_string($content) && strlen($content) === $stat['size']);
                $entries[$entry] = $content;
            }
            $json = $entries['rows.json'];
            $manifest = json_decode($entries['manifest.json'], true, 4);
            self::check(is_array($manifest) && hash_equals(json_encode(self::manifest($json,$kind,$key)),json_encode($manifest)));
            $data = json_decode($json,true,64);
            self::check(is_array($data));
            return $data;
        } finally {
            unset($zip);
            unlink($tmp);
        }
    }
}
