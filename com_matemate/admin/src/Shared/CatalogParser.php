<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use XMLReader;
use ZipArchive;

final class CatalogParser
{
    public const ZIP_LIMIT = 83886080;
    public const LIMITS = ['dsb'=>67108864, 'fide'=>1610612736];

    private static function check(bool $valid, string $stage = 'READ'): void
    {
        if (!$valid) throw new DomainException('COM_MATEMATE_CATALOG_STAGE_'.$stage);
    }

    /** Stream validated identities and profile fields without retaining the XML document. */
    public static function rows(string $source, string $file, string $country = '', ?int &$skipped = null): \Generator
    {
        self::check(isset(self::LIMITS[$source]) && is_file($file));
        $skipped = 0;
        $clubs = [];
        self::check($country === '' || ($source === 'fide' && preg_match('/^[A-Z]{3}$/D', $country)), 'COUNTRY');
        $limit = self::LIMITS[$source];
        $size = filesize($file);
        $temp = null;
        if (file_get_contents($file, false, null, 0, 2) === 'PK') {
            self::check(class_exists(ZipArchive::class), 'UNPACK');
            $zip = new ZipArchive();
            self::check($size <= self::ZIP_LIMIT && $zip->open($file) === true, 'UNPACK');
            try {
                self::check($zip->numFiles <= 10);
                $member = null;
                for ($i = 0; $i < $zip->numFiles; ++$i) {
                    $stat = $zip->statIndex($i);
                    $name = $stat['name'];
                    self::check(!strpbrk($name, "/\\:"));
                    if ($source === 'dsb' && strtolower($name) === 'vereine.csv') {
                        self::check(!$clubs && $stat['size'] <= 4194304);
                        $csv = $zip->getFromIndex($i, 4194305);
                        self::check(is_string($csv) && strlen($csv) === $stat['size']
                            && hash('crc32b',$csv) === sprintf('%08x', $stat['crc'] & 0xffffffff));
                        $stream = fopen('php://temp', 'w+b');
                        fwrite($stream, $csv);
                        rewind($stream);
                        foreach (self::records($stream, true) as $club) {
                            $clubs[strtoupper($club['zpsnummer'] ?? $club['zps'])] = $club['vereinsname'];
                        }
                    }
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
            } catch (\Throwable $e) {
                throw new DomainException('COM_MATEMATE_CATALOG_STAGE_UNPACK', 0, $e);
            } finally {
                $zip->close();
            }
        } else {
            self::check($size > 0 && $size <= $limit);
        }
        try {
            $count = 0;
            foreach (($source === 'dsb' ? self::csv($file, $clubs) : self::xml($file, $country, $skipped)) as $row) {
                self::check(++$count <= 3000000 && $row[1] !== '' && mb_strlen($row[1], 'UTF-8') <= 190
                    && !preg_match('/[\x00-\x1f\x7f]/', $row[1]));
                yield $row;
            }
            self::check($skipped * 100 <= $count + $skipped, 'ROWS');
            self::check($count > 0, $country !== '' ? 'COUNTRY' : 'READ');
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

    private static function profile(string $name, string $first, string $last, string $year, string $sex, string $date, string $club): array
    {
        [$family, $given] = array_pad(explode(',', $name, 2), 2, '');
        if (preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/D', $date, $parts)) {
            $date = $parts[3].'-'.$parts[2].'-'.$parts[1];
        }
        if (preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $date, $parts)
            && (int)$parts[1] >= 1900 && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) && $date <= date('Y-m-d')) {
            $year = $parts[1];
        } else {
            $date = null;
        }
        self::check(mb_strlen($club) <= 190 && !preg_match('/[\x00-\x1f\x7f]/', $club));
        $year = ctype_digit($year) ? (int)$year : 0;
        return [trim($first ?: $given), trim($last ?: $family), $year >= 1900 && $year <= (int)date('Y') ? $year : 0,
            ['m'=>'m','f'=>'f','w'=>'f','d'=>'d'][strtolower($sex)] ?? '', $date, $club];
    }

    private static function records($handle, bool $clubs): \Generator
    {
        $header = null;
        try {
            while (($line = fgets($handle, 8194)) !== false) {
                self::check(strlen($line) <= 8192 && !str_contains($line, "\0"));
                if (trim($line) === '') continue;
                $line = preg_replace('/^\xEF\xBB\xBF/', '', rtrim($line, "\r\n"));
                self::check((bool)preg_match('/^(?:"(?:[^"]|"")*"|[^",]*)(?:,(?:"(?:[^"]|"")*"|[^",]*))*$/D', $line));
                if (!mb_check_encoding($line, 'UTF-8')) $line = mb_convert_encoding($line, 'UTF-8', 'Windows-1252');
                $fields = str_getcsv($line, ',', '"', '');
                if (!$header) {
                    $header = array_map(static fn($v)=>preg_replace('/[^a-z0-9]/', '', strtolower($v)), $fields);
                    $header = str_replace(['namevorname','mitgliedsnummer'], ['name','mglnr'], $header);
                    if ($clubs) {
                        self::check(in_array('vereinsname',$header,true)
                            && (in_array('zpsnummer',$header,true) || in_array('zps',$header,true)));
                        continue;
                    }
                    self::check(count(array_unique($header)) === count($header)
                        && in_array('name', $header, true) && in_array('dwz', $header, true)
                        && (in_array('id', $header, true) || in_array('nuligapersonid', $header, true) || in_array('pkz', $header, true) || (in_array('zps', $header, true) && in_array('mglnr', $header, true))));
                    continue;
                }
                self::check(count($fields) === count($header));
                yield array_combine($header, array_map('trim', $fields));
            }
            self::check(feof($handle));
        } finally {
            fclose($handle);
        }
    }

    private static function csv(string $file, array $clubs): \Generator
    {
        foreach (self::records(fopen($file, 'rb'), false) as $data) {
            $person = strtoupper($data['nuligapersonid'] ?? $data['id'] ?? '');
            $id = $data['pkz'] ?? '';
            if ($person !== '' && $person !== '0') {
                self::check((bool)preg_match('/^(?:NU)?([1-9][0-9]{0,15})$/D', $person, $match));
                $id = 'NU'.$match[1];
            }

            if ($id === '' || $id === '0') {
                $id = strtoupper($data['zps'] ?? '').'-'.($data['mglnr'] ?? '');
                self::check((bool)preg_match('/^[A-Z0-9]{4,8}-[0-9]{1,10}$/D', $id));
            } else {
                self::check((bool)preg_match('/^(?:NU)?[1-9][0-9]{0,15}$/D', $id));
            }
            $clubId = strtoupper($data['zps'] ?? '');
            if (!preg_match('/^[A-Z0-9]{1,24}$/D', $clubId)) $clubId = '';
            $fide = ltrim($data['fideid'] ?? '', '0');
            self::check($fide === '' || (bool)preg_match('/^[1-9][0-9]{0,15}$/D', $fide), 'ID');
            $name = $data['name'];
            yield [$id, $name, self::rating($data['dwz']), self::rating($data['fideelozahl'] ?? ''),
                self::rating($data['fideelozahlschnellschach'] ?? ''), self::rating($data['fideelozahlblitz'] ?? ''),
                ...self::profile($name, $data['vorname'] ?? '', $data['nachname'] ?? '', $data['geburtsjahr'] ?? '', $data['geschlecht'] ?? '',
                    $data['geburtsdatum'] ?? '', $data['verein'] ?? $data['vereinsname'] ?? $clubs[$clubId] ?? ''), $clubId, $fide];
        }
    }

    private static function xml(string $file, string $country, int &$skipped): \Generator
    {
        self::check(class_exists(XMLReader::class), 'XML');
        $old = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $total = 0;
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
                        if (in_array($key, ['fideid','name','rating','rapid_rating','blitz_rating','birthday','sex','country','club','birthdate','birthyear'], true)) {
                            self::check(!isset($record[$key]));
                            $record[$key] = trim($reader->readString());
                        }
                    }
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === 1) {
                    self::check(++$total <= 3000000);
                    $data = $record;
                    $record = null;
                    if ($country !== '' && strtoupper($data['country'] ?? '') !== $country) continue;
                    $id = ltrim($data['fideid'] ?? '', '0');
                    $name = preg_replace('/\s+/u', ' ', $data['name'] ?? '');
                    try {
                        self::check((bool)preg_match('/^[1-9][0-9]{0,15}$/D', $id)
                            && $name !== '' && mb_strlen($name) <= 190 && !str_contains($name, "\x7f"));
                        $row = [$id, $name, 0, self::rating($data['rating'] ?? ''),
                            self::rating($data['rapid_rating'] ?? ''), self::rating($data['blitz_rating'] ?? ''),
                            ...self::profile($name, '', '', $data['birthyear'] ?? $data['birthday'] ?? '', $data['sex'] ?? '',
                                $data['birthdate'] ?? $data['birthday'] ?? '', $data['club'] ?? '')];
                    } catch (DomainException $error) {
                        ++$skipped;
                        continue;
                    }
                    yield $row;
                }
            }
            self::check(!libxml_get_last_error() && $record === null, 'XML');
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }
}
