<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
require_once __DIR__.'/Rights.php';
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** The public snapshot is self-contained, never a live reference to the directory. */
final class Venues
{
    public const FIELDS=['name'=>190,'room'=>190,'street'=>190,'postal_code'=>32,'city'=>190,
        'country'=>190,'website'=>1024,'directions'=>2000];

    private static function invalid(): never
    {
        throw new \DomainException('COM_MATEMATE_VENUE_INVALID');
    }

    private static function clean(mixed $value,int $length): string
    {
        if (!is_string($value) || !preg_match('/\A.{0,'.$length.'}\z/us',$value)
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$value)) self::invalid();
        return trim($value);
    }

    private static function validUrl(string $url): bool
    {
        return filter_var($url,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$url)
            && !isset(parse_url($url)['user']);
    }

    private static function address(array $data): array
    {
        $out=[];
        foreach (self::FIELDS as $key=>$limit) $out[$key]=self::clean($data[$key]??'',$limit);
        if ($out['name']==='' || ($out['website']!=='' && !self::validUrl($out['website']))) self::invalid();
        return $out;
    }

    public static function active(): array
    {
        return S::db()->setQuery('SELECT id,name,room,street,postal_code,city,country FROM #__matemate_venues WHERE active=1 ORDER BY name,id')->loadObjectList();
    }

    public static function saveFromForm(object $user,int $id,array $data): int
    {
        $scope=$id ? ['venue'=>$id] : [];
        if (!Rights::allows($user,$id?'I04':'I03',$scope)) self::invalid();
        $row=$id ? S::db()->setQuery('SELECT active,internal_notes FROM #__matemate_venues WHERE id='.$id)->loadObject() : null;
        if ($id && !$row) self::invalid();
        if (!Rights::allows($user,'I05',$scope)) {
            if (isset($data['active'])) self::invalid();
            $data['active']=(string)($row->active??1);
        }
        // The directory toggles status separately. Editing an address preserves it.
        $data['active'] ??= (string)($row->active??1);
        if (!Rights::allows($user,'I09',$scope) || !Rights::allows($user,'I08',$scope)) {
            if (isset($data['internal_notes'])) self::invalid();
            $data['internal_notes']=$row->internal_notes??'';
        }
        return self::save($id,$data);
    }

    public static function save(int $id,array $data): int
    {
        if ($id<0 || !in_array($data['active']??null,['0','1'],true)) self::invalid();
        $row=(object)(self::address($data)+[
            'internal_notes'=>self::clean($data['internal_notes']??'',2000),
            'active'=>(int)$data['active'],
        ]);
        if ($id) {
            $row->id=$id;
            S::db()->updateObject('#__matemate_venues',$row,'id');
        } else {
            S::db()->insertObject('#__matemate_venues',$row,'id');
        }
        return (int)$row->id;
    }

    public static function status(object $user,int $id,int $active): void
    {
        if ($id<1 || !in_array($active,[0,1],true) || !Rights::allows($user,'I05',['venue'=>$id])) self::invalid();
        S::db()->setQuery("UPDATE #__matemate_venues SET active=$active WHERE id=$id")->execute();
    }

    public static function remove(int $id,?string $name=null): void
    {
        $db=S::db();
        $row=$db->setQuery('SELECT name,active FROM #__matemate_venues WHERE id='.$id)->loadObject();
        if (!$row || ($name!==null && $name!==$row->name)) self::invalid();
        if ($row->active) throw new \DomainException('COM_MATEMATE_VENUE_LOCKED');
        $db->setQuery('DELETE FROM #__matemate_venues WHERE active=0 AND id='.$id.' AND name='.$db->quote($row->name))->execute();
    }

    /** Validate optional extra permissions before creating any records. */
    public static function choice(object $post,object $user,bool $allowStore): array
    {
        $choice=$post->get('venue',[],'raw');
        if (!is_array($choice)) self::invalid();
        if (!empty($choice['store']) && (!$allowStore || !Rights::allows($user,'I03'))) self::invalid();
        if (($choice['mode']??'')==='saved' && Rights::configured() && !Rights::allows($user,'I01')) self::invalid();
        return $choice;
    }

    public static function resolve(array $choice): string
    {
        switch ($choice['mode']??'none') {
            case 'none': return '';
            case 'saved':
                $id=filter_var($choice['id']??null,FILTER_VALIDATE_INT);
                if (!$id || $id<1) self::invalid();
                $fields=implode(',',array_keys(self::FIELDS));
                $row=S::db()->setQuery("SELECT $fields FROM #__matemate_venues WHERE active=1 AND id=$id")->loadObject();
                if (!$row) self::invalid();
                $address=self::address((array)$row);
                break;
            case 'custom':
                $address=self::address($choice);
                if (!empty($choice['store'])) self::save(0,$address+['active'=>'1']);
                break;
            default: self::invalid();
        }
        return json_encode($address,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function html(object $event): string
    {
        $v=json_decode($event->venue_snapshot??'',true);
        if (empty($v['name'])) return '';
        $lines=[$v['name'],$v['room'],$v['street'],trim($v['postal_code'].' '.$v['city']),$v['country'],$v['directions']];
        $html='<div class="mb-2"><strong>'.Text::_('COM_MATEMATE_VENUE_TITLE').'</strong>';
        foreach ($lines as $line) if ($line!=='') $html.='<br>'.nl2br(S::h($line));
        if (self::validUrl($v['website'])) $html.='<br><a rel="noreferrer" href="'.S::h($v['website']).'">'.S::h($v['website']).'</a>';
        return $html.'</div>';
    }
}
