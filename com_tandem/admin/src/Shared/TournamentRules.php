<?php
/**
 * Pure tournament workflow rules, shared by administration and tests.
 */
namespace Tandem\Component\Tandem\Administrator\Shared;

final class TournamentRules
{
    /** Map administrator mutations to their required component ACL action. */
    public static function permissionForTask(string $task, int $playerId = 0): string
    {
        return match ($task) {
            'save_player' => $playerId > 0 ? 'core.edit' : 'core.create',
            'create_tournament' => 'core.create',
            'delete_player' => 'core.delete',
            'correct_result' => 'tandem.correct',
            'add_participants', 'create_fixed_team', 'delete_team', 'randomize_teams',
            'set_team_name', 'generate_round', 'set_result', 'finalize_tournament',
            'toggle_published', 'toggle_archived', 'change_nickname_only', 'change_round_count', 'change_rating_mode' => 'core.edit',
            default => throw new \InvalidArgumentException('Unbekannte Aktion.'),
        };
    }

    public static function canChangeRatingMode(string $status, int $generated): bool
    {
        return $status === 'planned' && $generated === 0;
    }

    /** Upper bound only; historical pairings may make fewer rounds feasible. */
    public static function maxRematchFreeRounds(int $count, bool $isDyp): int
    {
        if ($isDyp) {
            if ($count < 4) return 0;
            $matches = intdiv($count, 4);
            // Every match uses two previously unused partner pairs and one quartet.
            $partnerBound = intdiv($count * ($count - 1), 4 * $matches);
            $quartetBound = intdiv($count * ($count - 1) * ($count - 2) * ($count - 3), 24 * $matches);
            return min($partnerBound, $quartetBound);
        }
        if ($count < 2) return 0;
        return $count % 2 === 0 ? max(0, $count - 1) : $count;
    }

    public static function canChangeRoundCount(int $newCount, int $generated, bool $completed, bool $roundRobin): bool
    {
        return !$completed && !$roundRobin && $newCount >= max(1, $generated) && $newCount <= 30;
    }

    public static function canReportResult(bool $published, bool $isAdministrator): bool
    {
        return $published || $isAdministrator;
    }

    /**
     * Random teams must be drawn from the final participant list. Adding a
     * player after that draw would leave them unassigned to a team.
     */
    public static function canAddParticipants(bool $isPlanned, bool $isRandomFormat, bool $teamsAlreadyDrawn): bool
    {
        return $isPlanned && (!$isRandomFormat || !$teamsAlreadyDrawn);
    }
}
