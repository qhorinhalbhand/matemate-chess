<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

/** Receives only public histories. The legacy Tandem projection overlaps OpenSkill. */
final class RatingTimeline
{
    private array $series = ['openskill'=>[], 'glicko2'=>[]];

    public function __construct(array $legacy, array $models)
    {
        $seen = [];
        foreach (array_reverse($models) as $row) {
            $before = json_decode($row->before_state,true);
            $after = json_decode($row->after_state,true);
            $seen[$row->system][$row->tournament_id] = true;
            $this->series[$row->system][] = [
                'date'=>$row->created, 'title'=>$row->title.' · '.$row->algorithm,
                'before'=>$before['rating'], 'after'=>$after['rating'],
                'uncertainty'=>round($before['uncertainty'],2).' → '.round($after['uncertainty'],2),
                'games'=>(int)$row->games,
            ];
        }
        foreach ($legacy as $row) {
            if (isset($seen['openskill'][$row->tournament_id])) continue;
            $cause = $row->tournament_id ? $row->tournament_title.' · '.match($row->rating_mode) {
                'openskill'=>'OpenSkill', 'auto'=>Text::_('COM_MATEMATE_PROFILE_AUTO'), default=>Text::_('COM_MATEMATE_PROFILE_FIXED'),
            } : Text::_('COM_MATEMATE_MANUAL');
            $this->series['openskill'][] = [
                'date'=>$row->created,'title'=>$cause,'before'=>$row->value_before,
                'after'=>$row->value_after,'uncertainty'=>'–','games'=>'–',
            ];
        }
        foreach ($this->series as &$rows) usort($rows,static fn($a,$b)=>strcmp($a['date'],$b['date']));
    }

    public function tables(): string
    {
        $html = '';
        foreach ($this->series as $system=>$rows) {
            $html .= '<section class="matemate-section"><h3>'.RatingRenderer::LABELS[$system].' · '.Text::_('COM_MATEMATE_PROFILE_CHANGES')
                .'</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr>';
            foreach (['PROFILE_DATE','EVENT','PROFILE_BEFORE','PROFILE_DELTA','PROFILE_AFTER','UNCERTAINTY','RATED_GAMES'] as $key) {
                $html .= '<th scope="col">'.Text::_('COM_MATEMATE_'.$key).'</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach (array_reverse($rows) as $row) {
                $html .= '<tr><td>'.MateMateService::h(substr($row['date'],0,10)).'</td><td>'.MateMateService::h($row['title']).'</td>'
                    .'<td>'.RatingEngine::display($row['before']).'</td><td>'.RatingEngine::displayDelta($row['after']-$row['before']).'</td>'
                    .'<td>'.RatingEngine::display($row['after']).'</td><td>'.$row['uncertainty'].'</td><td>'.$row['games'].'</td></tr>';
            }
            if (!$rows) $html .= '<tr><td colspan="7">'.Text::_('COM_MATEMATE_PROFILE_NO_CHANGES').'</td></tr>';
            $html .= '</tbody></table></div></section>';
        }
        return $html;
    }

    public function chart(): string
    {
        $all = array_merge(...array_values($this->series));
        if (!$all) return '';
        $values = array_column($all,'after');
        $dates = array_column($all,'date');
        $first = strtotime(min($dates));
        $duration = max(1,strtotime(max($dates))-$first);
        $low = floor(min($values))-1;
        $high = ceil(max($values))+1;
        $legend = $lines = '';
        foreach ($this->series as $system=>$rows) {
            if (!$rows) continue;
            $label = RatingRenderer::LABELS[$system];
            $legend .= '<input checked type="checkbox" id="mm-'.$system.'"><label for="mm-'.$system.'">'.$label.'</label> ';
            $points = [];
            $dots = '';
            foreach ($rows as $row) {
                $x = round(53+370*(strtotime($row['date'])-$first)/$duration,2);
                $y = round(12+134*($high-$row['after'])/($high-$low),2);
                $points[] = $x.','.$y;
                $dots .= '<circle cx="'.$x.'" cy="'.$y.'" r="3"><title>'.$label.' · '.MateMateService::h($row['date']).' · '.RatingEngine::display($row['after']).'</title></circle>';
            }
            $lines .= '<g class="mm-'.$system.'"><polyline points="'.implode(' ',$points).'" fill="none" stroke="currentColor" stroke-width="2"/>'.$dots.'</g>';
        }
        $title = Text::_('COM_MATEMATE_MODEL_HISTORY');
        return '<section class="matemate-section mm-rating-chart"><h3>'.$title.'</h3>'.$legend
            .'<svg viewBox="0 0 432 178" role="img" aria-label="'.$title.'" fill="currentColor" font-size="14">'
            .'<path d="M47 12V146H424" fill="none" stroke="currentColor"/><text x="0" y="17">'.$high.'</text><text x="0" y="146">'.$low.'</text>'
            .'<text x="47" y="170">'.MateMateService::h(substr(min($dates),0,10)).'</text>'
            .'<text text-anchor="end" x="424" y="170">'.MateMateService::h(substr(max($dates),0,10)).'</text>'
            .$lines.'</svg></section>';
    }
}
