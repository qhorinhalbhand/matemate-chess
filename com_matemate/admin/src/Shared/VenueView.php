<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
require_once __DIR__.'/DirectoryTable.php';
use MateMate\Component\MateMate\Administrator\Shared\DirectoryTable as D;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

final class VenueView
{
    private static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_VENUE_'.strtoupper($key)));
    }

    private static function search(): string
    {
        $assets=Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->registerAndUseScript('com_matemate.fold','com_matemate/fold.js',['version'=>'auto'],['defer'=>true]);
        $assets->registerAndUseScript('com_matemate.venues','com_matemate/venues.js',['version'=>'auto'],['defer'=>true],['com_matemate.fold']);
        return '<label hidden data-venue-search>'.self::label('search').'<input class="form-control" type="search"></label>';
    }

    private static function fields(array $values,bool $library,bool $notes=false): string
    {
        $fields=Venues::FIELDS+($notes ? ['internal_notes'=>2000] : []);
        $html='<div class="row g-2 mb-3">';
        foreach ($fields as $key=>$limit) {
            $value=S::h($values[$key]??'');
            $attr=' class="form-control" name="venue['.$key.']" maxlength="'.$limit.'"';
            $html.='<label class="col-12 col-xl-6">'.self::label($key);
            $html.=$limit===2000 ? '<textarea'.$attr.'>'.$value.'</textarea>'
                : '<input'.$attr.' value="'.$value.'"'.($key==='name' && $library?' required':'').'>';
            $html.='</label>';
        }
        return $html.'</div>';
    }

    private static function summary(object $v): string
    {
        return S::h(implode(' · ',array_filter([$v->name,$v->room,$v->street,$v->postal_code,$v->city,$v->country])));
    }

    public static function picker(?object $source,string $context): string
    {
        $series=$context==='series';
        $inherit=$source && $context==='create';
        $html='<fieldset class="mb-3" data-venues><legend class="h6">'.self::label($series?'default':'title').'</legend>';
        if ($inherit) $html.='<input type="hidden" name="new_series" value="'.(int)$source->id.'"><strong>'.S::h($source->title).'</strong>';
        if ($source && $context!=='edit') $html.=Venues::html($source);
        $html.='<label class="w-100">'.self::label('mode').'<select class="form-select" name="venue[mode]">';
        $options=$inherit ? ['inherit'] : ($series && $source ? ['keep'] : []);
        $venues=!Rights::configured() || Rights::allows(Factory::getApplication()->getIdentity(),'I01') ? Venues::active() : [];
        if ($context==='edit' && !empty($source->venue_snapshot)) $options[]='custom';
        $options[]='none';
        if ($venues) $options[]='saved';
        $options[]='custom';
        foreach (array_unique($options) as $mode) $html.='<option value="'.$mode.'">'.self::label($mode).'</option>';
        $html.='</select></label>'.self::search();
        if ($venues) {
            $html.='<label class="w-100" data-saved>'.self::label('saved').'<select class="form-select" name="venue[id]"><option value="">–</option>';
            foreach ($venues as $v) $html.='<option data-venue-item value="'.(int)$v->id.'">'.self::summary($v).'</option>';
            $html.='</select></label>';
        }
        $html.='<div data-custom>'.self::fields(json_decode($source->venue_snapshot??'',true)??[],false);
        if (!$series && Rights::allows(Factory::getApplication()->getIdentity(),'I03')) {
            $html.='<label><input type="checkbox" name="venue[store]" value="1"> '.self::label('store').'</label>';
        }
        return $html.'</div></fieldset>';
    }

    public static function library(int $id,callable $form,callable $url): string
    {
        $user=Factory::getApplication()->getIdentity();
        if (!Rights::allows($user,'I02')) throw new \RuntimeException(Text::_('COM_MATEMATE_SERIES_FORBIDDEN'),403);
        $mode=Factory::getApplication()->getInput()->getCmd('mode',$id?'edit':'list');
        $back=D::link($url(0),D::label('back'));
        $html='<section data-venues><h2>'.Text::_('COM_MATEMATE_VENUES').'</h2>';
        if ($mode==='list') {
            $items=S::db()->setQuery('SELECT id,name,city,active FROM #__matemate_venues ORDER BY name,id')->loadObjectList();
            $new=Rights::allows($user,'I03') ? D::link($url(0).'&mode=new',self::label('new'),'primary') : '';
            $html.=D::start([D::label('name'),self::label('city'),self::label('status')],self::label('search'),$new);
            foreach ($items as $item) {
                $key=(int)$item->id;
                $scope=['venue'=>$key];
                $html.='<tr><td>'.S::h($item->name).'</td><td>'.S::h($item->city).'</td><td>'.self::label($item->active?'active':'inactive')
                    .'</td><td><div class="d-flex flex-wrap gap-2 align-items-center">';
                $edit=Rights::allows($user,'I04',$scope);
                $html.=D::link($url($key),D::label($edit?'edit':'preview'));
                if (Rights::allows($user,'I05',$scope)) {
                    $html.='<form method="post">'.$form('status_venue').'<input type="hidden" name="id" value="'.$key.'">'
                        .'<button class="btn btn-secondary" name="active" value="'.(int)!$item->active.'">'
                        .self::label($item->active?'disable':'enable').'</button></form>';
                }
                if (Rights::allows($user,'I06',$scope)) {
                    $html.=$item->active ? '<button class="btn btn-danger" disabled>'.D::label('delete').'</button><span>'.self::label('locked').'</span>'
                        : D::link($url($key).'&mode=delete',D::label('delete'),'danger');
                }
                $html.='</div></td></tr>';
            }
            return $html.D::end(!$items,self::label('empty')).'</section>';
        }
        $row=$id ? S::db()->setQuery('SELECT * FROM #__matemate_venues WHERE id='.$id)->loadObject() : null;
        if ($id && !$row) throw new \RuntimeException(Text::_('COM_MATEMATE_VENUE_INVALID'),404);
        $scope=$id ? ['venue'=>$id] : [];
        if ($mode==='delete' && $row && !$row->active && Rights::allows($user,'I06',$scope)) {
            return $html.D::confirm($form('delete_venue'),$row,self::label('effect'),$back).'</section>';
        }
        $notes=Rights::allows($user,'I08',$scope);
        $edit=Rights::allows($user,$id?'I04':'I03',$scope);
        $editNotes=$edit && $notes && Rights::allows($user,'I09',$scope);
        if ($row && $notes && !$editNotes) $html.='<p>'.self::label('internal_notes').' · '.S::h($row->internal_notes).'</p>';
        if (!$edit) return $html.($row?Venues::html((object)['venue_snapshot'=>json_encode((array)$row)]):'').$back.'</section>';
        return $html.'<form method="post">'.$form('save_venue').'<input type="hidden" name="id" value="'.$id.'">'
            .self::fields((array)$row,true,$editNotes).$back.' <button class="btn btn-primary">'.self::label('save').'</button></form></section>';
    }
}
