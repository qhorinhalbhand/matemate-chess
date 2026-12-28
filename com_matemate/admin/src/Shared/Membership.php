<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;

/**
 * Internal domain data. Controllers must authorise each section before display or patch.
 * Dates are inclusive local calendar days. Values in the sporting table remain legacy input
 * until the first explicit member edit. A second save never imports those values again.
 */
final class Membership
{
    private const EMPTY = [
        'number'=>'','status'=>'unknown','periods'=>[],'permit'=>'unknown',
        'contact'=>['email'=>'','phone'=>'','mobile'=>'','preferred'=>''],
        'address'=>['street'=>'','house'=>'','postcode'=>'','city'=>'','country'=>''],
        'guardian'=>['name'=>'','email'=>'','phone'=>'','mobile'=>''],
        'fees'=>['state'=>'','from'=>'','to'=>'','after'=>'full','extra'=>'0','amount'=>'','start'=>'','end'=>'','interval'=>'monthly'],
    ];
    private const TYPES = ['regular','passive','honorary'];
    public const STATES = ['unknown','active','none','paused'];

    private static function check(bool $valid):void
    {
        if (!$valid) throw new \DomainException('COM_MATEMATE_DATA_INVALID');
    }

    private static function field(mixed $value,int $limit=190):string
    {
        self::check(is_string($value) && mb_check_encoding($value,'UTF-8')
            && mb_strlen($value)<=$limit && !preg_match('/[\x00-\x1f<>]/',$value));
        return trim($value);
    }

    private static function date(string $value):void
    {
        self::check($value==='' || (preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/D',$value,$m)
            && checkdate((int)$m[2],(int)$m[3],(int)$m[1])));
    }

    private static function interval(string $from,string $to):void
    {
        self::date($from);
        self::date($to);
        self::check($to==='' || $from<=$to);
    }

    /** Apply explicit removals before normalising and sorting the complete timeline. */
    public static function editedPeriods(array $stored,mixed $posted,bool $canRemove):array
    {
        self::check(is_array($posted) && count($posted)<=500 && !array_diff_key($stored,$posted));
        $rows=[];
        foreach ($posted as $index=>$row) {
            self::check(is_array($row));
            if (isset($row['remove'])) {
                self::check($canRemove && isset($stored[$index]) && in_array($row['remove'],[1,'1'],true));
                continue;
            }
            $parsed=self::periods([$row]);
            self::check($parsed || !isset($stored[$index]));
            if ($parsed) $rows[]=$parsed[0];
        }
        return $rows;
    }

    private static function periods(mixed $rows):array
    {
        self::check(is_array($rows) && count($rows)<=500);
        $out=[];
        foreach ($rows as $item) {
            self::check(is_array($item) && !array_diff(array_keys($item),['from','to','type']));
            $from=self::field($item['from']??'',10);
            $to=self::field($item['to']??'',10);
            if ($from==='' && $to==='' && ($item['type']??'')==='') continue;
            self::interval($from,$to);
            self::check(in_array($item['type']??null,self::TYPES,true));
            $out[]=['from'=>$from,'to'=>$to,'type'=>$item['type']];
        }
        usort($out,static fn($a,$b)=>strcmp($a['from'],$b['from']));
        foreach ($out as $i=>$item) {
            if ($i) self::check($out[$i-1]['to']!=='' && $out[$i-1]['to']<$item['from']);
        }
        return $out;
    }

    /** Do not invent joining dates for legacy members, or infer membership from a federation ID. */
    public static function legacy(object $player):array
    {
        $r=self::EMPTY;
        $r['status']=$player->membership_status??'unknown';
        if ($r['status']==='member') {
            $r['periods'][]=['from'=>$player->joined_on??'','to'=>'','type'=>'regular'];
        }
        if (isset($player->permit_status)) {
            self::check(in_array($player->permit_status,self::STATES,true));
            $r['permit']=$player->permit_status;
        } elseif (!empty($player->eligible_from) && $player->eligible_from <= (defined('JPATH_ROOT')?self::today():date('Y-m-d'))) {
            $r['permit']='active';
        }
        return $r;
    }

    private static function fees(array $fee):array
    {
        self::check(in_array($fee['state'],['','full','reduced','temporary','waived'],true));
        self::check(in_array($fee['after'],['full','reduced','waived'],true));
        self::interval($fee['from'],$fee['to']);
        if ($fee['state']==='temporary') self::check($fee['from']!=='' && $fee['to']!=='');
        self::check(in_array($fee['extra'],['0','1'],true));
        self::check(in_array($fee['interval'],['monthly','quarterly','halfyearly','yearly'],true));
        self::interval($fee['start'],$fee['end']);
        if ($fee['amount']!=='') {
            self::check((bool)preg_match('/^(\d{1,8})(?:[,.](\d{1,2}))?$/D',$fee['amount'],$m));
            // Exact decimal, never a float.
            $fee['amount']=(int)$m[1].','.str_pad($m[2]??'',2,'0');
        }
        if ($fee['extra']==='1') self::check($fee['amount']!=='' && $fee['amount']!=='0,00' && $fee['start']!=='');
        return $fee;
    }

