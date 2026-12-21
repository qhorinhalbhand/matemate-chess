<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

require_once __DIR__.'/RatingTimeline.php';
require_once __DIR__.'/SeedRating.php';

/** Common presentation for the administrator editor and public player profiles. */
final class RatingRenderer
{
    public const LABELS = ['openskill'=>'Tandem-ELO', 'glicko2'=>'Chess960-ELO'];

    public static function number(array $state): string
    {
        return RatingEngine::display((float)$state['rating']) . ($state['provisional'] ? '?' : '');
    }

    public static function seedField(object $t): string
    {
        if (SeedRating::config($t)) return 'seed_rating';
        $policy = json_decode($t->rating_policy ?? '', true);
        return match ($t->discipline ?? 'classic') {
            'tandem'=>'entry_elo', 'rapid'=>'entry_rapid_elo', 'blitz'=>'entry_blitz_elo', '960'=>'entry_chess960_elo',
            default=>($policy['pairing_source'] ?? 'dwz') === 'elo' ? 'entry_classic_elo' : 'entry_dwz',
        };
    }

    public static function seedLabel(object $t): string
    {
        return match (self::seedField($t)) {
            'seed_rating'=>Text::_('COM_MATEMATE_SEED_LABEL'),
            'entry_elo'=>'Tandem-ELO', 'entry_rapid_elo'=>'Rapid-ELO', 'entry_blitz_elo'=>'Blitz-ELO',
            'entry_chess960_elo'=>'Chess960-ELO', 'entry_classic_elo'=>'Klassik-ELO', default=>'DWZ',
        };
    }

    public static function seedValue(object $t, object $snapshot, bool $showSource=true): string
    {
        $value = (float)($snapshot->{self::seedField($t)} ?? 0);
        $label=$value > 0 ? RatingEngine::display($value) : '–';
        return (!$showSource || empty($snapshot->seed_source))?$label:$label.' · '.Text::_('COM_MATEMATE_SEED_'.strtoupper($snapshot->seed_source));
    }

    public static function change(float $before, float $after): string
    {
        return RatingEngine::display($before).' → '.RatingEngine::display($after)
            .' ('.RatingEngine::displayDelta($after-$before).')';
    }

    public static function profile(array $states, array $history, bool $public, array $stats): string
    {
        $h = [MateMateService::class, 'h'];
        $html = '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_MODEL_STATUS').'</h3>'
            .'<div class="matemate-table-wrap table-responsive"><table class="matemate-table table table-sm"><thead><tr>'
            .'<th>'.Text::_('COM_MATEMATE_MODEL').'</th><th>Tandem-ELO</th><th>Chess960-ELO</th></tr></thead><tbody>';
        $os = $states['openskill'];
        $g2 = $states['glicko2'];
        $chess = $stats['chess960'];
        $status = static fn($s)=>Text::_($s['provisional'] ? 'COM_MATEMATE_PROVISIONAL' : 'COM_MATEMATE_ESTABLISHED');
        $rows = [
            'PROFILE_CURRENT'=>[self::number($os),self::number($g2)],
            'PROFILE_PEAK'=>[RatingEngine::display($stats['peak']),RatingEngine::display($chess['peak'])],
            'RATED_GAMES'=>[$stats['played'],$chess['played']],
            'PROFILE_WINS'=>[$stats['wins'],$chess['wins']],
            'PROFILE_DRAWS'=>['–',$chess['draws']],
            'PROFILE_LOSSES'=>[$stats['losses'],$chess['losses']],
            'UNCERTAINTY'=>[round($os['uncertainty'],2),round($g2['uncertainty'],2)],
            'STATUS'=>[$status($os),$status($g2)],
        ];
        if ((int)$os['played']!==$stats['played'] || (int)$g2['played']!==$chess['played']) {
            $rows['PROFILE_EXPERIENCE'] = [$os['played'],$g2['played']];
        }
        if (!$public) $rows['LAST_PLAYED'] = [$os['last_played'] ?: '–',$g2['last_played'] ?: '–'];
        foreach ($rows as $key=>[$a,$b]) {
            $html .= '<tr><th scope="row">'.Text::_('COM_MATEMATE_'.$key).'</th><td>'.$h($a).'</td><td>'.$h($b).'</td></tr>';
        }
        if (!$public) {
            $html .= '<tr><th scope="row">'.Text::_('COM_MATEMATE_MODEL').'</th><td>μ '.round($os['mu'],8).' · σ '.round($os['sigma'],8)
                .'</td><td>RD '.round($g2['rd'],8).' · σ '.round($g2['volatility'],8).'</td></tr>';
        }
        $html .= '</tbody></table></div><p class="matemate-footnote">'.Text::_('COM_MATEMATE_PROFILE_RATED_HINT').' '.Text::_('COM_MATEMATE_PROVISIONAL_HINT').'</p>';
        if (!$history) return $html.'</section>';
        $html .= '<h3>'.Text::_('COM_MATEMATE_MODEL_HISTORY').'</h3><div class="matemate-table-wrap table-responsive"><table class="matemate-table table table-sm"><thead><tr>';
        foreach (['EVENT', 'MODEL', 'RATING_CHANGE', 'UNCERTAINTY', 'RATED_GAMES'] as $key) {
            $html .= '<th scope="col">'.Text::_('COM_MATEMATE_'.$key).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($history as $row) {
            $before = json_decode($row->before_state, true);
            $after = json_decode($row->after_state, true);
            $label = self::LABELS[$row->system] ?? $row->system;
            $html .= '<tr><td>'.$h($row->title ?: ($row->deleted_title ?? Text::_('COM_MATEMATE_MANUAL'))).'<br>'.$h($row->created).'</td>'
                .'<td>'.$h($label).'<br><small>'.$h($row->algorithm).'</small></td>'
                .'<td>'.self::change($before['rating'],$after['rating']).'</td>'
                .'<td>'.round($before['uncertainty'], 2).' → '.round($after['uncertainty'], 2).'</td>'
                .'<td>'.(int)$row->games.'</td></tr>';
        }
        return $html.'</tbody></table></div></section>';
    }
}
