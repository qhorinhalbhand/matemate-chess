<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

require_once __DIR__.'/AgeClass.php';
require_once __DIR__.'/PlayerProfile.php';
require_once __DIR__.'/ReleaseInfo.php';

/** Private roster controls for authorised player editors and tournament managers. */
final class PlayerPicker
{
    private static function label(string $key): string
    {
        return Text::_('COM_MATEMATE_PICK_'.strtoupper($key));
    }

    private static function labels(array $keys): array
    {
        return array_combine($keys,array_map([self::class,'label'],$keys));
    }

    private static function select(string $key, array $choices): string
    {
        $html = '<label>'.S::h(self::label($key)).'<select class="form-select form-select-sm" data-filter="'.$key.'">';
        foreach ($choices as $value=>$label) {
            $html .= '<option value="'.S::h($value).'">'.S::h($label).'</option>';
        }
        return $html.'</select></label>';
    }

    public static function gender(object $player): string
    {
        return self::label(in_array($player->gender ?? '', ['m','f','d'], true) ? $player->gender : 'unknown');
    }

    public static function controls(array $players, int $year, ?string $rating = null): string
    {
        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->registerAndUseStyle('com_matemate.picker', 'com_matemate/picker.css', ['version'=>ReleaseInfo::VERSION]);
        $assets->registerAndUseScript('com_matemate.fold', 'com_matemate/fold.js', ['version'=>'auto'], ['defer'=>true]);
        $assets->registerAndUseScript('com_matemate.picker', 'com_matemate/picker.js', ['version'=>'auto'], ['defer'=>true], ['com_matemate.fold']);

        $all = [''=>self::label('any')];
        $unknown = ['unknown'=>self::label('unknown')];
        $clubs = [];
        foreach ($players as $p) {
            $club = trim($p->club ?? '');
            if ($club !== '') {
                $clubs['club:'.$club] = $club;
            }
        }
        natcasesort($clubs);
        $html = '<div hidden data-picker-tools><div class="mm-picker-fields">';
        foreach (['search','min','max'] as $key) {
            $html .= '<label>'.S::h(self::label($key)).'<input class="form-control form-control-sm" data-filter="'.$key.'" '
                .($key==='search' ? 'type="search"' : 'type="text" inputmode="numeric" maxlength="4"').'></label>';
        }
        $visibility=$rating===null && array_any($players,static fn($p)=>!empty($p->canSeeVisibility));
        $bulk=$rating===null && array_any($players,static fn($p)=>!empty($p->bulkVisibility));
        $options=$all+[1=>Text::_('JYES'),0=>Text::_('JNO')];
        $sort = ['last'=>self::label('last'),'first'=>self::label('first'),'born'=>self::label('born'),
            'rating'=>$rating ?? 'DWZ','club'=>self::label('club')];
        if ($rating === null) {
            $sort += RatingRenderer::LABELS;
        }
        $html .= self::select('age', $all + AgeClass::options($year) + $unknown)
            .self::select('gender', $all + ['f'=>self::label('f'),'m'=>self::label('m'),'d'=>self::label('d')] + $unknown)
            .self::select('club', $all + $clubs + $unknown)
            .($rating===null ? self::select('membership',$all+self::labels([...PlayerProfile::STATUS,'planned']))
                .self::select('permit',$all+array_combine(Membership::STATES,array_map(static fn($v)=>self::label('permit_'.$v),Membership::STATES)))
                .self::select('activity',$all+self::labels(['active','inactive']))
                .($visibility?self::select('directory',$options).self::select('ranking',$options):'')
                .self::select('dsb',$all+self::labels(['linked','unlinked','missing','conflict']))
                .self::select('fide',$all+self::labels(['linked','unlinked','missing','conflict'])) : '')
            .self::select('sort', $sort)
            .self::select('direction', ['asc'=>self::label('asc'),'desc'=>self::label('desc')])
            .'</div><div class="d-flex flex-wrap gap-2 my-2">';
        foreach ($rating === null ? ['reset'] : ['reset','all','clear'] as $action) {
            $html .= '<button type="button" class="btn btn-sm btn-secondary" data-action="'.$action.'">'.S::h(self::label($action)).'</button>';
        }
        $html .= '</div><div role="status" aria-atomic="true">';
        foreach ($rating === null && !$bulk ? ['found'] : ['found','selected','hidden'] as $count) {
            $html .= '<span class="me-3">'.S::h(self::label($count)).' <strong data-count="'.$count.'">0</strong></span>';
        }
        $html .= '<span hidden data-empty>'.S::h(self::label('empty')).'</span></div>';
        if ($rating !== null || $bulk) {
            $html .= '<details hidden data-hidden-list><summary>'.S::h(self::label('hidden')).'</summary><ul></ul></details>';
        }
        return $html.'</div>';
    }

