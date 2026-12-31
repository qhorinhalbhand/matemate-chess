<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

require_once __DIR__.'/ClubForms.php';

trait SquadForms
{
    use ClubForms;
    private function message(string $key): string
    {
        $labels=[
            'ranking'=>'Ranggruppe, Reihenfolge und freie Rangnummern prüfen. Bestehende Aufstellungen zuerst anpassen.|Check group, team order and available ranks. Adjust existing lineups first.',
            'lineup'=>'Brettanzahl, Reihenfolge, doppelte Spieler und Berechtigungen prüfen.|Check board count, order, duplicate players and permissions.',
            'frozen'=>'Bereits verwendet. Historische Meldung und Termine bleiben geschützt.|Already in use. Historical registrations and fixtures stay protected.',
            'sequence'=>'Mannschaften von oben nach unten melden, niedrigste zuletzt.|Register teams in order, bottom team last.',
            'initial'=>'BTO 9.3.2 · noch ohne Nominierung|BTO 9.3.2 · not nominated yet',
            'reserve'=>'BTO 9.3.2 · Stammersatz|BTO 9.3.2 · reserve',
            'invalid'=>'Eingaben, Pflichtfelder und Freigabestatus prüfen.|Check inputs, required fields and approval status.',
            'denied'=>'Berechtigung fehlt.|Not authorised.',
            'stale'=>'Daten geändert. Bitte neu prüfen.|Data changed. Please review again.',
            'link'=>'Internetlinks (HTTPS)‖Web links (HTTPS)',
            'date'=>'Ungültiger Zeitraum oder Wirksamkeitsbeginn.|Invalid period or effective date.',
            'closed'=>'Saisonmeldung abgeschlossen|Registration closed','duplicate'=>'Doppelte oder ungültige Zuordnung|Duplicate or invalid assignment',
            'age'=>'Kadergrenze oder Jahrgang prüfen|Check squad size or age',
            'late'=>'Nachmeldung nur unten zulässig|Late registration only in bottom team',
            'down'=>'Tiefere Meldung ausgeschlossen|Lower team prohibited','squad'=>'Kaderbindung|Squad restriction',
            'unknown'=>'Mitgliedschaft, Aktivität oder Genehmigung prüfen|Check membership, activity or permit',
            'licence'=>'Keine gültige Spielberechtigung am Stichtag|No valid licence on the relevant date',
            'early'=>'Noch nicht spielberechtigt|Not yet eligible','joining'=>'BTO 9.5.4 · Eintritt nach 01.01.|BTO 9.5.4 · Joined after Jan 1',
            'permit'=>'Bezirk · Genehmigung nach 31.12.|District · Permit after Dec 31',
            'bound'=>'BTO 9.5.3 · Klassenbindung|BTO 9.5.3 · Division binding','lost'=>'BTO 9.5.2 · vier höhere Spieltage|BTO 9.5.2 · Four higher match days',
            'quota'=>'BTO 9.5/9.6 · Kontingent erschöpft|BTO 9.5/9.6 · Quota exhausted','last'=>'Letzter zulässiger Einsatz|Last permitted appearance',
            'special'=>'Sonderfall prüfen, interne Entscheidung begründen|Review special case and explain internal decision',
            'request'=>'Ersatzfreigabe fehlt|Substitute not released','parallel'=>'Zeit- oder Rundenkonflikt|Time or round conflict',
            'boards'=>'Brettzahl oder freie Bretter prüfen|Check board count or empty boards','order'=>'Rangfolge oder Lücke prüfen|Check ranking or gap',
            'absent'=>'Abgesagt|Unavailable','draft'=>'Entwurf|Draft','submitted'=>'Zur Prüfung|Submitted','approved'=>'Intern freigegeben|Approved internally',
            'active'=>'Aktiv|Active','confirmed'=>'Bestätigt|Confirmed','nominated'=>'Nominiert|Nominated','cancelled'=>'Abgesagt|Cancelled',
            'pending'=>'Angefragt|Requested','accepted'=>'Freigegeben|Released','withdrawn'=>'Zurückgezogen|Withdrawn','rejected'=>'Abgelehnt|Rejected',
            'planning'=>'Gesamtrangliste|Overall ranking','overview'=>'Übersicht|Overview','roster'=>'Kader|Roster','availability'=>'Verfügbarkeit|Availability','fixtures'=>'Spieltage|Matches',
            'history'=>'Einsätze & Protokoll|Appearances & log','print'=>'Druckansicht|Print view','line'=>'Aufstellung|Line-up',
        ];
        return explode($key==='link'?'‖':'|',$labels[$key]??$labels['invalid'])[$this->de?0:1];
    }

    private function field(string $key,string $label,$value='',array|string $type='text'): string
    {
        $name=' name="'.S::h($key).'"';
        if (is_array($type)) {
            $input='<select class="form-select"'.$name.'>';
            foreach ($type as $v=>$caption) $input.='<option value="'.S::h($v).'"'.((string)$v===(string)$value?' selected':'').'>'.S::h($caption).'</option>';
            $input.='</select>';
        } elseif ($type==='textarea') $input='<textarea class="form-control"'.$name.'>'.S::h($value).'</textarea>';
        elseif ($type==='check') $input='<input type="checkbox"'.$name.' value="1"'.($value?' checked':'').'> ';
        else $input='<input class="form-control" type="'.$type.'"'.$name.' value="'.S::h($value).'">';
        return '<label>'.($type==='check'?$input.S::h($label):S::h($label).$input).'</label>';
    }

    private function form(string $op,string $body,string $button,int $fixture=0,int $player=0): string
    {
        $in=Factory::getApplication()->getInput();
        $html='<form class="mm-team-form" method="post" data-op="'.$op.'">';
        foreach (['action113'=>$op,'matemate_task'=>'squads_save','stamp'=>$this->stamp,'entry'=>$in->getInt('entry',0),'fixture'=>$fixture] + ($player?['player'=>$player]:[]) as $k=>$v)
            $html.='<input type="hidden" name="'.$k.'" value="'.S::h($v).'">';
        return $html.HTMLHelper::_('form.token').$body.'<button type="submit" class="btn btn-primary">'.S::h($button).'</button></form>';
    }

    private function url(int $id,string $pane='overview'): string
    {
        return Route::_('index.php?option=com_matemate&view=squads&entry='.$id.'&pane='.$pane);
    }

