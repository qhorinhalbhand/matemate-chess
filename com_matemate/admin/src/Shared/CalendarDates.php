<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DateTimeImmutable as Date;
use DateTimeZone as Zone;
use Joomla\CMS\Component\ComponentHelper;

final class CalendarDates
{
    public static function matches(array $ids,array $filters,array $groups): bool
    {
        $required=[];
        foreach ($filters as $id) {
            if (!isset($groups[$id])) return false;
            $required[$groups[$id]][]=$id;
        }
        foreach ($required as $set) if (!array_intersect($ids,$set)) return false;
        return true;
    }

    public static function overlaps(array $p,string $first,string $last): bool
    {
        return $p['start']<=$last && ($p['end']>$first || ($p['end']===$first && ($p['until']??'')!=='00:00'));
    }

    public static function zone(): Zone
    {
        $zone=class_exists(ComponentHelper::class)?ComponentHelper::getParams('com_matemate')->get('calendar_timezone','Europe/Berlin'):'';
        static $zones;
        $zones??=Zone::listIdentifiers(Zone::ALL_WITH_BC);
        return new Zone(in_array($zone,$zones,true)?$zone:'Europe/Berlin');
    }

    public static function minutes(array $part): int
    {
        $start=self::local($part['start'],$part['time']);
        $end=isset($part['end_stamp'])?new Date('@'.$part['end_stamp']):self::local($part['end'],$part['until']);
        return intdiv($end->getTimestamp()-$start->getTimestamp(),60);
    }

    public static function local(string $day,string $time=''): Date
    {
        $value=$day.' '.($time?:'00:00');
        $dt=Date::createFromFormat('!Y-m-d H:i',$value,self::zone());
        if (!$dt || $dt->format('Y-m-d H:i')!==$value) throw new \DomainException('COM_MATEMATE_CC_DATE_CHECK');
        return $dt;
    }

    public static function repeat(array $p,string $rule,int $count,int $interval=1,string $through=''): array
    {
        $start=self::local($p['start']);
        $duration=$start->diff(self::local($p['end']));
        $day=(int)$start->format('j');
        $first=$start->modify('first day of this month');
        $out=[];
        $limit=$through!==''?self::local($through):null;
        if ($limit) {
            if ($limit<$start) throw new \DomainException('COM_MATEMATE_CC_DATE_CHECK');
            $count=367;
        }
        if ($interval<1 || $interval>52 || $count<1 || ($through==='' && $count>366)) throw new \DomainException('COM_MATEMATE_CC_DATE_CHECK');
        for ($i=0; count($out)<$count; $i+=$interval) {
            $month=$first->modify("+$i months");
            $next=match($rule) {
                'weekly'=>$start->modify("+$i weeks"),
                'fortnight'=>$start->modify('+'.(2*$i).' weeks'),
                'ordinal'=>$month->modify('+'.((7+$start->format('N')-$month->format('N'))%7+7*intdiv($day-1,7)).' days'),
                'monthly'=>$month->modify('+'.($day-1).' days'),
                'annual'=>$start->modify("+$i years"),
                default=>throw new \DomainException('COM_MATEMATE_CC_DATE_CHECK'),
            };
            if ($limit && $next>$limit) break;
            if (count($out)>=366 || $next->format('Y')>9999) throw new \DomainException('COM_MATEMATE_CC_DATE_CHECK');
            if (in_array($rule,['ordinal','monthly'],true) && $month->format('m')!==$next->format('m')) continue;
            if ($rule==='annual' && $next->format('m')!==$start->format('m')) continue;
            $part=$p;
            if ($i) $part['uid']=bin2hex(random_bytes(12));
            $part['start']=$next->format('Y-m-d');
            $part['end']=$next->add($duration)->format('Y-m-d');
            self::local($part['start'],$part['time']);
            self::local($part['end'],$part['until']);
            $out[]=$part;
        }
        return $out;
    }

    private static function escape(string $value): string
    {
        return strtr($value,["\\"=>"\\\\","\r"=>' ',"\n"=>"\\n",','=>"\\,",';'=>"\\;"]);
    }

    public static function feed(array $events,string $host): string
    {
        $utc=new Zone('UTC');
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//MateMate//Club Calendar//EN','CALSCALE:GREGORIAN'];
        foreach ($events as $e) {
            $status=$e['status'];
            $lines[]='BEGIN:VEVENT';
            $lines[]='UID:'.($e['ics_id']??$e['id']).'-'.$e['uid'].'@'.$host;
            $lines[]='DTSTAMP:'.gmdate('Ymd\THis\Z');
            $lines[]='SEQUENCE:'.(int)$e['revision'];
            $lines[]='STATUS:'.match($status){'cancelled'=>'CANCELLED','tentative'=>'TENTATIVE',default=>'CONFIRMED'};
            $lines[]='SUMMARY:'.self::escape(($status==='moved'?($e['caption']??'').' · ':'').$e['title']);
            $lines[]='LOCATION:'.self::escape($e['location']);
            $description=$e['description'];
            if (($e['kind']??'')==='match') {
                if (!empty($e['unknownTime'])) $description.="\n".\Joomla\CMS\Language\Text::_('COM_MATEMATE_CC_TIME_OPEN');
                foreach ($e['links'] as $link) $description.="\n".$link['label'].' '.$link['url'];
            }
            $lines[]='DESCRIPTION:'.self::escape($description);
            if ($e['time']==='') {
                $lines[]='DTSTART;VALUE=DATE:'.str_replace('-','',$e['start']);
                $lines[]='DTEND;VALUE=DATE:'.self::local($e['end'])->modify('+1 day')->format('Ymd');
            } else {
                $lines[]='DTSTART:'.self::local($e['start'],$e['time'])->setTimezone($utc)->format('Ymd\THis\Z');
                if ($e['until'] || $e['end']!==$e['start']) {
                    $end=isset($e['end_stamp'])?new Date('@'.$e['end_stamp']):self::local($e['end'],$e['until']);
                    if (!$e['until']) $end=$end->modify('+1 day');
                    $lines[]='DTEND:'.$end->setTimezone($utc)->format('Ymd\THis\Z');
                }
            }
            $lines[]='END:VEVENT';
        }
        $lines[]='END:VCALENDAR';
        $out='';
        foreach ($lines as $line) {
            while (strlen($line)>75) {
                $length=75;
                while ((ord($line[$length])&192)===128) $length--;
                $out.=substr($line,0,$length)."\r\n";
                $line=' '.substr($line,$length);
            }
            $out.=$line."\r\n";
        }
        return $out;
    }
}
