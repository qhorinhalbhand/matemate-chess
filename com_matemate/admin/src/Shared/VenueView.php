<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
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

    private static function fields(array $values,bool $library): string
    {
        $fields=Venues::FIELDS+($library ? ['internal_notes'=>2000] : []);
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
        return S::h(implode(' · ',array_filter([$v->name,$v->room,$v->street,$v->postal_code,$v->city,$v->country])).' #'.$v->id);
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
        $row=$id ? S::db()->setQuery('SELECT * FROM #__matemate_venues WHERE id='.$id)->loadObject() : null;
        if ($id && !$row) throw new \RuntimeException(Text::_('COM_MATEMATE_VENUE_INVALID'),404);
        $html='<section data-venues><h2>'.Text::_('COM_MATEMATE_VENUES').'</h2>'.self::search().'<ul>';
        foreach (S::db()->setQuery('SELECT id,name,room,street,postal_code,city,country,active FROM #__matemate_venues ORDER BY active DESC,name,id')->loadObjectList() as $v) {
            $html.='<li data-venue-item><a href="'.S::h($url((int)$v->id)).'">'.self::summary($v).'</a> · '.self::label($v->active?'active':'inactive').'</li>';
        }
        $identity='<input type="hidden" name="id" value="'.$id.'">';
        $scope=$id ? ['venue'=>$id] : [];
        $html.='</ul>';
        if (Rights::allows($user,'I03')) $html.='<a href="'.S::h($url(0)).'">'.self::label('new').'</a>';
        $notes=Rights::allows($user,'I08',$scope);
        $editNotes=$notes && Rights::allows($user,'I09',$scope);
        if ($row && $notes && !$editNotes) $html.='<p>'.S::h($row->internal_notes).'</p>';
        if (Rights::allows($user,$id?'I04':'I03',$scope)) {
            $html.='<form method="post">'.$form('save_venue').$identity.self::fields((array)$row,$editNotes);
            if (Rights::allows($user,'I05',$scope)) {
                $html.='<label>'.self::label('status').'<select name="venue[active]" class="form-select">'
                    .'<option value="1">'.self::label('active').'</option><option value="0"'.($row && !$row->active?' selected':'').'>'
                    .self::label('inactive').'</option></select></label>';
            }
            $html.=' <button class="btn btn-primary">'.self::label('save').'</button></form>';
        }
        if ($row && !$row->active && Rights::allows($user,'I06')) {
            $html.='<form method="post" class="mt-3">'.$form('delete_venue').$identity.'<button class="btn btn-danger">'.self::label('delete').'</button></form>';
        }
        return $html.'</section>';
    }
}
