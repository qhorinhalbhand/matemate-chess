<?php
declare(strict_types=1);

namespace MateMate\Component\MateMate\Administrator\Shared;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

require_once __DIR__.'/InitialRating.php';
require_once __DIR__.'/ModernRatings.php';

/** Installer only, under UpdateGuard's site and write locks. */
final class Chess960Migration
{
    public static function run(DatabaseInterface $db): array
    {
        $key = $db->quote('chess960_initial_107');
        $db->transactionStart();
        try {
            if ($db->setQuery("SELECT migration_id FROM #__matemate_migrations WHERE migration_id=$key FOR UPDATE")->loadResult()) {
                $db->transactionCommit();
                return [];
            }
            $counts = self::migrate($db);
            $db->setQuery("INSERT INTO #__matemate_migrations (migration_id) VALUES ($key)")->execute();
            $db->transactionCommit();
            return $counts;
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    private static function migrate(DatabaseInterface $db): array
    {
        $now = Factory::getDate()->toSql();
        $protected = $db->setQuery("SELECT player_id FROM #__matemate_model_history WHERE `system`='glicko2'
            UNION SELECT player_id FROM #__matemate_rating_starts WHERE `system`='glicko2'
            UNION SELECT g.white_id FROM #__matemate_single_games g JOIN #__matemate_tournaments t ON t.id=g.tournament_id
                WHERE t.discipline='960' AND g.result IS NOT NULL
            UNION SELECT g.black_id FROM #__matemate_single_games g JOIN #__matemate_tournaments t ON t.id=g.tournament_id
                WHERE t.discipline='960' AND g.result IS NOT NULL")->loadObjectList();
        $blocked = array_fill_keys(array_column($protected,'player_id'),true);
        $counts = ['estimated'=>0,'restored'=>0,'protected'=>0,'ambiguous'=>0];
        $cursor = 0;
        do {
            $rows = $db->setQuery("SELECT p.id,p.automatic_960,p.chess960_elo,p.dwz,p.elo,p.rapid_elo,p.blitz_elo,
                r.id AS rating_id,r.revision,r.reserved,r.model FROM #__matemate_players p
                LEFT JOIN #__matemate_ratings r ON r.player_id=p.id AND r.`system`='glicko2'
                WHERE p.id>$cursor AND (p.chess960_elo=1500 OR r.id IS NULL)
                ORDER BY p.id LIMIT 500 FOR UPDATE")->loadObjectList();
            foreach ($rows as $row) {
                $cursor = (int)$row->id;
                $missing = $row->rating_id === null;
                $state = $missing ? null : json_decode($row->model,true);
                if (isset($blocked[$cursor]) || $row->revision || $row->reserved || (!$missing && !self::untouched($state))) {
                    ++$counts['protected'];
                    continue;
                }
                $rating = (int)$row->chess960_elo;
                $initial = null;
                if (($rating===1500 && self::automatic($row,$state)) || ($missing && !$rating)) {
                    $initial = InitialRating::resolve('chess960',(array)$row,'migration');
                    $rating = $initial['value'];
                    $player = (object)['id'=>$cursor,'chess960_elo'=>$rating,'automatic_960'=>(int)($initial['source']!=='fixed')];
                    $db->updateObject('#__matemate_players',$player,'id');
                    ++$counts['estimated'];
                } elseif (!$missing) {
                    ++$counts['ambiguous'];
                    continue;
                }

                if ($missing) {
                    // Unknown provenance: restore the existing mirror without inventing a source or history.
                    $state = ModernRatings::initialModel('glicko2',$rating,$now,$initial);
                    ++$counts['restored'];
                } else {
                    $state['initial'] = $initial;
                    $state['rating'] = (float)$rating;
                }
                $model = json_encode($state,JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
                if ($missing) {
                    $record = (object)['player_id'=>$cursor,'system'=>'glicko2','revision'=>0,'reserved'=>0,'model'=>$model];
                    $db->insertObject('#__matemate_ratings',$record,'id');
                } else {
                    $record = (object)['id'=>(int)$row->rating_id,'model'=>$model];
                    $db->updateObject('#__matemate_ratings',$record,'id');
                }
            }
        } while (count($rows)===500);
        return $counts;
    }

    private static function untouched(mixed $state): bool
    {
        return is_array($state) && ($state['played']??null)===0 && array_key_exists('last_played',$state)
            && $state['last_played']===null && !isset($state['manual_estimate'])
            && in_array($state['rating']??null,[1500,1500.0],true)
            && isset($state['rd'],$state['volatility'],$state['uncertainty'],$state['anchor']);
    }

    private static function automatic(object $row,?array $state): bool
    {
        if (!array_key_exists('initial',$state??[])) return (int)$row->automatic_960===1;
        $initial = $state['initial'];
        if (!is_array($initial) || !in_array($initial['value']??null,[1500,1500.0],true)) return false;
        return in_array($initial['source']??null,['weighted','dwz','elo','rapid_elo','blitz_elo','fixed'],true);
    }
}
