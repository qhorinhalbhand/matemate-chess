<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Apply the current profile preference at output time, including old event snapshots. */
final class PublicIdentity
{
    public const OPTIONS = ['full', 'first', 'hidden'];

    public static function validate(string $value): string
    {
        if (!in_array($value, self::OPTIONS, true)) {
            throw new \InvalidArgumentException('Ungültige öffentliche Namensanzeige.');
        }
        return $value;
    }

    public static function listed(object $player): bool
    {
        return in_array($player->public_visibility ?? 'full', ['full', 'first'], true);
    }

    public static function visible(object $player, bool $ranking = false): bool
    {
        $field = $ranking ? 'show_ranking' : 'show_directory';
        return self::listed($player) && (int)($player->$field ?? 1) === 1;
    }

    /** Null permits the existing tournament name mode. Profile links also require directory visibility.
     * All other values are plain text. Escape them at the HTML boundary. */
    public static function restrictedLabel(object $player): ?string
    {
        $mode = $player->public_visibility ?? 'full';
        if ($mode === 'full') return null;
        $first = trim((string)($player->public_first_name ?? $player->first_name ?? ''));
        if ($first === '') return '–';
        if ($mode === 'first') return $first;
        return mb_substr($first, 0, 1, 'UTF-8').'.';
    }
}