    public static function render(): string
    {
        $assets=Factory::getApplication()->getDocument()->getWebAssetManager();
        CalendarPalette::assets($assets);
        $assets->registerAndUseStyle('com_matemate.squads','com_matemate/squads.css',['version'=>'auto']);
        $assets->registerAndUseScript('com_matemate.actions','com_matemate/actions.js',['version'=>'auto'],['defer'=>true]);
        $assets->registerAndUseScript('com_matemate.squads','com_matemate/squads.js',['version'=>'auto'],['defer'=>true],['com_matemate.actions']);
        $assets->registerAndUseScript('com_matemate.ranks','com_matemate/ranks.js',['version'=>'auto'],['defer'=>true]);
        return (new self())->clubPage();
    }

    private function page(): string
    {
        $in=Factory::getApplication()->getInput();
        $id=$in->getInt('entry',0);
        $pane=$in->getCmd('pane','overview');
        $html='<section data-squads><h2><a href="'.$this->url(0).'">'.$this->t('Vereinsmannschaften','Club teams').'</a></h2>';
        if (!$id) {
            if ($this->can('O01') || $this->youthGrant('O01')) $html.='<nav class="mm-tabs"><a href="#teams">'.$this->t('Mannschaften','Teams').'</a> <a href="#seasons">'.$this->t('Saisons','Seasons').'</a> <a href="#entries">'.$this->t('Saisonmeldungen','Registrations').'</a></nav>';
            if (!array_filter($this->rows['entry']??[],fn($x)=>$this->can('O03',$x))) $html.='<p>'.$this->t('Keine Saisonmeldung zugewiesen.','No registrations assigned.').'</p>';
            $html.='<div class="mm-team-grid">';
            foreach ($this->rows['entry']??[] as $e) if ($this->can('O03',$e))
                $html.='<a class="card card-body" href="'.$this->url($e['id']).'">'.S::h($e['title']).'<small>'.$this->message($e['stage']).'</small></a>';
            return $html.'</div>'.(($this->can('O01') || $this->youthGrant('O01'))?$this->setup():'').'</section>';
        }
        $e=$this->get('entry',$id);
        if (!$this->can('O03',$e)) throw new \RuntimeException('403',403);
        $html.='<h3>'.S::h($e['title']).' · '.$this->message($e['stage']).'</h3><nav class="mm-tabs">';
        foreach (['overview','roster','planning','fixtures','availability','history','print'] as $tab) {
            if ($tab==='planning' && (!$this->can('O01') || !$this->can('O12',$e))) continue;
            if ($tab==='print' && !$this->can('O28',$e)) continue;
            $html.='<a class="btn btn-'.($pane===$tab?'primary':'secondary').'" href="'.$this->url($id,$tab).'">'.($tab==='roster'?$this->listTitle($e):$this->message($tab)).'</a>';
        }
        $html.='</nav>';
        $print=$pane==='print';
        if ($print && !$this->can('O28',$e)) throw new \RuntimeException('403',403);
        $matches=array_filter($this->rows['fixture']??[],fn($m)=>$m['entry']===$id);
        uasort($matches,fn($a,$b)=>[$a['date'],$a['time']]<=>[$b['date'],$b['time']]);
        $this->readonly=$print || $e['stage']==='closed';
        if ($print) $html.='<button data-print class="btn btn-primary">'.$this->t('Drucken / als PDF speichern','Print / save PDF').'</button>';
        return $html.match($pane){
            'planning'=>$this->planner($e),
            'availability'=>$this->matrix($e,$matches),
            'roster'=>$this->roster($e),
            'fixtures'=>$this->fixtures($e,$matches),
            'history'=>$this->logbook($e,$matches),
            'print'=>$this->overview($e,true).$this->roster($e).$this->fixtures($e,$matches),
            default=>$this->overview($e,false)
        }.'</section>';
    }

    private bool $readonly=false;

    private ?array $venueLabels=null;

    private function venues(): array
    {
        if (!$this->can('I01')) return [0=>'–'];
        return $this->venueLabels??=[0=>'–']+array_column(Venues::active(),'name','id');
    }

    private function linkField(array $links=[]): string
    {
        return $this->field('links',$this->message('link'),implode("\n",array_map(fn($x)=>$x['label'].' | '.$x['url'],$links)),'textarea');
    }

