<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\User\UserFactoryInterface;

require_once __DIR__.'/RightsDraft.php';

final class RightsPanel
{
    private const WHERE=" WHERE type='component' AND element='com_matemate'";
    private const SECTIONS=[
        'general'=>['Allgemein','General','N01'],
        'club'=>['Verein & Darstellung','Club & appearance','N02'],
        'events'=>['Turniere','Tournaments','N04'],
        'ratings'=>['Wertungssysteme','Rating systems','N05'],
        'rights'=>['Benutzer & Rechte','Users & permissions','N08'],
        'updates'=>['Updates','Updates','N11'],
        'system'=>['System','System','N10'],
    ];
    private const PANES=[
        'roles'=>['Rollen','Roles'],'groups'=>['Gruppenzuordnung','Group assignments'],
        'users'=>['Benutzerzuordnung','User assignments'],'matrix'=>['Berechtigungsmatrix','Permissions matrix'],
        'effective'=>['Effektive Rechte','Effective permissions'],
        'accounts'=>['Spielerkonten','Player accounts'],
    ];
    private const LABELS=[
        'user'=>['Benutzer','User'],'group'=>['Gruppe','Group'],'role'=>['Rolle','Role'],
        'tournament'=>['Turnier','Tournament'],'series'=>['Serie','Series'],'venue'=>['Ort','Venue'],
        'player'=>['Spieler','Player'],'calendar'=>['Termin','Event'],'area'=>['Bereich','Area'],
        'team'=>['Mannschaft','Team'],'season'=>['Saison','Season'],
        'omit'=>['Ausnahmen · entziehen','Exceptions · exclude'],
    ];
    private static function t(string $de,string $en): string
    {
        return str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')?$de:$en;
    }
    private static function h(string $s): string
    {
        return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    }
    private static function sections(object $user): array
    {
        $allowed=[];
        foreach (self::SECTIONS as $key=>[$de,$en,$code]) {
            if (Rights::allows($user,$code) || ($key==='events' && Rights::allows($user,'N04',['area'=>1]))
                || ($key==='general' && Rights::allows($user,'H24'))) $allowed[$key]=self::t($de,$en);
        }
        return $allowed;
    }
    public static function available(object $user): bool
    {
        return (bool)self::sections($user);
    }
    private static function raw(): string
    {
        return (string)MateMateService::db()->setQuery('SELECT params FROM #__extensions'.self::WHERE)->loadResult();
    }
    private static function choices(array $draft): array
    {
        $db=MateMateService::db();
        $choices=['area'=>[1=>self::t('Jugend','Youth')]];
        foreach ($draft['bindings'] as $binding) {
            foreach ($binding['area']??[] as $id) $choices['area'][$id]??=self::t('Übernommener Bereich ','Imported area ').count($choices['area']);
        }
        foreach ([
            'group'=>"SELECT g.id, CONCAT_WS(' / ', p.title,g.title) AS label FROM #__usergroups g LEFT JOIN #__usergroups p ON p.id=g.parent_id",
            'user'=>"SELECT id, CONCAT(name,' (',username,')') AS label FROM #__users",
            'tournament'=>"SELECT id, title AS label,event_date FROM #__matemate_tournaments",
            'series'=>'SELECT id,title AS label FROM #__matemate_series',
            'venue'=>"SELECT id,CONCAT_WS(' · ',name,city,room) AS label FROM #__matemate_venues",
            'player'=>"SELECT id,CONCAT_WS(' ',last_name,first_name,club) AS label FROM #__matemate_players",
            'team'=>"SELECT id,title AS label FROM #__matemate_club_records WHERE kind='team'",
            'season'=>"SELECT id,title AS label FROM #__matemate_club_records WHERE kind='season'",
            'calendar'=>'SELECT id,title AS label FROM #__matemate_calendar',
        ] as $key=>$query) {
            $choices[$key]=[];
            $seen=[];
            foreach ($db->setQuery($query.' ORDER BY label,'.($key==='tournament'?'event_date,':'').'1')->loadObjectList() as $row) {
                $label=(string)$row->label;
                if ($key==='tournament' && isset($row->event_date)) $label.=' · '.DisplayDate::compact($row->event_date);
                $seen[$label]=($seen[$label]??0)+1;
                $choices[$key][(int)$row->id]=$label.($seen[$label]>1?' ('.$seen[$label].')':'');
            }
        }
        return $choices;
    }
    private static function form(string $section,string $pane,string $revision,string $op): string
    {
        $html='<form method="post" class="mb-3">'.HTMLHelper::_('form.token');
        foreach (['return_view'=>'rights','section'=>$section,'pane'=>$pane,'revision'=>$revision,'operation'=>$op] as $key=>$value) {
            $html.='<input type="hidden" name="'.$key.'" value="'.self::h($value).'">';
        }
        return $html;
    }
    private static function submit(string $title,bool $confirm=false): string
    {
        return ($confirm?'<label class="me-2"><input required type="checkbox" name="confirm" value="1"> '.self::t('Bestätigen','Confirm').'</label>':'')
            .'<button class="btn '.($confirm?'btn-danger':'btn-primary').'" name="matemate_task" value="rights_save">'.$title.'</button></form>';
    }
    private static function link(string $title,string $section,string $pane='',string $extra='',bool $active=false): string
    {
        $url='index.php?option=com_matemate&view=rights&section='.$section.'&pane='.$pane.$extra;
        return '<a '.($active?'aria-current="page" ':'').'href="'.self::h(Route::_($url,false)).'">'.$title.'</a>';
    }

