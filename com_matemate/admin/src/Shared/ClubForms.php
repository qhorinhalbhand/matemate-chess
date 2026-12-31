<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

require_once __DIR__.'/RankForms.php';

require_once __DIR__.'/CalendarPalette.php';
require_once __DIR__.'/FixtureClock.php';

/** Private, season-specific workspace. No league registration is required. */
trait ClubForms
{
    use RankForms;

    private function caption(string $key): string
    {
        $labels=[
            'overview'=>'Übersicht|Overview','teams'=>'Mannschaften|Teams','fixtures'=>'Spieltermine|Fixtures',
            'seasons'=>'Saisons|Seasons','roster'=>'Spieler|Players','availability'=>'Verfügbarkeit|Availability',
            'edit'=>'Bearbeiten|Edit','title'=>'Mannschaft|Team','season'=>'Saison|Season','competition'=>'Liga oder Wettbewerb|League or competition',
            'captain'=>'Mannschaftsführer|Captain','deputy'=>'Stellvertretung|Deputy','venue'=>'Heimspielort|Home venue',
            'clock'=>'Bedenkzeit|Time control','time'=>'Üblicher Spielbeginn|Usual start','colour'=>'Kalenderfarbe|Calendar colour',
            'visibility'=>'Kalenderveröffentlichung|Calendar visibility','category'=>'Kategorie|Category','boards'=>'Bretter|Boards',
            'description'=>'Beschreibung|Description','links'=>'Links|Links','save'=>'Speichern|Save','active'=>'Aktiv|Active',
            'archive'=>'Archivieren|Archive','restore'=>'Wiederherstellen|Restore','delete'=>'Endgültig löschen|Delete permanently',
            'copy'=>'In neue Saison übernehmen|Copy to another season','new'=>'Mannschaft anlegen|Create team',
            'next'=>'Nächstes Spiel|Next fixture','place'=>'Freie Ortsangabe|Custom location','newvenue'=>'Neuen Spielort speichern|Save new venue',
            'meet'=>'Treffpunkt|Meeting point','meettime'=>'Treffzeit|Meet at','travel'=>'Gemeinsame Anreise|Shared travel','room'=>'Raum|Room',
            'duration'=>'Voraussichtliche Dauer (Minuten)|Estimated duration (minutes)','public'=>'Öffentliche Hinweise|Public notes',
            'internal'=>'Interne Hinweise|Internal notes','planned'=>'Geplant|Planned','postponed'=>'Verschoben|Postponed',
            'confirmed'=>'Bestätigt|Confirmed','cancelled'=>'Abgesagt|Cancelled','remove'=>'Entfernen|Remove','add'=>'Spieltag hinzufügen|Add fixture',
            'empty'=>'Noch keine Spieltermine.|No fixtures yet.','noPlayers'=>'Noch keine Spieler zugeordnet.|No players assigned.',
        ];
        return explode('|',$labels[$key])[$this->de?0:1];
    }

    private function clubForm(string $op,string $body,string $button): string
    {
        return $this->form($op,$body.'<input type="hidden" name="complete" value="1">',$button);
    }

    private function visibility(): array
    {
        return ['none'=>$this->t('Nicht anzeigen','Hidden'),'public'=>$this->t('Öffentlich','Public'),
            'registered'=>$this->t('Angemeldete Benutzer','Signed-in users'),'team'=>$this->t('Nur Mannschaft','Team only')];
    }

    private function linkRows(string $name,array $links): string
    {
        $out='<details data-links><summary>'.$this->caption('links').' (HTTPS)</summary>';
        foreach ([...array_values($links),[]] as $i=>$link) {
            $out.='<div data-link>'.$this->field($name."[$i][label]",$this->t('Bezeichnung','Label'),$link['label']??'')
                .$this->field($name."[$i][url]",'URL',$link['url']??'','url');
            foreach (['up'=>'↑','down'=>'↓','remove'=>'×'] as $k=>$glyph) {
                $label=match($k){'up'=>$this->t('Nach oben','Move up'),'down'=>$this->t('Nach unten','Move down'),default=>$this->caption('remove')};
                $out.='<button type="button" class="btn btn-secondary" data-link-action="'.$k.'" aria-label="'.$label.'">'.$glyph.'</button>';
            }
            $out.='</div>';
        }
        return $out.'<button type="button" data-more-links class="btn btn-secondary">'.$this->t('Link hinzufügen','Add link').'</button></details>';
    }