    private function setup(): string
    {
        $f=$this->field(...);
        $save=$this->t('Anlegen','Create');
        $year=(int)date('Y');
        $title=$f('title',$this->t('Bezeichnung','Title'));
        $html='<details id="teams"><summary>'.$this->t('Mannschaft anlegen','Add team').'</summary>'.$this->form('team',$title.$f('number',$this->t('Nummer','Number'),1,'number').
            $f('age',$this->t('U-Alter · 0 offen','U age · 0 open'),0,'number').$f('youth',$this->t('Jugend','Youth'),0,'check').$this->linkField(),$save).'</details>';
        $html.='<details id="seasons"><summary>'.$this->t('Saison anlegen','Add season').'</summary>'.$this->form('season',$title.
            $f('year',$this->t('Bezugsjahr','Reference year'),$year,'number').$f('start','Start',$year.'-08-01','date').
            $f('end',$this->t('Ende','End'),($year+1).'-07-31','date').$this->linkField(),$save).'</details>';
        $teams=array_filter($this->rows['team']??[],fn($x)=>$this->can('O01') || $x['youth']);
        foreach (['team'=>$teams,'season'=>$this->can('O01')?($this->rows['season']??[]):[]] as $kind=>$records) {
            if (!$records) continue;
            $html.='<details><summary>'.$this->t($kind==='team'?'Mannschaften ändern':'Saisons ändern',$kind==='team'?'Edit teams':'Edit seasons').'</summary>';
            foreach ($records as $record) {
                $body='<input type="hidden" name="edit" value="'.$record['id'].'">'.$f('title',$this->t('Bezeichnung','Title'),$record['title']);
                if ($kind==='team') $body.=$f('number',$this->t('Nummer','Number'),$record['number'],'number').$f('age','U',$record['age'],'number').'<input type="hidden" name="youth" value="'.$record['youth'].'">';
                else $body.=$f('start','Start',$record['start'],'date').$f('end',$this->t('Ende','End'),$record['end'],'date').$f('year',$this->t('Bezugsjahr','Reference year'),$record['year'],'number');
                $html.='<details><summary>'.S::h($record['title']).'</summary>'.$this->form($kind,$body.$this->linkField($record['links']??[]),$this->t('Speichern','Save')).'</details>';
            }
            $html.='</details>';
        }
        if (empty($this->rows['season']) || !$teams || !$this->youthGrant('O14')) return $html;
        $prev=[0=>'–'];$preview='';
        foreach ($this->rows['entry']??[] as $id=>$x) if ($this->can('O03',$x)) {
            $prev[$id]=$x['title'];
            $preview.='<details><summary>'.S::h($x['title']).'</summary>'.S::h(implode(' · ',[$x['class'],$x['boards'],$x['source']??'–',$x['rulesDate']??'–',$x['clock']??'',$x['duration']??360,$this->venues()[$x['venue']??0]??'–',implode(', ',array_map(fn($l)=>$l['names'].' ('.$l['end'].')',array_filter($x['leaders']??[],fn($l)=>empty($l['revoked']))))]).' · '.implode(', ',array_column($x['roster'],'name'))).$this->linksView($x['links']??[]).'</details>';
        }
        return $html.'<details id="entries"><summary>'.$this->t('Saisonmeldung vorbereiten','Prepare registration').'</summary>'.$this->form('entry',
            ($preview?'<details class="mm-team-wide"><summary>'.$this->t('Vorherige Saison übernehmen · Vorschau','Copy previous season · preview').'</summary>'.$preview.'<div class="mm-team-grid">'.
            $f('copycompetition',$this->t('Wettbewerb und Klasse','Competition and class'),0,'check').
            $f('copyrules',$this->t('Regelprofil und System prüfen und übernehmen','Review and copy profile and system'),0,'check').
            $f('copyleaders',$this->t('Letzte Führung neu ernennen, ohne Konten und Rechte','Appoint last leadership without accounts or grants'),0,'check').
            $f('copygrace',$this->t('Karenzzeit','Grace period'),0,'check').
            $f('previous',$this->t('Vorlage · Vorschau oben','Source · preview above'),0,$prev).
            $f('copyboards',$this->t('Bretter übernehmen','Copy boards'),0,'check').$f('copyvenue',$this->t('Heimspielort übernehmen','Copy venue'),0,'check').
            $f('copycategory',$this->t('Kategorie übernehmen','Copy category'),0,'check').$f('copyclock',$this->t('Bedenkzeit übernehmen','Copy time control'),0,'check').
            $f('copytime',$this->t('Beginn übernehmen','Copy start'),0,'check').$f('copyduration',$this->t('Dauer übernehmen','Copy duration'),0,'check').
            $f('copybase',$this->t('Klasse, Brettzahl, Ort und Kategorie übernehmen','Copy class, board count, venue and category'),0,'check').$f('copylinks',$this->t('Links übernehmen','Copy links'),0,'check').$f('copyroster',$this->t('Kaderentwurf übernehmen','Copy draft roster'),0,'check').'</div></details>':'').
            $f('team','Team',0,array_column($teams,'title','id')).$f('season',$this->t('Saison','Season'),0,array_column($this->rows['season'],'title','id')).
            $f('title',$this->t('Wettbewerb','Competition')).$f('author',$this->t('Verband / Bezirk','Federation / district')).
            $f('group',$this->t('Gemeinsame Wertungsgruppe','Shared competition group'),'A').$f('class',$this->t('Klasse','Class')).
            $f('division',$this->t('Staffel','Division')).$f('level',$this->t('Spielstärke · 1 höchste','Tier · 1 highest'),1,'number').
            $f('boards',$this->t('Bretter','Boards'),8,'number').$f('lowest',$this->t('Unterste Mannschaft','Bottom team'),0,'check').
            $f('venue',$this->t('Heimspielort','Home venue'),0,$this->venues()).$f('category',$this->t('Kalenderkategorie','Calendar category'),0,[0=>'–']+ClubCalendar::teamCategories()).
            $f('system','System','list',$this->systems()).$f('profile',$this->t('Regelprofil','Rules'),'nrw',['nrw'=>'NRW BTO 2026','regional'=>'NSV 2026/27','district'=>'Duisburg/Wesel 2026/27','custom'=>$this->t('Eigene Regeln','Custom rules'),'review'=>$this->t('Einzelprüfung','Manual review')]).
            $f('deadline',$this->t('Meldeschluss','Deadline'),'','date').
            '<details class="mm-team-wide"><summary>'.$this->t('Spielbedingungen','Playing conditions').'</summary>'.$this->clocks([]).'</details><details class="mm-team-wide"><summary>'.$this->t('Erweiterte Regeln','Advanced rules').'</summary><div class="mm-team-grid">'.
            $f('source',$this->t('Regelquelle','Source'),'BTO §9').$f('rulesDate',$this->t('Stand','As of'),'2026-03-21','date').
            $f('deviation',$this->t('Abweichungen','Deviations')).
            $f('cap',$this->t('Kadergrenze · 0 Standard','Roster cap · 0 default'),0,'number').$f('extra',$this->t('Zusatzplätze U20','Additional U20'),2,'number').
            $f('multi',$this->t('Mehrfachmeldung','Multiple registration'),2,'number').$f('quota',$this->t('Eigene Ersatzgrenze','Custom substitute limit'),2,'number').
            '</div></details>'.$this->linkField(),$save).'</details>';
    }

    private function listTitle(array $e): string
    {
        return $e['system']==='squad'?$this->t('Kader','Squad'):$this->t('Mannschaftsliste','Team list');
    }

    private function clocks(array $e): string
    {
        $f=$this->field(...);
        return $f('time',$this->t('Spielbeginn','Start time'),$e['time']??'','time').
            $f('duration',$this->t('Geplante Dauer des Mannschaftskampfes (Minuten)','Planned match duration (minutes)'),$e['duration']??360,'number').
            $f('clock',$this->t('Bedenkzeit inkl. Stufen und Inkrement','Time control including stages and increment'),$e['clock']??'').
            $f('grace',$this->t('Karenzzeit','Grace period'),$e['grace']??'');
    }

    private function systems(): array
    {
        return ['list'=>$this->t('Rangliste','Rank list'),'squad'=>$this->t('Kader','Squad'),'free'=>$this->t('Frei','Free')];
    }