    /** Restrict Joomla's own configuration form to the fieldsets delegated here. */
    private static function config(object $user,string $section): Form
    {
        $xml=simplexml_load_file(__DIR__.'/../../config.xml');
        $groups=match($section){
            'club'=>Rights::allows($user,'N03')?['branding']:[],
            'events'=>Rights::allows($user,'N04')?['age_classes']:[],
            'ratings'=>['initial_tandem','initial_chess960','modern_ratings'],
            default=>[],
        };
        $form=new Form('com_matemate.parameters',['control'=>'settings']);
        $form->setDatabase(MateMateService::db());
        $content='<form>';
        foreach ($xml->fieldset as $set) {
            if (in_array((string)$set['name'],$groups,true)) $content.=$set->asXML();
        }
        $form->load($content.'</form>');
        return $form;
    }
    private static function updateSettings(array $params,object $user,object $post,string $section): array
    {
        if ($section==='general') {
            TaskRights::demand($user,'H24');
            $params['calendar_tab']=$post->getInt('calendar_tab')?1:0;
        } elseif ($section==='events' && $post->getCmd('operation')==='youth') {
            $values=$params['youth_defaults']??[];
            foreach (['age_group'=>'N04','rating_mode'=>'N05','private'=>'N06','group_name'=>'N07'] as $key=>$right) {
                if (!Rights::allows($user,$right,['area'=>1])) continue;
                $value=trim($post->getString($key,''));
                if ($value==='') unset($values[$key]);
                else {
                    if (!match($key) {
                        'age_group'=>ctype_digit($value) && (int)$value<=120,
                        'rating_mode'=>$value==='unrated',
                        'private'=>$value==='1',
                        'group_name'=>mb_strlen($value)<=80,
                    }) throw new \InvalidArgumentException();
                    $values[$key]=$value;
                }
            }
            $params['youth_defaults']=$values;
        } else {
            $form=self::config($user,$section);
            $posted=$post->get('settings',[],'array');
            $data=$form->filter($posted);
            if (!$data || !$form->validate($data)) throw new \InvalidArgumentException();
            foreach ($data as $key=>$value) {
                if (array_key_exists($key,$posted)) $params[$key]=$value;
            }
        }
        return $params;
    }

    public static function save(object $user,object $post): void
    {
        $section=$post->getCmd('section');
        if (!Session::checkToken('post') || !isset(self::sections($user)[$section])) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        $raw=self::raw();
        if (!hash_equals(hash('sha256',$raw),$post->getString('revision'))) throw new \RuntimeException(self::t('Bitte neu laden.','Please reload.'));
        $params=json_decode($raw?:'{}',true,64,JSON_THROW_ON_ERROR);
        try {
            if ($section!=='rights') {
                $params=self::updateSettings($params,$user,$post,$section);
            } else {
                $op=$post->getCmd('operation');
                $draft=RightsDraft::start($params);
                if ($op==='linkAccount' || $op==='unlinkAccount') {
                    if ($post->getInt('confirm')!==1) throw new \InvalidArgumentException();
                    self::changeAccount($user,$post,self::choices($draft));
                } elseif ($op==='activate' || $op==='restore') {
                    if (!$post->getInt('confirm')) throw new \InvalidArgumentException();
                    $state=$op==='activate' && isset($params['rights_draft']) ? $draft : ($op==='restore'?($params['rights_previous']??null):null);
                    if (!$state) throw new \InvalidArgumentException();
                    if ($op==='activate') {
                        RightsDraft::validate($state,self::choices($state));
                        $ticket=Factory::getApplication()->getSession()->get('matemate.review');
                        if ($ticket!==hash('sha256',$user->id.'|'.$raw)) throw new \InvalidArgumentException();
                    }
                    $params['rights_previous']=['bindings'=>$params['rights_bindings']??null,'policy'=>$params['rights_policy']??[]];
                    if ($state['bindings']===null) unset($params['rights_bindings']);
                    else $params['rights_bindings']=$state['bindings'];
                    $params['rights_policy']=$state['policy'];
                    unset($params['rights_draft']);
                } else {
                    $params['rights_draft']=RightsDraft::edit($draft,$post,self::choices($draft));
                }
            }
        } catch (\Throwable) {
            throw new \RuntimeException(self::t('Eingaben, Zuordnungen und Bestätigung prüfen. Keine Änderung.','Check inputs, assignments and confirmation. No changes made.'));
        }
        $db=MateMateService::db();
        $updated=json_encode((object)$params,JSON_THROW_ON_ERROR);
        if ($updated!==$raw) {
            $db->setQuery('UPDATE #__extensions SET params='.$db->quote($updated).self::WHERE.' AND BINARY params='.$db->quote($raw))->execute();
            if (!$db->getAffectedRows()) throw new \RuntimeException(self::t('Bitte neu laden.','Please reload.'));
            Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
                ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
        }
        Factory::getApplication()->enqueueMessage(self::t('Gespeichert.','Saved.'));
    }

