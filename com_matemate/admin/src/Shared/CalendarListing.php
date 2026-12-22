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

trait CalendarListing
{
    private static function section(string $key): string
    {
        return isset(self::DEFAULTS[$key])?self::tr($key):$key;
    }

    private static function address(string $snapshot): string
    {
        $v=json_decode($snapshot,true)?:[];
        return implode(', ',array_filter(array_map(fn($k)=>$v[$k]??'',['name','room','street','postal_code','city','country','directions'])));
    }

    /** Only dated days with rounds or public activities may be projected. */
    private static function schedule(object $t): array
    {
        $parts=[];
        $days=Schedule::read($t);
        if (!$days && $t->event_date) $days=[['date'=>$t->event_date,'uid'=>'event','times'=>[substr($t->event_time??'',0,5)]]];
        foreach ($days as $day) {
            if (!$day['date']) continue;
            $times=$day['times'];
            foreach ($day['events']??[] as $activity)
                if (empty($activity['internal']) && ($activity['state']??'')!=='cancelled') $times[]=$activity['time'];
            if (!$times) continue;
            sort($times);
            $parts[]=['uid'=>'t'.(int)$t->id.'-'.$day['uid'],'start'=>$day['date'],'end'=>$day['date'],
                'time'=>array_values(array_filter($times))[0]??'','until'=>'','label'=>$day['name']??'','note'=>$day['note']??'',
                'status'=>!empty($day['tentative'])?'tentative':'','snapshot'=>$t->venue_snapshot??'','place'=>$t->location??'',
                'modified'=>max(0,(int)strtotime(($t->modified??$t->created??'2000-01-01').' UTC')-946684800)];
        }
        return $parts;
    }

    private static function projection(array $e,array $linked): ?array
    {
        if (!$e['source_key'] || str_starts_with($e['source_key'],'match:')) return $e;
        [$kind,$id]=explode(':',$e['source_key']);
        $id=(int)$id;
        $e['parts']=[];
        if ($kind==='series') {
            $source=SeriesService::find($id,true);
            if (!$source) return null;
            foreach (SeriesService::events($id,true) as $item) {
                if (isset($linked['tournament:'.$item->id])) continue;
                $t=S::tournament((int)$item->id);
                if (!$t || !$t->published) continue;
                foreach (self::schedule($t) as $p) {
                    $p['label']=trim($t->title.' '.$p['label']);
                    $e['parts'][]=$p;
                }
            }
        } else {
            $source=S::tournament($id);
            if (!$source || !$source->published) return null;
            $e['parts']=self::schedule($source);
        }
        $e['title']=$source->title;
        $e['snapshot']=($source->venue_snapshot??'')?:$e['snapshot'];
        $e['origin']='index.php?option=com_matemate&view='.$kind.'&id='.$id;
        return $e;
    }

    private static function events(object $params,bool $feed,array $filters,string $search,int $event,string $part): array
    {
        $cats=self::categories();
        $sections=array_column($cats,'section','id');
        $rows=self::rows();
        $linked=array_column(array_filter($rows,fn($row)=>!empty($row['source_key'])),'id','source_key');
        $results=[];
        $sources=array_filter((array)$params->get('cc_sources',[]));
        $mandatory=array_filter((array)$params->get('cc_categories',[]));
        $requiredGroups=array_filter((array)$params->get('cc_sections',[]));
        foreach ($rows as $id=>$row) {
            if (($event && $event!==$id) || !self::visible($row,$feed)) continue;
            $kind=$row['source_key']?explode(':',$row['source_key'])[0]:($row['external']?'external':'manual');
            if ($sources && !in_array($kind,$sources,true)) continue;
            $ids=$row['categories'];
            if (array_diff($requiredGroups,array_intersect_key($sections,array_flip($ids)))) continue;
            if (!D::matches($ids,$mandatory,$sections) || !D::matches($ids,$filters,$sections)) continue;
            $e=self::projection($row,$linked);
            if (!$e) continue;
            $names=[];
            $links=$e['links'];
            foreach ($ids as $cat) {
                if (!isset($cats[$cat]) || !empty($cats[$cat]['disabled'])) continue;
                $names[]=$cats[$cat]['title'];
                array_push($links,...($cats[$cat]['links']??[]));
            }
            $links=array_filter($links,fn($link)=>!$link['season'] || $link['season']===$e['season']);
            foreach ($e['parts'] as $p) {
                if ($part!=='' && $p['uid']!==$part) continue;
                $status=$e['status']==='cancelled'?'cancelled':(($p['status']??'')?:$e['status']);
                $location=($p['place']??'')?:self::address(($p['snapshot']??'')?:$e['snapshot']);
                $location=implode(' · ',array_filter([$location?:$e['location'],$e['room']]));
                $title=implode(' · ',array_filter([$e['title'],$p['label']??'']));
                $description=implode("\n",array_filter([$e['description'],$p['note']??'']));
                if ($search!=='' && mb_stripos(implode(' ',[$title,$description,$location,...$names]),$search)===false) continue;
                $results[]=['isPublic'=>$e['visibility']==='public']+compact('id','status','title','description','location','links','names','ids','kind')
                    +['revision'=>(int)$e['revision']+($p['modified']??0),'caption'=>self::tr($status),'origin'=>$e['origin']??'']
                    +array_intersect_key($p,array_flip(['start','end','time','until','uid']))
                    +array_intersect_key($e,array_flip(self::META));
            }
        }
        usort($results,fn($a,$b)=>[$a['start'],$a['time'],$a['title']]<=>[$b['start'],$b['time'],$b['title']]);
        return $results;
    }