    private function linksView(array $links): string
    {
        $html='';
        foreach ($links as $x) $html.=' <a href="'.S::h($x['url']).'">'.S::h($x['label']).'</a> ';
        return $html;
    }

    private function reason(): string
    {
        return $this->field('reason',$this->t('Begründung','Reason'));
    }

    private function overview(array $e,bool $print): string
    {
        $s=$this->get('season',$e['season']);
        $count=count($e['roster']);
        $days=count(array_filter($this->rows['fixture']??[],fn($m)=>$m['entry']===$e['id']));
        $profile=['nrw'=>'NRW BTO 2026','regional'=>'NSV 2026/27','district'=>'Duisburg/Wesel 2026/27','custom'=>$this->t('Eigene Regeln','Custom rules'),'review'=>$this->t('Einzelprüfung','Manual review')];
        $html='<dl class="mm-team-grid">';
        foreach ([
            $this->t('Saison','Season')=>$s['start'].' – '.$s['end'],
            $this->t('Verband / Klasse / Staffel','Federation / class / division')=>$e['author'].' / '.$e['class'].' / '.$e['division'],
            $this->t('Regeln','Rules')=>$profile[$e['profile']].' · '.$e['source'].' · '.$e['rulesDate'].' '.$e['deviation'],
            $this->t('System / Bretter','System / boards')=>$this->systems()[$e['system']].' / '.$e['boards'],
            $this->t('Heimspielort','Home venue')=>$this->venues()[$e['venue']]??'–',
            $this->t('Meldeschluss','Deadline')=>$e['deadline'],
            $this->t('Stamm / Ersatz','Regulars / substitutes')=>min($count,$e['boards']).' / '.max(0,$count-$e['boards']),
            $this->message('fixtures')=>$days,
            $this->t('Bedenkzeit','Time control')=>$e['clock']??'–'
        ] as $key=>$value) $html.='<div><dt>'.$key.'</dt><dd>'.S::h($value).'</dd></div>';
        $html.='</dl>'.$this->linksView($e['links']??[]);
        if (!$this->readonly) {
            if (!$days) $html.='<p><a href="'.$this->url($e['id'],'fixtures').'">'.$this->t('Noch keine Spieltage','No matches yet').'</a></p>';
            if (!array_filter($e['leaders']??[],fn($l)=>$l['captain'] && empty($l['revoked']))) $html.='<p>'.$this->t('Mannschaftsführung fehlt','No captain assigned').'</p>';
            if ($count<$e['boards'] || in_array($e['stage'],['draft','submitted'],true)) $html.='<p><a href="'.$this->url($e['id'],'roster').'">'.$this->listTitle($e).' · '.$this->message($e['stage']).'</a></p>';
        }
        $accounts=[0=>'–'];
        if (!$this->readonly && $this->can('O02',$e)) {
            foreach ($this->db->setQuery('SELECT id,name,username FROM #__users WHERE block=0 ORDER BY name,id')->loadObjectList() as $account)
                $accounts[$account->id]=$account->name.' ('.$account->username.')';
        }
        foreach ($e['leaders']??[] as $index=>$l) {
            if (!empty($l['revoked'])) continue;
            $html.='<p>'.S::h(DisplayDate::compact($l['start']).' – '.DisplayDate::compact($l['end']).' · '.$l['names']).'</p>';
            if (!$this->readonly && $this->can('O02',$e)) {
                foreach ($l['accounts']??[] as $key=>$account) {
                    $html.='<p>'.($key==='captain'?$this->t('Führung','Captain'):$this->t('Vertretung','Deputy')).' · '
                        .S::h($accounts[$account]??'–').' · '.(!empty($l['grant'][$key])?$this->t('Automatische Rechte','Automatic permissions'):$this->t('Nur Verknüpfung','Link only')).'</p>';
                }
                $html.=$this->form('revokeLeader','<input type="hidden" name="appointment" value="'.$index.'">'
                    .$this->field('confirm',$this->t('Diese Ernennung und ihre automatischen Rechte sofort beenden','End this appointment and its automatic permissions immediately'),0,'check'),
                    $this->t('Beenden','End appointment'));
            }
            if ($this->can('O09',$e) && isset($l['contact'])) {
                if ($print) $html.='<label><input type="checkbox" data-contact> '.$this->t('Kontakt mitdrucken','Print contact').'</label>';
                $html.='<span class="mm-team-contact">'.S::h($l['contact']).'</span>';
            }
        }
        if ($this->readonly) return $html;
        if ($e['stage']==='draft' && $this->can('O08',$e)) $html.='<details><summary>'.$this->t('Spielbedingungen','Playing conditions').'</summary>'.$this->form('organization',$this->clocks($e),$this->t('Speichern','Save')).'</details>';
        if (!$e['versions'] && $e['stage']==='draft' && $this->can('O14',$e) && $this->can('O01',$e)) {
            $f=$this->field(...);
            $teams=array_filter($this->rows['team'],fn($x)=>$this->can('O01') || $x['youth']);
            $body=$f('team','Team',$e['team'],array_column($teams,'title','id')).$f('season',$this->t('Saison','Season'),$e['season'],array_column($this->rows['season'],'title','id')).
                $f('group',$this->t('Wertungsgruppe','Competition group'),$e['group']).$f('system','System',$e['system'],$this->systems()).
                $f('profile',$this->t('Regelprofil','Rules'),$e['profile'],$profile).
                $f('cap',$this->t('Kadergrenze','Squad cap'),$e['cap'],'number').$f('extra',$this->t('Zusatzplätze U20','Additional U20'),$e['extra'],'number').
                $f('multi',$this->t('Mehrfachmeldung','Multiple registration'),$e['multi'],'number').$f('quota',$this->t('Ersatzgrenze','Substitute limit'),$e['quota'],'number').
                $f('sure',$this->t('Strukturänderung und Neuberechnung der Rangnummern bestätigen. Nur ohne Spieltage, Reihenfolge von unten bearbeiten.','Confirm structure changes and recalculated ranks. Only without matches, edit from the bottom.'),0,'check').
                $f('title',$this->t('Wettbewerb','Competition'),$e['competition']).$f('boards',$this->t('Bretter','Boards'),$e['boards'],'number').
                $f('lowest',$this->t('Unterste Mannschaft','Bottom team'),$e['lowest'],'check');
            if (empty($e['leaders']) && empty($e['revoked']) && !array_filter($this->rows['fixture']??[],fn($m)=>$m['entry']===$e['id']))
                $html.='<details><summary>'.$this->t('Entwurf löschen','Delete draft').'</summary>'.$this->form('remove',$this->reason().$f('sure',$this->t('Löschen bestätigen','Confirm deletion'),0,'check'),$this->t('Löschen','Delete')).'</details>';
            foreach (['class'=>['Klasse','Class'],'level'=>['Ebene','Tier'],'division'=>['Staffel','Division'],'author'=>['Verband','Association'],
                'source'=>['Regelquelle','Source'],'rulesDate'=>['Stand','As of'],'deadline'=>['Meldeschluss','Deadline'],'deviation'=>['Abweichungen','Deviations']] as $k=>$label)
                $body.=$f($k,$this->t(...$label),$e[$k],in_array($k,['rulesDate','deadline'],true)?'date':'text');
            $body.=$f('venue',$this->t('Ort','Venue'),$e['venue'],$this->venues()).$f('category',$this->t('Kalenderkategorie','Calendar category'),$e['category'],[0=>'–']+ClubCalendar::teamCategories());
            $html.='<details><summary>'.$this->t('Meldedaten ändern','Edit registration').'</summary>'.$this->form('settings',$body.$this->linkField($e['links']),$this->t('Speichern','Save')).'</details>';
        }
        if ($this->can('O02',$e)) {
            $names=[0=>'–']+array_map(fn($p)=>$p['name'],array_filter($this->directory(),fn($p,$id)=>$this->candidate($e,$id,$p),ARRAY_FILTER_USE_BOTH));
            $fields='';
            foreach (['captain'=>$this->t('Führung','Captain'),'deputy'=>$this->t('Vertretung','Deputy')] as $key=>$label) {
                $fields.=$this->field($key,$label,0,$names).$this->field($key.'Account',$label.' · Joomla',0,$accounts);
                if (Rights::central()) $fields.=$this->field($key.'Grant',$label.' · '.$this->t('Mannschaftsrechte automatisch vergeben','Grant team permissions automatically'),0,'check');
            }
            $html.='<details><summary>'.$this->t('Mannschaftsführung','Team leadership').'</summary><p>'.S::h($e['title'].' · '.$s['title']).'</p>'.$this->form('leaders',$fields.
                $this->field('start','Start',$s['start'],'date').$this->field('end',$this->t('Ende','End'),$s['end'],'date').
                ($this->can('O09',$e)?$this->field('contact',$this->t('Teamkontakt','Team contact')).$this->field('release',$this->t('Kontakt freigegeben','Contact approved'),0,'check'):''),
                $this->t('Zuordnen','Assign')).'</details>';
        }
        foreach ($this->rows['fixture']??[] as $m) foreach ($m['requests']??[] as $pid=>$r) if ($r['entry']===$e['id']) {
            $html.='<p>'.S::h(DisplayDate::compact($m['date']).' · '.$this->get('entry',$m['entry'])['title'].' · '.($e['roster'][$pid]['name']??'–').' · '.$this->message($r['state'])).'</p>';
            if ($r['state']==='pending' && $this->can('O20',$e)) $html.=$this->form('answer',$this->field('accept',$this->t('Ersatz','Substitute'),0,[$this->t('Ablehnen','Reject'),$this->t('Freigeben','Release')]),$this->t('Antworten','Reply'),$m['id'],$pid);
        }
        return $html;
    }

