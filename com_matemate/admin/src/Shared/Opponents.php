<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\DirectoryTable as D;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Reusable suggestions only. A fixture owns its opponent name and venue snapshot. */
final class Opponents
{
    private const TABLE='#__matemate_club_records';

    private static function check(bool $valid): void
    {
        if (!$valid) throw new \DomainException('COM_MATEMATE_DATA_INVALID');
    }

    public static function parse(array $input,array $allowed): array
    {
        $data=[];
        foreach (['title'=>190,'short'=>80,'zps'=>32,'website'=>1024,'notes'=>2000] as $key=>$limit) {
            $value=$input[$key]??'';
            self::check(is_string($value) && mb_strlen($value)<=$limit && !str_contains($value,"\0"));
            $data[$key]=trim($value);
        }
        self::check($data['title']!=='');
        $url=$data['website'];
        self::check($url==='' || (preg_match('~^https?://~i',$url) && filter_var($url,FILTER_VALIDATE_URL) && !isset(parse_url($url)['user'])));
        $ids=$input['venues']??[];
        self::check(is_array($ids) && count($ids)<=3);
        $data['venues']=[];
        foreach ($ids as $id) {
            self::check(is_int($id) || (is_string($id) && ctype_digit($id)));
            $id=(int)$id;
            if (!$id) continue;
            self::check(in_array($id,$allowed,true) && !in_array($id,$data['venues'],true));
            $data['venues'][]=$id;
        }
        return $data;
    }

    private static function allowed(string $code): bool
    {
        return Rights::allows(Factory::getApplication()->getIdentity(),$code);
    }