    private function clubPage(): string
    {
        $app=Factory::getApplication();
        $in=$app->getInput();
        $id=(int)$in->getInt('entry',0);
        $pane=$in->getCmd('pane','overview');
        $entries=$this->clubEntries();
        if ($id && !isset($entries[$id])) throw new \RuntimeException('403',403);
        $e=$entries[$id]??[];
        $seasons=array_column($this->rows['season']??[],'title','id');
        $seasonAdmin=$this->can('O01') || $this->youthGrant('O01');
        $create=$this->can('O29') || $this->youthGrant('O29');
        $out='<section data-squads data-entry="'.(int)$id.'"><h2><a href="'.$this->url(0).'">'
            .($app->isClient('site')?$this->t('Meine Mannschaften','My teams'):$this->t('Vereinsmannschaften','Club teams')).'</a></h2>';
        if ($id) $out.='<h3>'.S::h(TeamOrder::title($e).' · '.$seasons[$e['season']]).'</h3>';
        $tabs=$id?['overview','roster','fixtures','availability']:['overview','teams','fixtures'];
        if ($id && !$this->can('O10',$e)) $tabs=array_diff($tabs,['availability']);
        if (!$id && $seasonAdmin) $tabs[]='seasons';
        if ($id && ($this->can('O30',$e)||$this->can('O31',$e))) $tabs[]='edit';
        if (!in_array($pane,$tabs,true)) $pane='overview';
        $out.='<nav class="mm-tabs">';
        foreach ($tabs as $tab) $out.='<a data-tab="'.$tab.'" href="'.$this->url((int)$id,$tab).'" class="btn btn-'.($pane===$tab?'primary':'secondary').'">'.$this->caption($tab).'</a>';
        $out.='</nav>';
        if (!$id) {
            if ($pane==='seasons') {
                $body=$this->field('title',$this->caption('season')).$this->field('start',$this->t('Beginn','Start'),'','date')
                    .$this->field('end',$this->t('Ende','End'),'','date').$this->field('year',$this->t('Bezugsjahr','Reference year'),date('Y'),'number');
                $out.=$this->clubForm('season',$body,$this->t('Saison anlegen','Create season'));
                foreach ($this->rows['season']??[] as $season) $out.='<p>'.S::h($season['title'].' · '.$season['start'].' – '.$season['end']).'</p>';
            } else {
                if ($create && $pane!=='fixtures') {
                    if (!$seasons) $out.='<p>'.$this->t('Zuerst eine Saison durch die Spielleitung anlegen lassen.','Ask the director to create a season first.').'</p>';
                    else $out.='<details'.($pane==='teams'?' open':'').'><summary>'.$this->caption('new').'</summary>'.$this->clubEdit([],$seasons).'</details>';
                }
                $out.=$this->clubList($entries,$seasons,$pane==='fixtures');
            }
        } else {
            $matches=$this->clubMatches($e);
            uasort($matches,fn($a,$b)=>[$a['date'],$a['time'],$a['id']]<=>[$b['date'],$b['time'],$b['id']]);
            $this->readonly=!empty($e['archived']);
            $out.=match($pane) {
                'edit'=>$this->clubEdit($e,$seasons),
                'roster'=>$this->clubPlayers($e),
                'fixtures'=>$this->clubSchedule($e,$matches),
                'availability'=>$this->clubAvailability($e,$matches),
                default=>$this->clubOverview($e,$matches),
            };
        }
        return $out.FixtureClock::suggestions().'</section>';
    }