    private static function settings(object $user,string $section,array $params,string $revision): string
    {
        $save=self::t('Änderungen speichern','Save changes');
        $html='';
        if ($section==='system') {
            return '<p>PHP '.PHP_VERSION.' · Joomla '.JVERSION.'</p><a href="'.self::h(Route::_('index.php?option=com_config&view=component&component=com_matemate',false)).'">'
                .self::t('Erweiterte Joomla-Konfiguration','Advanced Joomla configuration').'</a>';
        }
        if ($section==='updates') {
            return '<a class="btn btn-primary" href="'.self::h(Route::_('index.php?option=com_matemate&view=dashboard',false)).'">'
                .self::t('Updatekanal und Prüfungen öffnen','Open update channel and checks').'</a>';
        }
        if ($section==='general') {
            $html='<p>'.self::t('Rechteverwaltung','Access control').' · '.(Rights::central()?'MateMate 1.1':(Rights::configured()?'RC1':'Joomla')).'</p>';
            if (Rights::allows($user,'H24')) $html.=self::form($section,'',$revision,'settings')
                .'<label class="d-block mb-2"><input type="checkbox" name="calendar_tab" value="1" '.(($params['calendar_tab']??1)?'checked':'').'> '
                .self::t('Kalender im Frontend anzeigen','Show calendar tab on the site').'</label>'.self::submit($save);
            return $html;
        }
        $form=self::config($user,$section);
        $form->bind($params);
        if ($form->getFieldsets()) {
            $html.=self::form($section,'',$revision,'settings');
            foreach ($form->getFieldsets() as $set) {
                $html.='<fieldset><legend>'.Text::_($set->label).'</legend>'.$form->renderFieldset($set->name).'</fieldset>';
            }
            $html.=self::submit($save);
        }
        if ($section==='events' && Rights::allows($user,'N04',['area'=>1])) {
            $values=$params['youth_defaults']??[];
            $html.=self::form($section,'',$revision,'youth').'<h3>'.self::t('Jugendbereich','Youth section').'</h3><p>'
                .self::t('Leere Werte übernehmen die Vereinsvorgaben. Der Gruppenvorschlag ändert keine Mitgliedschaften.',
                'Empty values inherit club defaults. Group proposals do not change memberships.').'</p>'
                .'<label>'.Text::_('COM_MATEMATE_AGE_GROUP').' <input type="number" min="0" max="120" name="age_group" placeholder="'.(int)($params['age_group']??0).'" value="'.self::h((string)($values['age_group']??'')).'"></label>';
            foreach (['N05'=>['rating_mode','unrated','Ohne Wertung','Unrated'],'N06'=>['private','1','Intern halten','Keep private']] as $right=>[$key,$value,$de,$en]) {
                if (Rights::allows($user,$right,['area'=>1])) $html.='<label class="d-block"><input type="checkbox" name="'.$key.'" value="'.$value.'" '.(!empty($values[$key])?'checked':'').'> '.self::t($de,$en).'</label>';
            }
            if (Rights::allows($user,'N07',['area'=>1])) $html.='<label class="d-block mb-2">'.self::t('Gruppe vorschlagen','Propose a group').' <input name="group_name" maxlength="80" value="'.self::h($values['group_name']??'').'"></label>';
            $html.=self::submit($save);
        }
        return $html;
    }

    private static function select(string $key,array $options,array $selected=[],bool $multiple=false,string $name='',bool $required=false): string
    {
        $title=self::t(...self::LABELS[$key]);
        $html='<div class="mb-2" data-lookup><label>'.$title.' · '.self::t('Suche','Search')
            .'<input type="search" class="form-control" autocomplete="off"></label> <select aria-label="'.$title.'" class="form-select" name="'.($name?:$key)
            .($multiple?'[]" multiple size="5"':'"').($required?' required':'').'>';
        if (!$multiple) $html.='<option value="">—</option>';
        foreach ($options as $id=>$option) {
            $html.='<option value="'.$id.'" '.(in_array($id,$selected,true)?'selected':'').'>'.self::h($option).'</option>';
        }
        return $html.'</select></div>';
    }