    public static function apply(array $record,array $patch):array
    {
        self::check(!array_diff_key($patch,self::EMPTY));
        $r=$record+self::EMPTY;
        foreach (['contact','address','guardian','fees'] as $section) {
            if (!array_key_exists($section,$patch)) continue;
            $values=$patch[$section];
            self::check(is_array($values) && !array_diff_key($values,self::EMPTY[$section]));
            foreach ($values as $key=>$value) $r[$section][$key]=self::field($value);
            $email=$r[$section]['email']??'';
            self::check($email==='' || filter_var($email,FILTER_VALIDATE_EMAIL)!==false);
        }
        self::check(in_array($r['contact']['preferred'],['','email','mobile','phone'],true));
        if (array_key_exists('number',$patch)) $r['number']=self::field($patch['number'],64);
        if (array_key_exists('status',$patch)) {
            self::check(in_array($patch['status'],['member','former','planned','unknown','trial','guest','other'],true));
            $r['status']=$patch['status'];
        }
        if (array_key_exists('permit',$patch)) {
            self::check(in_array($patch['permit'],self::STATES,true));
            $r['permit']=$patch['permit'];
        }
        if (array_key_exists('periods',$patch)) $r['periods']=self::periods($patch['periods']);
        if ($r['periods']) {
            $r['status']='member';
            $last=end($r['periods']);
            if ($r['fees']['state']==='' || $r['fees']['state']==='auto') {
                $r['fees']['state']=match($last['type']) {'passive'=>'reduced','honorary'=>'waived',default=>'full'};
            }
            if (!$record['periods'] && $r['permit']==='unknown' && $last['type']!=='regular' && !isset($patch['permit'])) {
                $r['permit']='none';
            }
        } elseif (in_array($r['status'],['member','planned'],true)) {
            $r['status']='unknown';
        }
        if ($r['fees']['state']==='auto') $r['fees']['state']='';
        $r['fees']=self::fees($r['fees']);
        return $r;
    }

    /** A change of category on the next day is not an exit and re-entry. */
    public static function at(array $r,string $day):array
    {
        self::date($day);
        self::check($day!=='');
        $status=$r['status'];
        $type=$joined=$left='';
        if ($r['periods']) {
            $status='planned';
            foreach ($r['periods'] as $i=>$row) {
                if ($row['from']>$day) {
                    if ($i===0) { $type=$row['type']; $joined=$row['from']; $left=$row['to']; }
                    break;
                }
                $type=$row['type'];
                if (!$i || date_create_immutable($left)->modify('+1 day')->format('Y-m-d')!==$row['from']) $joined=$row['from'];
                $left=$row['to'];
                $status=($left!=='' && $left<$day)?'former':'member';
                if ($status==='member') {
                    // Show an actual exit, not the end of one type within continuous membership.
                    for ($j=$i+1;$left!=='' && isset($r['periods'][$j]);$j++) {
                        if (date_create_immutable($left)->modify('+1 day')->format('Y-m-d')!==$r['periods'][$j]['from']) break;
                        $left=$r['periods'][$j]['to'];
                    }
                    break;
                }
            }
        }
        $permit=$r['permit']??'unknown';
        $f=$r['fees']??self::EMPTY['fees'];
        $fee=$f['state'];
        if ($fee==='temporary') {
            if ($day>$f['to']) $fee=$f['after'];
            elseif ($day<$f['from']) $fee=match($type) {'passive'=>'reduced','honorary'=>'waived',default=>'full'};
        }
        $extra=$f['extra']==='1' && $f['start']<=$day && ($f['end']==='' || $day<=$f['end']);
        return compact('status','type','joined','left','permit','fee','extra');
    }

    public static function today():string
    {
        $zone=new \DateTimeZone((string)\Joomla\CMS\Factory::getApplication()->get('offset','UTC'));
        return (new \DateTimeImmutable('now',$zone))->format('Y-m-d');
    }

    public static function enabled():bool
    {
        return defined('JPATH_ROOT') && (bool)ComponentHelper::getParams('com_matemate')->get('members_enabled',0);
    }

    public static function managed(object $db,int $id):bool
    {
        return $id>0 && (bool)$db->setQuery("SELECT 1 FROM #__matemate_members WHERE id=$id")->loadResult();
    }

