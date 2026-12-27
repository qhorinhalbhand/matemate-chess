<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;

trait CalendarEditor
{
    private static function sources(): array
    {
        $items=[];
        foreach (S::db()->setQuery('SELECT id,title,event_date FROM #__matemate_tournaments WHERE published=1 ORDER BY event_date DESC')->loadObjectList() as $t)
            $items['tournament:'.$t->id]=self::tr('tournament').' · '.$t->title.' · '.DisplayDate::compact($t->event_date??'');
        foreach (S::db()->setQuery('SELECT id,title FROM #__matemate_series WHERE published=1')->loadObjectList() as $s)
            $items['series:'.$s->id]=self::tr('series').' · '.$s->title;
        return $items;
    }

    private static function groups(): array
    {
        return array_column(S::db()->setQuery('SELECT id,title FROM #__usergroups ORDER BY lft')->loadAssocList(),'title','id');
    }

    private static function field(string $key,array $e=[],string $type='text',string $prefix='cc'): string
    {
        $name=$prefix.'['.$key.']';
        $value=S::h($e[$key]??'');
        $input=match($type) {
            'textarea'=>'<textarea name="'.$name.'">'.$value.'</textarea>',
            'checkbox'=>'<input type="checkbox" name="'.$name.'" value="1"'.($value?' checked':'').'>',
            default=>'<input type="'.$type.'" name="'.$name.'" value="'.$value.'">',
        };
        return '<label>'.self::tr($key==='youth'?'youth_scope':$key).' '.$input.'</label>';
    }

    private static function labels(array $keys): array
    {
        return array_combine($keys,array_map(self::tr(...),$keys));
    }

    private static function select(string $key,array $options,mixed $value='',string $prefix='cc'): string
    {
        $html='<label>'.self::tr($key).' <select name="'.$prefix.'['.$key.']">';
        foreach ($options as $id=>$name) $html.='<option value="'.S::h($id).'"'.(in_array((string)$id,array_map('strval',(array)$value),true)?' selected':'').'>'.S::h($name).'</option>';
        return $html.'</select></label>';
    }

    private static function picker(string $key,string $label,array $options,array $selected): string
    {
        $html='<fieldset class="mm-cc-picker"><legend>'.S::h($label).'</legend><label>'.self::tr('search')
            .'<input type="search" data-cc-find></label><div class="mm-cc-choices">';
        foreach ($options as $id=>$name) {
            $html.='<label><input type="checkbox" name="cc['.$key.'][]" value="'.(int)$id.'"'
                .(in_array((int)$id,$selected,true)?' checked':'').'> '.S::h($name).'</label>';
        }
        return $html.'</div></fieldset>';
    }

    private static function panel(string $label,string $body,string $tag='section'): string
    {
        $heading=$tag==='details'?'summary':'h3';
        return '<'.$tag.' data-cc-panel="'.$label.'"><'.$heading.'>'.self::tr($label).'</'.$heading.'><div class="mm-cc-grid">'.$body.'</div></'.$tag.'>';
    }

    private static function dateFields(array $part,string $prefix,bool $recurring): string
    {
        $fields='<input type="hidden" name="'.$prefix.'[uid]" value="'.S::h($part['uid']??'').'">';
        $automatic=$part['auto_end']??(($part['start']??'')===($part['end']??''));
        $fields.='<input type="hidden" name="'.$prefix.'[auto_end]" data-cc-auto="'.(int)$automatic.'" value="0">';
        $fields.=self::field('start',$part,'date',$prefix).self::field('end',$part,'date',$prefix)
            .self::field('all_day',['all_day'=>isset($part['time']) && $part['time']===''],'checkbox',$prefix)
            .'<div class="mm-cc-grid mm-cc-wide" data-cc-times>'.self::field('time',$part,'time',$prefix).self::field('until',$part,'time',$prefix).'</div>';
        $fields.='<span class="mm-cc-wide" aria-live="polite" data-cc-duration></span><div data-cc-long hidden>'.self::field('confirm_long',[],'checkbox',$prefix).'</div>';
        if ($recurring && isset($part['uid']) && !empty($part['batch'])) {
            $fields.=self::select('scope',[''=>self::tr('one')]+['following'=>self::tr('following'),'all'=>self::tr('all_times')],'',$prefix)
                .'<div data-cc-apply hidden><span aria-live="polite"></span>'.self::field('confirm_scope',[],'checkbox',$prefix).'</div>';
        }
        $extra=self::field('label',$part,'text',$prefix).self::field('note',$part,'text',$prefix)
            .self::venue($part,$prefix).self::field('place',$part,'text',$prefix)
            .self::select('status',[''=>self::tr('inherit_status')]+self::labels(self::STATES),$part['status']??'',$prefix);
        return $fields.self::panel('exceptions',$extra,'details')
            .(!$recurring?'<button type="button" class="btn btn-secondary" data-cc-remove>'.self::tr('remove').'</button>':'');
    }