    private function roster(array $e): string
    {
        $html='<p>'.$this->t('Nur interne Freigabe. Keine Verbandsmeldung.','Internal approval only. No federation submission.').'</p>';
        $rank=$this->can('O11',$e);
        if (!empty($e['reason'])) $html.='<p>'.S::h($e['reason']).'</p>';
        foreach ($e['versions'] as $v) $html.='<details><summary>'.S::h($v['since']).'</summary>'.S::h(implode(', ',array_map(fn($p)=>($rank?$p['rank'].' ':'').$p['name'].' · '.($p['dwz']?:'–'),$v['roster']))).'</details>';
        foreach ($e['roster'] as $p) $html.='<div>'.S::h(($rank?$p['rank'].' · ':'').$p['name'].' · '.($p['dwz']?:'–')).'</div>';
        if ($this->readonly) return $html;
        $can=fn($r)=>$this->can($r,$e);
        $stage=$e['stage'];
        if ($stage!=='submitted' && $can('O04') && $can('O05') && (!$e['versions'] || $can('O24'))) {
            $assigned=[];
            foreach ($this->rows['entry'] as $other) if ($this->scope($other)===$this->scope($e) && $this->can('O03',$other))
                foreach ($other['roster'] as $pid=>$person) $assigned[$pid][]=$this->get('team',$other['team'])['title'].($this->can('O11',$other)?' #'.$person['rank']:'');
            $fields='<div class="mm-team-wide"><input class="form-control" type="search" data-find placeholder="'.$this->t('Spieler suchen','Find players').'"><div class="mm-team-scroll"><table class="table" data-picker><thead><tr>';
            foreach ([$this->t('Spieler','Player'),'DWZ','Elo','U20',$this->t('Mitglied','Member'),$this->t('Spielrecht ab','Eligible from'),$this->t('Position','Position'),'Team'] as $label)
                $fields.='<th><button type="button" class="btn btn-secondary">'.$label.'</button></th>';
            $fields.='</tr></thead><tbody>';
            foreach ($this->directory() as $pid=>$p) {
                if (!$this->candidate($e,$pid,$p)) continue;
                $sel=isset($e['roster'][$pid]);
                if (isset($this->sport[$pid]) || Membership::enabled()) {
                    // Mask at the source, including the picker data attributes.
                    if (!Rights::member($this->user,'P01',$pid)) {
                        $p['member']=false;
                        $p['joined']=null;
                    }
                    if (!Rights::member($this->user,'P05',$pid)) $p['permit']=null;
                }
                $year=$this->get('season',$e['season'])['year'];
                $fields.='<tr data-person data-active="'.(int)$p['active'].'" data-member="'.(int)$p['member'].'" data-age="'.S::h(implode(' ',AgeClass::keys($p['born'],$year))).'" data-permit="'.(int)(bool)$p['permit'].'" data-assigned="'.(int)isset($assigned[$pid]).'"><td><label><input type="checkbox" name="players[]" value="'.$pid.'"'.($sel?' checked':'').'> '.S::h($p['name']).'</label></td>';
                foreach ([$p['dwz']?:'–',$p['elo']?:'–',$p['born']?(AgeClass::youth($p['born'],$this->get('season',$e['season'])['year'],20)?'✓':'–'):'?',
                    !$p['active']?$this->t('Inaktiv','Inactive'):($p['member']?($p['joined']?'✓':$this->t('Eintritt offen','Joining date unknown')):'?'),$p['permit']?:'?'] as $value)
                    $fields.='<td>'.S::h($value).'</td>';
                $fields.='<td>'.$this->field('order['.$pid.']',$this->t('Position','Position'),$sel?$e['roster'][$pid]['order']%1000:'','number').'</td><td>'.S::h(implode(', ',$assigned[$pid]??[])).'</td></tr>';
            }
            $html.=$this->form('roster',$fields.'</tbody></table></div></div><input type="hidden" name="complete" value="1">',$this->listTitle($e).' · '.$this->t('Speichern','Save'));
        }
        if ($stage==='draft' && $can('O04')) $html.=$this->form('send','',$this->listTitle($e).' · '.$this->t('Einreichen','Submit'));
        if ($stage==='submitted' && $can('O04')) $html.=$this->form('recall',$this->reason(),$this->t('Einreichung zurücknehmen','Recall submission'));
        if ($stage==='approved' && $can('O25')) $html.=$this->form('revoke',$this->reason().$this->field('sure',$this->t('Bestätigen','Confirm'),0,'check'),$this->t('Freigabe zurücknehmen','Revoke approval'));
        if ($stage==='submitted' && $can('O06')) {
            $html.=$this->form('return',$this->reason(),$this->t('Zurückgeben','Return'));
            if ($can($e['versions']?'O07':'O15')) $html.=$this->form('approve',$this->reason().$this->field('since',$this->t('Wirksam ab','Effective from'),$e['versions']?'':$this->get('season',$e['season'])['start'],'date'),$this->listTitle($e).' · '.$this->t('Intern freigeben','Approve internally'));
        }
        if ($stage==='approved' && $can('O15')) $html.=$this->form('activate','',$this->t('Aktivieren','Activate'));
        if ($stage==='active' && $can('O15')) $html.=$this->form('close',$this->reason(),$this->t('Saisonmeldung abschließen','Close registration'));
        return $html;
    }

