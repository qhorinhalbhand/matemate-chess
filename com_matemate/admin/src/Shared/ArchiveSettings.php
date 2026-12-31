<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Only local, authenticated snapshots may reach this code. Never replace shared files. */
final class ArchiveSettings
{
    private const WHERE=" WHERE type='component' AND element='com_matemate'";
    private const LOGOS=['screen_logo','organizer_logo'];

    private static function fields(): array
    {
        $fields=['nav_mode'=>true,'nav_items'=>true,'tabs_mode'=>true,'tabs_items'=>true,'pdf_mb'=>true,'members_enabled'=>true,'calendar_tab'=>true,'date_format'=>true,'calendar_timezone'=>true];
        $xml=simplexml_load_file(__DIR__.'/../../config.xml');
        if (!$xml) throw new \RuntimeException('config.xml');
        foreach ($xml->fieldset as $group) {
            if (!in_array((string)$group['name'],['branding','age_classes','initial_tandem','initial_chess960','modern_ratings'],true)) continue;
            foreach ($group->field as $field) $fields[(string)$field['name']]=true;
        }
        return $fields;
    }

    public static function select(array $params): array
    {
        return array_intersect_key($params,self::fields());
    }

    public static function merge(array $current,array $saved): array
    {
        return array_diff_key($current,self::fields())+self::select($saved);
    }

    /** Never let an existing grant silently point at another object after a restore. */
    public static function sameAssignments(array $bindings,array $live,array $copy): bool
    {
        foreach (['player'=>'players','tournament'=>'tournaments','venue'=>'venues','series'=>'series','team'=>'club_records','season'=>'club_records','calendar'=>'calendar'] as $scope=>$table) {
            $before=array_column($live[$table]??[],'uuid','id');
            $after=array_column($copy[$table]??[],'uuid','id');
            foreach ($bindings as $binding) {
                foreach ($binding[$scope]??[] as $id) {
                    if (($before[$id]??null)!==($after[$id]??null)) return false;
                }
            }
        }
        return true;
    }


    private const PROTECTED_FIELDS=['rights_bindings','rights_policy','rights_previous','rights_draft','youth_defaults'];
    private const CALENDAR_FIELDS=['cc_page_size','cc_custom_size','cc_count','cc_categories','cc_level','cc_kind','cc_team','cc_audience','cc_squads','cc_seasons','cc_sections','cc_sources','cc_view','cc_archive','cc_filters','cc_details','cc_link'];

    private static function grants(array $params): array
    {
        return array_merge($params['rights_bindings']??[],$params['rights_draft']['bindings']??[],$params['rights_previous']['bindings']??[]);
    }

    /** Local salted identity evidence. No usernames, addresses, tokens or passwords in the snapshot. */
    private static function identities(object $db,bool $lock): array
    {
        $secret=(string)\Joomla\CMS\Factory::getApplication()->get('secret');
        ArchiveZip::check($secret!=='');
        $suffix=$lock?' FOR UPDATE':'';
        $fingerprint=static fn(array $record)=>hash_hmac('sha256',json_encode($record,JSON_THROW_ON_ERROR),$secret);
        $user=$group=$members=[];
        foreach ($db->setQuery('SELECT id,username,registerDate FROM #__users ORDER BY id'.$suffix)->loadAssocList() as $row)
            $user[$row['id']]=$fingerprint($row);
        foreach ($db->setQuery('SELECT group_id,user_id FROM #__user_usergroup_map ORDER BY group_id,user_id'.$suffix)->loadAssocList() as $row)
            $members[$row['group_id']][]=$user[$row['user_id']]??'';
        foreach ($db->setQuery('SELECT id,parent_id,title FROM #__usergroups ORDER BY id'.$suffix)->loadAssocList() as $row)
            $group[$row['id']]=$fingerprint([$row,$members[$row['id']]??[]]);
        return compact('user','group');
    }

    private static function placements(object $db,bool $lock): array
    {
        $tables=[
            'modules'=>"SELECT id,title,module,position,params FROM #__modules WHERE client_id=0 AND module='mod_matemate_calendar'",
            'menu'=>"SELECT id,title,link,path,params FROM #__menu WHERE client_id=0 AND type='component' AND link LIKE 'index.php?option=com_matemate&view=calendar%'",
        ];
        $items=[];
        foreach ($tables as $table=>$query) {
            foreach ($db->setQuery($query.' ORDER BY id'.($lock?' FOR UPDATE':''))->loadAssocList() as $row) {
                $values=json_decode($row['params']?:'{}',true,64,JSON_THROW_ON_ERROR);
                unset($row['params']);
                $items[$table][$row['id']]=[
                    'identity'=>hash('sha256',json_encode($row,JSON_THROW_ON_ERROR)),
                    'values'=>array_intersect_key($values,array_flip(self::CALENDAR_FIELDS)),
                ];
            }
        }
        return $items;
    }

