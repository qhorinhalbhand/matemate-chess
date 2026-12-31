<?php
namespace MateMate\Component\MateMate\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\{Archive, ArchiveZip, PlayerTransfer, HistoryTransfer, Rights};

final class DataPanel
{
    private const SESSION = 'com_matemate.archive.preview';
    private const ACL = [
        'create'=>'M02','download'=>'M03','verify'=>'M04','upload'=>'M05',
        'preview'=>'M06','restore'=>'M06','delete'=>'M07',
        'auto'=>'M08','retain'=>'M09',
        'selected'=>'L01','all'=>'L02','import'=>'L03','apply'=>'L03',
        'event'=>'L04','eventcheck'=>'L05','eventsave'=>'L05',
        'series'=>'L06','seriescheck'=>'L07','seriessave'=>'L07',
    ];

    public static function visible(object $user): bool
    {
        foreach (['M01','M10','L12',...self::ACL] as $right) {
            if (Rights::allows($user,$right,['import'=>'player'])) return true;
        }
        return false;
    }

    private static function upload(object $input,int $limit=ArchiveZip::LIMIT): string
    {
        $file = $input->files->get('archive');
        ArchiveZip::check(is_array($file) && $file['error']===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
            && filesize($file['tmp_name'])<=$limit);
        return file_get_contents($file['tmp_name']);
    }

