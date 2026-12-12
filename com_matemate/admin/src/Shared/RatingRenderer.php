<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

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
        $policy = json_decode($t->rating_policy ?? '', true);
        return match ($t->discipline ?? 'classic') {
            'tandem'=>'entry_elo', 'rapid'=>'entry_rapid_elo', 'blitz'=>'entry_blitz_elo', '960'=>'entry_chess960_elo',
            default=>($policy['pairing_source'] ?? 'dwz') === 'elo' ? 'entry_classic_elo' : 'entry_dwz',
        };
    }

    public static function seedLabel(object $t): string
    {
        return match (self::seedField($t)) {
            'entry_elo'=>'Tandem-ELO', 'entry_rapid_elo'=>'Rapid-ELO', 'entry_blitz_elo'=>'Blitz-ELO',
            'entry_chess960_elo'=>'Chess960-ELO', 'entry_classic_elo'=>'Klassik-ELO', default=>'DWZ',
        };
    }

    public static function seedValue(object $t, object $snapshot): string
    {
        $value = (float)($snapshot->{self::seedField($t)} ?? 0);
        return $value > 0 ? RatingEngine::display($value) : '–';
    }

    public static function change(float $before, float $after): string
    {
        return RatingEngine::display($before).' → '.RatingEngine::display($after)
            .' ('.RatingEngine::displayDelta($after-$before).')';
    }

    public static function profile(array $states, array $history, bool $public): string
    {
        $h = [MateMateService::class, 'h'];
        $html = '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_MODEL_STATUS').'</h3>';
        foreach (self::LABELS as $system=>$label) {
            $s = $states[$system];
            $values = [
                $label => self::number($s),
                Text::_('COM_MATEMATE_UNCERTAINTY') => round($s['uncertainty'], 2),
                Text::_('COM_MATEMATE_RATED_GAMES') => (int)$s['played'],
                Text::_('COM_MATEMATE_STATUS') => Text::_($s['provisional'] ? 'COM_MATEMATE_PROVISIONAL' : 'COM_MATEMATE_ESTABLISHED'),
            ];
            if (!$public) {
                $values[Text::_('COM_MATEMATE_LAST_PLAYED')] = $s['last_played'] ?: '–';
                foreach (($system === 'openskill' ? ['μ'=>'mu', 'σ'=>'sigma'] : ['RD'=>'rd', 'σ'=>'volatility']) as $symbol=>$key) {
                    $values[$symbol] = round($s[$key], 8);
                }
            }
            $html .= '<dl class="row">';
            foreach ($values as $key=>$value) {
                $html .= '<dt class="col-7">'.$h($key).'</dt><dd class="col-5">'.$h($value).'</dd>';
            }
            $html .= '</dl>';
        }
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
            $html .= '<tr><td>'.$h($row->title ?: Text::_('COM_MATEMATE_MANUAL')).'<br>'.$h($row->created).'</td>'
                .'<td>'.$h($label).'<br><small>'.$h($row->algorithm).'</small></td>'
                .'<td>'.self::change($before['rating'],$after['rating']).'</td>'
                .'<td>'.round($before['uncertainty'], 2).' → '.round($after['uncertainty'], 2).'</td>'
                .'<td>'.(int)$row->games.'</td></tr>';
        }
        return $html.'</tbody></table></div></section>';
    }
}