    private static function dates(array $e): string
    {
        $parts=($e['parts']??[])?:[[]];
        $today=(new \DateTimeImmutable('now',D::zone()))->format('Y-m-d H:i');
        if (!empty($e['recurring']) && self::can('H13',$e) && self::can('H12',$e) && self::can('H08',$e)) {
            foreach ($parts as $i=>$p) if ($p['start'].' '.($p['time']?:'00:00')>$today) $parts[$i]['batch']=true;
        }
        $first=array_shift($parts);
        $recurring=!empty($e['recurring']);
        $html='<fieldset class="mm-cc-grid mm-cc-wide" data-cc-part>'.self::dateFields($first,'cc[parts][0]',$recurring).'</fieldset>';
        if (empty($e['id']) && !$parts && self::can('H11',$e)) {
            $html.=self::select('repeat',[''=>self::tr('once')]+self::labels(['weekly','fortnight','monthly','ordinal','annual']))
                .'<div class="mm-cc-grid mm-cc-wide" data-cc-rule>'.self::field('interval',['interval'=>1],'number')
                .self::select('limit_mode',self::labels(['count','through'])).self::field('count',['count'=>2],'number')
                .self::field('through',[],'date').'<output class="mm-cc-wide" data-cc-preview="'.S::h(self::tr('date_check')).'"></output></div>';
        }
        $place=self::address($e['snapshot']??'')?:($e['location']??'');
        $extra=self::repeatFields('parts',$parts?array_combine(range(1,count($parts)),$parts):[],
            fn($part,$prefix)=>!$part?self::dateFields([],$prefix,$recurring):
                '<details data-cc-occurrence><summary>'.S::h(DisplayDate::compact($part['start'],true).' · '.($part['time']?:self::tr('all_day'))
                .($part['until']?'–'.$part['until']:'').' · '.(($part['place']?:self::address($part['snapshot']))?:$place)
                .($part['status']?' · '.self::tr($part['status']):'')).'</summary><div class="mm-cc-grid">'.self::dateFields($part,$prefix,$recurring).'</div></details>');
        return $html.self::panel('more_parts',$extra,'details');
    }

    private static function venues(): array
    {
        $options=[0=>'—'];
        if (self::can('I01')) foreach (Venues::active() as $v) $options[$v->id]=$v->name.' · '.$v->city.' '.$v->room;
        return $options;
    }

    private static function venue(array $e,string $prefix='cc'): string
    {
        $options=self::venues();
        if (!empty($e['snapshot'])) $options=['keep'=>self::address($e['snapshot'])]+$options;
        if ($home=self::options()['home']) if (isset($options[$home])) $options=['home'=>self::tr('home').' · '.$options[$home]]+$options;
        $part=$prefix!=='cc';
        $options[0]=self::tr($part?'inherit_location':'no_location');
        $options['custom']=self::tr('custom_address');
        $value=!empty($e['snapshot'])?'keep':(!empty($e[$part?'place':'location'])?'custom':0);
        return self::select('venue',$options,$value,$prefix);
    }

    private static function form(string $task,array $row=[]): string
    {
        return '<form method="post" class="mm-cc-form"'.($task==='save'?' data-cc-editor':'').' >'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="matemate_task" value="calendar_'.$task.'"><input type="hidden" name="return_view" value="calendar">'
            .'<input type="hidden" name="calendar_id" value="'.(int)($row['id']??0).'"><input type="hidden" name="revision" value="'.(int)($row['revision']??0).'">';
    }

    private static function submit(string $label='save',string $attr=''): string
    {
        return '<input type="hidden" name="cc[complete]" value="1"><button class="btn btn-primary" '.$attr.'>'.self::tr($label).'</button></form>';
    }

    private static function repeatFields(string $name,array $rows,callable $render): string
    {
        $html='<div class="mm-cc-stack" data-cc-repeat>';
        foreach ($rows as $i=>$item) $html.='<fieldset>'.$render($item,"cc[$name][$i]").'</fieldset>';
        return $html.'<template><fieldset>'.$render([],"cc[$name][INDEX]").'</fieldset></template><button type="button" class="btn btn-secondary" data-cc-add>'.self::tr('add_'.$name).'</button></div>';
    }

