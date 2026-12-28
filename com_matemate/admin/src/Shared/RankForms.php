<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

trait RankForms
{
    private function clubPlayers(array $e):string
    {
        if ($this->readonly || !$this->can('O04',$e)) return S::h(implode(', ',array_column($e['roster'],'name')));
        $year=(int)$this->get('season',$e['season'])['year'];
        $age=$e['age']??0;
        $choices=$this->choices($e,true);
        $profiles=Membership::squad($this->db,array_keys($choices));
        $born=$this->can('B04');
        $gender=$this->can('B03');
        $permits=$members=[];
        foreach ($profiles as $pid=>$p) {
            $scope=['player'=>(int)$pid];
            if (Rights::allows($this->user,'P05',$scope)) $permits[$pid]=$p['permit'];
            if (Rights::allows($this->user,'P01',$scope)) $members[$pid]=$p['status'];
        }
        $entries=$this->clubEntries();
        $ranked=TeamOrder::pool($entries,$e,true);
        $range=TeamOrder::range($this->rows['entry'],$e);
        $title=$this->t('Rangnummer','Rank');
        $rank=$this->t('Rangliste','Ranking').' · '.($e['rankGroup']??'Open').' · '.$year;
        $overview='<details><summary>'.S::h($rank).'</summary><ul>';
        foreach ($ranked as $person)
            $overview.='<li>'.S::h(TeamOrder::title($entries[$person['entry']]).' · '.(($person['order']??0)?:'–').' · '.$person['name']).'</li>';
        $overview.='</ul></details>';
        $all=[''=>$this->t('Alle','All')];
        $status=['member'=>$this->t('Aktuelle Mitglieder','Current members')];
        if ($permits) $status+=['licensed'=>$this->t('Spielberechtigte Mitglieder','Eligible members')];
        $status+=['guest'=>$this->t('Gastspieler','Guests'),'former'=>$this->t('Ehemalige','Former members')]+$all;
        $labels=['active'=>$this->t('Spielberechtigt','Eligible'),'none'=>$this->t('Nicht spielberechtigt','Ineligible'),
            'paused'=>$this->t('Ruhend','Suspended'),'unknown'=>$this->t('Keine Angaben','Unknown')];
        $roles=['regular'=>$this->t('Stamm','Regular'),'reserve'=>$this->t('Ersatz','Reserve')];
        \Joomla\CMS\Factory::getApplication()->getLanguage()->load('com_matemate',JPATH_ADMINISTRATOR);
        $ages=AgeClass::options($year)+['adult'=>$this->t('Erwachsene','Adults'),'unknown'=>$this->t('Unbekannt','Unknown')];
        $custom=AgeClass::group((object)[]);
        if ($custom) $ages['custom']='U'.$custom.' · '.$this->t('Vereinsvorgabe','Club setting');
        $body=$this->field('rankSearch',$this->t('Name suchen','Find name'),'','search')
            .($members?$this->field('rankStatus',$this->t('Verein','Club'),'member',$status):'')
            .($born?$this->field('rankAge',$this->t('Altersklasse','Age group').' · '.$year,$age?'u'.$age:'',$all+$ages):'')
            .($gender?$this->field('rankGender',$this->t('Geschlecht','Gender'),'',$all+['f'=>$this->t('Weiblich','Female'),'m'=>$this->t('Männlich','Male'),'d'=>$this->t('Divers','Other')]):'')
            .$this->field('rankRole',$this->t('Rolle','Role'),'',$all+$roles)
            .($permits?$this->field('rankPermit',$this->t('Spielberechtigung','Eligibility'),'',$all+$labels):'')
            .$this->field('rankSort',$this->t('Sortierung','Order'),'dwz',['dwz'=>'DWZ','name'=>'A–Z','rank'=>$title])
            .$this->field('selectedOnly',$this->t('Nur ausgewählte Spieler','Selected only'),false,'check')
            .$this->field('unassignedOnly',$this->t('Ohne Mannschaft in dieser Gruppe','Unassigned in this group'),false,'check')
            .($this->can('B20')?$this->field('inactiveAlso',$this->t('Inaktive zeigen','Include inactive'),false,'check'):'')
            .'<div class="mm-team-wide"><output data-count aria-live="polite"></output> · '
            .$title.' '.$range['start'].'–'.$range['end'].' · '.$roles['reserve'].' '.$range['reserve'].'+ '
            .'<button type="button" class="btn btn-secondary" data-propose>'.$this->t('Nach DWZ nummerieren','Number by DWZ').'</button></div>'
            .'<div class="mm-team-wide mm-team-scroll"><table class="table" data-rank-start="'.$range['start'].'" data-end="'.$range['end'].'" data-reserve="'.$range['reserve'].'"><thead><tr>';
        foreach (['Name',$born?$this->t('Jahrgang','Birth year'):'','DWZ',$permits?$this->t('Spielberechtigung','Eligibility'):'',
                  $this->t('Rolle','Role'),$title,$this->t('Verschieben','Move')] as $h) if ($h) $body.='<th>'.$h.'</th>';
        $body.='</tr></thead><tbody>';
        foreach ($choices as $pid=>$p) {
            $pid=(int)$pid;
            $r=$e['roster'][$pid]??null;
            $keys=AgeClass::keys($p['year'],$year);
            if ($custom && AgeClass::youth($p['year'],$year,$custom)) $keys[]='custom';
            $member=$members[$pid]??'';
            if (!in_array($member,['member','guest','former'],true)) $member='';
            $name=$p['name'].($p['active']?'':$this->t(' (inaktiv)',' (inactive)'));
            $body.='<tr data-person="'.S::h($name).'" data-dwz="'.$p['dwz'].'"'
                .(isset($members[$pid])?' data-status="'.$member.'"':'')
                .($born?' data-ages="'.implode(' ',$keys).'"':'')
                .($gender?' data-gender="'.S::h($p['gender']).'"':'')
                .(isset($permits[$pid])?' data-permit="'.S::h($permits[$pid]).'"':'')
                .(isset($ranked[$pid])?' data-assigned':'')
                .(!$p['active']?' data-inactive':'').'><td><label><input type="checkbox" name="players[]" value="'.$pid.'"'.($r?' checked':'').'> '.S::h($name).'</label></td>'
                .($born?'<td>'.($p['year']?:'–').'</td>':'').'<td>'.($p['dwz']?:'–').'</td>'
                .($permits?'<td>'.($labels[$permits[$pid]??'']??'–').'</td>':'')
                .'<td>'.$this->field("role[$pid]",$this->t('Rolle','Role'),$r['role']??'',[''=>'–']+$roles).'</td>'
                .'<td>'.$this->field("order[$pid]",$title,($r['order']??0)?:'','number').'</td><td>';
            foreach ([-1=>'↑',1=>'↓'] as $step=>$arrow)
                $body.='<button type="button" class="btn btn-sm btn-secondary" data-step="'.$step.'" aria-label="'.($step<0?$this->t('Nach oben','Move up'):$this->t('Nach unten','Move down')).'">'.$arrow.'</button> ';
            $body.='</td></tr>';
        }
        return $overview.$this->clubForm('members',$body.'</tbody></table></div>',$this->caption('save'));
    }

