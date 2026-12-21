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
        $fields=[];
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
        foreach (['player'=>'players','tournament'=>'tournaments','venue'=>'venues','series'=>'series','team'=>'teams'] as $scope=>$table) {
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

    private static function params(object $db,bool $lock): array
    {
        $row=$db->setQuery('SELECT params FROM #__extensions'.self::WHERE.($lock?' FOR UPDATE':''))->loadResult();
        return json_decode($row?:'{}',true,64,JSON_THROW_ON_ERROR);
    }

    public static function snapshot(object $db,bool $lock): array
    {
        $values=self::select(self::params($db,$lock));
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
        return compact('values','images');
    }

    public static function restore(object $db,array $copy): void
    {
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
        $db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode((object)$params,JSON_THROW_ON_ERROR)).self::WHERE)->execute();
    }
}
