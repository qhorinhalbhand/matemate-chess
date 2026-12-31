<?php
namespace MateMate\Component\MateMate\Administrator\Service;
use MateMate\Component\MateMate\Administrator\Shared\RoundPanel;
\defined('_JEXEC') or die;
use MateMate\Component\MateMate\Administrator\Shared\PlayerPicker;
use MateMate\Component\MateMate\Administrator\Shared\AgeClass as PickerAge;
require_once __DIR__.'/../Shared/PlayerPicker.php';
use MateMate\Component\MateMate\Administrator\Shared\ParticipantInfo;
require_once __DIR__.'/../Shared/ParticipantInfo.php';
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\AliasBook;
use MateMate\Component\MateMate\Administrator\Shared\MemberPanel;
use MateMate\Component\MateMate\Administrator\Shared\Membership;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\{RightsPanel,ClubCalendar,TemplateDesk};
require_once __DIR__.'/../Shared/Rights.php';
use MateMate\Component\MateMate\Administrator\Shared\EventDesk;
use MateMate\Component\MateMate\Administrator\Shared\InitialRating;
use MateMate\Component\MateMate\Administrator\Shared\SeedRating;
use MateMate\Component\MateMate\Administrator\Shared\Maintenance;
use MateMate\Component\MateMate\Administrator\Shared\Ranking;
use MateMate\Component\MateMate\Administrator\Shared\DrawScores;
use MateMate\Component\MateMate\Administrator\Shared\RankingView;
use MateMate\Component\MateMate\Administrator\Shared\Overview;
use MateMate\Component\MateMate\Administrator\Shared\Branding;
use MateMate\Component\MateMate\Administrator\Shared\CatalogPanel;
use MateMate\Component\MateMate\Administrator\Shared\{PlayerProfile, CatalogService};
require_once __DIR__.'/../Shared/Branding.php';
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity;
require_once __DIR__.'/../Shared/PublicIdentity.php';
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
use MateMate\Component\MateMate\Administrator\Shared\Chess960;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan;
use MateMate\Component\MateMate\Administrator\Shared\Venues;
use MateMate\Component\MateMate\Administrator\Shared\VenueView;
use MateMate\Component\MateMate\Administrator\Shared\TournamentCalendar;
require_once __DIR__.'/../Shared/TournamentCalendar.php';
require_once __DIR__.'/../Shared/VenueView.php';
use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
use MateMate\Component\MateMate\Administrator\Shared\PlayingDays;
use MateMate\Component\MateMate\Administrator\Shared\EventDetails;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine as R;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer as Ratings;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
require_once __DIR__.'/../Shared/RatingRenderer.php';
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine;
use MateMate\Component\MateMate\Administrator\Shared\SingleRenderer;
use MateMate\Component\MateMate\Administrator\Shared\PrizeEngine;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo;
use MateMate\Component\MateMate\Administrator\Shared\PlayerStatsRenderer;
use MateMate\Component\MateMate\Administrator\Shared\SeriesScoring;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
require_once __DIR__.'/../Shared/PlayerStatsRenderer.php';
require_once __DIR__.'/../Shared/TournamentRules.php';
require_once __DIR__.'/../Shared/ReleaseInfo.php';

class AdminRenderer
{
    private bool $frontend = false;
    private function seedFields(?object $t): string
    {
        $config=$t?SeedRating::config($t):[];
        $select=static function(string $name,array $keys,string $value): string {
            $out='<select class="form-select" name="'.$name.'">';
            foreach ($keys as $key) {
                $out.='<option value="'.$key.'"'.($key===$value?' selected':'').'>'
                    .($key===''?'–':Text::_('COM_MATEMATE_SEED_'.strtoupper($key))).'</option>';
            }
            return $out.'</select>';
        };
        $out='<fieldset class="mb-3"><legend class="h5">'.Text::_('COM_MATEMATE_SEED_LABEL').'</legend>'
            .'<label>'.Text::_('COM_MATEMATE_SEED_MODE').$select('seed[mode]',SeedRating::MODES,$config['mode']??'auto').'</label>'
            .'<label>'.Text::_('COM_MATEMATE_SEED_DEFAULT').'<input class="form-control" type="number" min="1" max="5000" required name="seed[default]" value="'.(int)($config['default']??1200).'"></label>'
            .'<details><summary>'.Text::_('COM_MATEMATE_SEED_CUSTOM').'</summary>';
        foreach (SeedRating::SOURCES as $i=>$source) {
            $out.='<label>'.Text::_('COM_MATEMATE_SEED_PRIORITY').' '.($i+1)
                .$select('seed[order][]',['',...SeedRating::SOURCES],$config['order'][$i]??'').'</label>';
        }
        return $out.'</details><small>'.Text::_('COM_MATEMATE_SEED_NOTE').'</small></fieldset>';
    }

    private function seedEditor(object $t,?object $p=null): string
    {
        if (!SeedRating::config($t)) return '';
        $out='';
        if ($p && !empty($p->seed_audit)) {
            $out='<details><summary>'.Text::_('COM_MATEMATE_SEED_HISTORY').'</summary>';
            foreach (json_decode($p->seed_audit,true) as $entry) {
                $out.='<div>'.S::h($entry['at']).' UTC #'.(int)$entry['by'].' · '
                    .Ratings::seedValue($t,(object)$entry['before']).' → '.Ratings::seedValue($t,(object)$entry['after'])
                    .' ('.Text::_('COM_MATEMATE_SEED_MANUAL').' '.(int)$entry['before']['seed_manual'].' → '.(int)$entry['after']['seed_manual'].')</div>';
            }
            $out.='</details>';
        }
        if ($t->archived || $t->status==='completed' || !empty($t->ko_plan)
            || ($t->status!=='planned' && (!$p || !empty($t->rule_profile)))) return $out;
        if (!$p && !empty($t->rule_profile)) return '<p>'.Text::_('COM_MATEMATE_SEED_STRICT').'</p>';
        $id=(int)$t->id;
        $label=Text::_($p?'COM_MATEMATE_SEED_MANUAL':'COM_MATEMATE_SEED_LABEL');
        return $out.'<details class="my-2"><summary>'.$label.'</summary><form method="post">'
            .$this->form('change_seed','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'
            .($p?'<input type="hidden" name="seed_player" value="'.(int)$p->player_id.'"><label>'.$label
                .'<input class="form-control" type="number" name="seed_manual" min="1" max="5000" value="'.($p->seed_manual?(int)$p->seed_manual:'').'"></label>'
                :$this->seedFields($t))
            .'<button class="btn btn-primary">'.Text::_('COM_MATEMATE_SEED_SAVE').'</button></form></details>';
    }

    private function canEdit(): bool { $u=Factory::getApplication()->getIdentity(); return $this->frontend ? Rules::canFrontendManage($u) : (Rights::sport($u,'core.edit') || Rights::sport($u,'matemate.organize')); }
    private function canCorrect(): bool { $u=Factory::getApplication()->getIdentity(); return $this->frontend ? Rules::canFrontendManage($u) : (Rights::sport($u,'matemate.correct') || Rights::sport($u,'matemate.organize')); }
    public function renderManagement(int $id,string $controls=''): string
    {
        if ($id) Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.actions','com_matemate/actions.js',['version'=>'auto'],['defer'=>true]);

        if (!Rules::canFrontendManage(Factory::getApplication()->getIdentity())) throw new \RuntimeException('Keine Berechtigung zur Turnierleitung.',403);
        $account=Factory::getApplication()->getIdentity();
        $available=static fn($tid,$event)=>!Rights::configured() || (($event->discipline??'')==='opening' && Rights::allows($account,'E19',['tournament'=>$tid]) && Rights::allows($account,'J01') && Rights::allows($account,'J05',['tournament'=>$tid])) || (($event->discipline??'')==='960' && Rights::allows($account,'E18',['tournament'=>$tid])) || Rights::allows($account,'E08',['tournament'=>$tid]) || Rights::allows($account,'C03',['tournament'=>$tid]) || Rights::allows($account,'D13',['tournament'=>$tid]) || Rights::allows($account,'D02',['tournament'=>$tid]);
        if ($id && !$available($id,S::tournament($id))) throw new \RuntimeException('Keine Berechtigung.',403);
        $this->frontend=true;
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.schedule', 'com_matemate/schedule.js', ['version'=>'auto'], ['defer'=>true]
        );
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.time-control', 'com_matemate/time-control.js', ['version'=>'auto'], ['defer'=>true]
        );
        if ($id) {
            $t=S::tournament($id);
            if (!$t || $t->status === 'completed' || (Rights::configured() && ($t->archived || (!$t->published && !Rights::allows($account,'C01',['tournament'=>$id]))))) return '<p>Turnier nicht gefunden.</p>';
            $extra=$controls!==''?'<div class="mm-tools">'.$controls.'</div>':'';
            if ($t->format==='team_boards') {
                $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
                return $extra.'<div class="matemate-admin">'.$this->boardDetail($t,$de,$account).'</div>';
            }
            if (Rights::configured()) {
                $documents=\MateMate\Component\MateMate\Administrator\Shared\Documents::menu($account,$t,$this->form('event_document','tournaments',$id));
                $extra=EventDesk::render($account,$t,$this->url('tournaments',$id),$controls.$documents,str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de'));
                if (!Rights::allows($account,'C03',['tournament'=>$id])) return '<div id="mm-helper-detail">'.$extra.'</div>'.$this->positionControls($t,S::rounds($id));
            }
            return $extra.'<div class="matemate-admin"><p><a href="'.S::h($this->url('tournaments')).'">← Turnierverwaltung</a> · <a href="'.S::h(Route::_('index.php?option=com_matemate&view=tournament&id='.$id,false)).'">Öffentliche Ansicht</a></p>'.($t?'<div id="mm-event-detail">'.$this->tournamentDetail($t).'</div>':'<p>Turnier nicht gefunden.</p>').'</div>';
        }
        $html='<h2>Turnierverwaltung</h2><p>Auch nicht veröffentlichte Turniere sind hier sichtbar.</p><ul>';
        foreach(S::tournaments(null,false) as $t) if ($t->status !== 'completed' && $available((int)$t->id,$t) && (!Rights::configured() || (!$t->archived && ($t->published || Rights::allows($account,'C01',['tournament'=>(int)$t->id]))))) $html.='<li><a href="'.S::h($this->url('tournaments',(int)$t->id)).'">'.S::h($t->title).'</a> · '.S::h(EventDetails::summary($t)).' · '.S::h(Text::_('COM_MATEMATE_FILTER_'.strtoupper($t->status))).'</li>';
        return $html.'</ul>';
    }
    private function url(string $view, int $id=0): string { if($this->frontend)$view='manage'; return Route::_('index.php?option=com_matemate&view='.$view.($id?'&id='.$id:''),false); }
    private function form(string $task,string $view,int $id=0): string { return '<input type="hidden" name="matemate_task" value="'.S::h($task).'"><input type="hidden" name="return_view" value="'.S::h($view).'"><input type="hidden" name="return_id" value="'.$id.'">'.HTMLHelper::_('form.token'); }
    private function field(string $label,string $name,$value,string $type='text',bool $required=false,string $extra=''): string { return '<div class="mb-3"><label class="form-label" for="f_'.$name.'">'.S::h($label).'</label><input class="form-control" id="f_'.$name.'" name="'.$name.'" type="'.$type.'" value="'.S::h($value).'" '.($required?'required ':'').$extra.'></div>'; }

    private function playerFlag(string $field, string $label, bool $checked): string
    {
        return '<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="'.$field
            .'" value="1" id="'.$field.'"'.($checked ? ' checked' : '').'><label class="form-check-label" for="'.$field.'">'
            .S::h(Text::_($label)).'</label></div>';
    }

    private function visibilityField(string $selected): string
    {
        $html = '<label class="d-block mb-3">'.S::h(Text::_('COM_MATEMATE_VISIBILITY'))
            .'<select class="form-select" name="public_visibility">';
        foreach (PublicIdentity::OPTIONS as $value) {
            $html .= '<option value="'.$value.'"'.($selected === $value ? ' selected' : '').'>'
                .S::h(Text::_('COM_MATEMATE_VISIBILITY_'.strtoupper($value))).'</option>';
        }
        return $html.'</select></label>';
    }