    private function planner(array $e): string
    {
        $group=$this->planGroup($e);
        $used=[];
        $print=true;
        $this->directory();
        $item=function($pid,$p) {
            $visible=(!isset($this->sport[$pid]) && !Membership::enabled()) ||
                (Rights::member($this->user,'P01',$pid) && Rights::member($this->user,'P05',$pid));
            $known=$visible && $p['member'] && $p['active'] && $p['permit'] && $p['joined'];
            return '<li draggable="true" data-id="'.(int)$pid.'" data-rating="'.(int)$p['dwz'].'" data-protected="'.(int)!empty($p['protected']).'" data-ready="'.(int)$known.'"><b></b> '.S::h($p['name']).' · '.($p['dwz']?:'–').($known?'':' ⚠').'</li>';
        };
        $body='<div data-plan class="mm-team-wide"><p>⚠ '.$this->message('unknown').'</p><div class="mm-team-grid">';
        foreach ($group as $id=>$row) {
            $print=$print && $this->can('O28',$row);
            $fixed=$row['versions'] || $row['stage']!=='draft';
            $body.='<section><h4>'.S::h($row['title']).'</h4><output></output><ol data-team="'.$id.'" data-boards="'.$row['boards'].'" data-first="'.$row['first'].'" data-offset="'.($row['lowest']?0:$row['number']*1000).'"'.($fixed?' data-fixed':'').'>';
            foreach ($row['roster'] as $pid=>$p) {
                $body.=$item($pid,$p);
                $used[$pid]=true;
            }
            $body.='</ol></section>';
        }
        $body.='</div><button type="button" class="btn btn-secondary" data-suggest>'.$this->t('Mannschaften nach DWZ vorbelegen','Suggest by DWZ').'</button><input type="hidden" name="plan"><input type="hidden" name="locks"><section data-unused><h4>'.$this->t('Verfügbar','Available').'</h4><ol data-team="0">';
        foreach ($this->directory() as $pid=>$p)
            if (!isset($used[$pid]) && SquadRules::internal($p) && $this->candidate($e,$pid,$p)) $body.=$item($pid,$p);
        return ($print?'<button data-print class="btn btn-secondary">'.$this->t('Drucken / als PDF speichern','Print / save PDF').'</button>':'').$this->form('planning',$body.'</ol></section></div>',$this->t('Entwürfe speichern','Save drafts'));
    }

