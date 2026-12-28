<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Private, season-specific workspace. No league registration is required. */
trait ClubForms
{
    private function caption(string $key): string
    {
        $labels=[
            'overview'=>'Übersicht|Overview','teams'=>'Mannschaften|Teams','fixtures'=>'Spieltermine|Fixtures',
            'seasons'=>'Saisons|Seasons','roster'=>'Spieler|Players','availability'=>'Verfügbarkeit|Availability',
            'edit'=>'Bearbeiten|Edit','title'=>'Mannschaft|Team','season'=>'Saison|Season','competition'=>'Liga oder Wettbewerb|League or competition',
            'captain'=>'Mannschaftsführer|Captain','deputy'=>'Stellvertretung|Deputy','venue'=>'Heimspielort|Home venue',
            'clock'=>'Bedenkzeit|Time control','time'=>'Üblicher Spielbeginn|Usual start','colour'=>'Kalenderfarbe (#RRGGBB)|Calendar colour (#RRGGBB)',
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
        if ($id) $out.='<h3>'.S::h($e['title'].' · '.$seasons[$e['season']]).'</h3>';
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
        return $out.'<datalist id="club-clocks"><option value="90 min + 30 s"><option value="90 min + 30 s + 30 min"><option value="15+10"><option value="5+3"></datalist></section>';
    }

    private function clubList(array $entries,array $seasons,bool $all): string
    {
        $teams=$leaders=$rows=[];
        foreach ($entries as $e) {
            $teams[$e['team']]=$e['title'];
            if (!empty($e['captain'])) $leaders[$e['captain']]=$this->leaderName($e);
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
            $out.='<tr data-team-row="'.implode(',',array_map('intval',[$e['season'],$e['team'],$e['captain']??0,empty($e['archived'])?1:2])).'"><td><a href="'.$this->url($e['id']).'">'.S::h($e['title']).'</a></td><td>'
                .S::h($seasons[$e['season']]).'</td><td>'.S::h($e['competition']??'').'</td><td>'.S::h($leaders[$e['captain']??0]??'–').'</td><td>'
                .($m?'<a href="'.$this->url($e['id'],'fixtures').'">'.S::h($m['date'].' '.$m['time'].' · '.$m['title']).'</a>':'–').'</td></tr>';
        }
        return $out.'</tbody></table></div>';
    }

    private function leaderName(array $e): string
    {
        return (string)$this->db->setQuery('SELECT name FROM #__users WHERE id='.(int)$e['captain'])->loadResult();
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
            if ($canAssign) {
                $users=[0=>'–']+$this->leaders();
                foreach (['captain','deputy'] as $key) $body.=$this->field($key,$this->caption($key),$e[$key]??0,$users);
            }
            $body.=$this->field('venue',$this->caption('venue'),$e['venue']??0,$this->venues())
                .$this->field('boards',$this->caption('boards'),($e['boards']??0)?:'','number')
                .$this->clockField('clock',$e['clock']??'')
                .$this->field('time',$this->caption('time'),$e['time']??'','time')
                .$this->field('colour',$this->caption('colour'),$e['colour']??'')
                .$this->field('category',$this->caption('category'),$e['category']??0,[0=>'–']+ClubCalendar::teamCategories());
            if ($canPublish) $body.=$this->field('visibility',$this->caption('visibility'),$e['visibility']??'none',$this->visibility());
            $body.=$this->field('description',$this->caption('description'),$e['description']??'','textarea')
                .'<div class="mm-team-wide">'.$this->linkRows('links',$e['links']??[]).'</div>';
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
            $out.='<p>'.S::h(implode(' · ',array_filter([$m['title'],$m['date'],$m['time'],$m['place']?:$venue,$m['room'],$m['meet'],$m['meettime'],$m['travel'],$m['internal']]))).'</p>'
                .$this->linksView($m['links']);
        } else $out.='<a href="'.$this->url($e['id'],'fixtures').'">'.$this->caption('empty').' '.$this->caption('fixtures').'</a>';
        $out.='<p>'.$this->linksView($e['links']).'</p><h4>'.$this->caption('roster').'</h4>';
        return $out.($e['roster']?S::h(implode(', ',array_column($e['roster'],'name'))):'<a href="'.$this->url($e['id'],'roster').'">'.$this->caption('noPlayers').' '.$this->caption('roster').'</a>');
    }