    private function nameMode(int $mode=0,string $prefix='new'): string
    {
        $html='<div class="mb-3"><label class="form-label" for="'.$prefix.'_nickname_only">'.Text::_('COM_MATEMATE_SETUP_NAME').'</label><select class="form-select" id="'.$prefix.'_nickname_only" name="nickname_only">';
        foreach ([['BOTH','Name + Kampfname'],['NICK','Nur Kampfname'],['REAL','Nur Name']] as $v=>[$key,$fallback]) {
            $label=Text::_('COM_MATEMATE_SETUP_'.$key);
            $html.='<option value="'.$v.'"'.($mode===$v?' selected':'').'>'.($label==='COM_MATEMATE_SETUP_'.$key?$fallback:$label).'</option>';
        }
        return $html.'</select></div>';
    }
    private function genderField(string $value): string
    {
        $html='<div class="mb-3"><label for="f_gender" class="form-label">Geschlecht</label><select id="f_gender" class="form-select" name="gender">';
        foreach([''=>'Keine Angabe','f'=>'Weiblich','m'=>'Männlich','d'=>'Divers'] as $k=>$label)$html.='<option value="'.$k.'"'.($value===$k?' selected':'').'>'.$label.'</option>';
        return $html.'</select></div>';
    }
    private function prizeFields(?object $t=null, string $kind='single', bool $open=false): string
    {
        $c=$t?json_decode((string)($t->prize_config??''),true):PrizeEngine::NEW_TOURNAMENT_DEFAULTS;
        $c=PrizeEngine::validate(is_array($c)?$c:PrizeEngine::DEFAULTS,$t?(string)PickerAge::year($t):null);
        $count=count(array_intersect_key($c,array_flip(PrizeEngine::KEYS)));
        $label=static fn($key)=>class_exists(Text::class) ? S::h(Text::_('COM_MATEMATE_PRIZE_'.$key)) : $key;
        $html='<details class="mb-3" data-prizes data-duplicate="'.$label('DUPLICATE').'"'.($open?' open':'').'>'
            .'<summary>'.$label('CATEGORIES').' – <span data-prize-count>'.$count.'</span> '.$label('CONFIGURED').'</summary>'
            .'<fieldset class="mt-2"><legend class="visually-hidden">'.$label('CATEGORIES').'</legend><p class="small">Punktwerte 1–14, keine Doppelvergabe. 0 bedeutet kein Sonderpreis. '.(class_exists(Text::class) ? S::h(Text::_('COM_MATEMATE_AGE_PRIZE_RULE')) : '').' Ein Preis je Person; höherer Punktwert hat Vorrang. Gleichplatzierte teilen sich den Preis, sofern keine Entscheidung hinterlegt ist.</p>';
        if ($t && !isset($t->ranking_config) && isset($t->id)) {
            $html .= '<label><input type="checkbox" name="prizes[share_ties]" value="1"'.(!empty($c['share_ties'])?' checked':'').'> '
                .Text::_('COM_MATEMATE_RANK_LEGACY').'</label>';
        }
        $contenders = ($t->status??'')==='active' && (isset($t->ranking_config) || !empty($c['share_ties']))
            ? S::tournamentPlayers((int)$t->id) : [];
        if ($contenders) $html .= '<p>'.Text::_('COM_MATEMATE_RANK_DECISION').'</p>';
        $amountLabel = class_exists(Text::class) ? Text::_('COM_MATEMATE_EVENT_AMOUNT') : 'Preishöhe';
        foreach(PrizeEngine::KEYS as $key){
            $rank=str_starts_with($key,'rank');$age=$key[0]==='u'||$key[0]==='o';
            $label=str_starts_with($key,'rating')?'Wertungspreis '.substr($key,6):($rank?PrizeEngine::label($key,$c):($key==='female'?'Beste Spielerin':($key[0]==='u'?'U-Gruppe ':'Alter+ ').substr($key,1)));
            $html.='<div class="row g-1 mb-2 align-items-center"><label class="col-5">'.S::h($label).'</label>';
            if(str_starts_with($key,'rating'))$html.='<div class="col-3"><input aria-label="Wertungsgrenze" class="form-control" type="number" min="1" max="5000" name="prizes['.$key.'_limit]" value="'.((int)($c[$key.'_limit']??0)?:'').'" placeholder="Bis inkl."></div>';
            if($age){$u=$key[0]==='u';$suffix=$u?'_year':'_age';$fieldLabel=$u?'Jahrgang':'Alter';
                $html.='<div class="col-3"><input aria-label="'.$fieldLabel.' '.S::h($label).'" class="form-control" type="number" min="'.($u?1900:1).'" max="'.($u?9999:120).'" name="prizes['.$key.$suffix.']" value="'.((int)($c[$key.$suffix]??0)?:'').'" placeholder="'.$fieldLabel.'"></div>';
            }
            $html.='<div class="col"><input data-priority aria-label="Punktwert '.S::h($label).'" class="form-control" type="number" required min="'.($rank?1:0).'" max="14" name="prizes['.$key.']" value="' .(int)($c[$key]??0).'"></div>'
                .'<div class="col-12"><label class="d-block small">'.S::h($amountLabel).'<input class="form-control" maxlength="60" name="prizes['.$key.'_amount]" value="'.S::h($c[$key.'_amount']??'').'" aria-label="'.S::h($amountLabel.' '.$label).'"></label></div></div>';
            if ($contenders && !empty($c[$key])) {
                $html .= '<label>'.Text::_('COM_MATEMATE_RANK_PRIZE').' · '.S::h($label)
                    .'<select class="form-select mb-2" name="prizes['.$key.'_choice]"><option value="0">'.Text::_('COM_MATEMATE_RANK_SHARE').'</option>';
                foreach ($contenders as $player) {
                    $pid=(int)$player->player_id;
                    $html .= '<option value="'.$pid.'"'.(($c[$key.'_choice']??0)===$pid?' selected':'').'>'
                        .S::h(trim($player->snapshot_first.' '.$player->snapshot_last)).'</option>';
                }
                $html .= '</select></label>';
            }
        }
        $discipline = $t->discipline ?? (!$t && $kind==='single' ? 'classic' : 'tandem');
        if (in_array($discipline,['classic','opening'],true)) {
            $html.='<label data-rating-discipline="classic">Wertungspreis im klassischen Schach <select class="form-select" name="prizes[rating_source]"><option value="dwz"'.(($c['rating_source']??'dwz')==='dwz'?' selected':'').'>DWZ</option><option value="elo"'.(($c['rating_source']??'dwz')==='elo'?' selected':'').'>Klassik-ELO</option></select></label>';
        }
        foreach ((!$t && $kind==='single' ? ['rapid','blitz','960'] : [$discipline]) as $source) {
            if (in_array($source,['classic','opening'],true)) continue;
            $html.='<p data-rating-discipline="'.S::h($source).'"'.($source===$discipline?'':' hidden').'>Wertungspreis · '.Ratings::seedLabel((object)['discipline'=>$source]).'</p>';
        }
        if ($t && isset($t->id)) $html.='<button class="btn btn-primary">'.S::h(Text::_('COM_MATEMATE_PRIZE_SAVE')).'</button>';
        return $html.'</fieldset></details>';
    }
    private function organisationFields(?object $t,string $part='all'): string
    {
        $label=static fn($key)=>Text::_('COM_MATEMATE_EVENT_'.$key);
        $html='<label class="d-block mb-3">'.$label('TIME')
            .'<input class="form-control" type="time" name="event_time"'.($t?'':' required').' value="'.S::h($t->event_time??'').'"></label>'
            .'<label class="d-block mb-3">'.$label('PERIOD')
            .'<input class="form-control" type="number" name="registration_minutes" required min="0" max="4294967295" step="1" value="'
            .($t?(int)($t->registration_minutes??0):30).'"><small>'.$label('PERIOD_HINT').'</small></label>'
            ;
        if ($part==='time') return $html;
        if ($part==='staff') $html='';
        $html.='<details class="mb-3"><summary>'.$label('STAFF').'</summary><p>'.$label('NOTICE').'</p>';
        $staff=json_decode($t->officials??'[]',true);
        for ($i=0;$i<=8;$i++) {
            $role=$staff[$i]??[];
            $html.='<details class="mb-2"><summary>'.$label('ROLE_'.$i).($role?' · ✓':'').'</summary>';
            foreach (['name'=>['text',120],'email'=>['email',254],'phone'=>['tel',60]] as $field=>[$type,$max]) {
                $html.='<label class="d-block">'.$label(strtoupper($field)).'<input class="form-control" type="'.$type.'" autocomplete="off"'
                    .' name="officials['.$i.']['.$field.']" maxlength="'.$max.'" value="'.S::h($role[$field]??'').'"></label>';
                if ($field!=='name') $html.='<label><input type="checkbox" name="officials['.$i.'][show_'.$field.']" value="1"'
                    .(!empty($role['show_'.$field])?' checked':'').'> '.$label('SHOW_'.strtoupper($field)).'</label>';
            }
            $html.='</details>';
        }
        return $html.'</details>';
    }

    private function eventFields(string $kind, ?object $t = null): string
    {
        $parts=$this->eventParts($kind,$t);
        $staff=!$t || !Rights::configured() || Rights::allows(Factory::getApplication()->getIdentity(),'C13',['tournament'=>(int)$t->id]);
        return self::section('DATE').$parts['date'].self::section('CLOCK').$parts['clock']
            .($staff?self::section('STAFF').$parts['staff']:'').self::section('PRIZES').$parts['ages'];
    }

    private static function section(string $key): string
    {
        return '<h3 class="h5 mt-3 pt-3 border-top" data-event-section="'.$key.'">'.Text::_('COM_MATEMATE_SETUP_'.$key).'</h3>';
    }

    private function eventParts(string $kind, ?object $t = null): array
    {
        $examples = [
            'classic'=>['45+30','60+0','60+30','90+30','120+30','90/40 + 30/Rest + 30 s','100/40 + 50/Rest + 30 s'],
            'rapid'=>['10+3','10+5','15+0','15+5','15+10','20+10','25+0','25+10','30+0'],
            'blitz'=>['3+0','3+2','5+0','5+2','5+3'],
            '960'=>['10+5'],
            'tandem'=>['3+0','3+2','5+0','5+2'],
        ];
        $examples['opening']=$examples['classic'];
        $list = $t ? 'event-edit-'.$t->id : 'event-new';
        $html = '<label class="d-block mb-3">'.Text::_('COM_MATEMATE_EVENT_DATE')
            .'<input class="form-control" type="date" name="event_date" required value="'.S::h($t->event_date ?? Factory::getDate()->format('Y-m-d')).'"></label>'
            .$this->organisationFields($t,'time').PlayingDays::fields($t);
        $date=$html;
        $ages='<div class="row g-2 mb-3"><label class="col-sm-6">'.Text::_('COM_MATEMATE_AGE_YEAR')
            .'<input class="form-control" type="number" min="1900" max="9999" name="age_year" value="'.((int)($t->age_year??0)?:'').'">'
            .'<small>'.Text::_('COM_MATEMATE_AGE_YEAR_HINT').'</small></label>'
            .'<label class="col-sm-6">'.Text::_('COM_MATEMATE_AGE_GROUP')
            .'<input class="form-control" type="number" min="0" max="120" name="age_group" value="'.(($t->age_group??-1)<0?'':(int)$t->age_group).'">'
            .'<small>'.Text::_('COM_MATEMATE_AGE_GROUP_HINT').'</small></label></div>'
            ;
        $staff=$this->organisationFields($t,'staff');
        $html='<label class="d-block mb-3">'.Text::_('COM_MATEMATE_EVENT_CONTROL')
            .'<input class="form-control" name="time_control" maxlength="160" list="'.$list.'" value="'.S::h($t->time_control ?? '').'">'
            .'<small>'.Text::_('COM_MATEMATE_EVENT_HINT').'</small></label><datalist id="'.$list.'">';
        foreach ($examples as $discipline => $values) {
            if ($kind === 'single' ? $discipline === 'tandem' : $kind !== (string)$discipline) continue;
            foreach ($values as $example) $html .= '<option data-discipline="'.$discipline.'" value="'.$example.'" label="'.Text::_('COM_MATEMATE_EVENT_'.strtoupper($discipline)).'"></option>';
        }
        $clock=$html.'</datalist>';
        return compact('date','ages','staff','clock');
    }

    private function editEvent(object $t): string
    {
        $id=(int)$t->id;
        $admin=Factory::getApplication()->getIdentity()->authorise('core.admin','com_matemate');
        if (!$this->canEdit() || (!$admin && ($t->status==='completed' || $t->archived))) return '';
        $hidden='<input type="hidden" name="tournament_id" value="'.$id.'">'
            .'<input type="hidden" name="event_revision" value="'.S::editRevision($t).'">';
        $html='<details class="mb-3"><summary>'.Text::_('COM_MATEMATE_EDIT_NAME').'</summary>'
            .'<form method="post">'.$this->form('rename_event','tournaments',$id).$hidden
            .$this->field(Text::_('COM_MATEMATE_EDIT_NAME'),'title',$t->title,'text',true,'maxlength="190"')
            .'<button class="btn btn-primary">'.Text::_('JSAVE').'</button></form></details>';
        if ($t->format==='team_boards' || $t->status!=='planned' || $t->archived || !empty($t->rule_profile) || !empty($t->ko_plan)
            || isset(json_decode($t->ko_rules??'{}',true)['consolation'])) return $html;
        $current=($t->format==='team_ko' && S::isRandom($t)?'team_ko_random':$t->format).':'.$t->discipline;
        $label=Text::_('COM_MATEMATE_EDIT_FORMAT');
        $html.='<details class="mb-3"><summary>'.$label.'</summary><form method="post">'
            .$this->form('change_format','tournaments',$id).$hidden.'<label class="w-100">'.$label
            .'<select required class="form-select" name="target_format"><option value="">'.Text::_('JSELECT').'</option>';
        foreach (S::editTargets() as $key=>$name) {
            if ($current!==$key) $html.='<option value="'.$key.'">'.S::h($name).'</option>';
        }
        return $html.'</select></label><p>'.Text::_('COM_MATEMATE_EDIT_NOTICE').'</p>'
            .'<label><input type="checkbox" required name="confirm_format" value="1"> '.Text::_('COM_MATEMATE_EDIT_CONFIRM').'</label>'
            .'<div><button class="btn btn-primary">'.Text::_('JSAVE').'</button></div></form></details>';
    }