    public static function row(object $p, int $year, float $rating, array $states = []): string
    {
        $born = (int)($p->birth_year ?? 0);
        $club = trim($p->club ?? '');
        return '<tr data-player="'.(int)$p->id.'" data-first="'.S::h($p->first_name).'" data-last="'.S::h($p->last_name)
            .'" data-nick="'.S::h($p->nickname ?? '').'" data-club="'.S::h($club !== '' ? 'club:'.$club : 'unknown')
            .'" data-born="'.$born.'" data-gender="'.S::h(($p->gender ?? '') ?: 'unknown')
            .'" data-age="'.S::h(implode(' ', AgeClass::keys($born,$year))).'" data-rating="'.$rating.'"'
            .(!empty($p->canSeeVisibility)?' data-directory="'.(int)($p->show_directory??1).'" data-ranking="'.(int)($p->show_ranking??1).'"':'')
            .(isset($p->linkStatus) ? ' data-permit="'.S::h($p->permissionState??'').'" data-membership="'.S::h($p->membership_status).'" data-activity="'.($p->active?'active':'inactive')
                .'" data-dsb="'.$p->linkStatus['dsb'].'" data-fide="'.$p->linkStatus['fide'].'"' : '')
            .($states ? ' data-openskill="'.(float)$states['openskill']['rating'].'" data-glicko2="'.(float)$states['glicko2']['rating'].'"' : '').'>';
    }

    public static function participants(object $t, array $roster, array $participants, ?array $pool = null): string
    {
        $players = array_diff_key($roster, array_flip(array_column($participants, 'player_id')));
        if ($pool !== null) {
            $players = array_intersect_key($players, array_flip($pool));
        }
        $players = array_filter($players, static fn($p)=>(int)$p->active === 1);
        $year = AgeClass::year($t);
        $limit = AgeClass::group($t);
        $groups = $limit ? ['youth'=>[], 'older'=>[], 'unknown'=>[]] : [''=>[]];
        foreach ($players as $p) {
            $born = (int)($p->birth_year ?? 0);
            $key = match(true) {
                !$limit=>'',
                AgeClass::matches($born,$year,'unknown')=>'unknown',
                AgeClass::youth($born,$year,$limit)=>'youth',
                default=>'older',
            };
            $groups[$key][] = $p;
        }
        $states = (($t->discipline ?? '') === '960' || (($t->discipline??'')==='tandem' && SeedRating::config($t))) ? ModernRatings::states(array_keys($players)) : [];
        $rating = RatingRenderer::seedLabel($t);
        $html = '<fieldset data-picker="participants"><legend class="h5">'.S::h(self::label('title')).' ('.$year.')</legend>'
             .'<input type="hidden" name="picker_start" value="1">'.self::controls($players,$year,$rating).'<div class="table-responsive mm-picker-scroll"><table class="table table-sm table-striped mb-0"><thead><tr>';
        foreach (['name','born','gender','club'] as $column) {
            $html .= '<th scope="col">'.S::h(self::label($column)).'</th>';
        }
        $html .= '<th scope="col">'.S::h($rating).'</th></tr></thead>';
        foreach ($groups as $key=>$members) {
            if (!$members) {
                continue;
            }
            $html .= '<tbody>';
            if ($key !== '') {
                $title = match($key) {
                    'youth'=>'U'.$limit, 'older'=>self::label('older').' U'.$limit, default=>self::label('unknown')
                };
                $html .= '<tr><th scope="rowgroup" colspan="5">'.S::h($title).'</th></tr>';
            }
            foreach ($members as $p) {
                $snapshot = (object)SeedRating::capture($t,$p,$states[$p->id] ?? []);
                $html .= self::row($p,$year,$snapshot->{RatingRenderer::seedField($t)})
                    .'<td><label><input type="checkbox" name="player_ids[]" value="'.(int)$p->id.'"> '
                    .S::h($p->first_name.' '.$p->last_name).(($p->nickname ?? '') !== '' ? ' ('.S::h($p->nickname).')' : '').'</label></td>'
                    .'<td>'.((int)($p->birth_year ?? 0) ?: '–').'</td><td>'.S::h(self::gender($p)).'</td>'
                    .'<td>'.S::h($p->club ?? '').'</td><td>'.RatingRenderer::seedValue($t,$snapshot).'</td></tr>';
            }
            $html .= '</tbody>';
        }
        return $html.'</table></div><input type="hidden" name="picker_end" value="1"><button class="btn btn-primary my-2" type="submit" data-action="add">'
            .S::h(self::label('add')).'<span data-total></span></button></fieldset>';
    }
}