    private function clubList(array $entries,array $seasons,bool $all): string
    {
        $teams=$rows=[];
        $ids=array_unique(array_filter(array_map('intval',array_column($entries,'captain'))));
        $leaders=$ids?array_column($this->db->setQuery('SELECT id,name FROM #__users WHERE id IN ('.implode(',',$ids).')')->loadAssocList(),'name','id'):[];
        foreach ($entries as $e) {
            $teams[$e['team']]=TeamOrder::title($e);
            $matches=$this->clubMatches($e);
            if (!$all) $matches=array_filter($matches,fn($v)=>$v['date']>=Membership::today() && $v['state']!=='cancelled');
            uasort($matches,fn($a,$b)=>[$a['date'],$a['time']]<=>[$b['date'],$b['time']]);
            foreach ($all?$matches:[reset($matches)] as $m) {
                $rows[]=[$m['date']??'9999',$e,$m];
            }
        }
        $out='<div class="mm-team-grid" data-filters>';
        foreach (['season'=>$seasons,'title'=>$teams,'captain'=>$leaders,'active'=>[1=>$this->caption('active'),2=>$this->t('Archiviert','Archived')]] as $key=>$values)
            $out.=$this->field('show_'.$key,$this->caption($key),$key==='active'?1:0,[0=>$this->t('Alle','All')]+$values);
        $out.='</div><div class="table-responsive"><table class="table"><thead><tr>';
        foreach (['title','season','competition','captain',$all?'fixtures':'next'] as $key) $out.='<th>'.$this->caption($key).'</th>';
        $out.='</tr></thead><tbody>';
        usort($rows,fn($a,$b)=>$a[0]<=>$b[0]);
        foreach ($rows as [, $e,$m]) {
            $out.='<tr data-team-row="'.implode(',',array_map('intval',[$e['season'],$e['team'],$e['captain']??0,empty($e['archived'])?1:2])).'"><td><a href="'.$this->url($e['id']).'">'.S::h(TeamOrder::title($e)).'</a></td><td>'
                .S::h($seasons[$e['season']]).'</td><td>'.S::h($e['competition']??'').'</td><td>'.S::h($leaders[$e['captain']??0]??'–').'</td><td>'
                .($m?'<a href="'.$this->url($e['id'],'fixtures').'">'.S::h($m['date'].' '.$m['time'].' · '.TeamOrder::title($e,$m)).'</a>'.$this->boardStatus($e,$m):'–').'</td></tr>';
        }
        return $out.'</tbody></table></div>';
    }