    private static function planAssets():void
    {
        Chess960::assets();
        $wa=Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_matemate.plan','com_matemate/plan.css',['version'=>'auto']);
        $wa->registerAndUseScript('com_matemate.plan','com_matemate/plan.js',['version'=>'auto'],['defer'=>true]);
    }

    private function positionControls(object $t,array $rounds):string
    {
        if (!in_array($t->discipline,['960','opening'],true) || $t->archived || $t->status==='completed') return '';
        $id=(int)$t->id;
        $user=Factory::getApplication()->getIdentity();
        if ($t->discipline==='opening') {
            if (Rights::configured()) {
                foreach ($t->published?['E19','J01','J05']:['E19','J01','J05','C01'] as $code) {
                    if (!Rights::allows($user,$code,['tournament'=>$id])) return '';
                }
            } elseif (!$this->canEdit()) return '';
            self::planAssets();
            return OpeningPlan::management($t,$rounds,$this->form('change_opening','tournaments',$id));
        }
        if (Rights::configured() ? !Rights::allows($user,'E18',['tournament'=>$id]) : !$this->canEdit()) return '';
        return Chess960::editor($t,$this->form('change_position','tournaments',$id),$rounds);
    }

    private function eventControls(object $t): string
    {
        $id=(int)$t->id;$user=Factory::getApplication()->getIdentity();$html='<div class="mm-event-settings" data-overview-url="'.S::h($this->url('tournaments')).'">'.$this->editEvent($t).OpeningBook::commentHtml($t).PlayingDays::summary($t,!$this->frontend && $this->canEdit());
        $html.=Venues::html($t);
        if ($this->canEdit() && !$t->archived && $t->status!=='completed') {
            $html.='<details class="mb-3"><summary>'.Text::_('COM_MATEMATE_VENUE_EDIT').'</summary><form method="post">'
                .$this->form('change_venue','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'
                .VenueView::picker($t,'edit').'<button class="btn btn-primary">'.Text::_('COM_MATEMATE_VENUE_SAVE').'</button></form></details>';
        }
        if (!$this->frontend && $this->canEdit() && !$t->archived && $t->status==='planned'
            && in_array($t->discipline,\MateMate\Component\MateMate\Administrator\Shared\StrictRules::FORMATS[$t->format]??[],true)) {
            $html.='<details><summary>'.Text::_('COM_MATEMATE_STRICT_MODE').'</summary><form method="post">'
                .$this->form('change_rule_profile','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'
                .'<input type="hidden" name="rules_revision" value="'.\MateMate\Component\MateMate\Administrator\Shared\StrictRules::revision($t).'">'
                .\MateMate\Component\MateMate\Administrator\Shared\StrictRules::fields($t)
                .'<p>'.Text::_('COM_MATEMATE_STRICT_SWITCH').'</p><button class="btn btn-primary">'.Text::_('JSAVE').'</button></form></details>';
        }
        if ($this->canEdit()) $html .= RankingView::editor($t,$this->form('change_ranking','tournaments',$id));
        if (!$this->frontend && $t->status !== 'completed' && $this->canEdit()) {
            $html .= '<details class="mb-3"'.($t->discipline==='opening'?' open':'').'><summary>'.Text::_('COM_MATEMATE_COMMENT_EDIT').'</summary><form method="post">'
                .$this->form('change_comment','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'
                .OpeningBook::commentField($t).
                    ((!Rights::configured() || (Rights::allows($user,'E19',['tournament'=>$id]) && Rights::allows($user,'J01') && Rights::allows($user,'J05',['tournament'=>$id])))
                    ?OpeningBook::planFields($t,count(S::rounds($id))):'')
                .'<button class="btn btn-primary my-2">'.Text::_('JSAVE').'</button></form></details>';
        }
        $scope=['tournament'=>$id];
        if ($this->canEdit() && !$t->archived && $t->status!=='completed' && (!Rights::configured()
            || (Rights::allows($user,'C10',$scope) && Rights::allows($user,'C15',$scope)))) {
            $html .= '<details class="mb-3 mm-event-times"><summary>'.Text::_('COM_MATEMATE_EVENT_EDIT').'</summary><form method="post" enctype="multipart/form-data">'
                .$this->form('change_event_details','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'
                .$this->eventFields($t->discipline ?? 'tandem', $t)
                .TournamentCalendar::fields($t)
                .(class_exists(\MateMate\Component\MateMate\Administrator\Shared\EventDocument::class) && Rights::allows($user,'C20',$scope)
                    ?\MateMate\Component\MateMate\Administrator\Shared\EventDocument::fields('tournament',$id):'')
                .'<button class="btn btn-primary">'.Text::_('COM_MATEMATE_EVENT_SAVE').'</button></form></details>';
        }
        $html.='</div>';
        if(!$this->frontend&&$t->status!=='completed'&&Rights::sport($user,'core.delete'))$html.='<form method="post" class="mb-3" onsubmit="return confirm(\'Turnier mit allen Paarungen und Ergebnissen endgültig löschen?\')">'.$this->form('delete_tournament','tournaments').'<input type="hidden" name="tournament_id" value="'.$id.'"><button class="btn btn-danger">Turnier löschen</button></form>';
        return $html;
    }
    private function prizeControls(object $t): string
    {
        $id=(int)$t->id;$user=Factory::getApplication()->getIdentity();$html='';
        if($t->status!=='completed'&&$this->canEdit())$html.='<form method="post">'.$this->form('change_prizes','tournaments',$id).'<input type="hidden" name="tournament_id" value="'.$id.'">'.$this->prizeFields($t,'single',Factory::getApplication()->getInput()->getCmd('prize_error')==='edit').'</form>';
        return $html;
    }
    private function prizeResults(object $t): string
    {
        $names=[];foreach(S::tournamentPlayers((int)$t->id) as $p)$names[(int)$p->player_id]=S::h(trim($p->snapshot_first.' '.$p->snapshot_last));
        return PrizeEngine::render($t,static fn(int $id)=>$names[$id]??'Unbekannt');
    }

    private function ratingModeField(string $selected = 'auto', string $prefix = 'new'): string
    {
        $html = '<fieldset class="mb-3"><legend class="form-label fs-6">'.Text::_('COM_MATEMATE_MODEL_STATUS').'</legend>';
        foreach (['auto'=>Text::_('COM_MATEMATE_SETUP_RATED'), 'unrated'=>Text::_('COM_MATEMATE_SETUP_UNRATED')] as $mode=>$label) {
            $id = $prefix . '_rating_' . $mode;
            $help = $mode === 'auto' ? Text::_('COM_MATEMATE_RATED_HELP') : Text::_('COM_MATEMATE_UNRATED_HELP');
            $html .= '<div class="form-check"><input class="form-check-input" type="radio" name="rating_mode" id="' . $id . '" value="' . $mode . '"' . ($selected === $mode ? ' checked' : '') . ' required><label class="form-check-label" for="' . $id . '">' . $label . '</label><div class="form-text mb-2">' . $help . '</div></div>';
        }
        return $html . '</fieldset>';
    }

    private function ratingSummary(object $t): string
    {
        return R::modeLabel($t->rating_mode);
    }

    public function render(string $view,int $id=0): string
    {
        if ($id) Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.actions','com_matemate/actions.js',['version'=>'auto'],['defer'=>true]);

        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->registerAndUseStyle('com_matemate.site', 'com_matemate/site.css', ['version'=>'auto']);
        $assets->registerAndUseStyle('com_matemate.branding', 'com_matemate/branding.css', ['version'=>'auto']);
        foreach (['desk','calendar'] as $name) {
            $assets->registerAndUseStyle('com_matemate.'.$name, 'com_matemate/'.$name.'.css', ['version'=>'auto']);
        }
        foreach (['desk','calendar','rights'] as $name) {
            $assets->registerAndUseScript('com_matemate.'.$name, 'com_matemate/'.$name.'.js', ['version'=>'auto'], ['defer'=>true]);
        }
        $this->frontend=false;
        $user=Factory::getApplication()->getIdentity();
        $configured=Rights::configured();
        $can=static fn(string $code)=>Rights::allows($user,$code);
        $playerMenu=Rules::canManagePlayers($user) && (!$configured || $can('B02'));
        $memberMenu=method_exists(Rights::class,'memberAccess') && Rights::memberAccess($user);
        $menu=[
            'dashboard'=>!$configured || $can('A05'),
            'players'=>$playerMenu || $memberMenu,
            'tournaments'=>!$configured || $can('C01') || $can('C02') || Rights::allows($user,'C02',['area'=>1]),
            'series'=>Rules::canManageSeries($user) && (!$configured || $can('G01')),
            'squads'=>method_exists(Rights::class,'teamAccess') && Rights::teamAccess($user),
            'calendar'=>class_exists(ClubCalendar::class) && ClubCalendar::canManage(),
            'master'=>$can('I02') || $can('J01') || $can('J06'),
            'data'=>class_exists(DataPanel::class) && DataPanel::visible($user),
            'rights'=>method_exists(RightsPanel::class,'available') && RightsPanel::available($user),
        ];
        if (!$view || ($view==='dashboard' && !$menu['dashboard'])) $view=array_key_first(array_filter($menu))??'';
        $visible=$menu+['aliases'=>$user->authorise('core.admin','com_matemate'),'opponents'=>$can('I02'),'venues'=>$can('I02'),'openings'=>$can('J01'),'presets'=>$can('J06'),'templates'=>$can('C18') || $can('C02')];
        if (!($visible[$view]??false)) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        if ($view==='players' && !$playerMenu && $memberMenu) {
            Factory::getApplication()->getInput()->set('members',1);
        }
        $body=match($view){
            'master','aliases','venues','opponents','openings','presets','templates'=>$this->master($view,$id,$user),
            'players'=>$this->players($id),
            'tournaments'=>$this->tournaments($id).($id && class_exists(AliasBook::class)?AliasBook::panel($id):'').($id && class_exists(\MateMate\Component\MateMate\Administrator\Shared\SignupDesk::class)
                ?\MateMate\Component\MateMate\Administrator\Shared\SignupDesk::panel('tournament',$id):''),
            'series'=>$this->series($id),
            'data'=>DataPanel::render(S::db()),
            'rights'=>RightsPanel::render($user),
            'squads'=>\MateMate\Component\MateMate\Administrator\Shared\Squads::render(),
            'calendar'=>ClubCalendar::admin(),
            default=>$this->dashboard(),
        };
        $options='';
        foreach (array_filter($menu) as $page=>$allowed) {
            $options.='<a class="btn btn-primary"'.($view===$page?' aria-current="page"':'').' href="'.S::h($this->url($page==='players' && !$playerMenu?'players&members=1':$page)).'">'.S::h(Text::_('COM_MATEMATE_'.($page==='calendar'?'CLUB_CALENDAR':strtoupper($page)))).'</a>';
        }
        $dashboard = $view === 'dashboard' || $view === '';
        $heading = '<div class="d-flex align-items-center gap-2">'.Branding::admin($dashboard)
            .'<h1 class="'.($dashboard ? 'visually-hidden' : 'h4 mb-0').'">'.S::h(Text::_('COM_MATEMATE')).'</h1></div>';
        return '<div class="container-fluid matemate-admin"><div class="d-flex justify-content-between flex-wrap align-items-center mb-3"><div>'.$heading.'<small class="text-muted">'.ReleaseInfo::VERSION.'</small></div><div class="mm-tabs">'.$options.'</div></div>'.$body.'</div>';
    }

    private function master(string $view,int $id,object $user): string
    {
        $html='<div class="mm-tabs">';
        foreach (['venues'=>['I02','VENUES'],'opponents'=>['I02','OPPONENTS'],'openings'=>['J01','OPENINGS'],'presets'=>['J06','PRESETS110'],'templates'=>[Rights::allows($user,'C18')?'C18':'C02','TEMPLATES112']] as $page=>[$code,$label]) {
            if (!Rights::allows($user,$code)) continue;
            if ($view==='master') $view=$page;
            $html.='<a class="btn btn-primary"'.($page===$view?' aria-current="page"':'').' href="'.S::h($this->url($page)).'">'.Text::_('COM_MATEMATE_'.$label).'</a>';
        }
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        if ($user->authorise('core.admin','com_matemate'))
            $html.='<a class="btn btn-primary" href="'.S::h($this->url('aliases')).'">'.($de?'Kampfnamen':'Aliases').'</a>';
        $html.='</div>';
        if ($view==='aliases') return $html.AliasBook::library($this->form('alias_edit','aliases'),$de);
        if ($view==='opponents') return $html.\MateMate\Component\MateMate\Administrator\Shared\Opponents::library($id,fn($task)=>$this->form($task,'opponents'),fn($key)=>$this->url('opponents',$key));
        if ($view==='venues') return $html.VenueView::library($id,fn($task)=>$this->form($task,'venues'),fn($key)=>$this->url('venues',$key));
        if ($view==='openings') return $html.OpeningBook::library(fn($task)=>$this->form($task,'openings'),$user);
        return $html.TemplateDesk::render($view,$id);
    }
    private function series(int $id): string
    {
        $text = static fn(string $key): string => S::h(Text::_('COM_MATEMATE_SERIES_'.$key));
        $series = $id ? SeriesService::find($id) : null;
        if ($id && !$series) {
            throw new \RuntimeException(Text::_('COM_MATEMATE_SERIES_MISSING'), 404);
        }
        $html = '<section class="matemate-section"><h2>'.($series ? S::h($series->title) : S::h(Text::_('COM_MATEMATE_SERIES'))).'</h2>';
        if ($series) {
            $html .= '<p><a href="'.S::h($this->url('series')).'">'.$text('ALL').'</a></p>';
        } else {
            $html .= $this->overviewFilters('series').'<ul>';
            foreach ($this->filterOverview(SeriesService::overview(false)) as $item) {
                $html .= '<li><a href="'.S::h($this->url('series', (int) $item->id)).'">'.S::h($item->title).'</a>'
                    .' · '.$text($item->published ? 'PUBLISHED' : 'UNPUBLISHED').($item->next_date?' · '.S::h(EventDetails::nextDate($item)):'').'</li>';
            }
            $html .= '</ul><h3>'.$text('NEW').'</h3>';
        }
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $html .= '<form method="post" class="mb-4">'.$this->form('series_save', 'series', $id)
            .($id?'':'<label>'.($de?'Wertungseinheit':'Scoring unit').'<select class="form-select" name="unit"><option value="player">'.($de?'Einzelspieler':'Player').'</option><option value="team">Team</option></select></label>')
            .'<input type="hidden" name="series_id" value="'.$id.'">'
            .$this->field(Text::_('COM_MATEMATE_SERIES_TITLE'), 'title', $series->title ?? '', 'text', true, 'maxlength="190"')
            .$this->field(Text::_('COM_MATEMATE_SERIES_PLANNED'), 'planned', $series->planned ?? 1, 'number', true, 'min="1" max="65535"')
            .$this->field(Text::_('COM_MATEMATE_SERIES_DROPS'), 'drops', $series->drops ?? 0, 'number', true, 'min="0" max="65533"')
            .$this->field(Text::_('COM_MATEMATE_SERIES_BONUS'), 'bonus', $series->bonus ?? 0, 'number', true, 'min="0" max="65535"')
            .$this->field(Text::_('COM_MATEMATE_SERIES_SCHEDULE'), 'placement_points', $series->placement_points ?? SeriesScoring::DEFAULT_POINTS, 'text', true, 'maxlength="1529"')
            .VenueView::picker($series,'series')
            .TournamentCalendar::fields($series,true)
            .RankingView::seriesFields($series->ranking_order??'total')
            .'<p class="form-text">'.$text('HELP').'</p><label class="form-check mb-3"><input class="form-check-input"'
            .' type="checkbox" name="published" value="1"'.(!empty($series->published) ? ' checked' : '').'> '.$text('PUBLISHED').'</label>'
            .'<button class="btn btn-primary">'.$text('SAVE').'</button></form>';
        if ($series) {
            if (!$series->archived && count(SeriesService::events($id))<(int)$series->planned) {
                $html.='<a class="btn btn-primary my-2" href="'.S::h(Route::_('index.php?option=com_matemate&view=tournaments&new_series='.$id,false)).'">'.Text::_('COM_MATEMATE_VENUE_NEW_EVENT').'</a>';
            }
            $html .= $this->seriesEvents($series, $text);
            if (class_exists(\MateMate\Component\MateMate\Administrator\Shared\SeriesTeams::class) &&
                (!Rights::configured() || Rights::allows(Factory::getApplication()->getIdentity(),'G03',['series'=>$id])))
                $html.=\MateMate\Component\MateMate\Administrator\Shared\SeriesTeams::panel($id,$this->form('series_team','series',$id),$de);
            if (!$this->frontend) $html.=Maintenance::panel('series',$series,$this->form('maintenance_purge','series'));
            $task = $series->archived ? 'series_unarchive' : 'series_archive';
            $html .= '<form method="post" class="mt-3">'.$this->form($task, 'series', $id)
                .'<input type="hidden" name="series_id" value="'.$id.'"><button class="btn btn-secondary">'
                .$text($series->archived ? 'RESTORE' : 'ARCHIVE').'</button></form>';
        }
        return $html.'</section>';
    }

    private function seriesEvents(object $series, callable $text): string
    {
        $id = (int) $series->id;
        $events = SeriesService::events($id);
        $linked = array_fill_keys(array_column($events, 'id'), true);
        $identity = '<input type="hidden" name="series_id" value="'.$id.'">';
        $html = '<h3>'.$text('LINKED').'</h3><ul>';
        foreach ($events as $event) {
            $html .= '<li><form method="post" class="d-flex flex-wrap gap-2 align-items-center mb-2">'
                .$this->form('series_unlink', 'series', $id).$identity
                .'<input type="hidden" name="event_id" value="'.(int) $event->id.'">'
                .'<span>'.S::h(\MateMate\Component\MateMate\Administrator\Shared\DisplayDate::compact($event->event_date).' · '.$event->title).' · '
                .$text($event->published ? 'PUBLISHED' : 'UNPUBLISHED').' · '
                .$text($event->status === 'completed' ? 'FINALIZED' : 'PENDING').'</span>'
                .'<button class="btn btn-secondary btn-sm">'.$text('UNLINK').'</button></form></li>';
        }
        $html .= '</ul>';
        if (count($events) >= (int) $series->planned) {
            return $html;
        }
        $options = '';
        foreach (S::tournaments() as $event) {
            if (!isset($linked[$event->id])) {
                $options .= '<option value="'.(int) $event->id.'">'.S::h(\MateMate\Component\MateMate\Administrator\Shared\DisplayDate::compact($event->event_date).' · '.$event->title).'</option>';
            }
        }
        if ($options === '') {
            return $html.'<p>'.$text('NO_EVENTS').'</p>';
        }
        return $html.'<form method="post">'.$this->form('series_link', 'series', $id).$identity
            .'<label for="series-event" class="form-label">'.$text('SELECT_EVENT').'</label>'
            .'<select id="series-event" name="event_id" class="form-select mb-2" required><option value="">'
            .S::h(Text::_('JSELECT')).'</option>'.$options.'</select><button class="btn btn-primary">'.$text('LINK').'</button></form>';
    }

    private function dashboard(): string
    {
        $c=S::dashboardCounts(); $html='<div class="row g-3">';
        foreach([['Spieler',$c['players'],'players'],['Turniere',$c['tournaments'],'tournaments'],['Aktuelle Turniere',$c['current'],'tournaments']] as [$label,$n,$v]) $html.='<div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">'.$label.'</div><div class="display-6">'.(int)$n.'</div>'.(($v!=='players'||Rules::canManagePlayers(Factory::getApplication()->getIdentity()))?'<a href="'.$this->url($v).'">Verwalten</a>':''). '</div></div></div>';
        $setup='';
        if(Factory::getApplication()->getIdentity()->authorise('core.admin','root.1'))$setup='<section class="matemate-section mt-3"><h3>Benutzergruppen</h3><p>Spielleiter, Jugendwart und Turnierleiter als neue Joomla-Gruppen unter Registered einrichten. Bestehende gleichnamige Gruppen werden niemals verändert; Benutzer werden nicht automatisch zugeordnet.</p><form method="post">'.$this->form('setup_roles','dashboard').'<button class="btn btn-secondary" onclick="return confirm(\'Neue Benutzergruppen und zugehörige Berechtigungen einrichten?\')">Benutzergruppen einrichten</button></form></section>';
        return $html.'</div>'.ReleaseInfo::render().UpdatePanel::render().$setup.'<div class="alert alert-info mt-3"><b>Wertungen:</b> DWZ, Klassik-, Rapid- und Blitz-ELO werden nur gepflegt, nicht berechnet. '.Text::_('COM_MATEMATE_RATED_HELP').'</div>';
    }
    private function ratingFields(?array $states): string
    {
        $html = '';
        foreach (['openskill'=>'tandem', 'glicko2'=>'chess960'] as $system=>$key) {
            if (!$states && $system==='glicko2') {
                $html .= '<div>'.$this->field(Ratings::LABELS[$system], 'chess960_elo', '', 'number', false,
                    'step="any" min="100" max="5000" aria-describedby="estimate-960"')
                    .'<div id="estimate-960" class="form-text">'.S::h(Text::_('COM_MATEMATE_ESTIMATE_960')).'</div></div>';
                continue;
            }
            $value = R::display($states[$system]['rating'] ?? InitialRating::config($key)['fixed']);
            $html .= '<div>'.$this->field(Ratings::LABELS[$system], $key.'_elo', $value, 'number', true, 'step="any"');
            $html .= '<input type="hidden" name="original_'.$key.'_elo" value="'.$value.'">';
            if ($states) {
                $html .= '<label><input class="form-check-input" type="checkbox" name="reset_'.$key.'" value="1"> '
                    .Text::_('COM_MATEMATE_RESET_UNCERTAINTY').' ('.Ratings::LABELS[$system].')</label>';
            }
            $html .= '</div>';
        }
        return $html;
    }

    private function players(int $editId): string
    {
        $members=defined('JPATH_ROOT') && Membership::enabled();
        if (!$this->frontend && Factory::getApplication()->getInput()->getInt('members')) {
            return $members?(new MemberPanel())->render():'';
        }
        $app=Factory::getApplication();
        $user=$app->getIdentity();
        $can=static fn($code,$id=0)=>Rights::allows($user,$code,['player'=>(int)$id]);
        require_once __DIR__.'/../Shared/CatalogPanel.php';
        $list=[];
        $review=CatalogService::review();
        foreach ($review as $id=>$item) {
            $player=$item['p'];
            if (!$can('B02',$id) || !$can('B03',$id) || (!$player->active && !$can('B20',$id))) continue;
            if (!$can('B04',$id)) $player->birth_year=0;
            $player->canSeeVisibility=$can('B10',$id);
            $player->bulkVisibility=!$this->frontend && !$editId && $player->canSeeVisibility && $can('B07',$id)
                && Rights::sport($user,'core.edit');
            $player->linkStatus=$item['status'];
            $list[$id]=$player;
        }
        if ($members) {
            $sport=Membership::squad(S::db(),array_keys($list));
            foreach ($list as $pid=>$player) {
                $player->membership_status=Rights::member($user,'P01',$pid)?($sport[$pid]['status']??'unknown'):'';
                $player->permissionState=Rights::member($user,'P05',$pid)?($sport[$pid]['permit']??'unknown'):'';
            }
        } else {
            // Dormant files remain authoritative. Do not fall back to stale player fields or send them to filters.
            $protected=defined('JPATH_ROOT')?array_fill_keys(S::db()->setQuery('SELECT id FROM #__matemate_members')->loadColumn(),true):[];
            foreach ($list as $pid=>$player) {
                if (isset($protected[$pid]) || (Rights::central() && !$can('P01',$pid))) $player->membership_status='';
                $player->permissionState=!isset($protected[$pid]) && (!Rights::central() || $can('P05',$pid))?Membership::legacy($player)['permit']:'';
            }
        }
        $p=$list[$editId] ?? null;
        $managed=$members || isset($protected[$editId]);
        if ($editId && !$p) return '';
        $allow=static fn($code)=>$can($code,$editId);
        $states = ModernRatings::states(array_column($list, 'id'));
        $current = $p ? $states[$p->id] : null;
        $html='';
        if ($allow($p?'B07':'B06') && $allow('B03')) {
        $html='<details class="matemate-player-editor"'.($p?' open':'').'><summary>'.($p?'Spieler/-in bearbeiten':'Spieler/-in anlegen').'</summary><div class="card-body"><form method="post">'.$this->form('save_player','players').'<input type="hidden" name="id" value="'.(int)($p->id??0).'"><div class="matemate-player-fields">'.$this->field('Vorname','first_name',$p->first_name??'','text',true).$this->field('Nachname','last_name',$p->last_name??'','text',true).($allow('B10')?$this->field('Kampfname','nickname',$p->nickname??''):'').$this->field(Text::_('COM_MATEMATE_CATALOG_CLUB'),'club',$p->club??'','text',false,'maxlength="190"').($managed?'':((!Rights::central() || ($allow('P01') && $allow('P02')))?PlayerProfile::editor($p)
            .$this->field(PlayerProfile::label('joined_on'),'joined_on',$p->joined_on??'','date'):'')
            .((!Rights::central() || ($allow('P05') && $allow('P06')))?PlayerProfile::permitSelect($p):''))
            .($allow('B05') && $allow('B04')?$this->field('Geburtsdatum (optional)','birth_date',$p->birth_date??'','date',false,'min="1900-01-01" max="'.date('Y-m-d').'"').$this->field('Geburtsjahr (falls Datum unbekannt)','birth_year',((int)($p->birth_year??0)?:''),'number',false,'min="1900" max="'.date('Y').'"'):'').$this->genderField((string)($p->gender??'')).($allow('B11')?$this->field('DWZ','dwz',$p->dwz??0,'number').$this->field('ELO klassisch','elo',$p->elo??0,'number',false,'min="0" max="5000"').$this->field('Rapid-ELO','rapid_elo',$p->rapid_elo??0,'number',false,'min="0" max="5000"').$this->field('Blitz-ELO','blitz_elo',$p->blitz_elo??0,'number',false,'min="0" max="5000"'):'').($allow('B12')?$this->ratingFields($current):'').'</div>'
            .($allow('B10')?$this->visibilityField($p->public_visibility ?? 'full').PlayerProfile::visibilityFields($p):'')
            .($allow('B08')?$this->playerFlag('active', 'COM_MATEMATE_AVAILABLE', (bool)($p->active ?? true)):'')
            .$this->playerFlag('age_prizes', 'COM_MATEMATE_AGE_PRIZES', (bool)($p->age_prizes ?? true))
            .'<button class="btn btn-primary">Speichern</button></form>';
        if ($p && $allow('B11')) $html.=PlayerProfile::history((int)$p->id);
        if ($p && $allow('B13')) {
            $stats = S::playerRatingStats($p);
            $html .= Ratings::profile($current, ModernRatings::history((int)$p->id, false), false, $stats) . PlayerStatsRenderer::render(S::playerGameStats((int)$p->id,false),false);
        }
        $html.='</div></details>';
        }
        if (!$members && !$editId && !$this->frontend) $html.=PlayerProfile::membershipForm($list,$user,$this->form('memberships','players'));
        if (!$this->frontend && $members && Rights::memberAccess($user)) $html=MemberPanel::link().$html;
        if (!$this->frontend && !$members && !$editId && $user->authorise('core.admin','com_matemate')) {
            $html='<aside class="alert alert-info"><strong>'.Text::_('COM_MATEMATE_REG_HINT').'</strong> '
                .Text::_('COM_MATEMATE_REG_DISABLED').' <a class="alert-link" href="index.php?option=com_config&amp;view=component&amp;component=com_matemate#members">'
                .Text::_('COM_MATEMATE_REG_CONFIGURE').'</a></aside>'.$html;
        }
        $html.=CatalogPanel::render($user,$app->getInput(),$editId);
        $year = PickerAge::year();
        $html.='<div class="card matemate-player-list" data-picker="players"><div class="card-header">Spielerbestand ('.count($list).')</div><div class="p-2">'.PlayerPicker::controls($list,$year).'</div><div class="table-responsive"><table class="table table-sm table-striped mb-0"><thead><tr><th>Name / Kampfname</th><th>Jahrgang</th><th>Geschlecht</th><th>DWZ</th><th>Tandem-ELO</th><th>Chess960-ELO</th><th>Status</th><th>Aktionen</th></tr></thead><tbody>';
        foreach($list as $x)$html.=PlayerPicker::row($x,$year,$x->dwz ?? 0,$states[$x->id]).'<td>'
            .($x->bulkVisibility?'<input type="checkbox" class="form-check-input" form="mm-visibility" name="visibility['.(int)$x->id.']" value="'.PlayerProfile::visibilityRevision($x).'" aria-label="'.S::h(PlayerProfile::label('visibility').' '.$x->first_name.' '.$x->last_name).'"> ':'')
            .S::h($x->first_name.' '.$x->last_name).($x->nickname!==''?' <small>('.S::h($x->nickname).')</small>':'').(!empty($x->club)?'<br><small>'.S::h($x->club).'</small>':'').'</td><td>'.S::h((int)($x->birth_year??0)?:'–').'</td><td>'.S::h(PlayerPicker::gender($x)).'</td><td>'.(int)$x->dwz.'</td><td>'.Ratings::number($states[$x->id]['openskill']).'</td><td>'.Ratings::number($states[$x->id]['glicko2']).'</td><td>'.((int)$x->active?'Aktiv':'Inaktiv').'<br>'.($x->membership_status===''?'':PlayerProfile::label($x->membership_status)).($x->permissionState===''?'':'<br>'.PlayerProfile::label('permit_'.$x->permissionState))
            .'<br>DSB · '.PlayerProfile::label($x->linkStatus['dsb']).'<br>FIDE · '.PlayerProfile::label($x->linkStatus['fide']).'</td><td><a class="btn btn-sm btn-primary" href="'.$this->url('players',(int)$x->id).'">Bearbeiten</a>'.($can('B09',$x->id) && Rights::sport($user,'core.delete')?'<form method="post" class="d-inline" onsubmit="return confirm(\'Spieler/-in löschen?\')">'.$this->form('delete_player','players').'<input type="hidden" name="id" value="'.(int)$x->id.'"><button class="btn btn-sm btn-danger">Löschen</button></form>':'').'</td></tr>';
        if(!$list)$html.='<tr><td colspan="8">Noch keine Spieler.</td></tr>';
        $html.='</tbody></table></div>';
        if (array_any($list,static fn($player)=>$player->bulkVisibility)) {
            $html.='<form id="mm-visibility" method="post" class="p-3 d-flex align-items-end flex-wrap gap-2">'
                .$this->form('player_visibility','players').PlayerProfile::visibilityFields(null,true)
                .'<label><input type="checkbox" name="confirmed" value="1" required> '.PlayerProfile::label('visibility_confirm').'</label>'
                .'<button class="btn btn-primary">'.PlayerProfile::label('visibility').'</button></form>';
        }
        return $html.'</div>';
    }
    private function filterOverview(array $rows): array
    {
        $input = Factory::getApplication()->getInput();
        return Overview::filter($rows, $input->getCmd('status', 'current'), $input->getCmd('type', ''), Factory::getDate()->format('Y-m-d'));
    }

    private function overviewFilters(string $view): string
    {
        $input = Factory::getApplication()->getInput();
        $html = '<form method="get" class="d-flex flex-wrap gap-2 align-items-end p-2"><input type="hidden" name="option" value="com_matemate">'
            .'<input type="hidden" name="view" value="'.$view.'">';
        $states = [];
        foreach (['current','planned','active','completed','all'] as $state) {
            $states[$state] = Text::_('COM_MATEMATE_FILTER_'.strtoupper($state));
        }
        $types = [''=>Text::_('COM_MATEMATE_FILTER_ALL'), 'tandem'=>'Tandem'] + SingleEngine::DISCIPLINES + S::formats();
        foreach (['status'=>$states, 'type'=>$types] as $name=>$options) {
            $choice = $input->getCmd($name, $name === 'status' ? 'current' : '');
            $html .= '<label>'.S::h(Text::_('COM_MATEMATE_FILTER_'.strtoupper($name))).'<select class="form-select" name="'.$name.'">';
            foreach ($options as $key=>$label) {
                $html .= '<option value="'.S::h($key).'"'.((string)$key === $choice ? ' selected' : '').'>'.S::h($label).'</option>';
            }
            $html .= '</select></label>';
        }
        return $html.'<button class="btn btn-primary">'.S::h(Text::_('COM_MATEMATE_FILTER_APPLY')).'</button></form>';
    }

    private function tournamentTable(array $list): string
    {
        $html='<div class="table-responsive mm-tournament-scroll"><table class="table table-striped mb-0 mm-tournament-list"><thead><tr>';
        foreach (['PROFILE_TOURNAMENT','PROFILE_DATE','SETUP_MODE','CAL_SPORT','CAL_WEB','CAL_OPEN'] as $key) {
            $html.='<th scope="col">'.Text::_('COM_MATEMATE_'.$key).'</th>';
        }
        $html.='</tr></thead><tbody>';
        foreach ($list as $x) {
            $html.='<tr><td>'.S::h($x->title).'</td><td>'.S::h(EventDetails::overviewSummary($x)).'</td>'
                .'<td>'.S::h(S::formatLabel($x)).'<br><small>'.S::h(R::modeLabel($x->rating_mode)).'</small></td>'
                .'<td>'.S::h(Text::_('COM_MATEMATE_FILTER_'.strtoupper($x->status))).((int)$x->archived?'<br>'.Text::_('COM_MATEMATE_CC_ARCHIVE'):'').'</td>'
                .'<td>'.Text::_($x->published?'COM_MATEMATE_CC_PUBLIC':'COM_MATEMATE_CC_DRAFT').'</td>'
                .'<td><a class="btn btn-sm btn-primary" href="'.S::h($this->url('tournaments',(int)$x->id)).'">'.Text::_('COM_MATEMATE_CAL_OPEN').'</a></td></tr>';
        }
        if (!$list) $html.='<tr><td colspan="6">'.Text::_('COM_MATEMATE_CAL_EMPTY').'</td></tr>';
        return $html.'</tbody></table></div>';
    }

    private function tournaments(int $id): string
    {
        $t=$id?S::tournament($id):null;
        $list=$t?[]:$this->filterOverview(S::tournaments(null,false));
        $user=Factory::getApplication()->getIdentity();
        if (Rights::configured()) {
            $allowed=static fn($event)=>Rights::allows($user,'C01',['tournament'=>(int)$event->id]);
            if ($t && !$allowed($t)) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
            $list=array_filter($list,$allowed);
        }
        if ($t && Factory::getApplication()->getInput()->getInt('mm_results') && S::isSingle($t)) {
            return $this->singleDetail($t);
        }
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.time-control', 'com_matemate/time-control.js', ['version'=>'auto'], ['defer'=>true]
        );
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.schedule', 'com_matemate/schedule.js', ['version'=>'auto'], ['defer'=>true]
        );
        $sid=Rules::canManageSeries(Factory::getApplication()->getIdentity()) ? Factory::getApplication()->getInput()->getInt('new_series',0) : 0;
        $series=$sid ? SeriesService::find($sid) : null;
        $query=$series ? '&new_series='.$sid : '';
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $kind=Factory::getApplication()->getInput()->getCmd('kind','tandem');
        $boards=$kind==='boards' && !$this->frontend && Rights::allows($user,'C02') && Rights::allows($user,'C11');
        if (!$boards && $kind!=='single') $kind='tandem';
        $l=static fn($k)=>Text::_('COM_MATEMATE_SETUP_'.$k);
        $parts=$this->eventParts($boards?'single':$kind);
        $templates=class_exists(TemplateDesk::class);
        $html='<div class="row g-3 matemate-tournament-overview"><div class="col-12"><div class="card"><div class="card-header">'.$l('NEW').'</div>'
            .'<div class="card-body d-flex flex-column" data-event-setup>'
            .'<form class="mm-editor" '.($boards?'data-seat-preview':'data-event-new').' method="post">'.$this->form($boards?'board_event':'create_tournament','tournaments')
            .'<input type="hidden" name="tournament_type" value="'.$kind.'">'.self::section('GENERAL')
            .'<p>'.$l('EMPTY').' · * '.$l('REQUIRED').'</p><div class="d-flex flex-wrap gap-2 mb-3">';
        foreach (['tandem'=>'Tandem','single'=>$l('SINGLE'),'boards'=>$de?'Mannschaft':'Team'] as $value=>$label) {
            if ($value==='boards' && (!Rights::allows($user,'C11') || $this->frontend)) continue;
            $html.='<a data-switch class="btn '.($kind===$value?'btn-primary':'btn-outline-secondary').'" href="'
                .Route::_('index.php?option=com_matemate&view=tournaments&kind='.$value.$query,false).'">'.$label.'</a>';
        }
        $html.='</div>'.$this->field($l('TITLE'),'title','','text',true,'maxlength="190"');
        if ($series) $html.='<input type="hidden" name="new_series" value="'.$sid.'"><p>'.$l('SERIES').' · '.S::h($series->title).'</p>';
        elseif (Rules::canManageSeries($user) && Rights::allows($user,'G04')) {
            $html.='<label class="d-block">'.$l('SERIES').'<select class="form-select" name="new_series"><option value="0">–</option>';
            foreach (SeriesService::all() as $item) {
                if (!$item->archived) $html.='<option value="'.(int)$item->id.'">'.S::h($item->title).'</option>';
            }
            $html.='</select></label>';
        }
        if ($kind==='single') {
            $html.='<label class="d-block">'.$l('DISCIPLINE').'<select id="event-discipline" class="form-select" name="discipline">';
            foreach (SingleEngine::DISCIPLINES as $key=>$name) $html.='<option value="'.$key.'">'.Text::_('COM_MATEMATE_EVENT_'.strtoupper($key)).'</option>';
            $html.='</select></label>';
        }
        $special='';
        $html.='<!--youth-->'.self::section('DATE').$parts['date'].'<h3 class="h5 mt-3 pt-3 border-top" data-event-section="VENUE">'.Text::_('COM_MATEMATE_VENUES').'</h3>'.VenueView::picker($series,'create').self::section('MODE');
        if ($boards) {
            $html.='<input type="hidden" name="board_action" value="create">'.BoardPanel::settings($de)
                .self::section('CLOCK').$parts['clock'].self::section('RANK')
                .'<p>'.($de?'Ohne Rating · Ergebnisse ändern keine persönlichen Wertungszahlen.':'Unrated · Results do not change individual ratings.').'</p>';
        } else {
        if ($kind==='single') {
            $html.=\MateMate\Component\MateMate\Administrator\Shared\StrictRules::fields()
                .'<label class="d-block">'.$l('PAIR').'<select class="form-select" name="format">';
            foreach (['swiss'=>'SWISS','swiss_double'=>'DOUBLE','ko'=>'KO','ko_double'=>'KO2','rr'=>'RR','rr_double'=>'RR2'] as $value=>$name) {
                $html.='<option value="single_'.$value.'">'.$l($name).'</option>';
            }
            $html.='</select></label><small>'.Text::_('COM_MATEMATE_SEED_HELP').'</small>';
            $special.=\MateMate\Component\MateMate\Administrator\Shared\KnockoutDuelRenderer::fields();
            if (!Rights::configured() || (Rights::allows($user,'E19') && Rights::allows($user,'J01') && Rights::allows($user,'J05'))) {
                self::planAssets();
                $special.=OpeningPlan::fields();
            }
            $special.=Chess960::fields().'<p hidden data-960>'.Text::_('COM_MATEMATE_ONLY_960').'</p>';
        }else{
            $html.='<div class="mb-3"><label class="form-label">'.$l('PAIR').'</label><select class="form-select" name="format" aria-label="'.$l('PAIR').'">';
            $html.=\MateMate\Component\MateMate\Administrator\Shared\RotationView::options();
            $special.='<fieldset data-team-ko hidden disabled><label>'.Text::_('COM_MATEMATE_KO_ODD')
                .'<input type="number" class="form-control" name="ko_rules[games]" min="1" max="99" value="1"></label>'
                .'<label>'.Text::_('COM_MATEMATE_DUEL_TEAM_TIE').'<input type="number" class="form-control" name="ko_rules[tie_games]" min="1" max="99" step="2" value="1"></label>'
                .'<label><input type="checkbox" name="ko_rules[early]" value="1"> '.Text::_('COM_MATEMATE_DUEL_EARLY').'</label>'
                .\MateMate\Component\MateMate\Administrator\Shared\KnockoutDuelRenderer::common()
                .'<label>'.Text::_('COM_MATEMATE_KO_DE').'<select class="form-select" name="ko_rules[double]">'
                .'<option value="">'.Text::_('COM_MATEMATE_KO_NORMAL').'</option><option value="reset">'.Text::_('COM_MATEMATE_KO_RESET').'</option>'
                .'<option value="single">'.Text::_('COM_MATEMATE_KO_ONCE').'</option></select></label>'
                .'<label>'.Text::_('COM_MATEMATE_DUEL_PLACE').'<select class="form-select" name="ko_rules[placements]">';
            foreach (['0','3','8','16','all'] as $limit) $special.='<option value="'.$limit.'">'.Text::_('COM_MATEMATE_DUEL_'.strtoupper($limit)).'</option>';
            $special.='</select></label>'.\MateMate\Component\MateMate\Administrator\Shared\Qualification::fields().'</fieldset>';
        }
        $html.=$this->field(Text::_('COM_MATEMATE_DAYS_ROUNDS'),'rounds',5,'number',true,'min="1" max="30"')
            .self::section('CLOCK').$parts['clock'].'<div class="mm-event-special">'.$special.'</div>'.self::section('RANK').$this->ratingModeField()
            .($templates?TemplateDesk::initialRanking():'');
        }
        $html.=$this->seedFields(null).self::section('STAFF').$parts['staff']
            .self::section('PRIZES').$parts['ages'].$this->prizeFields(null,$kind,Factory::getApplication()->getInput()->getCmd('prize_error')==='create')
            .self::section('MORE').$this->nameMode($kind==='tandem'?1:2).(class_exists(AliasBook::class)?AliasBook::fields($de,$kind):'').OpeningBook::commentField(null)
            .'<h3 data-event-section="PUBLISH" class="h5 mt-3 pt-3 border-top">'.$l('PUBLISH').'</h3><div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="published" id="pub" value="1">'
            .'<label class="form-check-label" for="pub">'.$l('PUBLISH').'</label></div>'
            .TournamentCalendar::fields(null)
            .($templates && !$boards?TemplateDesk::review():'').'<button class="btn btn-secondary" name="close_event" value="1">'.(str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')?'Speichern und schließen':'Save and close').'</button> <a class="btn btn-link" href="'.$this->url('tournaments').'">'.Text::_('JCANCEL').'</a> <button class="btn btn-primary">'.$l('CREATE').'</button></form>'
            .'<div class="order-first">'.($templates && !$boards?TemplateDesk::actions(null,$sid):'').'</div></div></div></div>';
        $create=!Rights::configured() || Rights::allows($user,'C02');
        if (Rights::central() && Rights::allows($user,'C02',['area'=>1])) {
            $field='<div class="mm-youth"><label><input type="checkbox" name="youth_event" aria-describedby="mm-youth-help" value="1" '.($create?'':'checked required').'> '.Text::_('COM_MATEMATE_YOUTH_ASSIGN').'</label>'
                .'<small id="mm-youth-help" class="d-block">'.Text::_('COM_MATEMATE_YOUTH_ASSIGN_HELP').'</small></div>';
            $html=str_replace('<!--youth-->', $field, $html);
            $create=true;
        }
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $overview=$de?'Turnierübersicht':'Tournament overview';
        $new=$create && !$id && ($sid || Factory::getApplication()->getInput()->getCmd('kind','')!=='');
        $nav='<nav class="d-flex flex-wrap gap-2 mb-3"><a data-overview class="btn '.(!$new&&!$id?'btn-primary':'btn-outline-secondary').'" href="'.$this->url('tournaments').'">'.$overview.'</a>'
            .($create?'<a class="btn '.($new?'btn-primary':'btn-outline-secondary').'" href="'.$this->url('tournaments').'&amp;kind=tandem">'.$l('NEW').'</a>':'').'</nav>';
        if (!$this->frontend && class_exists(BoardPanel::class) && (Rights::configured() || $user->authorise('core.admin','com_matemate'))) {
            if ($t && $t->format==='team_boards') return $nav.$this->boardDetail($t,$de,$user);
        }
        if ($t && $t->format==='team_boards') return $nav;
        if ($new) return $nav.$html.'</div>';
        $html='<div class="row g-3 matemate-tournament-overview">';
        $html.='<div class="col-12"><div class="card"><div class="card-header">'.$overview.'</div>'
            .$this->overviewFilters('tournaments').$this->tournamentTable($list).'</div></div></div>';
        if ($t) {
            $html='<div class="matemate-tournament-overview">'.\MateMate\Component\MateMate\Administrator\Shared\RegistrationDesk::render(Factory::getApplication()->getIdentity(),$t,$this->url('tournaments',(int)$t->id)).'<div id="mm-event-detail">'.$this->tournamentDetail($t).'</div></div>';
            if (!$this->frontend && ($t->status==='completed' || $t->archived)) {
                $html.=Maintenance::panel('event',$t,$this->form('maintenance_purge','tournaments'));
            }
        }
        if ($t && !$this->frontend) $nav.=\MateMate\Component\MateMate\Administrator\Shared\Documents::menu($user,$t,$this->form('event_document','tournaments',$id));
        return $nav.($templates && $t?TemplateDesk::actions($t):'').$html;
    }
    /** Private metadata for administrative roster and selection only. */
    private function eventRoster(array $participants): array
    {
        $user=Factory::getApplication()->getIdentity();
        $all=!Rights::configured() || Rights::allows($user,'B02');
        $entered=array_flip(array_column($participants,'player_id'));
        $roster=[];
        foreach (S::players(false) as $player) {
            $id=(int)$player->id;
            if ($all || isset($entered[$id]) || (Rights::allows($user,'B03',['player'=>$id]) && Rights::allows($user,'B04',['player'=>$id]))) {
                $roster[$id]=$player;
            }
        }
        return $roster;
    }

    private function participantMeta(?object $p): string
    {
        return 'Jg. '.((int)($p->birth_year??0)?:'–').' · '.(['f'=>'weiblich','m'=>'männlich','d'=>'divers'][$p->gender??'']??'keine Geschlechtsangabe');
    }

    private function participantActions(object $t,object $p,array $rounds): string
    {
        $id=(int)$t->id;$pid=(int)$p->player_id;$action=$this->url('tournaments',$id);$html='';$active=(int)$p->tournament_active===1;
        $hidden='<input type="hidden" name="player_id" value="'.$pid.'"><input type="hidden" name="expected_rounds" value="'.count($rounds).'">';
        $withdraw=\MateMate\Component\MateMate\Administrator\Shared\Withdrawal::class;
        $out=$withdraw::state($t,$pid);
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        if($out) $html.='<strong>'.($de?'Rücktritt ab Runde ':'Withdrawn from round ').(int)$out['from'].'</strong>';
        if($withdraw::supported($t,$rounds) && (!$out || $out['from']===count($rounds)+1)
            && \MateMate\Component\MateMate\Administrator\Shared\Rights::allows(Factory::getApplication()->getIdentity(),'D08',['tournament'=>$id])){
            $title=$out?($de?'Rücktritt korrigieren':'Undo withdrawal'):($de?'Dauerhafter Rücktritt':'Permanent withdrawal');
            $html.='<details><summary>'.$title.'</summary>'.SingleRenderer::form('withdraw_player',$id,$action,true).$hidden
                .'<input type="hidden" name="revision" value="'.$withdraw::revision($t).'">'
                .'<label>'.($de?'Interner Grund':'Internal reason').' <input name="reason" maxlength="500"></label>'
                .'<label><input required type="checkbox" name="confirmed" value="1"> '.($de?'Ab Runde ':'From round ').(count($rounds)+1)
                .($de?' · Gilt auch für feste Partner. Bestehende Paarungen bleiben.':' · Includes fixed partners. Existing pairings remain.').'</label>'
                .'<button class="btn btn-warning">'.$title.'</button></form></details>';
        }
        if(!$out && S::participantWindow($t,$rounds))$html.=SingleRenderer::form('set_participant_active',$id,$action,true).$hidden.'<button class="btn btn-sm btn-outline-secondary" name="active" value="'.($active?0:1).'" type="submit">'.($active?'Pausieren':'Reaktivieren').'</button></form>';
        if(!$rounds&&$t->status==='planned')$html.=SingleRenderer::form('remove_participant',$id,$action,true).$hidden.'<button class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Aus dem Turnier entfernen? Ein vorhandenes Team wird aufgelöst.\')">Entfernen</button></form>';
        if (empty($t->rule_profile) && $t->status==='active') {
            $label=static fn($key)=>Text::_('COM_MATEMATE_EVENT_'.$key);
            $html.='<details><summary>'.$label('ADJUST').'</summary>'.SingleRenderer::form('add_point_adjustment',$id,$action,true).$hidden
                .'<label>'.$label('POINTS').' (+/−) <input class="form-control form-control-sm" name="points" inputmode="decimal" required data-step="0.5"></label>'
                .'<button type="button" class="btn btn-sm btn-secondary" data-adjust="-1">−0.5</button> '
                .'<button type="button" class="btn btn-sm btn-secondary" data-adjust="1">+0.5</button> '
                .'<label>'.$label('REASON').' <input class="form-control form-control-sm" name="reason" maxlength="500"></label>'
                .'<button class="btn btn-sm btn-primary">'.$label('SAVE_POINTS').'</button></form></details>';
        }
        if(empty($t->rule_profile) && $t->status!=='completed' && !$t->archived) $html.=RoundPanel::adjustments($id,$p,$action);
        if(S::adjustmentList($p))$html.='<small>Punktkorrektur: '.S::h(S::adjustmentText($p)).'</small>';
        return $html;
    }
    private function singleDetail(object $t): string
    {
        $id=(int)$t->id; $participants=S::tournamentPlayers($id,$t); $user=Factory::getApplication()->getIdentity();
        $rounds=S::rounds($id);$canChange=S::participantWindow($t,$rounds);
        $pool=S::consolationRoster($t);
        $edit=$this->canEdit(); $correct=$this->canCorrect();
        $action=$this->url('tournaments',$id); $names=[];
        foreach($participants as $p) $names[(int)$p->player_id]=S::h(trim($p->snapshot_first.' '.$p->snapshot_last));
        $name=static fn(int $pid)=>$names[$pid]??'Unbekannt';
        $results=fn()=>'<div id="mm-results">'.RoundPanel::render($t,$rounds,$participants,$action,$edit,$correct)
            .SingleRenderer::games($t,$name,$action,true,$edit,$correct,$edit,$edit,$this->frontend).'</div>';
        if (Factory::getApplication()->getInput()->getInt('mm_results')) return $results();
        $roster=$this->eventRoster($participants);
        $html='<div class="card mt-4"><div class="card-body"><h2>'.S::h($t->title).'</h2><p>'.S::h(EventDetails::summary($t)).' · '.S::h(S::formatLabel($t)).' · '.S::h(Text::_('COM_MATEMATE_FILTER_'.strtoupper($t->status))).' · '.S::h(R::modeLabel($t->rating_mode)).'</p>';
        $html.=$this->positionControls($t,$rounds);
        if ($edit && !$this->frontend) $html.=\MateMate\Component\MateMate\Administrator\Shared\Qualification::controls($t,$rounds,$name,$action);
        if ($edit && S::isSingleRoundRobin($t) && !$rounds) {
            $activeNames=array_intersect_key($names,array_flip(array_column(S::activeParticipants($id),'player_id')));
            $html.=BergerSchedule::numberForm($t,$activeNames,$action);
        }
        if ($edit && $t->discipline === '960' && Rules::canChangeRatingMode($t->status, count($rounds))) {
            $html .= SingleRenderer::form('change_rating_mode',$id,$action,true)
                .$this->ratingModeField($t->rating_mode === 'unrated' ? 'unrated' : 'auto', 'edit_'.$id)
                .'<button class="btn btn-secondary">Speichern</button></form>';
        }
        if ($edit) {
            $html.=SingleRenderer::form('toggle_published',$id,$action,true).'<input type="hidden" name="value" value="'.((int)$t->published?0:1).'"><button class="btn btn-secondary">'.((int)$t->published?'Web ausblenden':'Web freigeben').'</button></form>';
            $html.=SingleRenderer::form('change_nickname_only',$id,$action,true).$this->nameMode((int)$t->nickname_only,'edit').'<button class="btn btn-secondary">Speichern</button></form>';
            if ($t->status==='completed') $html.=SingleRenderer::form('toggle_archived',$id,$action,true).'<input type="hidden" name="value" value="'.((int)$t->archived?0:1).'"><button class="btn btn-secondary">'.((int)$t->archived?'Aus Archiv holen':'Archivieren').'</button></form>';
            else {
                if(!S::isSingleRoundRobin($t)&&!S::isSingleKnockout($t))$html.=SingleRenderer::form('change_round_count',$id,$action,true).'<label>Geplante Runden <input class="form-control" name="rounds" type="number" min="'.max(1,count(S::rounds($id))).'" max="30" value="'.(int)$t->rounds.'" required></label><button class="btn btn-secondary">Rundenzahl ändern</button></form>';
                if ($canChange) {
                    $html.=SingleRenderer::form('add_participants',$id,$action,true).'<input type="hidden" name="expected_rounds" value="'.count($rounds).'">'
                        .PlayerPicker::participants($t,$roster,$participants,$pool).'</form>';
                }
            }
        }
        $html.=$this->prizeControls($t).$this->eventControls($t).$this->prizeResults($t);
        if ($edit) $html.=$this->seedEditor($t);
        if ($rounds && $t->status==='active' && !\MateMate\Component\MateMate\Administrator\Shared\Withdrawal::supported($t,$rounds)) {
            $html.='<p>'.(str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')
                ?'Kein automatischer Rücktritt bei festem Spielplan, Sonderregeln oder nach der letzten Auslosung. Bereits ausgeloste Partien einzeln nach dem Regelwerk behandeln.'
                :'Automatic withdrawal is unavailable for fixed schedules, special rules or after the last draw. Resolve drawn games individually under the tournament rules.').'</p>';
        }
        $html.='<h3>Teilnehmer</h3><p>'.S::h(ParticipantInfo::summary($t,$participants,ParticipantInfo::selectRound($t,$rounds,0))).'</p><div class="table-responsive"><table class="table table-sm"><thead><tr><th>'.Text::_('COM_MATEMATE_SCREEN_NUMBER').'</th><th>Spieler/-in</th><th>'.Ratings::seedLabel($t).' bei Anmeldung</th></tr></thead><tbody>';
        foreach(array_values($participants) as $index=>$p){
            $pid=(int)$p->player_id;$active=(int)$p->tournament_active===1;
            $html.='<tr><td>'.($index+1).'</td><td>'.$name($pid).' · '.S::h($this->participantMeta($roster[$pid]??null)) .($active?' · Aktiv':' · Pausiert').((int)$p->entry_round>1?' · Nachmeldung ab Runde '.(int)$p->entry_round:'');
            if($edit)$html.=$this->participantActions($t,$p,$rounds);
            $html.='</td><td>'.Ratings::seedValue($t,$p).($this->canEdit()?$this->seedEditor($t,$p):'').'</td></tr>';
        }
        $html.='</tbody></table></div>';
        if($edit&&!$canChange&&$t->status!=='completed'&&!S::isSingleRoundRobin($t)&&empty($t->ko_plan))$html.='<p>'.Text::_('COM_MATEMATE_ROUND_LOCKED').'</p>';
        if ($pool!==null) {
            $mode=json_decode($t->ko_rules,true)['consolation']['mode'];
            $html.='<p>'.S::h(Text::_('COM_MATEMATE_CONSOLATION_'.strtoupper($mode))).' · '.S::h(Text::_('COM_MATEMATE_CONSOLATION_INFO')).'</p>';
        } elseif (!$this->frontend && S::isSingleKnockout($t) && !$t->archived && Rules::canAdminTask($user,'create_consolation')) {
            $child=S::consolationChild($id);
            if ($child) {
                $html.='<p><a href="'.S::h($this->url('tournaments',(int)$child->id)).'">'.S::h($child->title).'</a></p>';
            } elseif (count(S::eliminatedPlayers($t))>=2) {
                $html.='<details><summary>'.S::h(Text::_('COM_MATEMATE_CONSOLATION')).'</summary><p>'
                    .S::h(Text::_('COM_MATEMATE_CONSOLATION_INFO')).'</p>'.SingleRenderer::form('create_consolation',$id,$action,true).$this->organisationFields(null)
                    .'<label>'.S::h(Text::_('COM_MATEMATE_CONSOLATION')).' <select name="consolation_mode" class="form-select">';
                foreach (['swiss','rolling','automatic','ko'] as $mode) {
                    $html.='<option value="'.$mode.'">'.S::h(Text::_('COM_MATEMATE_CONSOLATION_'.strtoupper($mode))).'</option>';
                }
                $html.='</select></label><label>'.S::h(Text::_('COM_MATEMATE_CONSOLATION_ROUNDS'))
                    .' <input class="form-control" type="number" name="rounds" min="1" max="30" value="5" required></label>'
                    .'<button class="btn btn-primary">'.S::h(Text::_('COM_MATEMATE_CONSOLATION_CREATE')).'</button></form></details>';
            }
        }
        return $html.$results().'</div></div>';
    }

    private function boardDetail(object $t,bool $de,object $user): string
    {
        $id=(int)$t->id;
        $scope=['tournament'=>$id];
        $picker='';
        if ($t->status==='planned' && !$t->archived && Rights::allows($user,'D02',$scope)
            && Rights::allows($user,'B03',$scope) && ($t->published || Rights::allows($user,'C01',$scope))) {
            $players=S::tournamentPlayers($id,$t);
            $picker='<form method="post">'.$this->form('add_participants','tournaments',$id)
                .'<input type="hidden" name="tournament_id" value="'.$id.'"><input type="hidden" name="expected_rounds" value="0">'
                .PlayerPicker::participants($t,$this->eventRoster($players),$players).'</form>';
        }
        $desk=$picker!==''?\MateMate\Component\MateMate\Administrator\Shared\RegistrationDesk::render($user,$t,
            $this->frontend?Route::_('index.php?option=com_matemate&view=manage&id='.$id,false):$this->url('tournaments',$id)):'';
        $settings=!$this->frontend && (!Rights::configured() || Rights::allows($user,'C03',$scope))
            ?$this->eventControls($t).$this->prizeControls($t):'';
        return $settings.$desk.BoardPanel::detail($t,$this->form('board_event','tournaments',$id),$de,$user,$picker);
    }

    private function tournamentDetail(object $t): string
    {
        if ($t->status==='active' && empty($t->rule_profile)) {
            Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
                'com_matemate.adjust','com_matemate/adjust.js',['version'=>'auto'],['defer'=>true]
            );
        }
        if (S::isSingle($t)) return $this->singleDetail($t);
        $tid=(int)$t->id; $participants=S::tournamentPlayers($tid,$t); $teams=S::fixedTeams($tid); $rounds=S::rounds($tid); $matches=S::matches($tid); $roster=$this->eventRoster($participants);
        $used=[];foreach($teams as $team){$used[(int)$team->player1_id]=1;$used[(int)$team->player2_id]=1;}
        $canAddParticipants = S::participantWindow($t,$rounds)&&($rounds||!S::isRandom($t)||!$teams);
        $archiveControl = '';
        if ($t->status === 'completed') {
            $archiveControl = '<form method="post">' . $this->form('toggle_archived', 'tournaments', $tid)
                . '<input type="hidden" name="tournament_id" value="' . $tid . '"><input type="hidden" name="value" value="' . ((int) $t->archived ? 0 : 1) . '"><button class="btn btn-sm btn-outline-secondary">'
                . ((int) $t->archived ? 'Aus Archiv holen' : 'Archivieren') . '</button></form>';
        } else {
            $archiveControl = '<button class="btn btn-sm btn-outline-secondary" disabled title="Erst nach Turnierabschluss möglich">Archivieren</button>';
        }
        $html = '<div class="card mt-4"><div class="card-header d-flex justify-content-between flex-wrap"><strong>' . S::h($t->title) . ' · ' . S::h(EventDetails::summary($t)) . '</strong><div class="d-flex gap-2"><form method="post">' . $this->form('toggle_published', 'tournaments', $tid) . '<input type="hidden" name="tournament_id" value="' . $tid . '"><input type="hidden" name="value" value="' . ((int) $t->published ? 0 : 1) . '"><button class="btn btn-sm btn-outline-secondary">' . ((int) $t->published ? 'Web ausblenden' : 'Web freigeben') . '</button></form>' . $archiveControl . '</div></div><div class="card-body"><div class="row g-4"><div class="col-12"><h3 class="h5">Teilnehmer</h3><p>'.S::h(ParticipantInfo::summary($t,$participants,ParticipantInfo::selectRound($t,$rounds,0))).'</p>';
        $html .= '<div class="alert alert-info py-2"><strong>Wertung:</strong> ' . S::h($this->ratingSummary($t)) . '</div>';
        $user = Factory::getApplication()->getIdentity();
        $canCorrect = $t->status !== 'completed' && $this->canCorrect();
        $canEdit = $this->canEdit();
        $html.=RoundPanel::render($t,$rounds,$participants,$this->url('tournaments',$tid),$canEdit,$canCorrect);
        if ($canEdit) $html .= '<form method="post" class="mb-3">'.$this->form('change_nickname_only','tournaments',$tid).'<input type="hidden" name="tournament_id" value="'.$tid.'">'.$this->nameMode((int)$t->nickname_only,'edit').'<button class="btn btn-sm btn-primary">Namensanzeige speichern</button></form>';
        $html.=$this->eventControls($t).$this->prizeResults($t);
        if (\MateMate\Component\MateMate\Administrator\Shared\TournamentRules::canChangeRatingMode($t->status, count($rounds))) {
            $html .= '<form method="post" class="mb-3">' . $this->form('change_rating_mode', 'tournaments', $tid)
                . '<input type="hidden" name="tournament_id" value="' . $tid . '">';
            $html .= $this->ratingModeField($t->rating_mode === 'unrated' ? 'unrated' : 'auto', 'edit_' . $tid)
                . '<button class="btn btn-sm btn-primary">Wertungsmodus speichern</button></form><hr>';
        } else {
            $html .= '<p class="small text-muted">Wertungsmodus ab der ersten Runde gesperrt.</p>';
        }
        if ($canEdit && $canAddParticipants) {
            $html .= '<form method="post" class="mb-3">' . $this->form('add_participants', 'tournaments', $tid)
                . '<input type="hidden" name="tournament_id" value="' . $tid . '"><input type="hidden" name="expected_rounds" value="'.count($rounds).'">'
                . PlayerPicker::participants($t,$roster,$participants).'</form>';
        } elseif ($t->status === 'planned' && S::isRandom($t) && $teams) {
            $html .= '<div class="alert alert-info py-2">Die Teilnehmerliste ist nach der Zufallsauslosung gesperrt. Entfernen Sie zunächst alle Teams, um weitere Spieler aufzunehmen und anschließend neu auszulosen.</div>';
        }
        $html.=$this->prizeControls($t);
        if($canEdit&&$t->status!=='completed'&&!BergerSchedule::fixed($t))$html.='<p class="small">'.Text::_('COM_MATEMATE_ROUND_ENTRY').'</p>';
        if ($canEdit) $html.=$this->seedEditor($t);
        $html.='<div class="table-responsive"><table class="table table-sm"><thead><tr><th>'.Text::_('COM_MATEMATE_SCREEN_NUMBER').'</th><th>Spieler/-in</th><th>'.Ratings::seedLabel($t).' bei Anmeldung</th></tr></thead><tbody>';foreach(array_values($participants) as $index=>$p)$html.='<tr><td>'.($index+1).'</td><td>'.S::h($p->snapshot_first.' '.$p->snapshot_last).($p->snapshot_nickname?' ('.S::h($p->snapshot_nickname).')':'').'<br><small>'.S::h($this->participantMeta($roster[(int)$p->player_id]??null)).'</small><br>'.((int)$p->tournament_active?'Aktiv':'Pausiert').((int)$p->entry_round>1?' · ab Runde '.(int)$p->entry_round:'').($canEdit?$this->participantActions($t,$p,$rounds):'') .'</td><td>'.Ratings::seedValue($t,$p).($this->canEdit()?$this->seedEditor($t,$p):'').'</td></tr>';if(!$participants)$html.='<tr><td colspan="3">Noch keine Teilnehmer hinzugefügt.</td></tr>';$html.='</tbody></table></div>';
        if($canEdit&&S::participantWindow($t,$rounds)&&!S::isDyp($t)&&(!S::isRandom($t)||$rounds)){$eligible=[];foreach($participants as $p)if((int)$p->tournament_active&&!isset($used[(int)$p->player_id]))$eligible[]=$p;$html.='<hr><h3 class="h5">Feste Teams</h3><form method="post">'.$this->form('create_fixed_team','tournaments',$tid).'<input type="hidden" name="tournament_id" value="'.$tid.'"><label class="form-label">Spieler/-in 1</label><select class="form-select mb-2" name="player1_id">';foreach($eligible as $p)$html.='<option value="'.(int)$p->player_id.'">'.S::h($p->snapshot_first.' '.$p->snapshot_last).'</option>';$html.='</select><label class="form-label">Spieler/-in 2</label><select class="form-select mb-2" name="player2_id">';foreach($eligible as $p)$html.='<option value="'.(int)$p->player_id.'">'.S::h($p->snapshot_first.' '.$p->snapshot_last).'</option>';$html.='</select>'.$this->field('Teamname (optional)','team_name','').'<button class="btn btn-sm btn-primary">Team speichern</button></form>';}
        if(S::isRandom($t)&&$t->status==='planned'&&!$teams){$html.='<hr><h3 class="h5">Zufällige Teams</h3><p class="small text-muted">Die Spieler werden jetzt zufällig zu festen Teams zusammengelost. Danach können Sie Teamnamen vergeben.</p><form method="post">'.$this->form('randomize_teams','tournaments',$tid).'<input type="hidden" name="tournament_id" value="'.$tid.'"><button class="btn btn-sm btn-primary">Teams zufällig erstellen</button></form>';}
        if($teams){$html.='<ul class="mt-3 list-unstyled">';foreach($teams as $team){$memberNames=implode(' / ',array_map([S::class,'formatName'],S::teamPlayers((int)$team->id)));$html.='<li class="border-bottom py-2"><div><b>'.S::h($team->team_name?:'Team').'</b> – '.S::h($memberNames).'</div>';if($t->status==='planned')$html.='<div class="d-flex gap-2 mt-1"><form method="post" class="d-flex gap-2 flex-grow-1">'.$this->form('set_team_name','tournaments',$tid).'<input type="hidden" name="team_id" value="'.(int)$team->id.'"><input class="form-control form-control-sm" name="team_name" maxlength="120" placeholder="Teamname (optional)" value="'.S::h($team->team_name).'"><button class="btn btn-sm btn-outline-secondary">Name speichern</button></form><form method="post" onsubmit="return confirm(\'Team wirklich löschen?\')">'.$this->form('delete_team','tournaments',$tid).'<input type="hidden" name="team_id" value="'.(int)$team->id.'"><button class="btn btn-sm btn-danger">Entfernen</button></form></div>';$html.='</li>';}$html.='</ul>';}
        $html.='</div><div class="col-12"><h3 class="h5">Runden und Ergebnisse</h3>';
        if ($t->status !== 'completed' && $t->format!=='team_ko' && !S::isRoundRobin($t) && $t->format!=='monster_whist') {
            $html .= '<form method="post" class="mb-3 d-flex gap-2 flex-wrap align-items-end">' . $this->form('change_round_count','tournaments',$tid)
                . '<input type="hidden" name="tournament_id" value="'.$tid.'"><div><label for="matemate-round-count" class="form-label">Geplante Runden</label><input id="matemate-round-count" class="form-control" type="number" name="rounds" value="'.(int)$t->rounds.'" min="'.max(1,count($rounds)).'" max="30" required></div><button class="btn btn-secondary">Rundenzahl ändern</button></form>';
        }
        if ($canEdit && (S::isRoundRobin($t)||$t->format==='monster_whist') && !$rounds) {
            $teamNames=[];
            if ($t->format==='monster_whist') foreach (S::activeParticipants($tid) as $p) {
                $teamNames[$p->player_id]=S::h(trim($p->snapshot_first.' '.$p->snapshot_last));
            }
            foreach (S::activeTeams($tid) as $team) {
                $teamNames[(int)$team->id]=S::h(implode(' / ',array_map([S::class,'formatName'],S::teamPlayers((int)$team->id))));
            }
            $html.=BergerSchedule::numberForm($t,$teamNames,$this->url('tournaments',$tid));
        }
        $html.=BergerSchedule::numbers($t,static fn($pid)=>isset($roster[$pid])?S::h(S::formatName($roster[$pid])):'–');
        $teamLabels=[];
        $html .= RankingView::header($t);
        $config = Ranking::config($t);
        foreach (S::standings($tid) as $row) {
            $label = isset($row->player) ? S::h(trim($row->player->snapshot_first.' '.$row->player->snapshot_last))
                : S::h(($row->team_name ? $row->team_name.' · ' : '').implode(' + ',array_map([S::class,'formatName'],$row->players)));
            if (isset($row->team_id)) $teamLabels[(int)$row->team_id]=$label;
            $html .= RankingView::row($config,$row,$label);
        }
        $html .= '</tbody></table></div></section>';
        if ($canEdit && !$this->frontend) $html.=\MateMate\Component\MateMate\Administrator\Shared\Qualification::controls($t,$rounds,static fn($id)=>$teamLabels[$id]??'–',$this->url('tournaments',$tid));
        $html.=S::teamTree($t,$rounds,$teamLabels);
        if (S::isDyp($t) && $canEdit) $html.=\MateMate\Component\MateMate\Administrator\Shared\RotationView::report($t,$rounds);
        if ($rounds) $html.='<p class="small">'.Text::_('COM_MATEMATE_DRAW_NOTE').'</p>';
        $drawPlayers=array_column(S::tournamentPlayers($tid),null,'player_id');
        $reportRound=BergerSchedule::reportRound($t,$rounds);
        $startProblem = !$rounds ? S::startProblem($t,count(S::activeParticipants($tid)),count(S::activeTeams($tid))) : null;
        if ($startProblem !== null && $t->status !== 'completed') $html .= '<div class="alert alert-warning">'.S::h($startProblem).'</div>';
        if($startProblem===null&&$t->status!=='completed'&&(count($rounds)<(int)$t->rounds||(!$rounds&&S::isRoundRobin($t))))$html.='<form method="post" class="mb-3">'.$this->form('generate_round','tournaments',$tid).($t->format!=='team_ko'?RoundPanel::draft():'').PlayingDays::confirmation($t).S::teamControls($t,$rounds,$teamLabels).'<input type="hidden" name="expected_rounds" value="'.count($rounds).'">'. '<input type="hidden" name="tournament_id" value="'.$tid.'"><button class="btn btn-primary">'.(count($rounds)?'Nächste Runde erzeugen':(S::isRoundRobin($t)?Text::_('COM_MATEMATE_RR_DRAW'):'1. Runde erzeugen')).'</button></form>';
        foreach($rounds as $r){
            $title=S::teamRoundLabel($t,(int)$r->round_no).' – '.S::h(Text::_('COM_MATEMATE_ROUND_'.strtoupper(S::roundPhase($r))));
            $html.=$this->frontend
                ? '<details class="matemate-round"'.((int)$r->round_no===$reportRound?' open':'').'><summary>'.$title.'</summary>'
                : '<h4 class="h6 mt-3">'.$title.'</h4>';
            if($rest=BergerSchedule::rest($t,(int)$r->round_no)) $html.='<p>'.Text::_('COM_MATEMATE_RR_REST').' · '.S::h(implode(' / ',array_map([S::class,'formatName'],S::teamPlayers($rest)))).' · '.Text::_('COM_MATEMATE_RR_ZERO').'</p>';if(S::isDyp($t)) foreach(S::individualByes((int)$r->id) as $bye){$html.='<div class="alert alert-info py-2"><b>Freilos:</b> '.S::h(trim($bye->snapshot_first.' '.$bye->snapshot_last)).DrawScores::label($r,(int)$bye->player_id).' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';}foreach(S::byes((int)$r->id) as $bye){$byeNames=implode(' / ',array_map([S::class,'formatName'],S::teamPlayers((int)$bye->team_id)));$html.='<div class="alert alert-info py-2"><b>Freilos:</b> '.S::h($byeNames).DrawScores::label($r,(int)$bye->team_id).' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';}$html.='<div class="table-responsive"><table class="table table-sm table-bordered"><tbody>';foreach($matches as $m){if((int)$m->round_id!==(int)$r->id)continue;
            $teamLabel=static function(int $id) use ($t,$r): string {
                $dyp=S::isDyp($t);
                $names=array_map(static fn($p)=>S::formatName($p).($dyp?DrawScores::label($r,(int)$p->id):''),S::teamPlayers($id));
                return implode(' / ',$names).($dyp?'':DrawScores::label($r,$id));
            };
            $a=$teamLabel((int)$m->team1_id);
            $b=$teamLabel((int)$m->team2_id);
            $res=$m->winner_team_id?'Sieger/-in: '.(((int)$m->winner_team_id===(int)$m->team1_id)?S::h($a):S::h($b)):'Noch offen';$editable = $canEdit && \MateMate\Component\MateMate\Administrator\Shared\PairingEngine::isResultEditable((int) $r->round_no, $reportRound, $t->status === 'completed');
            if ($m->forfeit) $res.=' ('.Text::_('COM_MATEMATE_RR_FORFEIT').')';
            $historical = !$editable && $canCorrect && (int)$m->winner_team_id > 0;
            $resultForm = '';
            if (!in_array($r->phase??'',['draft','confirmed'],true) && ($editable || $historical)) {
                $current = (int) $m->winner_team_id;
                $resultForm = '<form method="post" class="d-flex flex-wrap gap-1">' . $this->form($historical ? 'correct_result' : 'set_result', 'tournaments', $tid)
                    . '<input type="hidden" name="match_id" value="' . (int) $m->id . '"><input type="hidden" name="expected_winner" value="' . $current . '">';
                $resultForm.=BergerSchedule::forfeitField($t,$m);
                foreach ([(int) $m->team1_id, (int) $m->team2_id] as $side => $teamId) {
                    if ($current === $teamId && !BergerSchedule::fixed($t)) continue;
                    $resultForm .= '<button class="btn btn-sm ' . ($current ? 'btn-secondary' : 'btn-primary') . '" type="submit" name="winner_team_id" value="' . $teamId . '">' . ($current ? 'Korrigieren: ' : '') . 'Team ' . ($side + 1) . ' gewinnt</button>';
                }
                $resultForm .= '</form>';
                if ($historical) $resultForm .= '<p class="small text-muted">Nachträgliche Korrektur – ausgeloste Paarungen bleiben unverändert.' . '</p>';
            } else {
                $resultForm = '<span class="text-muted small">Ergebnis gesperrt</span>';
            }
            $html .= '<tr><td>' . (int) $m->match_no . '. ' . S::h($a) . ' <b>–</b> ' . S::h($b)
                . DrawScores::details($m,$drawPlayers)
                . '<div class="text-muted small">Sitzplatzwahl: Team 2 wählt zuerst (rechts), Team 1 wählt danach (links). Partner spielen an verschiedenen Brettern mit entgegengesetzten Farben.</div>'
                . '<div class="text-muted small">' . $res . '</div></td><td>' . $resultForm . '</td></tr>';
}$html.='</tbody></table></div>'.($this->frontend?'</details>':'');}
        if($rounds&&count($rounds)>=(int)$t->rounds&&!array_filter($rounds,static fn($r)=>$r->status!=='completed')&&$t->status!=='completed')$html.='<form method="post" class="mt-3">'.$this->form('finalize_tournament','tournaments',$tid).'<input type="hidden" name="tournament_id" value="'.$tid.'"><button class="btn btn-success" onclick="return confirm(\'Turnier endgültig abschließen? Danach können auch Administratoren keine Ergebnisse mehr korrigieren.\')">'.($t->rating_mode==='unrated'?'Turnier abschließen':'Turnier abschließen &amp; ELO berechnen').'</button></form>';
        if($t->status==='completed')$html.='<div class="alert alert-success">'.($t->rating_mode==='unrated'?'Abgeschlossen – ungewertet. Ergebnisse endgültig gesperrt.':'Abgeschlossen – Tandem-ELO wurde aktualisiert. Ergebnisse endgültig gesperrt.').'</div>';
        return $html.'</div></div></div></div></div>';
    }
}
