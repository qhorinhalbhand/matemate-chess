<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

/** Apply mutations to a locked event snapshot. Credentials leave this class only for mail delivery. */
final class Signup
{
    private static function check(bool $valid,string $key='invalid'): void
    {
        if (!$valid) throw new \DomainException($key);
    }

    public static function start(string $unit,array $config=[]): array
    {
        self::check(in_array($unit,['player','pair','team','person','member'],true));
        $s=['unit'=>$unit,'rows'=>[],'sequence'=>0,'log'=>[]];
        self::configure($s,$config);
        return $s;
    }

    public static function configure(array &$s,array $changes): void
    {
        $defaults=['enabled'=>false,'verify'=>true,'auto'=>false,'limit'=>0,'wait'=>false,
            'promote'=>false,'companions'=>false,'opens'=>0,'closes'=>0,'notify'=>false,
            'showCount'=>false,'showConfirmed'=>false,'showWaiting'=>false,'aliases'=>false,'names'=>false,'groups'=>['open']];
        $cfg=array_replace($defaults,$s['cfg']??[],$changes);
        self::check(is_array($cfg['groups']) && $cfg['groups'] && !array_diff($cfg['groups'],['open','members','youth','guests']));
        foreach ($cfg as $key=>$value) self::check(isset($defaults[$key]) && gettype($value)===gettype($defaults[$key]));
        self::check(!$cfg['companions'] || $s['unit']==='person');
        self::check($cfg['limit']>=0 && (!$cfg['limit'] || $cfg['limit']>=self::used($s)),'limit');
        self::check(!$cfg['closes'] || $cfg['closes']>$cfg['opens'],'window');
        $s['cfg']=$cfg;
        if ($cfg['enabled'] && $cfg['promote']) self::promote($s);
    }

    public static function used(array $s): int
    {
        return array_sum(array_map(static fn($r)=>$r['state']==='confirmed'?$r['size']:0,$s['rows']));
    }

    private static function fits(array $s,int $size): bool
    {
        return !$s['cfg']['limit'] || self::used($s)+$size<=$s['cfg']['limit'];
    }

    private static function first(array $s): ?int
    {
        $queue=[];
        foreach ($s['rows'] as $id=>$row) if ($row['state']==='waiting') $queue[$id]=$row['order'];
        asort($queue,SORT_NUMERIC);
        return array_key_first($queue);
    }

    private static function promote(array &$s): void
    {
        while (($id=self::first($s))!==null && self::fits($s,$s['rows'][$id]['size'])) {
            $s['rows'][$id]['state']='confirmed';
        }
    }

    private static function approve(array &$s,int $id): void
    {
        $row=&$s['rows'][$id];
        $first=self::first($s);
        if (($first===null || $first===$id) && self::fits($s,$row['size'])) $row['state']='confirmed';
        else {
            self::check($s['cfg']['wait'] && $row['state']==='review','full');
            $row['state']='waiting';
        }
    }

    public static function expire(array &$s,int $now): void
    {
        foreach ($s['rows'] as &$row) if ($row['state']==='unverified' && $row['until']<=$now) {
            $row['state']='expired';
            unset($row['verify'],$row['withdraw']);
        }
    }

    public static function credentials(array &$s,int $id,int $now): array
    {
        self::check(isset($s['rows'][$id]));
        $row=&$s['rows'][$id];
        self::check(!isset($row['sent']) || $now-$row['sent']>=120,'cooldown');
        self::check(in_array($row['state'],['unverified','review','waiting','confirmed'],true));
        $keys=['withdraw'];
        if ($row['state']==='unverified') {
            $keys[]='verify';
            $row['until']=$now+86400;
        }
        $out=[];
        foreach ($keys as $key) {
            $out[$key]=bin2hex(random_bytes(32));
            $row[$key]=hash('sha256',$out[$key]);
        }
        $row['sent']=$now;
        return $out;
    }

    public static function add(array &$s,array $data,int $now): array
    {
        $cfg=$s['cfg'];
        self::check($cfg['enabled'] && $now>=$cfg['opens'] && (!$cfg['closes'] || $now<$cfg['closes']),'closed');
        $name=trim(strip_tags($data['name']));
        $email=strtolower(trim($data['email']));
        self::check($name!=='' && mb_strlen($name)<=120 && strlen($email)<=254 && (bool)filter_var($email,FILTER_VALIDATE_EMAIL));
        $extra=$data['extra']??0;
        self::check(is_int($extra) && $extra>=0 && $extra<=99 && (!$extra || $cfg['companions']));
        self::check(!$cfg['limit'] || $extra<$cfg['limit'],'limit');
        self::expire($s,$now);
        foreach ($s['rows'] as $row) {
            if ($email!==$row['email']) continue;
            self::check(in_array($row['state'],['rejected','withdrawn','expired'],true),'duplicate');
            self::check(($row['sent']??0)+120<=$now,'cooldown');
        }
        $id=count($s['rows'])+1;
        $wish=trim(strip_tags((string)($data['wish']??'')));
        $group=$data['group']??'open';
        self::check(in_array($group,$cfg['groups']??['open'],true));
        self::check($wish==='' || (mb_strlen($wish)<=80 && $cfg[in_array($s['unit'],['pair','team'],true)?'names':'aliases']));
        $s['rows'][$id]=compact('name','email','group','wish')+['approved'=>'','consent'=>!empty($data['consent'])]+['size'=>1+$extra,'state'=>$cfg['verify']?'unverified':'review',
            'created'=>$now,'present'=>false,'entered'=>false,'order'=>0];
        if (!$cfg['verify']) {
            $s['rows'][$id]['order']=++$s['sequence'];
            if ($cfg['auto']) self::approve($s,$id);
        }
        return self::credentials($s,$id,$now);
    }

    public static function change(array &$s,int $id,string $op,int $now,?string $token=null): void
    {
        self::check(isset($s['rows'][$id]));
        $r=&$s['rows'][$id];
        $state=$r['state'];
        if ($token!==null || $op==='verify') {
            self::check(in_array($op,['verify','withdraw'],true) && isset($r[$op]) && $token!==null
                && hash_equals($r[$op],hash('sha256',$token)),'invalid');
        }
        if ($op==='verify') {
            self::check($state==='unverified' && $r['until']>$now,'expired');
            self::check($s['cfg']['enabled'] && (!$s['cfg']['closes'] || $now<$s['cfg']['closes']),'closed');
            unset($r['verify']);
            $r['state']='review';
            $r['order']=++$s['sequence'];
            if ($s['cfg']['auto']) self::approve($s,$id);
        } elseif ($op==='approve_name') {
            self::check(in_array($state,['review','waiting','confirmed'],true) && !empty($r['wish']));
            foreach ($s['rows'] as $other=>$item) {
                if ($other!==$id) self::check(mb_strtolower($item['approved']??'')!==mb_strtolower($r['wish']),'duplicate');
            }
            $r['approved']=$r['wish'];
        } elseif ($op==='approve') {
            self::check(in_array($state,['review','waiting'],true));
            self::approve($s,$id);
        } elseif ($op==='withdraw' || $op==='reject') {
            self::check(in_array($state,['unverified','review','confirmed','waiting'],true) && !$r['entered']);
            $r['state']=$op==='reject'?'rejected':'withdrawn';
            unset($r['withdraw'],$r['verify']);
            if ($s['cfg']['enabled'] && $s['cfg']['promote']) self::promote($s);
        } elseif (in_array($op,['present','entered'],true)) {
            self::check($state==='confirmed');
            $r[$op]=!$r[$op];
        } else self::check(false);
    }
}