    /** Invoked by DisplayController after Joomla management, token and write-lock checks. */
    public static function execute(object $db, string $op): ?string
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $session = $app->getSession();
        $input = $app->getInput();
        $post = $input->post;
        $id = $post->getInt('copy',0);
        ArchiveZip::check(isset(self::ACL[$op]) && Rights::allows($user,self::ACL[$op]));
        if (in_array($op,['download','all','selected','delete','restore','apply','event','series','eventsave','seriessave'],true)) {
            ArchiveZip::check($post->getInt('confirm')===1);
        }
        $bytes = null;
        switch ($op) {
            case 'auto':
            case 'retain':
                $settings = [];
                if ($op==='auto') {
                    foreach (Archive::TRIGGERS as $name) $settings[$name] = (int)($post->getInt($name)===1);
                    $hours=$post->getInt('hours');
                    ArchiveZip::check(in_array($hours,[0,6,12,24,168],true));
                    $settings['hours']=$hours;
                }
                if ($op==='retain' || Rights::allows($user,'M09')) {
                    $keep = $post->getInt('keep');
                    ArchiveZip::check($keep>=2 && $keep<=10);
                    $settings['keep'] = $keep;
                }
                Archive::atomic($db,static function() use ($db,$settings) {
                    foreach ($settings as $key=>$value) {
                        $db->setQuery('REPLACE INTO #__matemate_archive_policy (setting,amount) VALUES ('.$db->quote($key).','.$value.')')->execute();
                    }
                });
                break;
            case 'create':
                Archive::checkpoint($db,'manual');
                break;
            case 'upload':
                ArchiveZip::check(count(array_filter(Archive::history($db),static fn($item)=>$item['component_version']===\MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo::VERSION))<(int)Archive::policy($db)['keep']);
                Archive::store($db,self::upload($input,ArchiveZip::SNAPSHOT_LIMIT));
                break;
            case 'delete':
                Archive::remove($db,$id);
                break;
            case 'verify':
            case 'download':
                $saved = Archive::load($db,$id);
                if ($op==='verify') Archive::inspect($db,$saved);
                if ($op==='download') $bytes = $saved;
                break;
            case 'selected':
            case 'all':
                $ids = $op==='all' ? null : array_map('intval',$post->get('players',[],'array'));
                $data = PlayerTransfer::select(Archive::rows($db,PlayerTransfer::TABLES),$ids);
                $bytes = ArchiveZip::write($data,'players');
                break;
            case 'event':
            case 'series':
                $kind = $op==='event' ? 'tournaments' : 'series';
                $rows = Archive::rows($db,HistoryTransfer::TABLES);
                $bytes = ArchiveZip::write(HistoryTransfer::select($rows,$kind,$post->getInt('object')),$kind);
                break;
            case 'eventcheck':
            case 'seriescheck':
            case 'eventsave':
            case 'seriessave':
            case 'preview':
            case 'restore':
            case 'import':
            case 'apply':
                $players = in_array($op,['import','apply'],true);
                $history = str_starts_with($op,'event') || str_starts_with($op,'series');
                $kind = str_starts_with($op,'event') ? 'tournaments' : 'series';
                $payload = ($players || $history) ? self::upload($input) : Archive::load($db,$id);
                $data = ($players || $history) ? ArchiveZip::read($payload,$players?'players':$kind) : Archive::inspect($db,$payload);
                $local = Archive::rows($db,$players ? PlayerTransfer::TABLES : Archive::TABLES);
                if (!$players && !$history) {
                    ArchiveZip::check(\MateMate\Component\MateMate\Administrator\Shared\ArchiveSettings::sameAssignments(
                        Rights::bindingsForRestore(), $local, $data
                    ));
                }
                $summary = array_map('count',$data);
                if ($players) {
                    try {
                        $plan=PlayerTransfer::plan($local,$data);
                    } catch (\DomainException $error) {
                        $session->remove(self::SESSION);
                        $app->enqueueMessage(self::l('Identitätskonflikt oder ungültiger Datensatz. UUID, DSB und FIDE an der Quelle abgleichen. Keine Übernahme.','Identity conflict or invalid record. Check UUID, DSB and FIDE at the source. Import stopped.'),'warning');
                        throw $error;
                    }
                    $summary['+']=count($plan);
                }
                if ($history) $summary['+'] = (int)(bool)HistoryTransfer::plan($local,$data,$kind);
                $examples=[];
                if ($players) {
                    $new=array_fill_keys(array_column(array_column($plan,'player'),'uuid'),true);
                    foreach (array_slice($data['players'],0,50) as $person) {
                        $examples[]=trim(($person['first_name']??'').' '.$person['last_name']).' · '
                            .(isset($new[$person['uuid']])?self::l('Neu, inaktiv und verborgen','New, inactive and hidden'):self::l('Unverändert','Unchanged'));
                    }
                } elseif ($history) {
                    foreach (array_slice($data[$kind],0,50) as $event) $examples[]=($event['title']??'').' · '.self::l('Nur Archiv','Archive only');
                }
                $preview = [
                    'actor'=>(int)$user->id,'op'=>$history?($kind==='tournaments'?'eventsave':'seriessave'):($players?'apply':'restore'),'copy'=>$id,
                    'digest'=>hash('sha256',$payload),'state'=>hash('sha256',serialize($local)),
                    'summary'=>$summary,'examples'=>$examples,
                ];
                if ($op!==$preview['op']) {
                    $session->set(self::SESSION,$preview+['expires'=>time()+600]);
                    break;
                }
                $stored = $session->get(self::SESSION,[]);
                $session->remove(self::SESSION);
                ArchiveZip::check(($stored['expires']??0)>=time() && $stored===$preview+['expires'=>$stored['expires']]
                    && $post->getString('digest')===$preview['digest']);
                if ($players) PlayerTransfer::apply($db,$data,$preview['state']);
                elseif ($history) HistoryTransfer::apply($db,$data,$kind,$preview['state']);
                else {
                    $settings=$post->getInt('settings')===1;
                    if ($settings) ArchiveZip::check($user->authorise('core.admin','com_matemate') && Rights::allows($user,'N08'));
                    $rights=$post->getInt('restore_rights')===1;
                    ArchiveZip::check(!$rights || $settings);
                    if ($data['calendar']!==$local['calendar'] || $data['categories']!==$local['categories']) {
                        foreach (['H06','H22','H24'] as $right) ArchiveZip::check(Rights::allows($user,$right));
                    }
                    Archive::restore($db,$data,$preview['state'],$settings,$rights);
                    if ($settings) Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
                        ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
                }
                break;
        }
        $db->setQuery('INSERT INTO #__matemate_archive_log (created,actor,operation) VALUES (UTC_TIMESTAMP(),'
            .(int)$user->id.','.$db->quote($op).')')->execute();
        return $bytes;
    }

    private static function form(object $user, string $op, int $id=0, string $digest='', array $policy=[]): string
    {
        if (!Rights::allows($user,self::ACL[$op])) return '';
        $tab=self::tab($op);
        $label = Text::_('COM_MATEMATE_DATA_'.strtoupper($op));
        $html = '<form class="my-2" method="post" enctype="multipart/form-data">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="return_view" value="data"><input type="hidden" name="tab" value="'.$tab.'"><input type="hidden" name="copy" value="'.$id.'">'
            .'<input type="hidden" name="digest" value="'.$digest.'">';
        if (in_array($op,['upload','import','apply','eventcheck','eventsave','seriescheck','seriessave'],true)) {
            $html .= '<label>'.$label.' <input type="file" name="archive" accept=".zip" required></label> ';
        }
        if ($op==='restore' && Rights::allows($user,'N08')) {
            $html.='<label><input type="checkbox" name="settings" value="1"> '.Text::_('COM_MATEMATE_DATA_SETTINGS').'</label>';
        }
        if ($op==='restore' && Rights::allows($user,'N08')) {
            $html.='<label><input type="checkbox" name="restore_rights" value="1"> '.self::l('Lokale Rollen, Spielerkonten und Mannschaftsrechte wiederherstellen (Einstellungen erforderlich). Ohne Auswahl sind Änderungen an aktiven Verknüpfungen und Ernennungen gesperrt.','Restore local roles, player links and team permissions (requires settings). Otherwise changes to active links and appointments are blocked.').'</label>';
        }
        if (in_array($op,['selected','event','series'],true)) $html.=self::picker($op);
        if ($op==='auto') {
            foreach (Archive::TRIGGERS as $name) {
                $html .= '<label class="d-block"><input type="checkbox" name="'.$name.'" value="1"'.($policy[$name]?' checked':'').'> '
                    .Text::_('COM_MATEMATE_DATA_AUTO_'.strtoupper($name)).'</label>';
            }
        }
        if ($op==='auto') {
            $html.='<label>'.self::l('Zeitplan mit stündlichem Server-Cron','Schedule via hourly server cron').' <select name="hours">';
            foreach ([0,6,12,24,168] as $hours) $html.='<option value="'.$hours.'"'.((int)($policy['hours']??0)===$hours?' selected':'').'>'.($hours?$hours.' h':self::l('Aus','Off')).'</option>';
            $html.='</select></label><p><code>php administrator/components/com_matemate/src/Shared/scheduled.php</code></p>';
        }
        if ($op==='retain'||($op==='auto' && Rights::allows($user,'M09'))) $html .= '<label>'.Text::_('COM_MATEMATE_DATA_RETAIN').' <input type="number" min="2" max="10" name="keep" value="'.(int)$policy['keep'].'" required></label> ';
        if (in_array($op,['download','all','selected','delete','restore','apply','event','series','eventsave','seriessave'],true)) {
            if (in_array($op,['delete','restore'],true)) $html.='<p class="alert alert-warning">'.self::l('Unwiderruflicher Vorgang. Vorher extern sichern.','Irreversible operation. Back up externally first.').'</p>';
            $html .= '<label><input type="checkbox" required name="confirm" value="1"> '.Text::_('COM_MATEMATE_DATA_CONFIRM').'</label> ';
        }
        return $html.'<button type="submit" class="btn '.($op==='delete'?'btn-danger':'btn-primary').'" name="matemate_task" value="data_'.$op.'">'.$label.'</button></form>';
    }

    private static function l(string $de,string $en): string
    {
        return str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')?$de:$en;
    }

    private static function tab(string $op): string
    {
        return match($op) {
            'selected','all','event','series'=>'export',
            'import','apply','eventcheck','eventsave','seriescheck','seriessave'=>'import',
            'auto','retain'=>'automation',
            default=>'backup',
        };
    }

    private static function table(string $rows,string $title): string
    {
        return '<div data-mm-list><label>'.self::l('Suche','Search').' <input type="search" data-mm-search></label> <select data-mm-size aria-label="'.self::l('Pro Seite','Per page').'"><option>10</option><option>25</option><option>50</option><option>100</option></select>'
            .'<table class="table"><thead><tr><th><button type="button" data-mm-sort="0">'.$title.' ↕</button></th></tr></thead><tbody>'.$rows.'</tbody></table><div data-mm-pages aria-live="polite"></div></div>';
    }

    private static function picker(string $op): string
    {
        $db=Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $sql=match($op){
            'selected'=>'SELECT id,first_name,last_name,club FROM #__matemate_players ORDER BY last_name,first_name',
            'event'=>'SELECT id,title,event_date,discipline FROM #__matemate_tournaments ORDER BY event_date DESC',
            'series'=>'SELECT id,title FROM #__matemate_series ORDER BY title',
        };
        $rows='';
        foreach ($db->setQuery($sql)->loadAssocList() as $row) {
            $id=(int)$row['id'];
            unset($row['id']);
            $rows.='<tr><td><label><input '.($op==='selected'?'type="checkbox" name="players[]"':'type="radio" name="object" required')
                .' value="'.$id.'"> '.htmlspecialchars(implode(' · ',array_filter($row))).'</label></td></tr>';
        }
        return self::table($rows,'Name');
    }

    public static function render(object $db): string
    {
        $app=Factory::getApplication();
        $user=$app->getIdentity();
        if (!self::visible($user)) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        $tabs=['export'=>self::l('Exportieren','Export'),'import'=>self::l('Importieren','Import'),
            'backup'=>self::l('Datensicherung','Backups'),'automation'=>self::l('Automatisierung','Automation'),'log'=>Text::_('COM_MATEMATE_DATA_LOG')];
        $sections=array_fill_keys(array_keys($tabs),'');
        foreach (['export'=>['selected','all','event','series'],'import'=>['import','eventcheck','seriescheck']] as $tab=>$ops) {
            $select=$forms='';
            foreach ($ops as $op) {
                if (!Rights::allows($user,self::ACL[$op])) continue;
                $select.='<option value="'.$op.'">'.Text::_('COM_MATEMATE_DATA_'.strtoupper($op)).'</option>';
                $forms.='<div data-mm-kind="'.$op.'">'.self::form($user,$op).'</div>';
            }
            if ($select) $sections[$tab]='<div><select class="form-select" data-mm-types aria-label="'.self::l('Datentyp','Data type').'">'.$select.'</select><p>'
                .($tab==='export'?self::l('Vertraulich. ZIP geschützt aufbewahren.','Confidential. Store ZIP files securely.'):
                self::l('Max. 12 MiB. Neue Spieler bleiben inaktiv und verborgen. Turniere und Serien werden nur als Archiv übernommen. Keine Fortsetzung oder Wertungsänderung.','Max. 12 MiB. New players remain inactive and hidden. Events and series are read-only archives. No continuation or rating changes.'))
                .'</p>'.$forms.'</div>';
        }
        foreach (['tournaments'=>'L05','series'=>'L07'] as $kind=>$right) {
            if (!Rights::allows($user,$right)) continue;
            $query=' FROM #__matemate_history_imports WHERE kind='.$db->quote($kind);
            foreach ($db->setQuery('SELECT id,title,created'.$query.' ORDER BY id DESC')->loadAssocList() as $item) {
                $id=(int)$item['id'];
                $sections['import'].='<p><a href="index.php?option=com_matemate&amp;view=data&amp;tab=import&amp;history='.$id.'">'
                    .htmlspecialchars($item['title'].' · '.$item['created']).' UTC</a></p>';
                if ($app->getInput()->getInt('history')!==$id) continue;
                $payload=$db->setQuery('SELECT payload'.$query.' AND id='.$id)->loadResult();
                foreach (json_decode($payload,true,8,JSON_THROW_ON_ERROR) as $table=>$rows) {
                    if (!$rows) continue;
                    $sections['import'].='<details><summary>'.htmlspecialchars($table).' · '.count($rows).'</summary><pre>'
                        .htmlspecialchars(json_encode($rows,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre></details>';
                }
            }
        }
        $backup=self::form($user,'create').self::form($user,'upload');
        if (Rights::allows($user,'M01')) {
            $backup.='<div class="table-responsive"><table class="table"><thead><tr><th>UTC</th><th>Version</th><th>KiB</th><th>'.self::l('Auslöser','Trigger').'</th><th>Status</th><th>'.self::l('Aktionen','Actions').'</th></tr></thead><tbody>';
            foreach (Archive::history($db) as $id=>$item) {
                $version=$item['component_version'];
                $same=$version===\MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo::VERSION;
                $backup.='<tr><td>'.htmlspecialchars($item['created']).'</td><td>'.htmlspecialchars($version).'</td><td>'.ceil($item['bytes']/1024).'</td><td>'.htmlspecialchars($item['reason']).'</td><td>'
                    .($same?self::l('Lokal · prüfbar','Local · verifiable'):self::l('Andere Version','Different version')).'</td><td>';
                foreach ($same?['verify','download','preview','delete']:['download','delete'] as $op) $backup.=self::form($user,$op,(int)$id);
                $backup.='</td></tr>';
            }
            $backup.='</tbody></table></div>';
        }
        if ($backup) $sections['backup']='<p>'.Text::_('COM_MATEMATE_DATA_WARNING').' '.self::l('Nur auf derselben Installation und Version wiederherstellbar.','Restoration requires this installation and version.').'</p>'.$backup;
        $preview=$app->getSession()->get(self::SESSION,[]);
        if (($preview['expires']??0)>=time() && $preview['actor']===(int)$user->id && Rights::allows($user,self::ACL[$preview['op']])) {
            $summary='<h3>'.Text::_('COM_MATEMATE_DATA_SUMMARY').'</h3><p>'.Text::_('COM_MATEMATE_DATA_'.strtoupper($preview['op'])).'</p><ul>';
            foreach ($preview['summary'] as $table=>$count) if ($count || $table==='+') $summary.='<li>'.htmlspecialchars($table).' · '.(int)$count.'</li>';
            if (!empty($preview['examples'])) {
                $summary.='</ul><h4>'.self::l('Vorschau der ersten 50 Einträge','Preview of the first 50 entries').'</h4><ul>';
                foreach ($preview['examples'] as $example) $summary.='<li>'.htmlspecialchars($example).'</li>';
            }
            $tab=self::tab($preview['op']);
            $sections[$tab]=$summary.'</ul>'.self::form($user,$preview['op'],$preview['copy'],$preview['digest']).$sections[$tab];
        }
        if (Rights::allows($user,'M08') || Rights::allows($user,'M09')) {
            $sections['automation']='<p>'.Text::_('COM_MATEMATE_DATA_WARNING').'</p>'.self::form($user,Rights::allows($user,'M08')?'auto':'retain',0,'',Archive::policy($db));
        }
        $logs=[];
        if (Rights::allows($user,'M10')) $logs=['create','upload','verify','download','preview','delete','restore','auto','retain'];
        if (Rights::allows($user,'L12',['import'=>'player'])) {
            array_push($logs,'apply','import');
            if (Rights::allows($user,'L12')) array_push($logs,'selected','all','event','eventcheck','eventsave','seriescheck','seriessave');
        }
        if ($logs) {
            $rows='';
            $where=implode(',',array_map([$db,'quote'],$logs));
            foreach ($db->setQuery("SELECT l.created,l.operation,u.name FROM #__matemate_archive_log l LEFT JOIN #__users u ON u.id=l.actor WHERE l.operation IN ($where) ORDER BY l.id DESC",0,500)->loadAssocList() as $row) {
                $rows.='<tr><td>'.htmlspecialchars($row['created']).' UTC · '.htmlspecialchars($row['name']??'–').' · '.Text::_('COM_MATEMATE_DATA_'.strtoupper($row['operation'])).' · OK</td></tr>';
            }
            $sections['log']=self::table($rows,'UTC');
        }
        $html='<div data-mm-tabs="'.htmlspecialchars($app->getInput()->getCmd('tab','export')).'"><div class="mm-tabs" role="tablist">';
        foreach (array_filter($sections) as $key=>$body) $html.='<button type="button" role="tab" data-mm-tab="'.$key.'">'.$tabs[$key].'</button>';
        $html.='</div>';
        foreach (array_filter($sections) as $key=>$body) $html.='<section role="tabpanel" data-mm-pane="'.$key.'">'.$body.'</section>';
        return $html.'</div>';
    }
}