    private static function assignments(string $pane,array $draft,array $choices,string $revision,int $index,bool $pending=false): string
    {
        $target=$pane==='users'?'user':'group';
        $roles=self::roles($draft);
        unset($roles[1]);
        $row=$draft['bindings'][$index]??[];
        if (!isset($row[$target])) { $row=[]; $index=-1; }
        $unknown=self::t('Zuordnung unbekannt – bitte prüfen','Unknown assignment – please review');
        $html='<div class="table-responsive"><table class="table"><tbody>';
        foreach ($draft['bindings'] as $i=>$entry) {
            if (($pending && $index===$i) || !isset($entry[$target])) continue;
            $html.='<tr><th>'.self::h($choices[$target][$entry[$target]]??$unknown).'</th><td>'.self::h($roles[$entry['role']]??$unknown);
            foreach ([...RightsDraft::OBJECTS,'omit'] as $key) {
                if (empty($entry[$key])) continue;
                $html.='<br>'.self::t(...self::LABELS[$key]).' · '.self::h(implode(', ',array_map(static fn($v)=>$key==='omit'?$v:($choices[$key][$v]??$unknown),$entry[$key])));
            }
            if (!empty($entry['delegate'])) $html.='<br>E14 · '.self::t('Delegiert','Delegated');
            $html.='</td><td>'.self::link(self::t('Bearbeiten','Edit'),'rights',$pane,'&assignment='.$i)
                .self::form('rights',$pane,$revision,'remove').'<input type="hidden" name="assignment" value="'.$i.'">'.self::submit(self::t('Entfernen','Remove'),true).'</td></tr>';
        }
        $html.='</tbody></table></div><h3>'.($row?self::t('Zuordnung ändern','Edit assignment'):self::t('Zuordnung hinzufügen','Add assignment')).'</h3>';
        if ($row) $html.=self::link(self::t('Neue Zuordnung','New assignment'),'rights',$pane);
        $html.=self::form('rights',$pane,$revision,'assign').'<input type="hidden" name="assignment" value="'.($pending?-1:$index).'">'
            .self::select($target,$choices[$target],[$row[$target]??0],false,'subject',true)
            .self::select('role',$roles,[$row['role']??0],false,'role',true)
            .'<label data-scope="delegate"><input type="checkbox" name="delegate" value="1" '.(!empty($row['delegate'])?'checked':'').'> E14 · '.self::t('Rundenabschluss delegieren','Delegate round completion').'</label>';
        $fields=[];
        foreach ($roles as $id=>$name) {
            $local=$draft['policy']['roles'][$id]??[];
            $base=$local['base']??$id;
            $fields[$id]=match($base) {
                5=>['area','tournament','player','series','venue','calendar'],
                6=>['area','tournament','calendar'],
                7=>['tournament','player','calendar'],
                8=>['tournament','player','delegate'],
                9=>['team','season'],
                10=>['player','calendar','tournament'],
                11=>['tournament'],
                default=>[],
            };
            foreach ($local['changes']??[] as $code=>$scope) {
                if ($scope==='A') $fields[$id][]=match($code[0]){
                    'B'=>'player','G'=>'series','H'=>'calendar','I'=>'venue',default=>'tournament'
                };
            }
        }
        $html.='<div class="row" data-scopes="'.self::h(json_encode($fields,JSON_THROW_ON_ERROR)).'">'
            .'<p data-scope="team">'.self::t('Mannschaft und Saison zusammen auswählen oder beide frei lassen, um die Anlage eigener Mannschaften zu erlauben.',
                'Select a team and season together or leave both blank to allow creating a team.').'</p>';
        $choices['omit']=[];
        foreach (Rights::matrix() as $code=>$task) {
            if (!$task['planned'] || in_array($code,$row['omit']??[],true)) $choices['omit'][$code]=$code.' · '.self::task($code);
        }
        foreach ([...RightsDraft::OBJECTS,'omit'] as $key) {
            foreach ($row[$key]??[] as $id) $choices[$key][$id]??=$unknown;
            $single=in_array($key,['team','season'],true);
            $control=self::select($key,$choices[$key],$row[$key]??[],!$single,$single?$key.'[]':$key);
            if ($key==='omit') $html.='<details data-scope="omit" '.(!empty($row['omit'])?'open':'').'><summary>'.self::t('Erweiterte Einschränkungen','Advanced restrictions').'</summary>'.$control.'</details>';
            else $html.='<div class="col-md-6" data-scope="'.$key.'">'.$control.'</div>';
        }
        return $html.'</div><input type="hidden" name="complete" value="1">'.self::previewButton().self::submit(self::t('Entwurf speichern','Save draft'));
    }