    public static function mergePlacement(array $current,array $copy): array
    {
        $fields=array_flip(self::CALENDAR_FIELDS);
        return array_diff_key($current,$fields)+array_intersect_key($copy,$fields);
    }

    private static function restorePlacements(object $db,array $saved): void
    {
        $current=self::placements($db,true);
        foreach (['modules','menu'] as $table) {
            foreach ($saved[$table]??[] as $id=>$row) {
                ArchiveZip::check(($current[$table][$id]['identity']??null)===$row['identity']);
                $where=' WHERE id='.(int)$id;
                $json=$db->setQuery("SELECT params FROM #__$table".$where.' FOR UPDATE')->loadResult();
                $params=self::mergePlacement(json_decode($json?:'{}',true,64,JSON_THROW_ON_ERROR),$row['values']);
                $db->setQuery("UPDATE #__$table SET params=".$db->quote(json_encode((object)$params,JSON_THROW_ON_ERROR)).$where)->execute();
            }
        }
    }

    /** A sports-only restore must leave every live profile link and delegation unchanged. */
    private static function localLinks(array $snapshot): array
    {
        $players=array_column($snapshot['players']??[],'uuid','id');
        $records=array_column($snapshot['club_records']??[],'uuid','id');
        $links=[];
        foreach ($snapshot['club_records']??[] as $record) {
            $data=json_decode($record['payload'],true,64,JSON_THROW_ON_ERROR);
            if (($record['kind']??'')==='account' && empty($data['revoked'])) {
                $links[$record['uuid']]=[$data,$players[$data['player']]??null];
            }
            if (($record['kind']??'')!=='entry' || ($data['stage']??'')==='closed') continue;
            if (!empty($data['delegation']) || (!empty($data['simple']) && (!empty($data['captain']) || !empty($data['deputy'])))) {
                $links[$record['uuid'].'/club']=[
                    $data['team'],$records[$data['team']]??null,$data['season'],$records[$data['season']]??null,
                    $data['captain']??0,$data['deputy']??0,!empty($data['selfManaged']),$data['delegation']??[]
                ];
            }
            foreach ($data['leaders']??[] as $index=>$leader) {
                if (!empty($leader['revoked']) || empty($leader['accounts'])) continue;
                $links[$record['uuid'].'/'.$index]=[
                    $data['team'],$records[$data['team']]??null,$data['season'],$records[$data['season']]??null,
                    $leader,$players[$leader['captain']??0]??null,$players[$leader['deputy']??0]??null,
                ];
            }
        }
        ksort($links);
        return $links;
    }

    /** Validate under the restore transaction, including when settings are not selected. */
    public static function checkRestore(array $current,array $copy,bool $rights=false): void
    {
        $before=$current['settings']??[];
        $after=$copy['settings']??[];
        $grants=self::grants($before['rights']??[]);
        if ($rights) $grants=array_merge($grants,self::grants($after['rights']??[]));
        ArchiveZip::check(self::sameAssignments($grants,$current,$copy));
        if (!$rights) ArchiveZip::check(self::localLinks($current)===self::localLinks($copy));
        $ids=['user'=>[],'group'=>[]];
        if ($rights) {
            foreach (self::grants($after['rights']??[]) as $grant)
                foreach (array_keys($ids) as $kind) if (!empty($grant[$kind])) $ids[$kind][]=(int)$grant[$kind];
        }
        foreach ($copy['club_records']??[] as $record) {
            $club=json_decode($record['payload'],true,64,JSON_THROW_ON_ERROR);
            if (($record['kind']??'')==='account' && empty($club['revoked'])) $ids['user'][]=(int)$club['user'];
            foreach ($club['leaders']??[] as $appointment) {
                if (!empty($appointment['revoked']) || ($club['stage']??'')==='closed') continue;
                foreach ($appointment['accounts']??[] as $uid) $ids['user'][]=(int)$uid;
            }
            foreach (['captain','deputy'] as $field) if (!empty($club[$field])) $ids['user'][]=(int)$club[$field];
        }
        foreach ($copy['calendar']??[] as $row) {
            $event=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            if (!empty($event['owner'])) $ids['user'][]=(int)$event['owner'];
            foreach ($event['groups']??[] as $group) $ids['group'][]=(int)$group;
        }
        foreach ($ids as $kind=>$list) foreach (array_unique($list) as $id) {
            $expected=$after['identities'][$kind][$id]??null;
            ArchiveZip::check($expected!==null && $expected===($before['identities'][$kind][$id]??null));
        }
        $old=array_column($current['categories']??[],'uuid','id');
        $new=array_column($copy['categories']??[],'uuid','id');
        foreach ($before['placements']??[] as $rows) foreach ($rows as $item) {
            foreach (['cc_categories','cc_level','cc_kind','cc_team','cc_audience'] as $name) foreach ((array)($item['values'][$name]??[]) as $id) {
                if ($id) ArchiveZip::check(isset($old[$id]) && $old[$id]===($new[$id]??null));
            }
        }
    }