    private static function link(array $query=[]): string
    {
        $input=Factory::getApplication()->getInput();
        $url='index.php?option=com_matemate&view=calendar';
        if ($input->getCmd('view')==='calendar' && $input->getInt('Itemid')) $url.='&Itemid='.$input->getInt('Itemid');
        return S::h(Route::_($url.'&'.http_build_query($query),false));
    }

    private static function feedUrl(array $query=[]): string
    {
        $item=Factory::getApplication()->getInput()->getInt('Itemid');
        return S::h(Uri::root().'index.php?option=com_matemate&view=calendar&format=raw&ics=1'.($item?'&Itemid='.$item:'').'&'.http_build_query($query));
    }

    private static function card(array $e,bool $details,bool $ics): string
    {
        $query=['event'=>$e['id'],'part'=>$e['uid']];
        $when=$e['start'].' '.$e['time'].($e['end']!==$e['start']?' – '.$e['end']:'').($e['until']?' – '.$e['until']:'');
        $html='<article data-cc-item data-cc-ids="'.implode(',',array_map('intval',$e['ids'])).'" data-cc-kind="'.S::h($e['kind']).'">'
            .'<strong>'.S::h($when).' · '.S::h($e['caption']).'</strong><h3><a href="'.self::link($query).'">'.S::h($e['title']).'</a></h3>'
            .'<p>'.S::h(implode(' · ',array_filter([$e['location'],...$e['names']]))).'</p>';
        if ($details) {
            $html.='<p>'.nl2br(S::h($e['description'])).'</p>';
            foreach (['organiser','directions','meeting','meettime','deadline'] as $key)
                if ($e[$key]) $html.='<p><b>'.self::tr($key).'</b> '.S::h(in_array($key,['meettime','deadline'])?str_replace('T',' ',$e[$key]):$e[$key]).'</p>';
            if ($e['origin']) $html.='<a href="'.S::h(Route::_($e['origin'],false)).'">'.self::tr($e['kind']).'</a> ';
            if ($e['map']) $e['links'][]=['url'=>$e['map'],'label'=>self::tr('map')];
            foreach ($e['links'] as $link) if (preg_match('~^https?://~i',$link['url']))
                $html.='<a rel="noreferrer" href="'.S::h($link['url']).'">'.S::h($link['label']).'</a> ';
            if ($ics) $html.='<a href="'.self::feedUrl($query).'">ICS</a>';
        }
        return $html.'</article>';
    }