    private function matrix(array $e,array $matches): string
    {
        $names=[];$days=[];$head=$forms='';
        foreach ($matches as $id=>$m) {
            $pool=$this->pool($e,$m['date']);
            $pool=$e['roster']+$pool;
            $names+=$pool;
            $n=array_count_values(array_map(fn($pid)=>$m['available'][$pid]??0,array_keys($pool)));
            $summary=' ✓ '.($n[1]??0).' / '.$e['boards'].' · × '.($n[2]??0).' · ≈ '.($n[3]??0).' · ? '.($n[0]??0);
            if (($n[1]??0)<$e['boards']) $summary.=$this->t(' Unterbesetzt',' Understaffed');
            $days[$id]=$pool;
            $head.='<th>'.S::h(DisplayDate::compact($m['date']).' '.$m['title'].' · '.$this->message($m['state']))
                .'<span data-summary="'.$id.'" data-boards="'.(int)$e['boards'].'">'.S::h($summary).'</span></th>';
        }
        if (!$matches || !$names) return $this->t('Zuerst Spieler und Spieltage anlegen.','Add players and matches first.');
        $html=($e['stage']==='draft'||$e['stage']==='submitted'?$this->t('Vorläufig · keine Nominierung','Provisional · no nomination'):'').'<div class="mm-team-scroll"><table class="table"><thead><tr><th>'.$this->t('Spieler','Player').'</th>'.$head.'</tr></thead><tbody>';
        $options=[$this->t('Offen','Open'),$this->t('✓ Verfügbar','✓ Available'),$this->t('× Verhindert','× Unavailable'),$this->t('≈ Unsicher','≈ Unsure')];
        foreach ($names as $pid=>$p) {
            $html.='<tr><th>'.S::h($p['name']).'</th>';
            foreach ($matches as $id=>$m) {
                $v=$m['available'][$pid]??0;
                $edit=!$this->readonly && $this->can('O10',$e) && in_array($m['state'],['draft','confirmed'],true);
                $html.='<td>'.(!isset($days[$id][$pid])?'–':($edit?'<span data-slot="'.$id.'-'.$pid.'">'.$options[$v].'</span>':$options[$v])).'</td>';
            }
            $html.='</tr>';
        }
        $html.='</tbody><tfoot><tr><td></td>';
        foreach ($matches as $id=>$m) {
            $html.='<td>';
            if (!$this->readonly && $this->can('O10',$e) && in_array($m['state'],['draft','confirmed'],true)) {
                $html.='<form id="avail'.$id.'" method="post" data-op="availability">';
                foreach (['matemate_task'=>'squads_save','stamp'=>$this->stamp,'entry'=>$e['id'],'fixture'=>$id,'action113'=>'availability'] as $k=>$v)
                    $html.='<input type="hidden" name="'.$k.'" value="'.$v.'">';
                foreach ($days[$id] as $pid=>$p) $html.=str_replace('<select ','<select data-cell="'.$id.'-'.$pid.'" form="avail'.$id.'" ',$this->field('available['.$pid.']',$p['name'],$m['available'][$pid]??0,$options));
                $html.=HTMLHelper::_('form.token').'<button class="btn btn-primary">'.$this->t('Speichern','Save').'</button></form>';
            }
            $html.='</td>';
        }
        return $html.'</tr></tfoot></table></div>';
    }

    private function editMatch(array $e,array $m=[]): string
    {
        $f=$this->field(...);
        $inputs='';
        foreach (['title'=>['Gegner','Opponent'],'round'=>['Runde','Round'],'roundKey'=>['Gemeinsame Verbandsrunde (optional, für verlegte Spiele beibehalten)','Shared federation round (optional, retain when moved)'],'date'=>['Datum','Date'],'time'=>['Uhrzeit','Time'],
            'duration'=>['Geplante Dauer des Mannschaftskampfes (Minuten)','Planned match duration (minutes)'],'clock'=>['Bedenkzeit','Time control'],'grace'=>['Karenzzeit','Grace period'],'location'=>['Ort','Location'],'room'=>['Raum','Room'],'meeting'=>['Treffpunkt','Meeting point'],'meetTime'=>['Treffzeit','Meet at'],
            'travel'=>['Anreise','Travel'],'notes'=>['Interne Hinweise','Private notes']] as $key=>$label)
            $inputs.=$f($key,$this->t(...$label),$m[$key]??(in_array($key,['duration','clock','grace','time'],true)?($e[$key]??($key==='duration'?360:'')):''),match($key){'date'=>'date','time','meetTime'=>'time','duration'=>'number',default=>'text'});
        $inputs.=$f('venue',$this->t('Spielort','Venue'),$m['venue']??$e['venue']??0,$this->venues()).$f('away',$this->t('Auswärts','Away'),$m['away']??0,'check').
            $f('playoff',$this->t('Stichkampf','Playoff'),$m['playoff']??0,'check').$this->linkField($m['links']??[]);
        if (!empty($e['category'])) {
            if (empty($m['calendar'])) $inputs.=$f('sync',$this->t('Kalender verknüpfen','Link calendar'),0,'check').$f('calendar',$this->t('Termin','Event'),0,[0=>$this->t('Neu','New')]+ClubCalendar::matchOptions());
            $inputs.=$f('publish',$this->t('Öffentlich im Kalender','Public calendar'),($m['visibility']??'')==='public','check');
        }
        return '<details><summary>'.$this->t($m?'Bearbeiten / verlegen':'Spieltag anlegen',$m?'Edit / reschedule':'Add match').'</summary>'.$this->form('fixture',$inputs,$this->t('Speichern','Save'),$m['id']??0).'</details>';
    }

    private function fixtures(array $e,array $matches): string
    {
        $plan=!$this->readonly && $this->can('O08',$e);
        $html=($plan?$this->editMatch($e):'').(!$matches?$this->t('Noch keine Spieltage.','No matches yet.'):'');
        foreach ($matches as $id=>$m) {
            $html.='<article><h4>'.(!empty($m['away'])?$this->t('Auswärts','Away'):$this->t('Heim','Home')).' · '.S::h(DisplayDate::compact($m['date']).' '.$m['time'].' · '.$m['round'].' · '.$m['title'].' · '.$this->message($m['state'])).'</h4>'.
                S::h(implode(' · ',array_filter(array_intersect_key($m,array_flip(['location','room','meeting','meetTime','travel','notes']))))).
                $this->linksView(($m['links']??[])+($e['links']??[]));
            if (!empty($m['snapshot'])) $html.='<p>'.S::h(implode(' · ',array_filter(json_decode($m['snapshot'],true)))).'</p>';
            if ($plan && in_array($m['state'],['draft','confirmed'],true)) $html.=$this->editMatch($e,$m);
            if ($m['state']!=='cancelled') {
                $html.=$this->sheet($e,$m);
                if ($plan && ($m['state']!=='nominated'||$this->can('O23',$e))) $html.='<details><summary>'.$this->t('Absage','Cancellation').'</summary>'.$this->form('cancel',$this->reason(),$this->t('Absagen','Cancel match'),$id).'</details>';
            }
            $html.='</article>';
        }
        return $html;
    }

