<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;

trait CalendarManagement
{
    /** Render public source values only. Never return the raw tournament or unpublished plans. */
    public static function sourcePreview(object $app,object $post): void
    {
        $id=$post->getInt('calendar_id');
        $e=$id?(self::rows()[$id]??[]):['youth'=>(bool)$post->getInt('youth')];
        self::check(($id?($e && self::editable($e)):self::can('H04',$e)) && self::can('H15',$e));
        $key=$post->getString('source');
        self::check(isset(self::sources($e['source_key']??'')[$key]));
        [$kind,$ref]=explode(':',$key);
        $data=self::projection(['source_key'=>$key]);
        self::check($data!==null);
        $view=$kind==='series'?'series':'tournaments';
        $edit=Rights::allows($app->getIdentity(),$kind==='series'?'G03':'C03',[$kind=>(int)$ref]);
        $preview=['title'=>$data['title'],'sync'=>self::tr('synchronised'),'days'=>[],
            'link'=>$edit?'index.php?option=com_matemate&view='.$view.'&id='.(int)$ref:'','label'=>self::tr('edit_source')];
        foreach ($data['parts'] as $part) {
            $when=DisplayDate::full($part['start']).' '.$part['time'].($part['until']?'–'.$part['until']:'');
            $preview['days'][]=implode(' · ',array_filter([$part['label'],$when,$part['note'],$part['place']?:self::address($part['snapshot'])]));
        }
        if (!$preview['days']) $preview['days'][]=self::tr('no_date');
        $app->setHeader('Content-Type','application/json',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->sendHeaders();
        echo json_encode($preview,JSON_THROW_ON_ERROR);
        $app->close();
    }

    /** Next active occurrence, or last known date for expired events. */
    private static function calendarPeriod(array $parts,string $now): array
    {
        $current=[];
        $last=['',''];
        foreach ($parts as $p) {
            $when=[$p['start'],$p['time']];
            $last=max($last,$when);
            if ($p['end'].' '.($p['until']?:'23:59')>=$now) $current[]=$when;
        }
        return [...($current?min($current):$last),count($current)];
    }

    private static function calendarDiagnosis(array $e,?array $live,array $menus,array $sections,string $kind): string
    {
        $reason='';
        if (!$live) {
            [$entity,$ref]=explode(':',$e['source_key']);
            $table=$entity==='series'?'series':'tournaments';
            $right=$entity==='series'?'G01':'C01';
            $allowed=Rights::allows(Factory::getApplication()->getIdentity(),$right,[$entity=>(int)$ref]);
            $exists=$allowed && S::db()->setQuery("SELECT id FROM #__matemate_$table WHERE id=".(int)$ref)->loadResult();
            $reason=self::tr($exists?'not_published':'unavailable');
        } elseif (!$live['parts']) $reason=self::tr('no_date');
        elseif (!empty($e['youth']) && $e['visibility']==='public' && !empty(Rights::youth()['private'])) $reason=self::tr('private_youth');
        elseif ($e['visibility']==='draft') $reason=self::tr('draft');
        $html='<details><summary>'.self::tr('general_visibility').' · '.self::tr($e['visibility']).' · '.self::tr($e['status'])
            .' · '.sprintf(self::tr('day_count'),count($live['parts']??[])).'</summary><table><caption>'.self::tr('menu_check').'</caption><tbody>';
        $line=static fn($name,$why)=>'<tr><th scope="row">'.S::h($name).'</th><td>'.($why?self::tr('excluded_view').' · '.S::h($why):self::tr('matched')).'</td></tr>';
        $html.=$line(self::tr('general_calendar'),$reason);
        foreach ($menus as [$name,$params,$teams,$seasons]) {
            $why=$reason;
            $sources=array_filter((array)$params->get('cc_sources',[]));
            if (!$why && $sources && !in_array($kind,$sources,true)) $why=self::tr('wrong_source');
            if (!$why && $teams!==null && !isset($teams[$e['source_key']])) $why=self::tr('wrong_squad');
            if (!$why && $seasons!==null && !isset($seasons[$e['source_key']])) $why=self::tr('wrong_season');
            $html.=$line($name,$why?:self::menuMismatch($params,$e['categories'],$sections));
        }
        return $html.'</tbody></table></details>';
    }

    private static function sourceSelected(string $filter,string $kind): bool
    {
        if ($filter==='own') return in_array($kind,['manual','external'],true);
        return $filter==='' || $filter===$kind;
    }

    private static function calendarIndex(object $input,array $rows,string $base): string
    {
        $now=(new \DateTimeImmutable('now',D::zone()))->format('Y-m-d H:i');
        $tab=$input->getCmd('period','upcoming');
        $tabs=['upcoming','past','archive','all'];
        if (!in_array($tab,$tabs,true)) $tab='upcoming';
        $categories=self::categories();
        $sections=array_column($categories,'section','id');
        $settings=[
            'period'=>self::labels($tabs),'category'=>array_column($categories,'title','id'),
            'sources'=>self::labels(['own','manual','external','tournament','series','match']),
            'visibility'=>self::labels(['public','groups','draft','registered','team']),'status'=>self::labels(self::STATES),
            'month'=>array_combine(range(1,12),range(1,12)),'limit'=>[20=>20,50=>50,100=>100],
        ];
        $size=$input->getInt('limit',20);
        if (!isset($settings['limit'][$size])) $size=20;
        $year=$input->getInt('year');
        $query=['period'=>$tab,'limit'=>$size,'year'=>($year>=1000 && $year<=9999?$year:''),'search'=>trim($input->getString('search',''))];
        $html='<form method="get" class="mm-cc-form"><input type="hidden" name="option" value="com_matemate">'
            .'<input type="hidden" name="view" value="calendar">';
        foreach ($settings as $key=>$options) {
            $query[$key]??=(string)$input->getCmd($key, $key==='sources'?'own':'');
            if (!in_array($key,['limit','period'],true)) $options=[''=>self::tr('all')]+$options;
            if (!isset($options[$query[$key]])) $query[$key]='';
            $html.='<label>'.self::tr($key).'<select name="'.$key.'">';
            foreach ($options as $k=>$label) $html.='<option value="'.S::h($k).'"'.((string)$query[$key]===(string)$k?' selected':'').'>'.S::h($label).'</option>';
            $html.='</select></label>';
        }
        $html.='<label>'.self::tr('year').'<input name="year" type="number" min="1000" max="9999" value="'.$query['year'].'"></label>'
            .'<label>'.self::tr('search').'<input name="search" type="search" value="'.S::h($query['search']).'"></label>'
            .'<button class="btn btn-primary">'.self::tr('search').'</button></form>';
        $menus=[];
        $levels=array_map('intval',Factory::getApplication()->getIdentity()->getAuthorisedViewLevels());
        if ($levels) {
            $sql="SELECT title,params FROM #__menu WHERE published=1 AND client_id=0 AND access IN (".implode(',',$levels)
                .") AND link LIKE 'index.php?option=com_matemate&view=calendar%'";
            foreach (S::db()->setQuery($sql)->loadAssocList() as $item) {
                $params=new \Joomla\Registry\Registry($item['params']);
                $menus[]=[$item['title'],$params,self::teamFilter($params,'team'),self::teamFilter($params,'season')];
            }
        }
        if (self::sourceSelected($query['sources'],'tournament')) {
            // Include protected legacy links in the suppression set before filtering by editor rights.
            $all=self::rows();
            $existing=array_fill_keys(array_column($all,'source_key'),true);
            foreach (self::automaticTournaments($all,$categories,0) as $index=>$event) {
                if (!isset($existing[$event['source_key']]) && self::editable($event)) $rows[$index]=$event;
            }
        }
        $editors=self::sourceSelected($query['sources'],'match')?Squads::fixtureEditors():[];
        $found=[];
        foreach ($rows as $id=>$row) {
            $archived=!empty($row['archived']);
            if ($tab!=='all' && $archived!==($tab==='archive')) continue;
            $kind=$row['source_key']?explode(':',$row['source_key'])[0]:($row['external']?'external':'manual');
            if (!self::sourceSelected($query['sources'],$kind)
                || ($query['visibility'] && $query['visibility']!==$row['visibility'])
                || ($query['status'] && $query['status']!==$row['status'])
                || ($query['category'] && !in_array((int)$query['category'],$row['categories'],true))) continue;
            $live=self::projection($row);
            $parts=$live['parts']??[];
            [$date,$time,$count]=self::calendarPeriod($parts,$now);
            if ($tab==='past' && ($count || !$date)) continue;
            if ($tab==='upcoming' && !$count && $date) continue;
            if ($query['month'] || $query['year']) {
                $matches=false;
                foreach ($parts as $p) {
                    $year=$query['year']?:(int)substr($p['start'],0,4);
                    if (!$query['year'] && $query['month'] && $year.'-'.sprintf('%02d',$query['month'])<substr($p['start'],0,7)) $year++;
                    $first=sprintf('%04d-%02d-01',$year,$query['month']?:1);
                    $last=$query['month']?D::local($first)->format('Y-m-t'):$year.'-12-31';
                    if (D::overlaps($p,$first,$last)) {$matches=true; break;}
                }
                if (!$matches) continue;
            }
            $title=$live['title']??self::tr('unavailable');
            if ($query['search']!=='' && mb_stripos(implode(' ',[$title,$row['short_title']??'',$row['description']??'',$row['location']??'']),$query['search'])===false) continue;
            $found[$id]=compact('date','time','title','kind','count','archived','row','live');
        }
        uasort($found,fn($a,$b)=>[$a['date'],$a['time'],$a['title']]<=>[$b['date'],$b['time'],$b['title']]);
        if ($tab==='past') $found=array_reverse($found,true);
        $pages=max(1,(int)ceil(count($found)/$size));
        $page=max(1,min($pages,$input->getInt('ccpage',1)));
        $html.='<p>'.count($found).' · '.$page.' / '.$pages.'</p>';
        $html.=str_replace('<form ','<form id="mm-cc-bulk" ',self::form('archive')).'<input type="hidden" name="cc[complete]" value="1">';
        foreach (['archive','restore'] as $op) $html.='<button class="btn btn-secondary" name="cc[action]" value="'.$op.'">'.self::tr($op==='archive'?'put_archive':'restore').'</button>';
        $html.='</form><div class="mm-cc-index">';
        foreach (array_slice($found,($page-1)*$size,$size,true) as $id=>$item) {
            $e=$item['row'];
            $match=$item['kind']==='match';
            $label=self::calendarDiagnosis($e,$item['live'],$menus,$sections,$item['kind']);
            $when=DisplayDate::compact($item['date']).' '.$item['time'];
            if ($item['count']>1) $when.=' (+'.($item['count']-1).')';
            $html.='<article data-cc-item><span>';
            if (!$match && !isset($e['automatic'])) $html.='<input form="mm-cc-bulk" aria-label="'.S::h($item['title']).'" type="checkbox" name="cc[selected]['.$id.']" value="'.(int)$e['revision'].'"> ';
            $html.='<strong>'.S::h($item['title']).'</strong>'.($item['archived']?' · '.self::tr('archive'):'').'</span><span>'.S::h($when).'</span>'
                .'<div>'.$label.'</div>';
            if ($match) {
                $link=$editors[$e['source_key']]??'';
                $html.='<div>'.($link?'<a class="btn btn-primary" href="'.$link.'">'.self::tr('edit').'</a>':self::tr('managed_match'))
                    .(!empty($e['pending_sync'])?'<p>'.self::tr('pending_sync').'</p>':'').'</div>';
            } elseif (isset($e['automatic'])) {
                $tid=(int)$e['automatic']->id;
                if (Rights::allows(Factory::getApplication()->getIdentity(),'C01',['tournament'=>$tid])) {
                    $link=\Joomla\CMS\Router\Route::_('index.php?option=com_matemate&view=tournaments&id='.$tid);
                    $html.='<a class="btn btn-primary" href="'.$link.'">'.self::tr('edit').'</a>';
                }
            } else {
                $html.='<div><a class="btn btn-primary" href="'.$base.'edit&amp;event='.$id.'">'.self::tr('edit').'</a>'
                    .'<details><summary>'.self::tr('actions').'</summary>';
                if (self::can('H14',$e)) $html.='<a class="btn btn-secondary" href="'.$base.'copy&amp;event='.$id.'">'.self::tr('copy').'</a>';
                if (self::can('H16',$e) && !empty($e['template']) && !$e['source_key']) $html.=self::form('generate',$e).self::submit('generate');
                if (self::can('H10',$e)) $html.=self::form('delete',$e).self::submit('delete','data-cc-confirm="'.S::h($item['title']).'"');
                $html.='</details></div>';
            }
            $html.='</article>';
        }
        $html.='</div>';
        foreach ([$page-1=>'previous_page',$page+1=>'next_page'] as $n=>$label) {
            if ($n>0 && $n<=$pages) $html.='<a class="btn btn-secondary" href="'.$base.'list&amp;'.S::h(http_build_query($query+['ccpage'=>$n])).'">'.self::tr($label).'</a> ';
        }
        return $html;
    }
}