    private function clubEdit(array $e,array $seasons): string
    {
        $out='';
        $id=$e['id']??0;
        $canAssign=$this->can('O02',$e) || (!$id && $this->youthGrant('O02'));
        $canPublish=$this->can('O34',$e) || (!$id && ($this->youthGrant('O34') || $this->canPublishNew()));
        if (!$id || (!$this->readonly && $this->can('O30',$e))) {
            $body=$this->field('title',$this->caption('title').' *',$e['title']??'');
            if (!$id) {
                $body.=$this->field('season',$this->caption('season').' *',array_key_last($seasons),$seasons);
                if ($this->youthGrant('O01') && $this->youthGrant('O29')) $body.=$this->can('O29')?$this->field('youth',$this->t('Jugendbereich','Youth'),false,'check'):'<input type="hidden" name="youth" value="1">';
            }
            $body.=$this->field('competition',$this->caption('competition'),$e['competition']??'');
            $ages=[0=>$this->t('Keine / aus Kategorie','None / from category')];
            foreach (TeamOrder::AGES as $age) $ages[$age]='U'.$age;
            $body.=$this->field('age',$this->t('Altersklasse (Pflicht bei Jugend)','Age group (required for youth)'),$e['age']??0,$ages)
                .$this->field('rankGroup',$this->t('Ranggruppe (leer = Open oder U-Klasse)','Rank group (blank = Open or age group)'),$e['rankGroup']??'')
                .$this->field('rankIndex',$this->t('Teamreihenfolge (leer = hinten)','Team position (blank = append)'),$e['rankIndex']??'','number');
            if ($canAssign) {
                $users=[0=>'–']+$this->leaders();
                foreach (['captain','deputy'] as $key) $body.=$this->field($key,$this->caption($key),$e[$key]??0,$users);
            }
            $body.=$this->field('venue',$this->caption('venue'),$e['venue']??0,$this->venues()+[($e['venue']??0)=>$this->t('Bisheriger Ort','Previous venue')])
                .$this->field('boards',$this->caption('boards'),($e['boards']??0)?:8,'number')
                .$this->clockField('clock',$e['clock']??'')
                .$this->field('time',$this->caption('time'),$e['time']??'','time')
                .CalendarPalette::render('colour',$this->caption('colour'),$e['colour']??'',$this->de)
                .$this->field('category',$this->caption('category'),$e['category']??0,[0=>'–']+ClubCalendar::teamCategories());
            if ($canPublish) $body.=$this->field('audience',$this->t('Zielgruppe','Audience'),$e['audience']??0,[0=>$this->t('Automatisch','Automatic')]+ClubCalendar::categoryLabels(false,'audience'));
            if ($canPublish) $body.=$this->field('visibility',$this->caption('visibility'),$e['visibility']??'none',$this->visibility());
            $body.=$this->field('description',$this->caption('description'),$e['description']??'','textarea')
                .'<div class="mm-team-wide">'.$this->linkRows('links',$e['links']??[]).'</div>';
            if ($canPublish) {
                $body.='<fieldset class="mm-team-wide"><legend>'.$this->t('Mannschaftsseite','Team page').'</legend>'
                    .'<input type="hidden" name="pageOptions" value="1">'
                    .$this->field('publishPage',$this->t('Seite mit Beschreibung, Spielort und Links veröffentlichen','Publish page including description, venue and links'),$e['publishPage']??0,'check')
                    .$this->field('publicRoster',$this->t('Kader und Wertungszahlen freigeben','Publish roster and ratings'),$e['publicRoster']??0,'check')
                    .$this->field('publicCaptain',$this->t('Namen der Mannschaftsführung freigeben','Publish captain name'),$e['publicCaptain']??0,'check').'</fieldset>';
            }
            $out.=$this->clubForm('squad',$body,$this->caption($id?'save':'new'));
        }
        if (!$id) return $out;
        unset($seasons[$e['season']]);
        if ($seasons && $this->can('O30',$e) && $this->can('O29',$e)) {
            $body=$this->field('season',$this->caption('season'),array_key_last($seasons),$seasons);
            if (empty($e['simple'])) $body.='<p>'.$this->t('Frühere befristete Leitungsrechte bitte in der neuen Saison neu zuweisen.','Reassign previous dated appointments in the new season.').'</p>';
            foreach (['title','captain','deputy','roster','venue','clock','time','colour','competition','links','description','visibility'] as $key) {
                if (in_array($key,['captain','deputy'],true) && (!$canAssign || (empty($e['simple']) && !isset($e['delegation'][$key])))) continue;
                if (!$canPublish && $key==='visibility') continue;
                $body.=$this->field("copy[$key]",$this->caption($key),!in_array($key,['competition','links','description','visibility'],true),'check');
            }
            $body.=$this->field('title',$this->t('Neuer Name (optional)','New name (optional)'));
            $out.='<details><summary>'.$this->caption('copy').'</summary>'.$this->clubForm('copy',$body,$this->caption('copy')).'</details>';
        }
        if ($this->can('O31',$e)) {
            $op=$this->readonly?'restore':'archive';
            $out.=$this->clubForm($op,'',$this->caption($op));
        }
        if ($this->readonly && $this->can('O32',$e)) $out.=$this->clubForm('delete',$this->field('confirm',$this->t('Löschen bestätigen','Confirm deletion'),false,'check'),$this->caption('delete'));
        return $out;
    }

    private function clockField(string $name,string $value): string
    {
        return str_replace('<input ','<input list="club-clocks" ',$this->field($name,$this->caption('clock'),$value));
    }

    private function clubOverview(array $e,array $matches): string
    {
        $out='<p>'.S::h(implode(' · ',array_filter([$e['competition']??'',$e['clock']??'',$e['description']??'']))).'</p>';
        $next=array_filter($matches,fn($m)=>$m['date']>=Membership::today() && $m['state']!=='cancelled');
        $out.='<h4>'.$this->caption('next').'</h4>';
        if ($m=reset($next)) {
            $venue=$this->venues()[$m['venue']??0]??'';
            $out.='<strong>'.$this->t($m['away']?'Auswärts':'Heim',$m['away']?'Away':'Home').' · '.$this->caption($m['state']).'</strong>';
            $out.='<p>'.S::h(implode(' · ',array_filter([TeamOrder::title($e,$m),$m['date'],$m['time'],$m['place']?:$venue,$m['room'],$m['meet'],$m['meettime'],$m['travel'],$m['internal']]))).'</p>'
                .$this->boardStatus($e,$m).$this->linksView($m['links']);
        } else $out.='<a href="'.$this->url($e['id'],'fixtures').'">'.$this->caption('empty').' '.$this->caption('fixtures').'</a>';
        $out.='<p>'.$this->linksView($e['links']).'</p><h4>'.$this->caption('roster').'</h4>';
        return $out.($e['roster']?S::h(implode(', ',array_column($e['roster'],'name'))):'<a href="'.$this->url($e['id'],'roster').'">'.$this->caption('noPlayers').' '.$this->caption('roster').'</a>');
    }