    /** Read one page or a pre-authorised selection. Never pass this array to the renderer unfiltered. */
    public static function records(object $db,array $players,bool $lock=false):array
    {
        $base=$out=[];
        foreach ($players as $p) {
            $p=(object)$p;
            $id=(int)$p->id;
            self::check($id>0);
            $base[$id]=hash('sha256',json_encode([$id,$p->uuid??null,$p->membership_status??null,$p->joined_on??null,$p->eligible_from??null,$p->permit_status??null],JSON_THROW_ON_ERROR));
            $out[$id]=['revision'=>$base[$id]]+self::legacy($p);
        }
        foreach (array_chunk(array_keys($base),500) as $ids) {
            $query='SELECT * FROM #__matemate_members WHERE id IN ('.implode(',',$ids).') ORDER BY id'.($lock?' FOR UPDATE':'');
            foreach ($db->setQuery($query)->loadAssocList() as $row) {
                $id=(int)$row['id'];
                $out[$id]=['revision'=>hash('sha256',$base[$id].$row['revision']),'number'=>$row['member_no']??'']
                    +json_decode($row['sport'],true,16,JSON_THROW_ON_ERROR)
                    +json_decode($row['details'],true,16,JSON_THROW_ON_ERROR);
            }
        }
        return $out;
    }

    /** Sporting projection only. The caller restricts player IDs and authorises each field. */
    public static function squad(object $db,array $ids):array
    {
        $day=self::today();
        $result=[];
        foreach (array_chunk(array_unique(array_map('intval',$ids)),500) as $chunk) {
            $sql='SELECT p.id,p.membership_status,p.joined_on,p.eligible_from,p.permit_status,m.sport'
                .' FROM #__matemate_players AS p LEFT JOIN #__matemate_members AS m ON m.id=p.id'
                .' WHERE p.id IN ('.implode(',',$chunk).')';
            foreach ($db->setQuery($sql)->loadObjectList() as $player) {
                $sport=$player->sport!==null?json_decode($player->sport,true,16,JSON_THROW_ON_ERROR):self::legacy($player);
                $result[(int)$player->id]=array_intersect_key(self::at($sport,$day),['status'=>true,'permit'=>true]);
            }
        }
        return $result;
    }

    private static function current(object $db,int $id,string $revision,int $actor):array
    {
        self::check($id>0 && $actor>0);
        $p=$db->setQuery("SELECT * FROM #__matemate_players WHERE id=$id FOR UPDATE")->loadObject();
        self::check((bool)$p);
        $row=self::records($db,[$p],true)[$id];
        self::check(hash_equals($row['revision'],$revision));
        return $row;
    }

    /** Caller holds the component mutation lock and a transaction for the whole batch. */
    public static function save(object $db,int $id,string $revision,array $patch,int $actor):void
    {
        $old=self::current($db,$id,$revision,$actor);
        $next=self::apply($old,$patch);
        $number=$next['number']===''?'NULL':$db->quote($next['number']);
        if ($number!=='NULL') {
            self::check(!$db->setQuery("SELECT 1 FROM #__matemate_members WHERE member_no=$number AND id<>$id")->loadResult());
        }
        $publicKeys=array_flip(['status','periods','permit']);
        $sport=$db->quote(json_encode(array_intersect_key($next,$publicKeys),JSON_THROW_ON_ERROR));
        $private=$db->quote(json_encode(array_diff_key($next,$publicKeys,['number'=>1,'revision'=>1]),JSON_THROW_ON_ERROR));
        $nonce=$db->quote(bin2hex(random_bytes(16)));
        // A unique collision on member_no must never select another record for UPDATE.
        if (self::managed($db,$id)) {
            $db->setQuery("UPDATE #__matemate_members SET member_no=$number,revision=$nonce,sport=$sport,details=$private WHERE id=$id")->execute();
        } else {
            $db->setQuery("INSERT INTO #__matemate_members (id,member_no,revision,sport,details) VALUES ($id,$number,$nonce,$sport,$private)")->execute();
        }
        self::log($db,$id,$actor,'save:'.implode(',',array_keys($patch)));
    }

    public static function erase(object $db,int $id,string $revision,int $actor):void
    {
        self::current($db,$id,$revision,$actor);
        // Old master fields must not resurrect an expired licence after erasure.
        $db->setQuery("UPDATE #__matemate_players SET membership_status='unknown',joined_on=NULL,eligible_from=NULL,permit_status=NULL WHERE id=$id")->execute();
        $db->setQuery("DELETE FROM #__matemate_members WHERE id=$id")->execute();
        self::log($db,$id,$actor,'erase');
    }

    private static function log(object $db,int $id,int $actor,string $operation):void
    {
        $db->setQuery("INSERT INTO #__matemate_member_log (subject_id,created,actor,operation) VALUES ($id,UTC_TIMESTAMP(),$actor,".$db->quote($operation).')')->execute();
    }

    public static function audit(object $db,int $id):array
    {
        return $db->setQuery("SELECT actor,created,operation AS ".$db->quoteName('action')." FROM #__matemate_member_log WHERE subject_id=$id ORDER BY id DESC")->loadAssocList();
    }
}
