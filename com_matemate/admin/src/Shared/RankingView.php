<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

final class RankingView
{
    private static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_RANK_'.strtoupper($key)));
    }

    public static function header(object $t): string
    {
        $config = Ranking::config($t);
        $html = '<section class="matemate-section"><h3>'.self::label('table').'</h3>';
        if ($config['active']) {
            $html .= '<p>'.self::label('order').' · '.implode(' → ',array_map(self::label(...),$config['active'])).'</p>';
        }
        $html .= '<div class="matemate-table-wrap table-responsive"><table class="matemate-table table"><thead><tr><th>'
            .self::label('rank').'</th><th>'.self::label(S::isSingle($t)||S::isDyp($t)?'player':'team').'</th>';
        foreach ([...$config['active'],...$config['info']] as $key) {
            $info = in_array($key,$config['info'],true);
            $html .= '<th>'.self::label($key).($info?' <small>('.self::label('info').')</small>':'').'</th>';
        }
        return $html.'</tr></thead><tbody>';
    }

    /** Name and adjustment are already rendered, including public privacy filtering. */
    public static function row(array $config, object $row, string $name, string $adjustment=''): string
    {
        $rank = (int)$row->rank;
        $end = (int)($row->rank_end??0);
        $place = $end>$rank ? '<details><summary>'.$rank.'</summary>'.$rank.'–'.$end.'</details>' : (string)$rank;
        $html = '<tr><td>'.$place.'</td><td>'.$name.$adjustment.'</td>';
        foreach ([...$config['active'],...$config['info']] as $key) {
            $value = $row->$key ?? null;
            if ($value!==null && $key==='win_rate') $value=round(100*$value,2).'%';
            if ($value!==null && in_array($key,['overperformance','partner_rating','opponent_rating'],true)) $value=round($value,3);
            $html .= '<td>'.($value===null?'–':S::h((string)$value)).'</td>';
        }
        return $html.'</tr>';
    }

    public static function seriesFields(string $order): string
    {
        $selected = explode(',',$order);
        $html = '<fieldset class="mb-3"><legend class="h6">'.self::label('series').'</legend>';
        for ($i=0; $i<count(SeriesScoring::CRITERIA); $i++) {
            $html .= '<label>'.($i+1).'. <select class="form-select" name="ranking_order[]"><option value="">–</option>';
            foreach (SeriesScoring::CRITERIA as $key) {
                $html .= '<option value="'.$key.'"'.(($selected[$i]??'')===$key?' selected':'').'>'.self::label($key).'</option>';
            }
            $html .= '</select></label> ';
        }
        return $html.'</fieldset>';
    }

    public static function editor(object $t, string $fields): string
    {
        if (!empty($t->rule_profile) && $t->status!=='planned') return '';
        if ($t->format==='team_ko' || S::isSingleKnockout($t) || $t->archived || $t->status==='completed') return '';
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.ranking','com_matemate/ranking.js',['version'=>'auto'],['defer'=>true]
        );
        $config = Ranking::config($t);
        $order = array_unique([...$config['active'],...$config['info'],...Ranking::available($t)]);
        $html = '<details class="mb-3"><summary>'.self::label('order').'</summary><form method="post" data-ranking'.(!empty($t->rule_profile)?' data-strict':'').' >'.$fields
            .'<input type="hidden" name="tournament_id" value="'.(int)$t->id.'">'
            .'<input type="hidden" name="ranking_revision" value="'.hash('sha256',(string)($t->ranking_config??'')).'">'
            .'<div data-criteria>';
        foreach ($order as $key) {
            $mode = in_array($key,$config['active'],true)?'active':(in_array($key,$config['info'],true)?'info':'off');
            $html .= '<div class="my-2 border rounded p-2" draggable="true" data-key="'.$key.'">'
                .'<div class="d-flex align-items-center gap-2 flex-wrap"><b data-priority></b><strong>'.self::label($key).'</strong>'
                .'<button type="button" class="btn btn-sm btn-outline-secondary" data-up aria-label="'.self::label($key).' '.self::label('up').'">↑</button>'
                .'<button type="button" class="btn btn-sm btn-outline-secondary" data-down aria-label="'.self::label($key).' '.self::label('down').'">↓</button>'
                .'<select class="form-select w-auto" aria-label="'.self::label($key).'" name="ranking['.$key.']">';
            foreach (['active','info','off'] as $value) {
                if ($key==='direct' && $value==='info') continue;
                $html .= '<option value="'.$value.'"'.($mode===$value?' selected':'').'>'.self::label($value).'</option>';
            }
            $html .= '</select></div><small>'.self::label($key.'_hint').'</small></div>';
        }
        $html .= '</div><p role="status" class="alert alert-warning" data-warning'.($config['active'][0]==='points'?' hidden':'').'>'.self::label('warning').'</p>';
        if ($t->status!=='planned' || S::rounds((int)$t->id)) {
            $html .= '<label class="d-block mb-2"><input required type="checkbox" name="confirm_ranking" value="1"> '.self::label('confirm').'</label>';
        }
        $html.=RankingTemplates::fields($t);
        return $html.'<button type="button" class="btn btn-secondary" data-standard="'.implode(',',!empty($t->rule_profile)?StrictRules::DEFAULTS['active']:(str_starts_with($t->format,'monster_')?Ranking::MONSTER:Ranking::STANDARD)).'">'.self::label('reset').'</button> '
            .'<button type="button" class="btn btn-secondary" data-simple>'.self::label('simple').'</button> '
            .'<button class="btn btn-primary">'.Text::_('JSAVE').'</button></form></details>';
    }
}