    private function clubAvailability(array $e,array $matches): string
    {
        $pool=$this->can('O04',$e)?$this->boardPool($e):[];
        if (!$matches || (!$pool && !$e['roster'])) return $this->clubOverview($e,$matches);
        $previous=[];
        $conflicts=$pool?$this->boardConflicts($e,$matches,$pool):[];
        $profile=Membership::squad($this->db,array_keys($pool));
        $out='';
        $states=[$this->t('Offen','Open'),$this->t('Verfügbar','Available'),$this->t('Verhindert','Unavailable'),$this->t('Unsicher','Unsure')];
        foreach ($matches as $id=>$m) {
            $out.='<h4>'.S::h($m['date'].' · '.TeamOrder::title($e,$m)).'</h4>'.$this->boardStatus($e,$m);
            $edit=!$this->readonly && $this->can('O10',$e) && $m['state']!=='cancelled';
            $body='';
            foreach ($e['roster'] as $pid=>$p) {
                $v=$m['available'][$pid]??0;
                $body.=$edit?str_replace('<select ','<select form="avail'.$id.'" ',$this->field("available[$pid]",$p['name'],$v,$states)):'<p>'.S::h($p['name'].' · '.$states[$v]).'</p>';
            }
            if ($body!=='') $out.=$edit?str_replace('<form ','<form id="avail'.$id.'" ',$this->form('availability',$body,$this->caption('save'),$id)):$body;
            if ($pool && $edit) {
                $out.=$this->boardForm($e,$m,$pool,$previous,$profile,$conflicts[$id]??[]);
                $previous=$m['boardIds']??[];
            }
        }
        return $out;
    }

    /** Do not send internal club notes or homepages to the captain's browser. */
    private function opponentHints(array $venues): string
    {
        $items=[];
        foreach ($this->rows['opponent']??[] as $club) {
            if (empty($club['active'])) continue;
            $items[$club['title']]='<option value="'.S::h($club['title']).'" data-venues="'
                .implode(',',array_map('intval',array_intersect($club['venues'],array_keys($venues)))).'">'
                .S::h(trim($club['short'].' '.$club['zps'])).'</option>';
        }
        ksort($items,SORT_NATURAL|SORT_FLAG_CASE);
        return '<datalist id="club-opponents">'.implode('',$items).'</datalist>';
    }