    private static function linkFields(array $e): string
    {
        return self::repeatFields('links',$e['links']??[],fn($item,$prefix)=>self::field('label',$item,'text',$prefix)
            .self::field('url',$item,'url',$prefix).self::field('season',$item,'text',$prefix)
            .'<button type="button" data-cc-remove>'.self::tr('remove').'</button>');
    }

    private static function categoryEditor(array $cats): string
    {
        $sections=self::labels(array_keys(self::DEFAULTS));
        foreach ($cats as $c) $sections[$c['section']]??=$c['section'];
        if (!self::can('H18')) unset($sections['team']);
        if (!self::can('H17')) $sections=array_intersect_key($sections,['team'=>true]);
        $html='';
        foreach ([0=>[]]+$cats as $id=>$c) {
            if ($id && !isset($sections[$c['section']])) continue;
            $html.='<details><summary>'.($id?S::h($sections[$c['section']].' · '.$c['title']):self::tr('new_category')).'</summary>'
                .self::form('category',$c).($id?'':self::select('section',$sections).self::field('custom'))
                .self::field('title',$c).self::field('color',$c+['color'=>self::colour('')],'color').self::field('position',$c,'number').self::field('disabled',$c,'checkbox')
                .(self::can('H19')?self::linkFields($c):'').($id?'<button name="cc[remove]" value="1" class="btn btn-danger" data-cc-confirm="'.S::h($c['title']).'">'.self::tr('delete').'</button>':'')
                .self::submit().'</details>';
        }
        return $html;
    }

    private static function editor(array $e,bool $copy): string
    {
        if ($copy) {
            self::check(self::can('H14',$e) && self::can('H04',['youth'=>$e['youth']]));
            unset($e['id'],$e['owner'],$e['source_key'],$e['recurring']);
            foreach ($e['parts'] as &$part) unset($part['uid']);
            unset($part);
            $e['visibility']='draft';
            $e['groups']=[];
        }
        $html=self::form('save',$e);
        $basic=self::field('title',$e).self::field('short_title',$e).self::field('organiser',$e).self::select('status',self::labels(self::STATES),$e['status']??'confirmed')
            .self::field('description',$e,'textarea').self::field('external',$e,'checkbox');
        $basic.=empty($e['id'])?self::field('youth',$e,'checkbox'):'<span>'.self::tr($e['youth']?'youth_scope':'club').'</span>';
        $html.=self::panel('basic',$basic.'<small class="mm-cc-wide">'.self::tr('scope_hint').'</small>');
        $html.='<p data-cc-origin>'.self::tr('origin_hint').'</p>'.self::panel('local_dates','<small>'.S::h(D::zone()->getName()).'</small>'.self::dates($e));
        $groups=[];
        foreach (self::categories() as $id=>$c) if (empty($c['disabled']) || in_array($id,$e['categories']??[],true))
            $groups[$c['section']][$id]=$c['title'];
        $cats='';
        foreach ($groups as $section=>$options) $cats.=self::picker('categories',self::section((string)$section),$options,$e['categories']??[]);
        $html.=self::panel('categories',$cats);
        $html.=self::panel('event_venue',self::venue($e).self::field('room',$e).self::field('location',$e));
        $visibility=self::tr($e['visibility']??'draft');
        if (self::can('H22',$e)) $visibility=self::select('visibility',self::labels(['draft','public','groups']),$e['visibility']??'draft')
            .self::picker('groups',self::tr('groups'),self::groups(),$e['groups']??[]);
        elseif (($e['visibility']??'')==='groups') foreach ($e['groups'] as $g) $visibility.='<input type="hidden" name="cc[groups][]" value="'.(int)$g.'">';
        $html.=self::panel('publication',$visibility);
        $sources=self::field('season',$e);
        if (self::can('H15',$e)) {
            $choices=[''=>'—']+self::sources();
            if (!empty($e['source_key'])) $choices[$e['source_key']]??=self::tr('unavailable');
            $sources.=self::select('source',$choices,$e['source_key']??'');
        } elseif (!empty($e['source_key'])) $sources.='<input type="hidden" name="cc[source]" value="'.S::h($e['source_key']).'">';
        if (self::can('H16',$e)) $sources.=self::select('template',[0=>'—']+TemplateDesk::options(),$e['template']??0);
        $html.=self::panel('connections',$sources,'details');
        $travel=self::field('directions',$e,'textarea').self::field('map',$e,'url').self::field('meeting',$e)
            .self::field('meettime',$e,'datetime-local').self::field('deadline',$e,'datetime-local');
        if (self::can('H21',$e)) $travel.=self::field('contact',$e);
        $html.=self::panel('travel',$travel,'details');
        if (self::can('H20',$e)) $html.=self::panel('links',self::linkFields($e),'details');
        return $html.self::submit();
    }

