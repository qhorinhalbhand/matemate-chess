<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Service;
\defined('_JEXEC') or die;

use MateMate\Component\MateMate\Administrator\Shared\{MateMateService as S,AgeClass,TeamState,SeriesTeams,TournamentRules,TeamBoards,Ranking,RankingTemplates,Rights,Squads};

final class BoardPanel
{
    private static function input(string $name,string $label,string $value='',string $type='text'): string
    {
        return '<label class="m-1">'.S::h($label).'<input class="form-control" type="'.$type.'" name="'.$name.'" value="'.S::h($value).'"></label>';
    }

    private static function select(string $name,string $label,array $values): string
    {
        $html='<label class="m-1">'.S::h($label).'<select class="form-select" name="'.$name.'">';
        foreach ($values as $key=>$title) $html.='<option value="'.S::h($key).'">'.S::h($title).'</option>';
        return $html.'</select></label>';
    }

    private static function ranking(bool $de): string
    {
        $choices=[''=>'–'];
        foreach (Ranking::TEAM as $key) $choices[$key]=\Joomla\CMS\Language\Text::_('COM_MATEMATE_RANK_'.strtoupper($key));
        $html='<details><summary>'.($de?'Wertungen und Vorlagen':'Scoring and templates').'</summary>';
        foreach (['mp','bp','bh_mp','sb_mp','','','','','',''] as $i=>$value) {
            $available=$i?$choices:array_intersect_key($choices,['mp'=>1,'bp'=>1]);
            $html.=self::select('criteria[]',(string)($i+1),[$value=>$choices[$value]]+$available);
        }
        return $html.RankingTemplates::fields((object)['format'=>'team_boards']).'</details>';
    }

    private static function members(array $ids,array $options,int $count,bool $more,bool $de): string
    {
        $html='<div class="d-flex flex-wrap gap-1" data-mm-members>';
        for ($i=0;$i<$count;++$i) {
            $pid=$ids[$i]??0;
            $value=$pid?($options[$pid]??(string)$pid):'';
            $html.='<label>'.($i+1).'<input type="text" autocomplete="off" class="form-control" list="mm-members" name="members[]" value="'.S::h($value).'"></label>';
        }
        return $html.($more?'<button type="button" class="btn btn-link" data-add-reserve>'.($de?'+ Ersatz':'+ Reserve').'</button>':'')
            .'</div><input type="hidden" name="complete_roster" value="1">';
    }

    public static function settings(bool $de): string
    {
        return '<div class="d-flex flex-wrap gap-2">'
            .self::select('system','System',['rr'=>$de?'Rundenturnier':'Round robin','double'=>$de?'Doppelrunde':'Double round robin','swiss'=>$de?'Schweizer System':'Swiss','ko'=>'K.-o.',
                'group_ko'=>$de?'Gruppen → K.-o.':'Groups → knockout','group_final'=>$de?'Gruppen → Finalgruppe':'Groups → final pool'])
            .self::input('groups',$de?'Gruppen':'Groups','2','number')
            .self::input('quota',$de?'Weiter je Gruppe':'Qualifiers per group','1','number')
            .self::input('rounds',$de?'Runden (Schweizer System)':'Swiss rounds','5','number')
            .self::input('boards',$de?'Bretter':'Boards','4','number')
            .self::select('lineup',$de?'Aufstellung':'Lineup',['relative'=>$de?'Rangfolge':'Relative','fixed'=>$de?'Fest':'Fixed','free'=>$de?'Frei':'Free','random'=>$de?'Zufall':'Random'])
            .self::select('pattern',$de?'Farben':'Colours',['alternating'=>'WBWB','reverse'=>'BWBW','blocks'=>'WWBB…','half'=>$de?'Hälften':'Halves','same'=>'WWWW','custom'=>$de?'Eigene':'Custom'])
            .'<label><input type="checkbox" name="reverse" value="1"> '.($de?'Farben umkehren':'Reverse colours').'</label>'
            .self::input('custom',$de?'Eigene Farben (W/B)':'Custom colours (W/B)')
            .self::select('seats',$de?'Sitzordnung':'Seats',['team'=>'Team','fixed'=>$de?'Feste Heimreihe':'Fixed home row','white'=>$de?'Weiß':'White','alternating'=>$de?'Wechselnd':'Alternating','mirror'=>$de?'Gespiegelt':'Mirrored'])
            .'<h3 class="mt-3">'.($de?'Tischfolge und Brettnummern':'Table order and board numbers').'</h3><output class="d-flex flex-wrap gap-2 mb-3"></output>'
            .self::input('win',$de?'Sieg':'Win','2','number').self::input('draw',$de?'Remis':'Draw','1','number').self::input('loss',$de?'Niederlage':'Loss','0','number')
            .self::select('chain',$de?'K.-o. bei Gleichstand':'Knockout ties',[
                'berlin,manual'=>'Berlin → '.($de?'manuell':'manual'),
                'berlin,replay,manual'=>'Berlin → '.($de?'Stichkampf → manuell':'replay → manual'),
                'replay,berlin,manual'=>($de?'Stichkampf':'Replay').' → Berlin → '.($de?'manuell':'manual'),
                'berlin,armageddon,manual'=>'Berlin → Armageddon',
                'berlin,replay,armageddon,manual'=>'Berlin → '.($de?'Stichkampf':'replay').' → Armageddon',
                'manual'=>$de?'Manuell':'Manual'])
            .self::ranking($de).'</div>';
    }