    private function boardStatus(array $e,array $m):string
    {
        if (!$this->can('O10',$e) || $m['state']==='cancelled' || !empty($e['archived'])) return '';
        $days=(int)CalendarDates::local(Membership::today())->diff(CalendarDates::local($m['date']))->format('%r%a');
        if ($days<0) return '';
        $n=count($m['boardIds']??[]);
        $total=$e['boards']?:8;
        $left=$total-$n;
        $tone=match(true){$left===0=>'ok',$days<=3=>'urgent',$days<=7=>'soon',$days<=14=>'notice',default=>'normal'};
        $text=$n?$this->t("$n von $total Brettern besetzt","$n of $total boards filled"):$this->t('Noch keine Aufstellung','No lineup yet');
        if ($left) $text.=$this->t(" · Offen $left"," · Vacant $left");
        return '<small data-fill="'.$tone.'">'.$text.'</small>';
    }

    private function boardForm(array $e,array $m,array $pool,array $previous,array $profile,array $conflicts):string
    {
        $limit=$e['boards']?:8;
        $line=$m['boardIds']??[];
        $view=$m['lineupView']??'none';
        if (array_diff($line,array_keys($pool)))
            return '<p>'.$this->t('Aufstellung mit weiteren Mannschaften. Bitte Spielleitung kontaktieren.','Lineup includes additional teams. Contact the director.').'</p>';
        if ($view!=='none' && !$this->can('O34',$e))
            return '<p>'.$this->t('Veröffentlichte Aufstellung. Änderungen erfordern Kalenderfreigabe.','Published lineup. Calendar permission required for changes.').'</p>';
        $body='<div class="mm-team-wide" data-board-list data-limit="'.$limit.'">';
        if ($previous) $body.='<button type="button" class="btn btn-secondary" data-repeat-line>'.$this->t('Vorige Aufstellung übernehmen','Copy previous lineup').'</button>';
        $body.='<div class="mm-team-grid">';
        $hasRanks=(bool)array_filter(array_column($pool,'order'));
        if (!$hasRanks) $pool=array_replace(array_intersect_key(array_flip($line),$pool),$pool);
        foreach ($pool as $pid=>$p) {
            $warn=($m['available'][$pid]??0)===2?$this->t(' · verhindert',' · unavailable'):'';
            if (isset($conflicts[$pid])) $warn.=$this->t(' · Zeitüberschneidung mit anderem Einsatz',' · overlapping fixture');
            if (in_array($profile[$pid]['permit']??'',['none','paused'],true) && Rights::allows($this->user,'P05',['player'=>(int)$pid]))
                $warn.=$this->t(' · Spielberechtigung prüfen',' · check eligibility');
            $caption=(($p['order']??0)?:'–').' · '.$p['name'];
            $body.='<div><label><input type="checkbox" name="boards[]" value="'.(int)$pid.'" data-label="'.S::h($caption).'"'
                .(($m['available'][$pid]??0)===2?' data-blocked':'').(in_array($pid,$line,true)?' checked':'').(in_array($pid,$previous,true)?' data-previous':'').'> '
                .S::h($this->t('Besetzt','Selected').' · '.$caption.$warn).'</label>';
            if (!$hasRanks) $body.=' <button type="button" class="btn btn-secondary btn-sm" data-up aria-label="'.$this->t('Nach oben','Move up').'">↑</button>';
            $body.='</div>';
        }
        $body.='</div><ol aria-live="polite" data-slots></ol>'.$this->t('Interne Planung. Spielberechtigung gesondert prüfen.','Club planning only. Verify eligibility separately.').'</div>';
        if ($this->can('O34',$e)) {
            $body.=$this->field('lineupView',$this->t('Aufstellung im Kalender','Calendar lineup'),$view,[
                'none'=>$this->t('Nicht anzeigen','Hidden'),'team'=>$this->t('Nur Mannschaft','Team only'),
                'start'=>$this->t('Ab Spielbeginn','At match start'),'scheduled'=>$this->t('Ab Zeitpunkt','From date and time'),'public'=>$this->t('Sofort','Immediately')])
                .$this->field('lineupAt',$this->t('Freigabe ab (Ortszeit)','Release from (local time)'),$m['lineupAt']??'','datetime-local');
        }
        return $this->form('lineup',$body.'<input type="hidden" name="complete" value="1">',$this->t('Aufstellung speichern','Save lineup'),$m['id']);
    }
}