    private function clubPlayers(array $e): string
    {
        if ($this->readonly || !$this->can('O04',$e)) return S::h(implode(', ',array_column($e['roster'],'name')));
        $body='<label>'.$this->t('Name suchen','Find name').'<input type="search" class="form-control" data-name-query></label>'
            .'<label>'.$this->t('Sortierung','Order').'<select class="form-select" data-order><option>DWZ</option><option>A–Z</option></select></label>'
            .'<div class="mm-team-wide mm-team-scroll" data-people>';
        $choices=$this->choices($e);
        uasort($choices,fn($a,$b)=>($b['dwz']<=>$a['dwz'])?:strnatcasecmp($a['name'],$b['name']));
        foreach ($choices as $pid=>$person) {
            $row=$e['roster'][$pid]??null;
            $name=$person['name'].' · '.($person['dwz']?:'–');
            if (!$person['active']) $name.=$this->t(' (inaktiv)',' (inactive)');
            $body.='<div data-person="'.S::h($person['name']).'" data-dwz="'.(int)$person['dwz'].'"'.(!$person['active']&&!$row?' data-inactive hidden':'').'>'
                .'<label><input type="checkbox" name="players[]" value="'.(int)$pid.'"'.($row?' checked':'').'> '.S::h($name).'</label>'
                .$this->field("role[$pid]",$this->t('Rolle','Role'),$row['role']??'',[''=>'–','regular'=>$this->t('Stamm','Regular'),'reserve'=>$this->t('Ersatz','Reserve')])
                .$this->field("order[$pid]",$this->t('Reihenfolge','Position'),($row['order']??0)?:'','number').'</div>';
        }
        if (str_contains($body,'data-inactive')) $body=str_replace('<div class="mm-team-wide mm-team-scroll"','<label><input type="checkbox" data-show-inactive> '.$this->t('Inaktive zeigen','Include inactive').'</label><div class="mm-team-wide mm-team-scroll"',$body);
        return $this->clubForm('members',$body.'</div>',$this->caption('save'));
    }

    private function clubAvailability(array $e,array $matches): string
    {
        if (!$matches || !$e['roster']) return $this->clubOverview($e,$matches);
        $out='';
        $states=[$this->t('Offen','Open'),$this->t('Verfügbar','Available'),$this->t('Verhindert','Unavailable'),$this->t('Unsicher','Unsure')];
        foreach ($matches as $id=>$m) {
            $out.='<h4>'.S::h($m['date'].' · '.$m['title']).'</h4>';
            $edit=!$this->readonly && $this->can('O10',$e) && $m['state']!=='cancelled';
            $body='';
            foreach ($e['roster'] as $pid=>$p) {
                $v=$m['available'][$pid]??0;
                $body.=$edit?str_replace('<select ','<select form="avail'.$id.'" ',$this->field("available[$pid]",$p['name'],$v,$states)):'<p>'.S::h($p['name'].' · '.$states[$v]).'</p>';
            }
            $out.=$edit?str_replace('<form ','<form id="avail'.$id.'" ',$this->form('availability',$body,$this->caption('save'),$id)):$body;
        }
        return $out;
    }

    private function clubSchedule(array $e,array $matches): string
    {
        if ($this->readonly || !$this->can('O33',$e)) {
            $out='';
            foreach ($matches as $m) $out.='<p>'.S::h($m['date'].' '.$m['time'].' · '.$m['title'].' · '.$m['round']).'</p>';
            return $out?:$this->caption('empty');
        }
        $rows='';
        $venues=$this->venues();
        $states=[];
        foreach (['planned','confirmed','postponed','cancelled'] as $k) $states[$k]=$this->caption($k);
        $i=0;
        foreach ([...array_values($matches),[]] as $m) {
            $prefix='matches['.$i.']';
            $field=fn($k,$label,$type='text',$default='')=>$this->field($prefix.'['.$k.']',$label,$m[$k]??$default,$type);
            $row='<div data-day><input type="hidden" name="'.$prefix.'[id]" value="'.(int)($m['id']??0).'">'
                .$field('round',$this->t('Runde','Round'),'number',$i+1).$field('date',$this->t('Datum','Date'),'date')
                .$field('time',$this->t('Beginn','Time'),'time',$e['time']).$field('title',$this->t('Gegner','Opponent'))
                .$field('away',$this->t('H/A','H/A'),[$this->t('Heim','Home'),$this->t('Auswärts','Away')])
                .$field('venue',$this->t('Spielort','Venue'),$venues,$e['venue'])
                .'<details class="mm-team-wide"><summary>'.$this->t('Details und Anreise','Details and travel').'</summary><div class="mm-team-grid">';
            if ($this->can('O35',$e)) $row.=$field('newvenue',$this->caption('newvenue'));
            foreach (['place','room','meet','meettime','travel','clock','duration','colour','public','internal'] as $k)
                $row.=$field($k,$this->caption($k),match($k){'meettime'=>'time','duration'=>'number','public','internal'=>'textarea',default=>'text'});
            if ($this->can('O34',$e)) $row.=$field('visibility',$this->caption('visibility'),[''=>$this->t('Wie Mannschaft','Team default')]+$this->visibility());
            $row.=$field('state',$this->t('Status','Status'),$states,'planned').'</div>'.$this->linkRows($prefix.'[links]',$m['links']??[]).'</details>'
                .'<div class="mm-team-wide"><button class="btn btn-sm btn-secondary" type="button" data-duplicate>'.$this->t('Duplizieren','Duplicate').'</button> '
                .$field('remove',$this->caption('remove'),'check').'</div></div>';
            if ($m) $rows.=$row;
            else $template=$row;
            $i++;
        }
        $body='<div class="mm-team-wide" data-days data-home="'.(int)$e['venue'].'">'.$rows.'</div><template data-day-template>'.$template.'</template>'
            .'<button type="button" class="btn btn-secondary" data-add-day>'.$this->caption('add').'</button>'
            .'<button type="button" class="btn btn-secondary" data-sort-days>'.$this->t('Chronologisch sortieren','Sort by date').'</button>';
        return $this->clubForm('schedule',$body,$this->t('Spielplan speichern','Save schedule'));
    }
}