    public static function admin(): string
    {
        $input=Factory::getApplication()->getInput();
        $mode=$input->getCmd('ccmode','list');
        $base='index.php?option=com_matemate&amp;view=calendar&amp;ccmode=';
        $tabs=['list'];
        if (self::can('H04') || self::can('H04',['youth'=>1])) $tabs[]='new';
        if (self::can('H17') || self::can('H18')) $tabs[]='categories';
        if (self::can('H23') || self::can('H24')) $tabs[]='settings';
        $html='<section class="mm-cc" data-cc-now="'.(new \DateTimeImmutable('now',D::zone()))->format('Y-m-d H:i').'" data-cc-date-label="'.S::h(self::tr('date_check')).'" data-cc-zone="'.S::h(D::zone()->getName()).'" data-cc-format="'.DisplayDate::format().'" data-cc-long-label="'.S::h(self::tr('long')).'" data-cc-end-label="'.S::h(self::tr('ends')).'" data-cc-batch-label="'.S::h(self::tr('batch')).'" data-cc-confirm-label="'.self::tr('delete').'?"><nav class="mm-tabs">';
        foreach ($tabs as $tab) $html.='<a href="'.$base.$tab.'"'.($mode===$tab?' aria-current="page"':'').'>'.self::tr($tab).'</a>';
        $html.='</nav>';
        $rows=array_filter(self::rows(),self::editable(...));
        if ($mode==='edit' || $mode==='copy') {
            $item=$rows[$input->getInt('event')]??null;
            $html.=$item?self::editor($item,$mode==='copy'):self::tr('unavailable');
        } elseif (in_array($mode,$tabs,true)) {
            if ($mode==='new') $html.=self::editor(['youth'=>!self::can('H04')],false);
            if ($mode==='categories') $html.=self::categoryEditor(self::categories());
            if ($mode==='settings') {
                $opts=self::options();
                $html.=self::form('options').(self::can('H23')?self::field('feeds',$opts,'checkbox'):'')
                    .(self::can('H24')?self::field('archive',$opts,'checkbox').self::select('home',self::venues(),$opts['home']):'').self::submit();
            }
            if ($mode==='list') {
                $html.='<label>'.self::tr('search').' <input type="search" data-cc-search></label>';
                $sources=self::sources();
                foreach ($rows as $id=>$e) {
                    if (str_starts_with($e['source_key']??'','match:')) {
                        $html.='<article data-cc-item><strong>'.S::h($e['title'].' · '.DisplayDate::compact($e['parts'][0]['start'])).'</strong> · '
                            .self::tr($e['visibility']).' · '.self::tr($e['status']).'<p>'.self::tr('managed_match').'</p>'
                            .(self::can('H15',$e) && ($e['visibility']==='draft' || self::can('H06',$e))
                                ?self::form('short',$e).self::field('short_title',$e).self::submit():'')
                            .(!empty($e['pending_sync'])?'<p>'.self::tr('pending_sync').'</p>':'').'</article>';
                        continue;
                    }
                    $title=$e['source_key']?($sources[$e['source_key']]??self::tr('unavailable')):$e['title'].' · '.DisplayDate::compact($e['parts'][0]['start']??'');
                    $html.='<article data-cc-item><strong>'.S::h($title).'</strong> · '.self::tr($e['visibility']).' · '.self::tr($e['status'])
                        .' <a class="btn btn-primary" href="'.$base.'edit&amp;event='.$id.'">'.self::tr('edit').'</a>';
                    if (self::can('H14',$e)) $html.=' <a class="btn btn-secondary" href="'.$base.'copy&amp;event='.$id.'">'.self::tr('copy').'</a>';
                    if (self::can('H16',$e) && !empty($e['template']) && !$e['source_key']) $html.=self::form('generate',$e).self::submit('generate');
                    if (self::can('H10',$e)) $html.=self::form('delete',$e).self::submit('delete','data-cc-confirm="'.S::h($title).'"');
                    $html.='</article>';
                }
                if (!$rows) $html.=self::tr('empty');
            }
        }
        return $html.'</section>';
    }
}