    private function sheet(array $e,array $m): string
    {
        $id=$m['id'];$state=$m['state'];
        $pool=$this->pool($e,$m['date']);
        $can=fn($r)=>$this->can($r,$e);
        $html='<ol>';$played='';
        foreach ($m['line'] as $pid) {
            $p=$m['sheet'][$pid]??$pool[$pid]??[];
            $name=$p?(($can('O11')?$p['rank'].' · ':'').$p['name'].' · '.($p['dwz']?:'–')):'–';
            $html.='<li>'.S::h($name);
            if ($state==='nominated' && $pid) {
                $html.=' · '.[$this->t('Nur nominiert','Nominated only'),$this->t('Gespielt','Played'),$this->t('Kampflos','Forfeit')][$m['played'][$pid]??0];
                if ($p && $can('O26') && $can('O21')) {
                    $now=$this->evaluate($e,$m,$pid,$p);
                    if ($now['block'] || $now['used']!==$p['check']['used'])
                        $html.=' <strong>'.$this->t('Folgeprüfung erforderlich','Review after correction').' · '.$p['check']['used'].' → '.$now['used'].'</strong>';
                }
            }
            $html.='</li>';
            if ($pid) $played.=$this->field('played['.$pid.']',$name,$m['played'][$pid]??0,[$this->t('Nur nominiert','Nominated only'),$this->t('Gespielt','Played'),$this->t('Kampflos','Forfeit')]);
        }
        $html.='</ol>';
        if ($this->readonly) return $html;
        if ($state==='nominated') {
            if ($can('O22') && (empty($m['played']) || $can('O23'))) $html.=$this->form('played',$played.(!empty($m['played'])?$this->reason():''),$this->t('Partien speichern','Save games'),$id);
            if ($can('O23')) $html.=$this->form('correct',$this->reason(),$this->t('Nominierung zurücknehmen','Revoke nomination'),$id);
            return $html;
        }
        $choices=[0=>'–'];$status='';
        foreach ($pool as $pid=>$p) {
            $name=($can('O11')?$p['rank'].' · ':'').$p['name'].' · '.($p['dwz']?:'–').' · '.$this->get('entry',$p['entry'])['title'];
            $choices[$pid]=$name;
            $status.='<div data-person><span>'.S::h($name).' · '.(['?','✓','×','≈'][$m['available'][$pid]??0]).'</span>';
            if ($can('O26')) {
                $r=$this->evaluate($e,$m,$pid,$p);
                $status.='<strong>'.($r['block']?$this->t('Gesperrt','Blocked'):($r['review']?$this->t('Prüfen','Review'):($r['warning']?$this->t('Hinweis','Warning'):'OK'))).'</strong> '.
                    S::h(implode(', ',array_map($this->message(...),array_merge($r['block'],$r['review'],$r['warning']))));
                if ($can('O21')) $status.=' · '.$r['used'].'/'.$r['limit'].' · '.$this->t('Rest ','Remaining ').max(0,$r['limit']-$r['used']).' '.S::h(implode(', ',$r['dates']));
            }
            if ($p['entry']!==$e['id'] && $state==='draft' && $can('O19')) {
                $req=$m['requests'][$pid]['state']??'';
                $undo=in_array($req,['accepted','pending'],true);
                $status.=($req?$this->message($req):'').$this->form($undo?'withdraw':'ask','',$undo?$this->t('Zurückziehen','Withdraw'):$this->t('Anfragen','Request'),$id,$pid);
            }
            $status.='</div>';
        }
        $html.='<input class="form-control" type="search" data-find placeholder="'.$this->t('Spieler suchen','Find players').'"><div class="mm-team-scroll">'.$status.'</div>';
        if ($state==='draft' && $can('O16')) {
            $line='';
            for ($i=0;$i<$e['boards'];$i++) $line.=$this->field('line[]',$this->t('Brett ','Board ').($i+1),$m['line'][$i]??0,$choices);
            $html.=$this->form('line',$line.'<button type="button" class="btn btn-secondary" data-sort>'.$this->t('Nach Rangliste sortieren','Sort by rank').'</button>',$this->t('Entwurf speichern','Save draft'),$id);
        }
        $why=$can('O27')?$this->reason():'';
        if ($can('O17')) $html.=$state==='draft'?$this->form('confirm',$why,$this->t('Bestätigen','Confirm'),$id):$this->form('unlock','',$this->t('Öffnen','Unlock'),$id);
        if ($state==='confirmed' && $can('O22')) $html.=$this->form('nominate',$why,$this->t('Tatsächlich nominieren','Record nomination'),$id);
        return $html;
    }

    private function logbook(array $e,array $matches): string
    {
        $html='';
        $all=array_merge([$e],array_values($matches));
        foreach ($this->rows['external']??[] as $id=>$x) if ($x['entry']===$e['id'] && $this->can('O21',$e)) {
            $all[]=$x;
            $html.='<p>'.S::h(DisplayDate::compact($x['date']).' · '.$x['title'].' · '.($x['name']??'–')).($x['void']?' ×':'').'</p>';
            if (!$x['void'] && !$this->readonly && $this->can('O23',$e)) $html.=$this->form('void','<input type="hidden" name="external" value="'.$id.'">'.$this->reason(),$this->t('Stornieren','Revoke'));
        }
        if (!$this->readonly && $this->can('O23',$e)) {
            $f=$this->field(...);
            $html.='<details><summary>'.$this->t('Externe Nominierung','External nomination').'</summary>'.$this->form('external',
                $f('player',$this->t('Spieler','Player'),0,array_map(fn($p)=>$p['name'],$e['roster'])).$f('title','Team').$f('class',$this->t('Klasse','Class')).
                $f('level',$this->t('Ebene','Tier'),1,'number').$f('system','System','list',$this->systems()).$f('date',$this->t('Datum','Date'),'','date').
                $f('roundKey',$this->t('Verbandsrunde','Round key')).$f('playoff',$this->t('Stichkampf','Playoff'),0,'check').$this->reason(),$this->t('Speichern','Save')).'</details>';
        }
        foreach ($all as $row) {
            $html.='<h4>'.S::h($row['title']).'</h4>';
            foreach ($row['previous']??[] as $prior) {
                $html.='<details><summary>'.S::h(DisplayDate::compact($prior['date']).' · '.$this->message($prior['state'])).'</summary>'.
                    S::h(implode(', ',array_column($prior['sheet']??[],'name'))).'</details>';
            }
            if ($this->can('O26',$e)) foreach ($row['exceptions']??[] as $exception)
                $html.='<p>'.S::h($exception['at'].' · '.$exception['by'].' · '.$exception['reason'].' · '.implode(', ',array_map($this->message(...),$exception['finding']['review']))).'</p>';
            foreach ($row['audit']??[] as $a) $html.='<p>'.S::h(implode(' · ',$a)).'</p>';
        }
        return $html;
    }
}