    private function clubSchedule(array $e,array $matches): string
    {
        if ($this->readonly || !$this->can('O33',$e)) {
            $out='';
            foreach ($matches as $m) $out.='<p>'.S::h($m['date'].' '.$m['time'].' · '.TeamOrder::title($e,$m).' · '.$m['round']).'</p>'.$this->boardStatus($e,$m);
            return $out?:$this->caption('empty');
        }
        $rows='';
        $venues=$this->venues();
        $states=[];
        foreach (['planned','confirmed','postponed','cancelled'] as $k) $states[$k]=$this->caption($k);
        $i=0;
        $publish=$this->can('O34',$e);
        if ($publish) {
            $inherit=[0=>$this->t('Wie Mannschaft','Team default')];
            $teams=$inherit+ClubCalendar::teamCategories();
            $audiences=$inherit+ClubCalendar::categoryLabels(false,'audience');
            $ids=array_filter(array_map('intval',array_column($matches,'calendar')));
            if ($ids) {
                $sql='SELECT id,source_key,payload FROM #__matemate_calendar WHERE id IN ('.implode(',',$ids).')';
                foreach ($this->db->setQuery($sql)->loadAssocList() as $row) {
                    $mid=(int)substr($row['source_key']??'',6);
                    if ($row['source_key']==='match:'.$mid && isset($matches[$mid]) && (int)$matches[$mid]['calendar']===(int)$row['id']) {
                        $matches[$mid]['short_title']??=json_decode($row['payload'],true)['short_title']??'';
                    }
                }
            }
        }
        foreach ([...array_values($matches),[]] as $m) {
            $prefix='matches['.$i.']';
            $field=fn($k,$label,$type='text',$default='')=>$this->field($prefix.'['.$k.']',$label,$m[$k]??$default,$type);
            $row='<div data-day>'.($m?'<div class="mm-team-wide" data-board-title>'.S::h(TeamOrder::title($e,$m)).$this->boardStatus($e,$m).'</div>':'').'<input type="hidden" name="'.$prefix.'[id]" value="'.(int)($m['id']??0).'">'
                .$field('round',$this->t('Runde','Round'),'number',$i+1).$field('date',$this->t('Datum','Date'),'date')
                .$field('time',$this->t('Beginn','Time'),'time',$e['time']).str_replace('<input ','<input list="club-opponents" autocomplete="off" ',$field('title',$this->t('Gegner','Opponent')))
                .$field('away',$this->t('H/A','H/A'),[$this->t('Heim','Home'),$this->t('Auswärts','Away')])
                .$field('venue',$this->t('Spielort','Venue'),$venues+[($m['venue']??0)=>$this->t('Bisheriger Ort','Previous venue')],$e['venue'])
                .'<details class="mm-team-wide"><summary>'.$this->t('Details und Anreise','Details and travel').'</summary><div class="mm-team-grid">';
            if ($this->can('O35',$e)) $row.=$field('newvenue',$this->caption('newvenue'));
            foreach (['place','room','meet','meettime','travel','public','internal'] as $k)
                $row.=$field($k,$this->caption($k),match($k){'meettime'=>'time','public','internal'=>'textarea',default=>'text'});
            $row.=$this->clockField($prefix.'[clock]',$m['clock']??$e['clock'])
                .'<div>'.$field('duration',$this->caption('duration'),'number',FixtureClock::estimate($e['clock'])?:'')
                .'<input type="hidden" name="'.$prefix.'[durationMode]" value="'.($m['durationMode']??(!empty($m['duration'])?'manual':'auto')).'">'
                .'<button type="button" class="btn btn-sm btn-secondary" data-estimate>'.$this->t('Automatisch berechnen','Estimate automatically').'</button>'
                .'<output class="d-block" data-end></output></div>'
                .CalendarPalette::render($prefix.'[colour]',$this->caption('colour'),$m['colour']??'',$this->de,$e['colour']);
            if ($publish) $row.=$field('short_title',$this->t('Kalenderkurztitel','Short calendar title'))
                .$field('category',$this->caption('category'),$teams,0)
                .$field('audience',$this->t('Zielgruppe','Audience'),$audiences,0)
                .$field('visibility',$this->caption('visibility'),[''=>$this->t('Wie Mannschaft','Team default')]+$this->visibility());
            $row.=$field('state',$this->t('Status','Status'),$states,'confirmed').'</div>'.$this->linkRows($prefix.'[links]',$m['links']??[]).'</details>'
                .'<div class="mm-team-wide"><button class="btn btn-sm btn-secondary" type="button" data-duplicate>'.$this->t('Duplizieren','Duplicate').'</button> '
                .$field('remove',$this->caption('remove'),'check').'</div></div>';
            if ($m) $rows.=$row;
            else $template=$row;
            $i++;
        }
        $body='<p class="mm-team-wide">'.$this->t('Bei Verschiebung oder Absage werden Aufstellung und Verfügbarkeit historisch gesichert und zurückgesetzt.','Rescheduling or cancelling saves the previous lineup and availability in the history and resets both.').'</p>'.$this->opponentHints($venues).'<div class="mm-team-wide" data-days data-zone="'.S::h(CalendarDates::zone()->getName()).'" data-home="'.(int)$e['venue'].'">'.$rows.'</div><template data-day-template>'.$template.'</template>'
            .'<button type="button" class="btn btn-secondary" data-add-day>'.$this->caption('add').'</button>'
            .'<button type="button" class="btn btn-secondary" data-sort-days>'.$this->t('Chronologisch sortieren','Sort by date').'</button>';
        return $this->clubForm('schedule',$body,$this->t('Spielplan speichern','Save schedule'));
    }
}
