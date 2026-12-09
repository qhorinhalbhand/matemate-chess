<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use XMLReader;
use ZipArchive;

final class CatalogParser
{
    public const ZIP_LIMIT = 83886080;
    public const LIMITS = ['dsb'=>67108864, 'fide'=>1610612736];

    private static function check(bool $valid): void
    {
        if (!$valid) throw new DomainException('COM_TANDEM_CATALOG_INVALID');
    }

    /** Yield external ID, name, DWZ, standard, rapid, blitz. Never extract user paths. */
    public static function rows(string $source, string $file): \Generator
    {
        self::check(isset(self::LIMITS[$source]) && is_file($file));
        $limit = self::LIMITS[$source];
        $size = filesize($file);
        $temp = null;
        if (file_get_contents($file, false, null, 0, 2) === 'PK') {
            $zip = new ZipArchive();
            self::check($size <= self::ZIP_LIMIT && $zip->open($file) === true);
            try {
                self::check($zip->numFiles <= 10);
                $member = null;
                for ($i = 0; $i < $zip->numFiles; ++$i) {
                    $stat = $zip->statIndex($i);
                    $name = $stat['name'];
                    self::check(!strpbrk($name, "/\\:"));
                    if ($source === 'dsb' ? strtolower($name) === 'spieler.csv' : str_ends_with(strtolower($name), '.xml')) {
                        self::check(!$member && $stat['size'] > 0 && $stat['size'] <= $limit);
                        $member = $stat;
                    }
                }
                self::check((bool)$member);
                $stream = $zip->getStream($member['name']);
                $temp = tmpfile();
                self::check($stream && $temp && stream_copy_to_stream($stream, $temp, $member['size'] + 1) === $member['size']);
                fclose($stream);
                fflush($temp);
                $file = stream_get_meta_data($temp)['uri'];
                self::check(hash_file('crc32b', $file) === sprintf('%08x', $member['crc'] & 0xffffffff));
            } finally {
                $zip->close();
            }
        } else {
            self::check($size > 0 && $size <= $limit);
        }
        try {
            $count = 0;
            foreach (($source === 'dsb' ? self::csv($file) : self::xml($file)) as $row) {
                self::check(++$count <= 3000000 && $row[1] !== '' && mb_strlen($row[1], 'UTF-8') <= 190
                    && !preg_match('/[\x00-\x1f\x7f]/', $row[1]));
                yield $row;
            }
            self::check($count > 0);
        } finally {
            if ($temp) fclose($temp);
        }
    }

    private static function rating(string $value): int
    {
        $value = trim($value);
        self::check($value === '' || (preg_match('/^[0-9]{1,4}$/D', $value) && (int)$value <= 5000));
        return (int)$value;
    }

    private static function csv(string $file): \Generator
    {
        $handle = fopen($file, 'rb');
        $header = null;
        try {
            while (($line = fgets($handle, 8194)) !== false) {
                self::check(strlen($line) <= 8192 && !str_contains($line, "\0"));
                if (trim($line) === '') continue;
                $line = preg_replace('/^\xEF\xBB\xBF/', '', rtrim($line, "\r\n"));
                self::check((bool)preg_match('/^(?:"(?:[^"]|"")*"|[^",]*)(?:,(?:"(?:[^"]|"")*"|[^",]*))*$/D', $line));
                $fields = str_getcsv($line, ',', '"', '');
                if (!$header) {
                    $header = array_map(static fn($v)=>preg_replace('/[^a-z0-9]/', '', strtolower($v)), $fields);
                    $header = str_replace(['namevorname','mitgliedsnummer'], ['name','mglnr'], $header);
                    self::check(count(array_unique($header)) === count($header)
                        && in_array('name', $header, true) && in_array('dwz', $header, true)
                        && (in_array('pkz', $header, true) || (in_array('zps', $header, true) && in_array('mglnr', $header, true))));
                    continue;
                }
                self::check(count($fields) === count($header));
                $data = array_combine($header, array_map('trim', $fields));
                $id = $data['pkz'] ?? '';
                if ($id === '' || $id === '0') {
                    $id = strtoupper($data['zps'] ?? '').'-'.($data['mglnr'] ?? '');
                    self::check((bool)preg_match('/^[A-Z0-9]{4,8}-[0-9]{1,10}$/D', $id));
                } else {
                    self::check((bool)preg_match('/^[1-9][0-9]{0,15}$/D', $id));
                }
                $name = $data['name'];
                if (!mb_check_encoding($name, 'UTF-8')) $name = mb_convert_encoding($name, 'UTF-8', 'Windows-1252');
                yield [$id, $name, self::rating($data['dwz']), 0, 0, 0];
            }
            self::check(feof($handle));
        } finally {
            fclose($handle);
        }
    }

    private static function xml(string $file): \Generator
    {
        $old = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $reader = new XMLReader();
        $record = null;
        try {
            self::check($reader->open($file, null, LIBXML_NONET | LIBXML_COMPACT));
            while ($reader->read()) {
                self::check(!in_array($reader->nodeType, [XMLReader::DOC_TYPE, XMLReader::ENTITY_REF], true));
                if ($reader->nodeType === XMLReader::ELEMENT) {
                    $key = $reader->name;
                    if ($reader->depth === 0) {
                        self::check($key === 'playerslist');
                    } elseif ($reader->depth === 1) {
                        self::check($key === 'player' && !$reader->isEmptyElement);
                        $record = [];
                    } else {
                        self::check($reader->depth === 2);
                        if (in_array($key, ['fideid','name','rating','rapid_rating','blitz_rating'], true)) {
                            self::check(!isset($record[$key]));
                            $record[$key] = trim($reader->readString());
                        }
                    }
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === 1) {
                    self::check(count($record) === 5 && (bool)preg_match('/^[1-9][0-9]{0,15}$/D', $record['fideid']));
                    yield [$record['fideid'], $record['name'], 0, self::rating($record['rating']),
                        self::rating($record['rapid_rating']), self::rating($record['blitz_rating'])];
                    $record = null;
                }
            }
            self::check(!libxml_get_last_error() && $record === null);
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }
}