    public static function execute(object $post): void
    {
        TaskRights::demand(Factory::getApplication()->getIdentity(),'I02');
        $id=$post->getInt('id',0);
        $action=$post->getCmd('operation');
        $db=S::db();
        $db->transactionStart();
        try {
            $row=$id?$db->setQuery('SELECT * FROM '.self::TABLE." WHERE kind='opponent' AND id=$id FOR UPDATE")->loadObject():null;
            self::check(!$id || ($row && (int)$row->revision===$post->getInt('revision')));
            $data=$row?json_decode($row->payload,true,32,JSON_THROW_ON_ERROR):['active'=>true];
            if ($action==='delete') {
                self::check($row && self::allowed('I06') && !$data['active'] && $post->get('confirm_name','','raw')===$row->title);
                $db->setQuery('DELETE FROM '.self::TABLE." WHERE kind='opponent' AND id=$id")->execute();
            } else {
                if ($action==='toggle') {
                    self::check($row && self::allowed('I05'));
                    $data['active']=!$data['active'];
                    $title=$row->title;
                } else {
                    self::check($action==='save' && self::allowed($id?'I04':'I03'));
                    $input=$post->get('opponent',[],'raw');
                    self::check(is_array($input));
                    if (!self::allowed('I08') || !self::allowed('I09')) {
                        self::check(!array_key_exists('notes',$input));
                        $input['notes']=$data['notes']??'';
                    }
                    $venues=self::allowed('I01')?array_map('intval',array_column(Venues::active(),'id')):[];
                    $new=self::parse($input,$venues);
                    if (!self::allowed('I01')) $new['venues']=$data['venues']??[];
                    $title=$new['title'];
                    unset($new['title']);
                    $data=$new+$data;
                }
                $out=(object)['kind'=>'opponent','title'=>$title,'revision'=>1+(int)($row->revision??0),
                    'payload'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)];
                if ($id) {
                    $out->id=$id;
                    $db->updateObject(self::TABLE,$out,'id');
                } else $db->insertObject(self::TABLE,$out,'id');
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    public static function library(int $id, callable $form, callable $url): string
    {
        TaskRights::demand(Factory::getApplication()->getIdentity(),'I02');
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $tr=fn($deText,$enText)=>$de?$deText:$enText;
        $mode=Factory::getApplication()->getInput()->getCmd('mode',$id?'edit':'list');
        $back=D::link($url(0),D::label('back'));
        $html='<h2>'.Text::_('COM_MATEMATE_OPPONENTS').'</h2>';
        $sql='SELECT * FROM '.self::TABLE." WHERE kind='opponent'";
        $hidden=fn($row)=>$form('opponent').'<input type="hidden" name="revision" value="'.(int)($row->revision??0).'">';
        if ($mode==='list') {
            $rows=S::db()->setQuery($sql.' ORDER BY title,id')->loadObjectList();
            $create=self::allowed('I03')?D::link($url(0).'&mode=new',$tr('Verein anlegen','Add club'),'primary'):'';
            $html.=D::start([D::label('name'),$tr('Kürzel','Short name'),'ZPS','Status'],$tr('Verein suchen','Find club'),$create);
            foreach ($rows as $row) {
                $data=json_decode($row->payload,true,32,JSON_THROW_ON_ERROR);
                $key=(int)$row->id;
                $html.='<tr><td>'.S::h($row->title).'</td><td>'.S::h($data['short']).'</td><td>'.S::h($data['zps']).'</td><td>'
                    .($data['active']?$tr('Aktiv','Active'):$tr('Inaktiv','Inactive')).'</td><td><div class="d-flex flex-wrap gap-2">'
                    .D::link($url($key),D::label(self::allowed('I04')?'edit':'preview'));
                if (self::allowed('I05')) $html.='<form method="post">'.$hidden($row).'<input type="hidden" name="id" value="'.$key.'">'
                    .'<button class="btn btn-secondary" name="operation" value="toggle">'.($data['active']?$tr('Deaktivieren','Disable'):$tr('Aktivieren','Enable')).'</button></form>';
                if (!$data['active'] && self::allowed('I06')) $html.=D::link($url($key).'&mode=delete',D::label('delete'),'danger');
                $html.='</div></td></tr>';
            }
            return $html.D::end(!$rows,$tr('Keine Vereine vorhanden.','No clubs yet.'));
        }
        $row=$id?S::db()->setQuery($sql.' AND id='.$id)->loadObject():null;
        self::check(!$id || $row);
        $data=$row?json_decode($row->payload,true,32,JSON_THROW_ON_ERROR)+['title'=>$row->title]:[];
        if ($mode==='delete' && $row && !$data['active'] && self::allowed('I06')) {
            return $html.D::confirm($hidden($row).'<input type="hidden" name="operation" value="delete">',
                (object)['id'=>$id,'name'=>$row->title],$tr('Bestehende Spieltermine bleiben erhalten.','Existing fixtures are retained.'),$back);
        }
        $edit=self::allowed($id?'I04':'I03');
        $html.='<form method="post" data-opponent-edit>'.$hidden($row).'<input type="hidden" name="id" value="'.$id.'"><fieldset'.($edit?'':' disabled').'>';
        foreach (['title'=>$tr('Vereinsname','Club name'),'short'=>$tr('Kurzbezeichnung','Short name'),'zps'=>'ZPS','website'=>'Homepage'] as $name=>$title)
            $html.='<label class="d-block mb-2">'.$title.'<input class="form-control" type="'.($name==='website'?'url':'text').'" name="opponent['.$name.']" value="'.S::h($data[$name]??'').'"'.($name==='title'?' required':'').'></label>';
        if (self::allowed('I01')) {
            $venues=Venues::active();
            for ($n=0;$n<3;$n++) {
                $html.='<label class="d-block mb-2">'.$tr('Spielort','Venue').' '.($n+1).'<select class="form-select" name="opponent[venues][]"><option value="0">–</option>';
                foreach ($venues as $v) $html.='<option value="'.(int)$v->id.'"'.((int)$v->id===($data['venues'][$n]??0)?' selected':'').'>'.S::h(trim($v->name.' '.$v->city.' '.$v->room)).'</option>';
                $html.='</select></label>';
            }
        }
        if (self::allowed('I08')) $html.='<label class="d-block mb-2">'.$tr('Interne Bemerkungen','Internal notes')
            .'<textarea class="form-control" name="opponent[notes]"'.(self::allowed('I09')?'':' disabled').'>'.S::h($data['notes']??'').'</textarea></label>';
        return $html.'</fieldset>'.$back.($edit?' <button class="btn btn-primary" name="operation" value="save">'.$tr('Speichern','Save').'</button>':'').'</form>';
    }
}
