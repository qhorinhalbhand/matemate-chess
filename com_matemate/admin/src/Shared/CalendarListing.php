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
            $color=self::eventColour($cats,$ids);
            $short=$e['short_title']??'';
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
                if ($search!=='' && mb_stripos(implode(' ',[$title,$short,$description,$location,...$names]),$search)===false) continue;
                $results[]=['isPublic'=>$e['visibility']==='public']+compact('id','color','short','status','title','description','location','links','names','ids','kind')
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

    private static function attributes(array $e): string
    {
        $text=implode(' ',[$e['title'],$e['short'],$e['description'],$e['location'],...$e['names']]);
        return ' data-cc-item data-cc-ids="'.implode(',',array_map('intval',$e['ids'])).'" data-cc-kind="'.S::h($e['kind'])
            .'" data-cc-text="'.S::h($text).'" data-cc-status="'.S::h($e['status']).'" style="--cc-color:'.$e['color'].'"';
    }

    private static function card(array $e,bool $details,bool $ics,bool $open=false): string
    {
        $query=['event'=>$e['id'],'part'=>$e['uid']];
        $link=self::link($query);
        $days=D::local($e['start'])->diff(D::local($e['end']))->days;
        $date=DisplayDate::compact($e['start'],true);
        $time=$e['time']?:self::tr('all_day');
        if ($e['until']) $time.='–'.$e['until'];
        if ($days===1 && $e['until']) $time.=' (+1)';
        elseif ($days) $date.=' '.self::tr('to').' '.DisplayDate::compact($e['end']);
        $summary='<time datetime="'.$e['start'].'">'.S::h($date).'</time><span>'.S::h($time).'</span>'
            .'<strong>'.S::h($e['short']?:$e['title']).'</strong><span>'.S::h(explode(',',explode(' · ',$e['location'])[0])[0]).'</span>'
            .($e['status']==='confirmed'?'':'<b>'.S::h($e['caption']).'</b>');
        $html='<article class="mm-cc-row"'.self::attributes($e).(!empty($e['next'])?' data-cc-next':'').'>';
        if (!$details) return $html.'<a class="mm-cc-line" href="'.$link.'">'.$summary.'</a></article>';
        $when=DisplayDate::full($e['start']).' '.($e['time']?:self::tr('all_day'));
        if ($days || $e['until']) $when.=' – '.($days?DisplayDate::full($e['end']).' ':'').$e['until'];
        if ($e['time']) $when.=self::tr('clock');
        if ($e['until']) {
            $minutes=D::minutes($e);
            $when.=' · '.self::tr('duration').' '.intdiv($minutes,60).' h '.($minutes%60?($minutes%60).' min':'');
        }
        $html.='<details'.($open?' open':'').'><summary class="mm-cc-line">'.$summary.'</summary><div class="mm-cc-body">'
            .'<h3><a href="'.$link.'">'.S::h($e['title']).'</a></h3><p>'.S::h($when).' · '.S::h($e['caption']).'</p>'
            .'<p>'.S::h(implode(' · ',array_filter([$e['location'],...$e['names']]))).'</p>';
        $html.='<p>'.nl2br(S::h($e['description'])).'</p>';
            foreach (['organiser','directions','meeting','meettime','deadline'] as $key)
                if ($e[$key]) $html.='<p><b>'.self::tr($key).'</b> '.S::h(in_array($key,['meettime','deadline'])?DisplayDate::full($e[$key]).' '.substr($e[$key],11,5):$e[$key]).'</p>';
            if ($e['origin']) $html.='<a href="'.S::h(Route::_($e['origin'],false)).'">'.self::tr($e['kind']).'</a> ';
            if ($e['map']) $e['links'][]=['url'=>$e['map'],'label'=>self::tr('map')];
            foreach ($e['links'] as $link) if (preg_match('~^https?://~i',$link['url']))
                $html.='<a rel="noreferrer" href="'.S::h($link['url']).'">'.S::h($link['label']).'</a> ';
            if ($ics) $html.='<a href="'.self::feedUrl($query).'">ICS</a>';
        return $html.'</div></details></article>';
    }

    private static function monthGrid(string $month,array $events,string $today,bool $feeds): string
    {
        $first=D::local($month.'-01');
        $url=fn($value)=>self::link(['ccmode'=>'month','month'=>$value]);
        $html='<div data-cc-month-view><nav class="mm-cc-nav"><a data-cc-prev aria-label="'.self::tr('prev').'" href="'.$url($first->modify('-1 month')->format('Y-m')).'">←</a>'
            .'<h3>'.S::h(DisplayDate::month($month)).'</h3><a data-cc-forward aria-label="'.self::tr('forward').'" href="'.$url($first->modify('+1 month')->format('Y-m')).'">→</a>'
            .'<a data-cc-today href="'.$url(substr($today,0,7)).'">'.self::tr('today').'</a>'
            .'<select data-cc-month aria-label="'.self::tr('month').'">';
        for ($i=1;$i<=12;$i++) {
            $value=sprintf('%02d',$i);
            $html.='<option value="'.$value.'"'.($value===$first->format('m')?' selected':'').'>'.$value.'</option>';
        }
        $html.='</select><input data-cc-year aria-label="'.self::tr('year').'" type="number" min="1000" max="9999" value="'.$first->format('Y').'">'
            .'<button type="button" data-cc-jump="'.self::link(['ccmode'=>'month']).'">'.self::tr('go').'</button></nav><div class="mm-cc-month">';
        for ($n=1;$n<=7;$n++) {
            $monday='2024-01-0'.$n;
            $html.='<strong><span>'.DisplayDate::weekday($monday).'</span><abbr>'.DisplayDate::weekday($monday,true).'</abbr></strong>';
        }
        $offset=(int)$first->format('N')-1;
        $html.=str_repeat('<div class="mm-cc-gap"></div>',$offset);
        $days='';
        $count=(int)$first->format('t');
        for ($n=1;$n<=$count;$n++) {
            $day=$month.'-'.sprintf('%02d',$n);
            $label=DisplayDate::full($day);
            $items=array_filter($events,fn($e)=>D::overlaps($e,$day,$day));
            $html.='<div class="mm-cc-cell" data-cc-day="'.$day.'"'.($day===$today?' aria-current="date"':($day<$today?' data-cc-past':'')).'>'
                .'<button type="button" aria-label="'.S::h($label).'" data-cc-select><time datetime="'.$day.'">'.$n.'</time></button>';
            $days.='<section hidden data-cc-date="'.$day.'"><h3 tabindex="-1">'.S::h($label).'</h3>';
            foreach ($items as $e) {
                $title=($e['status']==='confirmed'?'':$e['caption'].' · ').($e['start']===$day?$e['time']:'↪').' '.($e['short']?:$e['title']);
                $html.='<article'.self::attributes($e).'><a href="'.self::link(['event'=>$e['id'],'part'=>$e['uid']]).'" title="'.S::h($title).'">'.S::h($title).'</a></article>';
                $days.=self::card($e,true,$feeds && $e['isPublic']);
            }
            $days.='<p data-cc-day-empty>'.self::tr('empty').'</p></section>';
            $html.='<button type="button" hidden data-cc-more="'.self::tr('more').'"></button></div>';
        }
        return $html.str_repeat('<div class="mm-cc-gap"></div>',(7-($offset+$count)%7)%7).'</div><div data-cc-day-list>'.$days.'</div></div>';
    }

    public static function site(?object $module=null,bool $feed=false): string
    {
        $app=Factory::getApplication();
        $input=$app->getInput();
        $params=$module??$app->getParams();
        $opts=self::options();
        $now=new \DateTimeImmutable('now',D::zone());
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
        $html='<section class="mm-cc"'.($module?'':' data-cc-public').'>';
        foreach ($events as &$candidate) if ($current($candidate) && $candidate['status']!=='cancelled') {
            $candidate['next']=true;
            break;
        }
        unset($candidate);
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
            $html.='<div class="mm-cc-form mm-cc-tools"><label>'.self::tr('search').' <input type="search" data-cc-search value="'.S::h($search).'"></label>';
            $html.='<button hidden type="button" data-cc-toggle aria-expanded="false">'.self::tr('filter_toggle').'</button><div data-cc-filters>';
            $sections=[];
            foreach (self::categories(true) as $id=>$c) $sections[$c['section']][$id]=$c['title'];
            foreach ($sections as $section=>$choices) {
                $html.='<details><summary>'.S::h(self::section($section)).'</summary>';
                foreach ($choices as $key=>$name) $html.='<label><input type="checkbox" data-cc-group="'.S::h($section).'" value="'.$key.'"'.(in_array($key,$filters)?' checked':'').'> '.S::h($name).'</label>';
                $html.='</details>';
            }
            $html.='</div><button type="button" data-cc-reset>'.self::tr('reset').'</button><div data-cc-active></div></div>';
        }
        if ($mode==='month') {
            $month=$input->getString('month','');
            if (!preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D',$month)) $month=$now->format('Y-m');
            $html.=self::monthGrid($month,$events,$now->format('Y-m-d'),(bool)$opts['feeds']);
        } else {
            if (!$event) $events=array_filter($events,fn($e)=>$current($e)===($mode==='list'));
            if ($mode==='archive') $events=array_reverse($events);
            $month='';
            if (!$event) $html.='<button type="button" data-cc-sort aria-pressed="'.($mode==='archive'?'true':'false').'">'.self::tr('sort').' ↕</button>';
            $html.='<div data-cc-list>';
            foreach ($events as $e) {
                if ($month!==substr($e['start'],0,7)) {
                    if ($month) $html.='</section>';
                    $month=substr($e['start'],0,7);
                    $html.='<section data-cc-period>'.($event?'':'<h3>'.S::h(DisplayDate::month($month)).'</h3>');
                }
                $html.=self::card($e,true,$opts['feeds'] && $e['isPublic'],(bool)$event);
            }
            $html.=($month?'</section>':'').'</div>';
            $html.='<p data-cc-empty'.($events?' hidden':'').'>'.self::tr('empty').'</p>';
        }
        if ($opts['feeds'] && !$event) $html.='<label>'.self::tr('subscribe').' <input data-cc-feed readonly value="'.self::feedUrl().'"></label> <button type="button" data-cc-copy>'.self::tr('copy_link').'</button> <a data-cc-download href="'.self::feedUrl().'">ICS</a>';
        return $html.'</section>';
    }
}