    public static function detail(object $t,string $token,bool $de,object $user,string $picker=''): string
    {
        $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
        $cfg=$s['cfg'];
        $tandem=!empty($cfg['tandem']);
        $scope=['tournament'=>(int)$t->id];
        $edit=$s['winner']===null && !$t->archived;
        $roster=$edit && Rights::allows($user,'D10',$scope) && Rights::allows($user,'B03',$scope) && Rights::allows($user,$t->status==='planned'?'D02':'D06',$scope);
        $form='<form method="post" class="d-flex flex-wrap gap-1 align-items-end">'.$token
            .'<input type="hidden" name="tournament_id" value="'.(int)$t->id.'"><input type="hidden" name="revision" value="'.hash('sha256',$t->rotation_config).'">';
        $save=static fn($action,$label)=>'<button class="btn btn-primary" name="board_action" value="'.$action.'">'.$label.'</button></form>';
        $html='<section id="mm-event-detail"><h2>'.S::h($t->title).'</h2><p>'.S::h(['rr'=>$de?'Rundenturnier':'Round robin','double'=>$de?'Doppelrunde':'Double round robin','swiss'=>$de?'Schweizer System':'Swiss','ko'=>'K.-o.','group_ko'=>$de?'Gruppen und K.-o.':'Groups and knockout','group_final'=>$de?'Gruppen und Finalgruppe':'Groups and final pool'][$cfg['system']]).' · '.(int)$cfg['boards'].' × '.S::h($t->time_control).' · '.implode('/',array_map('intval',$cfg['points'])).'</p>';
        if (Rights::allows($user,'C05',$scope)) {
            $html.=$form.'<input type="hidden" name="published" value="'.(int)$t->published.'">'
                .$save('publish',$t->published?($de?'Freigabe zurücknehmen':'Unpublish'):($de?'Teams, Aufstellungen und Ergebnisse veröffentlichen':'Publish teams, lineups and results'));
        }
        $names=[0=>'–'];
        $ratings=[];
        $players=S::tournamentPlayers((int)$t->id);
        $aliases=(int)($t->nickname_only??0)===1 && !Rights::allows($user,'B03',$scope) ? TournamentRules::eventAliases((int)$t->id,$players) : [];
        foreach ($players as $player) {
            if ($player->player_active && $player->tournament_active) $ratings[$player->player_id]=(int)($player->seed_rating??0);
            $names[$player->player_id]=S::h(\MateMate\Component\MateMate\Administrator\Shared\PublicIdentity::restrictedLabel($player)
                ??$aliases[$player->player_id]??trim($player->snapshot_first.' '.$player->snapshot_last));
        }
        $options=[];
        if ($picker!=='') {
            $assigned=$roles=$lookup=[];
            $filters=['all'=>$de?'Alle':'All','free'=>$de?'Frei':'Free','assigned'=>$de?'Zugeordnet':'Assigned',
                'core'=>$de?'Stammspieler':'Core','reserve'=>$de?'Ersatz':'Reserve'];
            foreach ($s['teams'] as $key=>$team) {
                $filters['team'.$key]=$team['name'];
                foreach ($team['ids'] as $i=>$pid) {
                    $assigned[$pid]=$team['name'];
                    $roles[$pid]='assigned team'.$key.' '.($i<$cfg['boards']?'core':'reserve');
                }
            }
            $year=AgeClass::year($t);
            if (Rights::allows($user,'B03') && Rights::allows($user,'B02')) {
                $sql='SELECT p.id,p.club,p.birth_year FROM #__matemate_players p JOIN #__matemate_tournament_players tp ON tp.player_id=p.id WHERE tp.tournament_id='.(int)$t->id;
                $lookup=S::db()->setQuery($sql)->loadObjectList('id');
            }
            $total=count($players);
            $html.='<h3>'.($de?'Spielerpool':'Player pool').' ('.$total.')</h3><p>'.$filters['assigned'].' '.count($assigned).' · '.$filters['free'].' '.($total-count($assigned))
                .' · '.($de?'Bretter':'Boards').' '.$cfg['boards'].' · '.($de?'Mögliche volle Teams':'Possible full teams').' '.intdiv(count($ratings),$cfg['boards'])
                .' · '.($de?'Erstellt':'Created').' '.count($s['teams']).'</p><div data-pool-filter class="d-flex flex-wrap gap-2">'
                .self::input('pool_query',$de?'Name, Kampfname, Verein oder Wertungszahl':'Name, alias, club or rating','','search')
                .self::select('pool_role',$de?'Zuordnung':'Assignment',$filters)
                .($lookup?self::select('pool_age',$de?'Altersklasse':'Age class',['all'=>$filters['all']]+AgeClass::options($year)):'').'</div><ul>';
            foreach ($players as $p) {
                $pid=(int)$p->player_id;
                $age=implode(' ',AgeClass::keys((int)($lookup[$pid]->birth_year??0),$year));
                $seed=$ratings[$pid]??-1;
                $html.='<li data-pool-player="'.$pid.'" data-seed="'.$seed.'" data-role="'.($roles[$pid]??'free').'" data-age="'.$age.'" data-search="'
                    .S::h(($p->event_alias??$p->snapshot_nickname).' '.($lookup[$pid]->club??'')).'"><span>'.$names[$pid].'</span> · '.($seed>0?$seed:'–')
                    .' · '.S::h($assigned[$pid]??$filters['free']);
                if (!isset($assigned[$pid]) && Rights::allows($user,'D04',$scope)) {
                    $html.=str_replace('value="board_event"','value="remove_participant"',$form)
                        .'<input type="hidden" name="player_id" value="'.$pid.'"><button class="btn btn-sm btn-outline-danger">'.($de?'Entfernen':'Remove').'</button></form>';
                }
                $html.='</li>';
            }
            $html.='</ul>';
            if ($roster && !$s['teams'] && !$tandem && count($ratings)>=2) {
                $html.=$form.'<label>'.($de?'Mannschaften':'Teams').'<input class="form-control" type="number" min="2" max="'.count($ratings).'" name="formation_count" value="'.max(2,intdiv(count($ratings),$cfg['boards'])).'"></label>'
                    .'<button type="button" class="btn btn-secondary" data-preview="balanced">'.($de?'Vorschau nach Spielstärke':'Balance by strength').'</button>'
                    .'<button type="button" class="btn btn-secondary" data-preview="random">'.($de?'Zufällig verteilen':'Shuffle players').'</button>'
                    .'<div class="w-100" data-formation></div><input type="hidden" name="complete_formation" value="1">'
                    .'<button hidden class="btn btn-primary" name="board_action" value="formation">'.($de?'Mannschaften übernehmen':'Use teams').'</button></form>';
            }
            $html.=$picker;
        }
        if ($roster && Rights::allows($user,'B02') && Rights::allows($user,'B03')) {
            $html.='<datalist id="mm-members">';
            $sql='SELECT id,first_name,last_name FROM #__matemate_players WHERE active=1 ORDER BY last_name,first_name,id';
            foreach (S::db()->setQuery($sql)->loadObjectList() as $p) {
                if (!$s['rounds'] && !isset($ratings[$p->id])) continue;
                $options[$p->id]=trim($p->first_name.' '.$p->last_name).' · #'.$p->id;
                $html.='<option value="'.S::h($options[$p->id]).'"></option>';
            }
            $html.='</datalist>';
        }
        $teams=$s['teams'];
        if (!$s['rounds']) $teams[count($teams)+1]=['name'=>'','ids'=>[]];
        if ($roster && (!$tandem || !$s['rounds'])) {
            $html.='<details'.(!$s['rounds']?' open':'').'><summary>'.($de?'Kader bearbeiten':'Edit rosters').'</summary>';
            $copies=[];
            if (!$s['rounds'] && Rights::teamAccess($user)) {
                foreach ((new Squads())->boardCopies()+SeriesTeams::copies((int)$t->id) as $key=>$source) $copies[$key]=$source['label'];
            }
            foreach ($teams as $id=>$row) {
                $html.=$form.'<input type="hidden" name="team_id" value="'.(int)$id.'">'.self::input('team_name','Team',$row['name'])
                    .(!$row['ids'] && $copies?self::select('copy_entry',$de?'Vereins- oder Serienkader kopieren':'Copy club or series roster',[''=>'–']+$copies):'')
                    .self::members($row['ids'],$options,$tandem?2:max(count($row['ids']),$cfg['boards']+1),!$tandem,$de).$save('team',$de?'Speichern':'Save');
            }
            $html.='</details>';
        }
        foreach ($s['winners']??[] as $winner) $html.='<h3>🏆 '.S::h($teams[$winner]['name']).'</h3>';
        foreach (TeamState::tables($s) as $group=>$table) {
            if (!$table) continue;
            if (isset($s['pools'])) $html.='<h3>'.($de?'Gruppe ':'Group ').($group+1).'</h3>';
            $html.='<div class="table-responsive"><table class="table"><thead><tr><th>Team</th>';
            foreach ($cfg['order'] as $key) $html.='<th>'.S::h(\Joomla\CMS\Language\Text::_('COM_MATEMATE_RANK_'.strtoupper($key))).'</th>';
            $html.='</tr></thead><tbody>';
            foreach ($table as $row) {
                $html.='<tr><th>'.S::h($teams[$row->team_id]['name']).'</th>';
                foreach ($cfg['order'] as $key) $html.='<td>'.S::h($row->$key??'–').'</td>';
                $html.='</tr>';
            }
            $html.='</tbody></table></div>';
        }
        foreach (array_reverse($s['rounds'],true) as $r=>$matches) {
            $current=$r===array_key_last($s['rounds']);
            $html.='<details'.($current?' open':'').'><summary>'.($de?'Runde ':'Round ').($r+1).'</summary>';
            foreach ($matches as $i=>$m) {
                $html.='<h4>'.S::h($teams[$m['a']]['name']).' – '.S::h($teams[$m['b']]['name']??($de?'spielfrei':'bye')).' · '.implode(' : ',$m['score']['bp']).($tandem?'':' · Berlin '.implode(' : ',$m['score']['berlin'])).'</h4>';
                if (!$m['b']) continue;
                $begin=$form.'<input type="hidden" name="match_index" value="'.$i.'">';
                $outcome=$cfg['system']==='ko' && $r>=($s['offset']??0)?TeamState::outcome($s,$m):null;
                foreach ($m['playoffs']??[] as $mode=>$play) $html.='<p>'.S::h($mode).' · '.implode(':',$play['score']['bp']).'</p>';
                if ($edit && $current && in_array($outcome,['armageddon','replay'],true) && Rights::allows($user,'E17',$scope)) {
                    $arm=$outcome==='armageddon';
                    $html.=$begin.'<b>'.($arm?($de?'Armageddon · Remis für Schwarz':'Armageddon · Black wins draws'):($de?'Stichkampf · Farbwechsel':'Replay · colours reversed')).'</b>';
                    foreach ($m['layout'] as $k=>$position) {
                        $w=$arm || !$position['firstWhite']?0:1;
                        $pair=($names[$m['players'][$w][$k]]??'–').' – '.($names[$m['players'][1-$w][$k]]??'–');
                        $html.=self::select('playoff[]',$pair,[''=>'–','white'=>'1:0','draw'=>'½:½','black'=>'0:1','white_forfeit'=>'+:−','black_forfeit'=>'−:+','double_forfeit'=>'−:−']);
                        if ($arm) break;
                    }
                    $html.=$save('playoff',$de?'Stichkampf speichern':'Save playoff');
                }
                if (isset($m['decision'])) {
                    $html.='<p>'.S::h($teams[$m[$m['decision']['side']?'b':'a']]['name']).(Rights::allows($user,'E20',$scope)?' · '.S::h($m['decision']['reason']):'').'</p>';
                } elseif ($edit && $current && $cfg['system']==='ko' && Rights::allows($user,'E17',$scope)
                    && Rights::allows($user,'E20',$scope) && $outcome==='manual') {
                    $html.=$begin.self::select('side',$de?'Sieger':'Winner',[$teams[$m['a']]['name'],$teams[$m['b']]['name']])
                        .self::input('reason',$de?'Begründung':'Reason').$save('decide',$de?'Entscheidung festhalten':'Record decision');
                }
                if ($current && $roster && !$tandem && Rights::allows($user,'D09',$scope) && Rights::allows($user,'E04',$scope)) foreach ($m['players'] as $side=>$ids)
                    $html.=$begin.'<input type="hidden" name="side" value="'.$side.'">'.'<b>'.S::h($teams[$m[$side?'b':'a']]['name']).'</b>'.self::members($ids,$options,count($ids),false,$de).$save('lineup',$de?'Aufstellen':'Set lineup');
                foreach ($m['layout'] as $j=>$board) {
                    $a=$board['firstWhite']?0:1;
                    $value=$m['results'][$j];
                    $labels=[''=>'–','white'=>'1:0','draw'=>'½:½','black'=>'0:1','white_forfeit'=>'+:−','black_forfeit'=>'−:+','double_forfeit'=>'−:−'];
                    if ($tandem) {
                        unset($labels['draw'],$labels['double_forfeit']);
                        $pair=static fn($side)=>implode(' + ',array_map(static fn($id)=>$names[$id]??'–',$m['players'][$side]));
                        $html.='<div class="d-flex align-items-center gap-2 flex-wrap border-bottom p-1">'.$pair(0).' – '.$pair(1).' · '.$labels[$value??''];
                    } else $html.='<div class="d-flex align-items-center gap-2 flex-wrap border-bottom p-1"><strong>#'.$board['board'].'</strong> · '.($de?'Platz ':'Seat ').($cfg['seats']==='fixed'?$m['a'].'.':'').$board['seat']
                        .' ↓ '.($board['firstWhite']===$board['firstNear']?'♔':'♚').' · '
                        .' ♔ '.($names[$m['players'][$a][$j]]??'–').' – ♚ '.($names[$m['players'][1-$a][$j]]??'–').' <b>'.$labels[$value??''].'</b>';
                    if ($edit && $current && empty($m['playoffs']) && Rights::allows($user,$value===null?'E08':'E09',$scope)) {
                        $html.=$begin.'<input type="hidden" name="board_revision" value="'.TeamState::revision($s,$i,$j).'">'
                            .'<input type="hidden" name="board"  value="'.$j.'">'.self::select('result',$de?'Ergebnis':'Result',[$value??''=>$labels[$value??'']]+$labels).$save('result',$de?'Speichern':'Save');
                    }
                    $html.='</div>';
                }
            }
            $html.='</details>';
        }
        if (isset($s['pools']) && $s['rounds'] && !array_filter(end($s['rounds']),static fn($m)=>$m['score']['open'])) {
            $largest=max(array_map('count',$s['pools']));
            if (count($s['rounds'])===$largest-1+$largest%2) {
                $transition=\MateMate\Component\MateMate\Administrator\Shared\PhaseEngine::transition(
                    TeamState::tables($s),$cfg['quota'],$cfg['system']==='group_ko'?'ko':'final');
                foreach ($transition['ties'] as $tie) {
                    $options=[];
                    foreach ($tie['ids'] as $id) $options[]=$id.' '.$teams[$id]['name'];
                    $form.=self::input('cut['.$tie['group'].']['.$tie['rank'].']',($de?'Reihenfolge der IDs, mit Komma trennen · ':'Order IDs separated by commas · ').implode(' / ',$options));
                }
            }
        }
        if ($edit && count($s['teams'])>=2 && Rights::allows($user,'E02',$scope)) $html.=$form.$save('draw',$de?'Nächste Runde oder Abschluss':'Next round or finish');
        return $html.'</section>';
    }
}