    private static function params(object $db,bool $lock): array
    {
        $row=$db->setQuery('SELECT params FROM #__extensions'.self::WHERE.($lock?' FOR UPDATE':''))->loadResult();
        return json_decode($row?:'{}',true,64,JSON_THROW_ON_ERROR);
    }

    public static function snapshot(object $db,bool $lock): array
    {
        $params=self::params($db,$lock);
        $values=self::select($params);
        $rights=array_intersect_key($params,array_flip(self::PROTECTED_FIELDS));
        $identities=self::identities($db,$lock);
        $placements=self::placements($db,$lock);
        $policy=$db->setQuery('SELECT setting,amount FROM #__matemate_archive_policy ORDER BY setting'.($lock?' FOR UPDATE':''))->loadAssocList();
        $images=[];
        foreach (self::LOGOS as $key) {
            if (empty($values[$key])) continue;
            $relative=rawurldecode(explode('#',$values[$key],2)[0]);
            ArchiveZip::check(str_starts_with($relative,'images/') && !str_contains($relative,"\0"));
            $file=realpath(JPATH_ROOT.'/'.$relative);
            ArchiveZip::check($file && str_starts_with($file,realpath(JPATH_ROOT).DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR)
                && is_file($file) && filesize($file)<=ArchiveZip::LIMIT && preg_match('/\.(png|jpe?g|gif|webp|avif)$/iD',$relative));
            $bytes=file_get_contents($file);
            ArchiveZip::check($bytes!==false && (bool)@getimagesizefromstring($bytes));
            $images[$key]=base64_encode($bytes);
        }
        return compact('values','images','rights','identities','placements','policy');
    }

    public static function restore(object $db,array $copy,bool $rights=false): void
    {
        ArchiveZip::check(\Joomla\CMS\Factory::getApplication()->getIdentity()->authorise('core.admin','com_matemate'));
        self::restorePlacements($db,$copy['placements']);
        $db->setQuery('DELETE FROM #__matemate_archive_policy')->execute();
        foreach ($copy['policy'] as $row) {
            $setting=(object)['setting'=>$row['setting'],'amount'=>(int)$row['amount']];
            ArchiveZip::check($db->insertObject('#__matemate_archive_policy',$setting));
        }
        $values=$copy['values'];
        foreach ($copy['images'] as $key=>$encoded) {
            $bytes=base64_decode($encoded,true);
            ArchiveZip::check(in_array($key,self::LOGOS,true) && $bytes!==false);
            $info=@getimagesizefromstring($bytes);
            $ext=match ($info[2]??0) {
                IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_GIF=>'gif',
                IMAGETYPE_WEBP=>'webp',IMAGETYPE_AVIF=>'avif',default=>null,
            };
            $folder=JPATH_ROOT.'/images';
            ArchiveZip::check($ext!==null && !is_link($folder) && is_dir($folder));
            $digest=hash('sha256',$bytes);
            $name='matemate-'.$digest.'.'.$ext;
            $path=$folder.'/'.$name;
            ArchiveZip::check(!is_link($path));
            // Stage immutable files before committing their references. A retry reuses completed files.
            if (!file_exists($path)) {
                $tmp=tempnam($folder,'mm-');
                ArchiveZip::check($tmp!==false);
                try {
                    ArchiveZip::check(file_put_contents($tmp,$bytes)===strlen($bytes) && hash_file('sha256',$tmp)===$digest);
                    ArchiveZip::check(link($tmp,$path));
                } finally {
                    unlink($tmp);
                }
            }
            ArchiveZip::check(hash_file('sha256',$path)===$digest);
            $values[$key]='images/'.$name;
        }
        $params=self::merge(self::params($db,true),$values);
        if ($rights) {
            $fields=array_flip(self::PROTECTED_FIELDS);
            $params=array_diff_key($params,$fields)+array_intersect_key($copy['rights'],$fields);
        }
        $db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode((object)$params,JSON_THROW_ON_ERROR)).self::WHERE)->execute();
    }
}
