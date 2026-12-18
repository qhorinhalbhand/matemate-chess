<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

/** Chess cohorts use inclusive birth years, independent of birthday. */
final class AgeClass
{
    private const CLASSES = ['u8','u10','u12','u14','u16','u18','u20','s50','s60','s65'];

    public static function year(?object $t = null): int
    {
        return (int)($t->age_year ?? 0) ?: (int)substr($t->event_date ?? date('Y'), 0, 4);
    }

    public static function group(object $t): int
    {
        $limit = (int)($t->age_group ?? -1);
        if ($limit < 0 && class_exists(ComponentHelper::class)) {
            $limit = (int)ComponentHelper::getParams('com_matemate')->get('age_group', 0);
        }
        return $limit >= 1 && $limit <= 120 ? $limit : 0;
    }

    public static function settings(array $data): array
    {
        $result = [];
        foreach (['age_year'=>[1900,9999,0], 'age_group'=>[0,120,-1]] as $field=>[$min,$max,$default]) {
            if (!isset($data[$field])) continue;
            $value = $data[$field];
            if ($value === '') $value = $default;
            if ((!is_string($value) && !is_int($value)) || !preg_match('/^-?\d{1,4}$/D', (string)$value)
                || ((int)$value !== $default && ($value < $min || $value > $max))) {
                throw new \InvalidArgumentException(Text::_('COM_MATEMATE_AGE_INVALID'));
            }
            $result[$field] = (int)$value;
        }
        return $result;
    }

    public static function cutoff(int $year, int $limit): int
    {
        return $year - $limit;
    }

    public static function fromYear(int $born, int $year, int $minimum): bool
    {
        return $born >= 1900 && $born <= $year && $born >= $minimum;
    }

    public static function youth(int $born, int $year, int $limit): bool
    {
        return $limit > 0 && self::fromYear($born, $year, self::cutoff($year, $limit));
    }

    public static function senior(int $born, int $year, int $limit): bool
    {
        return $born >= 1900 && $born <= self::cutoff($year, $limit);
    }

    public static function matches(int $born, int $year, string $key): bool
    {
        if ($born < 1900 || $born > $year) return $key === 'unknown';
        if ($key === 'adult') return !self::youth($born,$year,18) && !self::senior($born,$year,60);
        if (!in_array($key,self::CLASSES,true)) return false;
        $limit = (int)substr($key,1);
        return $key[0] === 'u' ? self::youth($born,$year,$limit) : self::senior($born,$year,$limit);
    }

    public static function keys(int $born, int $year): array
    {
        return array_values(array_filter([...self::CLASSES,'adult','unknown'],
            static fn($key)=>self::matches($born,$year,$key)));
    }

    public static function options(int $year): array
    {
        $options = [];
        foreach (self::CLASSES as $key) {
            $limit = (int)substr($key,1);
            $pattern = $key[0] === 'u' ? 'COM_MATEMATE_AGE_YOUNGER' : 'COM_MATEMATE_AGE_OLDER';
            $options[$key] = sprintf(Text::_($pattern), $limit, self::cutoff($year,$limit));
        }
        return $options;
    }
}