    /** The component write mutex also serializes leadership, merge and deletion. */
    private static function changeAccount(object $actor,object $post,array $choices): void
    {
        $db=MateMateService::db();
        $table='#__matemate_club_records';
        $audit=['by'=>(int)$actor->id,'at'=>gmdate('c')];
        $user=$post->getInt('account');
        $player=$post->getInt('profile');
        $add=$post->getCmd('operation')==='linkAccount';
        foreach ($db->setQuery("SELECT * FROM $table WHERE kind IN ('account','entry')")->loadAssocList() as $row) {
            $data=json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR);
            if ($row['kind']==='account') {
                if (!empty($data['revoked'])) continue;
                if (!$add && hash_equals($row['uuid'],$post->getString('record'))) {
                    $data['revoked']=$audit;
                    $update=(object)['id'=>$row['id'],'revision'=>$row['revision']+1,'payload'=>json_encode($data,JSON_THROW_ON_ERROR)];
                    if (!$db->updateObject($table,$update,'id')) throw new \RuntimeException();
                    return;
                }
                if ($add && ($data['user']===$user || $data['player']===$player)) throw new \InvalidArgumentException();
            } elseif ($add && $data['stage']!=='closed') {
                foreach ($data['leaders']??[] as $l) {
                    if (!empty($l['revoked'])) continue;
                    foreach ($l['accounts']??[] as $role=>$uid) {
                        if (($uid===$user)!==($l[$role]===$player)) throw new \InvalidArgumentException();
                    }
                }
            }
        }
        if (!$add || !isset($choices['user'][$user],$choices['player'][$player])) throw new \InvalidArgumentException();
        $row=(object)['kind'=>'account','title'=>'','revision'=>1,'payload'=>json_encode(compact('user','player')+$audit,JSON_THROW_ON_ERROR)];
        if (!$db->insertObject($table,$row)) throw new \RuntimeException();
    }

    private static function accounts(array $choices,string $revision): string
    {
        $html='<p>'.self::t('Verknüpfungen gelten sofort und erteilen keine Rechte. Für Korrekturen zuerst lösen. Mannschaftsernennungen bleiben separat bestehen.',
            'Links take effect immediately without granting permissions. Unlink before correcting. Team appointments remain separate.').'</p>';
        $history='';
        $rows=MateMateService::db()->setQuery("SELECT payload,uuid FROM #__matemate_club_records WHERE kind='account' ORDER BY id DESC")->loadAssocList();
        foreach ($rows as $record) {
            $link=json_decode($record['payload'],true,64,JSON_THROW_ON_ERROR);
            $who=static fn($uid)=>$choices['user'][$uid]??'#'.$uid;
            $log=static fn($item)=>self::h($who($item['by']).' · '.$item['at']);
            $label=self::h($who($link['user']).' ↔ '.($choices['player'][$link['player']]??'#'.$link['player']));
            if (!empty($link['revoked'])) {
                $history.='<p>'.$label.' · '.$log($link).' → '.$log($link['revoked']).'</p>';
                continue;
            }
            $html.='<p><strong>'.$label.'</strong> · '.$log($link).'</p>'.self::form('rights','accounts',$revision,'unlinkAccount')
                .'<input type="hidden" name="record" value="'.self::h($record['uuid']).'">'.self::submit(self::t('Verknüpfung lösen','Unlink'),true);
        }
        return $html.self::form('rights','accounts',$revision,'linkAccount')
            .self::select('user',$choices['user'],[],false,'account',true).self::select('player',$choices['player'],[],false,'profile',true)
            .self::submit(self::t('Konto verknüpfen','Link account'),true)
            .'<details><summary>'.self::t('Gelöste Verknüpfungen','Removed links').'</summary>'.$history.'</details>';
    }

    private static function previewButton(): string
    {
        return '<button class="btn btn-secondary me-2" name="rights_preview" value="1">'.self::t('Vorschau ohne Speichern','Preview without saving').'</button>';
    }

    private static function matrix(array $draft,string $revision,int $role): string
    {
        $roles=self::roles($draft);
        if (!isset($roles[$role])) $role=3;
        $local=$draft['policy']['roles'][$role]??[];
        $base=$local['base']??$role;
        $html='<form method="get"><input type="hidden" name="option" value="com_matemate"><input type="hidden" name="view" value="rights"><input type="hidden" name="section" value="rights"><input type="hidden" name="pane" value="matrix">'
            .self::select('role',$roles,[$role]).'<button class="btn btn-secondary">'.self::t('Rolle laden','Load role').'</button></form><hr><h3>'.self::h($roles[$role]).'</h3>'
            .self::form('rights','matrix',$revision,'matrix').'<input type="hidden" name="role" value="'.$role.'">'
            .'<div data-matrix><label>'.self::t('Aufgabe suchen','Find task').' <input type="search" data-task-search></label> <label>'.self::t('Bereich','Area').' <select data-area><option value="">'.self::t('Alle','All').'</option>';
        foreach (array_unique(array_column(Rights::matrix(),'area')) as $area) $html.='<option>'.self::h(self::area($area)).'</option>';
        $html.='</select></label> <label><input type="checkbox" data-granted> '.self::t('Nur erteilte Rechte','Granted only').'</label> <label><input type="checkbox" data-changed> '.self::t('Nur Änderungen','Changes only').'</label>'
            .'<div class="table-responsive"><table class="table"><thead><tr><th>'.self::t('Aufgabe','Task').'</th><th>'.self::t('Werkseinstellung','Factory default').'</th><th>'.self::t('Entwurf','Draft').'</th></tr></thead><tbody>';
        $labels=self::t('Gesperrt|Global|Öffentlich|Intern|Zugewiesen|Jugend|Eigener Entwurf|Mannschaft|Spielerimport',
            'No grant|Global|Public|Internal|Assigned|Youth|Own draft|Team|Player import');
        $labels=array_combine(str_split('-+PIAJETS'),explode('|',$labels));
        foreach (Rights::matrix() as $code=>$row) {
            if ($row['planned'] && $code[0]==='O') continue;
            $default=$row['roles'][$base];
            $actual=$local['changes'][$code]??$default;
            $html.='<tr data-section="'.self::h(self::area($row['area'])).'" data-default="'.$default.'"><th scope="row">'.$code.' · '.self::h(self::task($code)).'</th><td>'.$labels[$default].'</td><td>';
            if ($row['planned']) $html.=self::t('Geplant','Planned');
            else {
                $html.='<select class="form-select" name="grant['.$code.']" aria-label="'.$code.'" '.($role===1?'disabled':'').'>';
                foreach (RightsDraft::scopes($base,$code) as $scope) $html.='<option value="'.$scope.'" '.($actual===$scope?'selected':'').'>'.$labels[$scope].'</option>';
                $html.='</select>';
            }
            $html.='</td></tr>';
        }
        $html.='</tbody></table></div></div>';
        if ($role===1) return $html.'</form>';
        return $html.self::previewButton().self::submit(self::t('Entwurf speichern','Save draft'))
            .self::form('rights','matrix',$revision,'reset').'<input type="hidden" name="role" value="'.$role.'">'.self::submit(self::t('Rolle im Entwurf zurücksetzen','Reset role in draft'),true);
    }

    private static function sources(array $sources,array $choices): string
    {
        if (!$sources) return self::t('Gesperrt · Auftrag, Bereich oder Voraussetzung fehlt','Blocked · missing assignment, scope or prerequisite');
        return self::h(implode(', ',array_map(static function ($source) use ($choices) {
            if (str_starts_with($source,'@')) return self::t('Direkt','Direct').substr($source,1);
            if (str_starts_with($source,'~')) return self::t('Automatisch','Automatic').substr($source,1);
            if (preg_match('/^#(\d+)(.*)$/u',$source,$match)) {
                return self::t('Gruppe','Group').' '.($choices['group'][$match[1]]??'—').$match[2];
            }
            return $source;
        },$sources)));
    }
    private static function effective(array $draft,array $choices,object $query,int $default): string
    {
        $uid=$query->getInt('account',$default);
        if (!isset($choices['user'][$uid])) $uid=$default;
        $subject=Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($uid);
        $html='<form method="get"><input type="hidden" name="option" value="com_matemate"><input type="hidden" name="view" value="rights"><input type="hidden" name="section" value="rights"><input type="hidden" name="pane" value="effective">'
            .self::select('user',$choices['user'],[$uid],false,'account',true).'<div class="row">';
        $context=[];
        foreach (RightsDraft::OBJECTS as $key) {
            $initial=$query->get($key,[],'array');
            $id=$query->getInt('check_'.$key,is_array($initial) && count($initial)===1?(int)($initial[0]??0):0);
            if (isset($choices[$key][$id])) $context[$key]=$id;
            $html.='<div class="col-md-4">'.self::select($key,$choices[$key],[$id],false,'check_'.$key).'</div>';
        }
        $html.='</div><label><input type="checkbox" name="own" value="1" '.($query->getInt('own')?'checked':'').'> '.self::t('Eigener Entwurf','Own draft').'</label> '
            .'<button class="btn btn-primary">'.self::t('Prüfen','Check').'</button></form>';
        if (isset($context['team'])) {
            // Derive youth from the actual team. Selecting Youth in the form cannot promote an adult team.
            $payload=MateMateService::db()->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='team' AND id=".$context['team'])->loadResult();
            unset($context['area']);
            if (!empty(json_decode((string)$payload,true)['youth'])) $context['area']=1;
        }
        if ($query->getInt('own')) $context+=['draft'=>true,'owner'=>$uid];
        if (isset($context['player'])) $context['import']='player';
        $groups=array_intersect_key($choices['group'],array_flip($subject->getAuthorisedGroups()));
        $html.='<h3>'.self::h($choices['user'][$uid]).'</h3><p>'.self::t('Gruppen einschließlich Vererbung','Groups including inherited membership').' · '.self::h(implode(', ',$groups)).'</p>';
        foreach (['core.login.admin','core.manage','core.admin','core.create','core.edit','core.delete','matemate.run','matemate.organize','matemate.report','matemate.correct','matemate.pair'] as $action) {
            $ok=$subject->authorise($action,$action==='core.login.admin'?'root.1':'com_matemate');
            $html.='<code>'.$action.' '.($ok?'✓':(Rights::denied($subject,$action)?self::t('verweigert','denied'):'—')).'</code> ';
        }
        $html.='<p>'.self::t('Alle ausgewählten Objekte müssen zum selben Auftrag gehören. Der Objektstatus kann die Ausführung zusätzlich verhindern.','All selected objects must belong to the same assignment. Object status may further restrict execution.').'</p>'
            .'<div class="table-responsive"><table class="table"><thead><tr><th>'.self::t('Aufgabe','Task').'</th><th>'.self::t('Aktuell','Current').'</th><th>'.self::t('Entwurf','Draft').'</th></tr></thead><tbody>';
        foreach (Rights::matrix() as $code=>$row) {
            if ($row['planned']) continue;
            $before=Rights::sources($subject,$code,$context);
            $after=Rights::sources($subject,$code,$context,$draft['bindings'],$draft['policy']);
            $reason=self::sources($after,$choices);
            if (!$after && ($action=Rights::veto($code)) && Rights::denied($subject,$action)) $reason='Joomla · '.$action.' '.self::t('verweigert','denied');
            if ($code==='A04' && !$subject->authorise('core.manage','com_matemate')) $reason='Joomla · core.manage';
            $html.='<tr><th>'.$code.' · '.self::h(self::task($code)).'</th><td>'.self::sources($before,$choices).'</td><td>'
                .($before && !$after?'<strong>'.self::t('Entfällt','Lost').'</strong> · ':'').$reason.'</td></tr>';
        }
        return $html.'</tbody></table></div>';
    }

    private static function impact(array $draft,array $choices): string
    {
        $factory=Factory::getContainer()->get(UserFactoryInterface::class);
        $html='<h3>'.self::t('Auswirkungen auf Konten','Impact on accounts').'</h3>';
        $old=Rights::bindings();
        $policy=Rights::policy();
        foreach ($choices['user'] as $uid=>$label) {
            $subject=$factory->loadUserById($uid);
            $contexts=[''=>[]];
            foreach (array_merge($old??[],$draft['bindings'],Rights::appointments($uid)) as $row) {
                if (($row['user']??0)!==$uid && !in_array($row['group']??0,$subject->getAuthorisedGroups())) continue;
                if (isset($row['team'][0],$row['season'][0])) {
                    $pair=['team'=>$row['team'][0],'season'=>$row['season'][0]];
                    $contexts['team'.$pair['team'].'/'.$pair['season']]=$pair;
                }
                foreach (RightsDraft::OBJECTS as $key) {
                    foreach ($row[$key]??[] as $id) $contexts[$key.$id]=[$key=>$id];
                }
            }
            $lost=$added=[];
            foreach ($contexts as $context) {
                foreach (Rights::matrix() as $code=>$row) {
                    if ($row['planned']) continue;
                    $before=(bool)Rights::sources($subject,$code,$context,$old,$policy);
                    $after=(bool)Rights::sources($subject,$code,$context,$draft['bindings'],$draft['policy']);
                    if ($before && !$after) $lost[$code]=$code;
                    if (!$before && $after) $added[$code]=$code;
                }
            }
            $html.='<details><summary>'.self::h($label).' · '.self::t('Entfällt','Lost').' '.count($lost).' · '.self::t('Neu','Added').' '.count($added).'</summary>'
                .'<p>− '.implode(', ',$lost).'</p><p>+ '.implode(', ',$added).'</p>'
                .self::link(self::t('Details prüfen','Review details'),'rights','effective','&account='.$uid).'</details>';
        }
        return $html;
    }

    public static function render(object $user): string
    {
        $sections=self::sections($user);
        if (!$sections) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        $app=Factory::getApplication();
        $input=$app->getInput();
        $section=$input->getCmd('section','rights');
        if (!isset($sections[$section])) $section=array_key_first($sections);
        $html='<section data-mm-settings><nav class="mm-tabs">';
        foreach ($sections as $name=>$title) $html.=self::link($title,$name,'','',$section===$name);
        $html.='</nav><h2>'.$sections[$section].'</h2>';
        $raw=self::raw();
        $revision=hash('sha256',$raw);
        $params=json_decode($raw?:'{}',true,64,JSON_THROW_ON_ERROR);
        if ($section!=='rights') return $html.self::settings($user,$section,$params,$revision).'</section>';
        $pane=$input->getCmd('pane','roles');
        if (!isset(self::PANES[$pane])) $pane='roles';
        $draft=RightsDraft::start($params);
        $choices=self::choices($draft);
        $index=$input->getInt('assignment',-1);
        $html.='<nav class="mm-tabs">';
        foreach (self::PANES as $name=>$titles) $html.=self::link(self::t(...$titles),'rights',$name,'',$pane===$name);
        $html.='</nav><p role="status"><strong>'.self::t('Aktiv','Active').' · '.(Rights::central()?'MateMate 1.1':(Rights::configured()?'RC1':'Joomla'))
            .(isset($params['rights_draft'])?self::t(' · Entwurf vorhanden, Aktivierung erforderlich',' · Draft pending, activation required'):'').'</strong> · '
            .self::t('Änderungen bleiben bis zur Aktivierung im Entwurf. Joomla-Mitgliedschaften bleiben erhalten.','Changes stay in draft until activation. Joomla memberships remain unchanged.').'</p>';
        $html.='<p class="form-text">'.self::t(
            'Vor-Ort-Anmeldung im zugewiesenen Turnier: D13 und B03 erlauben die Katalogsuche. Für Übernahme und Anmeldung werden zusätzlich D14 und D02 benötigt.',
            'On-site registration in an assigned tournament: D13 and B03 allow catalogue searches. Import and registration also require D14 and D02.'
        ).'</p>';
        $html.='<p class="form-text">'.self::t(
            'Mitgliederkartei P01–P17. Für Jugendwart Jugendbereich und Personen zuordnen, für Trainer die Personen. Mannschaftsführer benötigen die richtige Saison und den freigegebenen Kader. Für Sicherungen gelten zusätzliche Leserechte.',
            'Member directory P01–P17. Assign youth officers to the youth area and specific players, and coaches to specific players. Captains require the correct season and an approved roster. Backups also require read permissions.'
        ).'</p>';
        $pending=false;
        $preview=$input->post->getInt('rights_preview');
        if ($preview) {
            if (!Session::checkToken('post')) throw new \RuntimeException('CSRF',403);
            try {
                if (!hash_equals($revision,$input->post->getString('revision'))) throw new \InvalidArgumentException();
                $draft=RightsDraft::edit($draft,$input->post,$choices);
                if ($index===-1 && $input->post->getCmd('operation')==='assign') { $pending=true; $index=array_key_last($draft['bindings']); }
                $uid=$draft['bindings'][$index]['user']??(int)$user->id;
                $html.='<details open><summary>'.self::t('Nicht gespeicherte Vorschau','Unsaved preview').'</summary>'.self::impact($draft,$choices)
                    .self::effective($draft,$choices,$input->post,$uid).'</details>';
            } catch (\Throwable) {
                return $html.'<p role="alert">'.self::t('Eingaben prüfen und neu laden.','Check inputs and reload.').'</p></section>';
            }
        }
        if ($pane==='roles') {
            $roles=self::roles($draft);
            $html.='<ul>';
            foreach ($roles as $id=>$name) {
                $html.='<li>'.self::link(self::h($name),'rights','matrix','&role='.$id).' · '.count($draft['policy']['roles'][$id]['changes']??[]).' '.self::t('Änderungen','changes').'</li>';
            }
            unset($roles[1]);
            $html.='</ul>'.self::form('rights',$pane,$revision,'clone').self::select('role',$roles,[],false,'role',true)
                .'<label class="d-block mb-2">'.self::t('Neue Rollenvorlage','New role template').' <input name="name" maxlength="80" required></label>'.self::submit(self::t('Als Entwurf kopieren','Copy as draft'));
            if (isset($params['rights_previous'])) {
                $html.=self::form('rights',$pane,$revision,'restore').self::submit(self::t('Vorigen Zustand wiederherstellen und Entwurf verwerfen','Restore previous state and discard draft'),true);
            }
        } elseif ($pane==='matrix') $html.=self::matrix($draft,$revision,$input->getInt('role',3));
        elseif ($pane==='effective') $html.=self::effective($draft,$choices,$input,(int)$user->id);
        elseif ($pane==='accounts') $html.=self::accounts($choices,$revision);
        else $html.=self::assignments($pane,$draft,$choices,$revision,$index,$pending);
        if (!$preview && isset($params['rights_draft'])) {
            if ($input->getInt('review')) {
                try {
                    RightsDraft::validate($draft,$choices);
                    if (!$draft['bindings']) {
                        $html.='<p role="alert">'.self::t('Mit der Aktivierung entfallen alle manuellen Aufträge. Automatische Mannschaftsrechte gesondert prüfen.',
                            'Activation removes all manual assignments. Check automatic team permissions separately.').'</p>';
                    }
                    $html.=self::impact($draft,$choices);
                    $app->getSession()->set('matemate.review',hash('sha256',$user->id.'|'.$raw));
                    $html.=self::form('rights',$pane,$revision,'activate').self::submit(self::t('Für alle Konten aktivieren','Activate for all accounts'),true);
                } catch (\InvalidArgumentException) {
                    $html.='<p role="alert">'.self::t('Aktivierung gesperrt. Leere oder unbekannte Zuordnungen prüfen.','Activation blocked. Check empty or unknown assignments.').'</p>';
                }
            } else $html.=self::link(self::t('Auswirkungen vor Aktivierung prüfen','Review impact before activation'),'rights','roles','&review=1');
        }
        return $html.'</section>';
    }

    private static function roles(array $draft): array
    {
        $names=RightsDraft::roles($draft);
        if (self::t('de','en')==='de') return $names;
        return [1=>'Administrator','Club board','Competition manager','Deputy','Youth officer','Youth representative','Tournament director',
            'Arbiter','Team captain','Coach','Result assistant','Calendar editor','Player manager','Club member','Guest','Treasurer']+$names;
    }
    private static function area(string $name): string
    {
        $areas=['Zugriff'=>'Access','Spieler'=>'Players','Turniere'=>'Tournaments','Teilnehmer'=>'Participants','Durchführung'=>'Play',
            'Beamer'=>'Presentation','Serien'=>'Series','Kalender'=>'Calendar','Orte'=>'Venues','Eröffnungen und Wertungen'=>'Openings and rankings',
            'Dokumente'=>'Documents','Transfer'=>'Transfer','Sicherung'=>'Backup','System'=>'System','Mannschaften'=>'Teams','Mitglieder'=>'Members'];
        return self::t($name,$areas[$name]);
    }
    private static function task(string $code): string
    {
        static $tasks;
        if ($tasks===null) {
            $english=[
                'Public pages|Club content|Manage on site|Open component backend|Dashboard|Internal statistics|Roadmap and version',
                'Public directory|Internal directory|Full names|Birth years|Full dates of birth|Create players|Edit profiles|Activate and deactivate|Delete players|Change public name|Edit external ratings|Set initial internal ratings|View internal rating history|Link DSB and FIDE|Correct or remove links|Update external catalogs|Import catalog players|Import entire clubs|Merge duplicates|Show inactive players',
                'See unpublished tournaments|Create|Edit|Duplicate|Publish or withdraw|Delete planned tournaments|Delete running tournaments|Delete completed tournaments|Change type and format|Time control and rounds|Rules and tie breaks|Rating mode|Assign directors and arbiters|Select venue|Schedule and playing days|Prize categories|Cash and other prizes|Create and edit templates|Delete templates|Publish announcements',
                'Internal participants|Add players|Register players on site|Remove participants|Confirm attendance|Late entries|Pause and resume|Record withdrawal|Replace players|Form teams|Adjust seed ratings|Change starting numbers|Search local DSB and FIDE catalogs at a tournament|Import catalog players at a tournament',
                'Start|Pair automatically|Pair manually|Change pairings|Publish pairings|Release round|Withdraw round|Enter results|Correct results|Forfeits|Edit byes|Adjust points|Undo adjustments|Complete round (arbiters require delegation)|Finish tournament|Commit ratings|Confirm prizes|Set Chess960 position|Set opening|Internal decision logs|Internal forecasts',
                'Protected view|Switch content|Adjust appearance|Show ratings|Show awards|Show starting position|Save configuration|Change branding',
                'View internal series|Create|Edit|Link or unlink tournaments|Scoring and dropped results|Recalculate|Publish|Finish and archive|Delete open series|Delete completed series',
                'Public events|Internal events|View drafts|Create|Edit|Publish|Withdraw publication|Reschedule|Cancel|Delete|Create recurrences|Change individual occurrences|Edit recurrence|Duplicate|Link tournament|Create tournament from event|Manage categories|Manage team categories|Manage season links|Links and announcements|Edit contacts|Set visibility|Configure subscriptions|Configure display and filters',
                'Select|View venues|Create|Edit|Deactivate and reactivate|Delete|Set home venue|Read internal notes|Edit internal notes',
                'View openings|Create|Edit|Delete|Select for tournament|View ranking templates|Create|Edit|Delete',
                'Public PDFs|Internal participant lists|Seed lists|Pairings|Interim standings|Final standings|Prize lists|Result slips|Cross tables|Attendance|Create announcements|Chess960 positions|Series rankings|Emergency documents|TRF export|Manage PDF templates',
                'Export players|Export all players|Import players|Export tournaments|Import tournaments|Export series|Import series|Export public calendar data|Resolve conflicts|Overwrite data|Import with ratings|Transfer logs',
                'View status|Create backup|Download|Verify|Upload|Restore|Delete|Configure automation|Configure retention|View logs',
                'General settings|Club details|Club branding|Tournament defaults|Rating defaults|Privacy defaults|Prepare groups|Manage permissions|Change logs|Diagnostics|Change update channel|Check readiness|Approve update during tournament|Maintenance',
                'Manage seasons|Assign team lead|View team|Assign players|Prepare line-up|Approve internal line-up|Confirm changes after approval|Plan travel|See shared team contacts|Record availability|View club rankings|Create club rankings|Edit ranking numbers|Set rule profiles|Approve season entry|Create match line-up|Confirm match line-up|See eligible substitutes|Request substitutes|Release players as substitutes|See substitute quotas|Record nominations|Correct substitute appearances|Prepare late entries|Approve late entries|Check eligibility|Approve rule exceptions|Print team documents|Create team|Edit and carry over team|Archive and restore|Delete team|Manage fixtures|Calendar publication|Add match venue',
                'Read membership|Edit membership|Read membership history|Correct membership history|Read playing eligibility|Edit playing eligibility|Read contact details|Edit contact details|Read address|Edit address|Read guardians|Edit guardians|Read dues|Edit dues|Export member data|Erase sensitive member data|Bulk edit members',
            ];
            $tasks=array_combine(array_keys(Rights::matrix()),explode('|',implode('|',$english)));
        }
        return self::t(['F06'=>'Ausgangsstellung anzeigen','O01'=>'Saisons verwalten','O03'=>'Mannschaft einsehen','O04'=>'Spieler zuordnen'][$code]??Rights::matrix()[$code]['name'],$tasks[$code]);
    }
}