    public static function site(?object $module=null,bool $feed=false): string
    {
        $app=Factory::getApplication();
        $input=$app->getInput();
        $params=$module??$app->getParams();
        $opts=self::options();
        $now=new \DateTimeImmutable('now',new \DateTimeZone('Europe/Berlin'));
        $archive=$opts['archive'] && $params->get('cc_archive',1);
        $event=$module?0:$input->getInt('event',0);
        $part=$event?$input->getCmd('part',''):'';
        $filterable=!$module && $params->get('cc_filters',1);
        $filters=$feed && $filterable?$input->get('category',[],'array'):[];
        if (!is_array($filters) || array_filter($filters,fn($i)=>!is_scalar($i) || !ctype_digit((string)$i))) $filters=[-1];
        $search=$feed && $filterable?trim($input->getString('q','')):'';
        $events=self::events($params,$feed,$filters,$search,$event,$part);
        $current=fn($p)=>($p['end'].' '.($p['until']?:'23:59'))>=$now->format('Y-m-d H:i');
        if (!$archive || $module) $events=array_filter($events,$current);
        if ($feed) return D::feed($opts['feeds']?$events:[],Uri::getInstance()->getHost());
        $wa=$app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_matemate.calendar','com_matemate/calendar.css',['version'=>'auto']);
        $wa->registerAndUseScript('com_matemate.calendar','com_matemate/calendar.js',['version'=>'auto'],['defer'=>true]);
        $html='<section class="mm-cc">';
        if ($module) {
            foreach (array_slice($events,0,max(1,min(100,(int)$params->get('cc_count',5)))) as $e) $html.=self::card($e,(bool)$params->get('cc_details',0),false);
            if (!$events) $html.=self::tr('empty');
            if ($params->get('cc_link',1)) $html.='<a href="'.self::link().'">'.Text::_('COM_MATEMATE_CLUB_CALENDAR').'</a>';
            return $html.'</section>';
        }
        $mode=$event?'detail':$input->getCmd('ccmode',$params->get('cc_view','list'));
        $modes=$archive?['list','month','archive']:['list','month'];
        if (!$event && !in_array($mode,$modes,true)) $mode='list';
        $html.='<h2>'.Text::_('COM_MATEMATE_CLUB_CALENDAR').'</h2><nav class="mm-tabs">';
        foreach ($modes as $tab) $html.='<a href="'.self::link(['ccmode'=>$tab]).'"'.($mode===$tab?' aria-current="page"':'').'>'.self::tr($tab).'</a>';
        $html.='</nav>';
        if ($filterable && !$event) {
            $html.='<div class="mm-cc-form"><label>'.self::tr('search').' <input type="search" data-cc-search value="'.S::h($search).'"></label>';
            $sections=[];
            foreach (self::categories(true) as $id=>$c) $sections[$c['section']][$id]=$c['title'];
            foreach ($sections as $section=>$choices) {
                $html.='<details><summary>'.S::h(self::section($section)).'</summary>';
                foreach ($choices as $key=>$name) $html.='<label><input type="checkbox" data-cc-group="'.S::h($section).'" value="'.$key.'"'.(in_array($key,$filters)?' checked':'').'> '.S::h($name).'</label>';
                $html.='</details>';
            }
            $html.='</div>';
        }
        if ($mode==='month') {
            $month=$input->getString('month','');
            if (!preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D',$month)) $month=$now->format('Y-m');
            $first=D::local($month.'-01');
            $html.='<nav>';
            foreach ([-1=>'←',0=>$month,1=>'→'] as $i=>$text) $html.='<a href="'.self::link(['ccmode'=>'month','month'=>$first->modify("$i month")->format('Y-m')]).'">'.$text.'</a> ';
            $html.='</nav><div class="mm-cc-month">';
            for ($n=1;$n<=$first->format('t');$n++) {
                $day=$month.'-'.sprintf('%02d',$n);
                $html.='<div><time datetime="'.$day.'">'.$n.'</time>';
                foreach ($events as $e) if (D::overlaps($e,$day,$day)) $html.=self::card($e,false,false);
                $html.='</div>';
            }
            $html.='</div>';
        } else {
            if (!$event) $events=array_filter($events,fn($e)=>$current($e)===($mode==='list'));
            if ($mode==='archive') $events=array_reverse($events);
            foreach ($events as $e) $html.=self::card($e,true,$opts['feeds'] && $e['isPublic']);
            $html.='<p data-cc-empty'.($events?' hidden':'').'>'.self::tr('empty').'</p>';
        }
        if ($opts['feeds'] && !$event) $html.='<label>'.self::tr('subscribe').' <input data-cc-feed readonly value="'.self::feedUrl().'"></label> <button type="button" data-cc-copy>'.self::tr('copy_link').'</button> <a data-cc-download href="'.self::feedUrl().'">ICS</a>';
        return $html.'</section>';
    }
}
