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
            $items['tournament:'.$t->id]=self::tr('tournament').' · '.$t->title.' · '.$t->event_date;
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
        return '<label>'.self::tr($key).' '.$input.'</label>';
    }

    private static function labels(array $keys): array
    {
        return array_combine($keys,array_map(self::tr(...),$keys));
    }

    private static function select(string $key,array $options,mixed $value='',string $prefix='cc'): string
    {
        $multi=is_array($value);
        $html='<label>'.self::tr($key).' <select name="'.$prefix.'['.$key.']'.($multi?'[]" multiple size="6':'').'">';
        foreach ($options as $id=>$name) $html.='<option value="'.S::h($id).'"'.(in_array((string)$id,array_map('strval',(array)$value),true)?' selected':'').'>'.S::h($name).'</option>';
        return $html.'</select></label>';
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
        return self::select('venue',$options,!empty($e['snapshot'])?'keep':0,$prefix);
    }

    private static function form(string $task,array $row=[]): string
    {
        return '<form method="post" class="mm-cc-form">'.HTMLHelper::_('form.token')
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
                .self::field('title',$c).self::field('position',$c,'number').self::field('disabled',$c,'checkbox')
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
        $html=self::form('save',$e).self::field('title',$e).self::field('external',$e,'checkbox');
        if (empty($e['id'])) $html.=self::field('youth',$e,'checkbox');
        $cat=[];
        foreach (self::categories() as $id=>$c) if (empty($c['disabled']) || in_array($id,$e['categories']??[],true))
            $cat[$id]=self::section($c['section']).' · '.$c['title'];
        $html.=self::select('categories',$cat,$e['categories']??[]).self::select('status',self::labels(self::STATES),$e['status']??'confirmed');
        if (self::can('H22',$e)) $html.=self::select('visibility',self::labels(['draft','public','groups']),$e['visibility']??'draft')
            .self::select('groups',self::groups(),$e['groups']??[]);
        elseif (($e['visibility']??'')==='groups') foreach ($e['groups'] as $g) $html.='<input type="hidden" name="cc[groups][]" value="'.(int)$g.'">';
        if (self::can('H15',$e)) {
            $choices=[''=>'—']+self::sources();
            if (!empty($e['source_key'])) $choices[$e['source_key']]??=self::tr('unavailable');
            $html.=self::select('source',$choices,$e['source_key']??'');
        } elseif (!empty($e['source_key'])) $html.='<input type="hidden" name="cc[source]" value="'.S::h($e['source_key']).'">';
        if (self::can('H16',$e)) $html.=self::select('template',[0=>'—']+TemplateDesk::options(),$e['template']??0);
        $html.='<p>'.self::tr('parts_hint').'</p>'.self::repeatFields('parts',($e['parts']??[])?:[[]],static function($part,$prefix) use ($e) {
            $fields='<input type="hidden" name="'.$prefix.'[uid]" value="'.S::h($part['uid']??'').'">';
            foreach (['start'=>'date','time'=>'time','end'=>'date','until'=>'time','label'=>'text','note'=>'text','place'=>'text'] as $key=>$type)
                $fields.=self::field($key,$part,$type,$prefix);
            return $fields.self::venue($part,$prefix).self::select('status',[''=>'—']+self::labels(self::STATES),$part['status']??'',$prefix)
                .(empty($e['recurring'])?'<button type="button" data-cc-remove>'.self::tr('remove').'</button>':'');
        });
        if (empty($e['id']) && self::can('H11',$e)) $html.=self::select('repeat',[''=>self::tr('individual')]+self::labels(['weekly','fortnight','monthly','ordinal','annual'])).self::field('count',['count'=>2],'number');
        $html.=self::venue($e).self::field('season',$e);
        foreach (self::META as $key) $html.=self::field($key,$e,match($key){'description','directions'=>'textarea','deadline','meettime'=>'datetime-local','map'=>'url',default=>'text'});
        if (self::can('H21',$e)) $html.=self::field('contact',$e);
        if (self::can('H20',$e)) $html.=self::linkFields($e);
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
        $html='<section class="mm-cc" data-cc-confirm-label="'.self::tr('delete').'?"><nav class="mm-tabs">';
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
                        $html.='<article data-cc-item><strong>'.S::h($e['title'].' · '.$e['parts'][0]['start']).'</strong> · '
                            .self::tr($e['visibility']).' · '.self::tr($e['status']).'<p>'.self::tr('managed_match').'</p>'
                            .(!empty($e['pending_sync'])?'<p>'.self::tr('pending_sync').'</p>':'').'</article>';
                        continue;
                    }
                    $title=$e['source_key']?($sources[$e['source_key']]??self::tr('unavailable')):$e['title'].' · '.($e['parts'][0]['start']??'');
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
