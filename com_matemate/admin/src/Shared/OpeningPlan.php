<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

require_once __DIR__.'/OpeningPlanPanel.php';

/** Persist the eligible lines and decisions together, independently of both live sources. */
final class OpeningPlan
{
    use OpeningPlanPanel;

    public static function read(object $t): ?array
    {
        if (($t->discipline??'')!=='opening') return null;
        $plan=json_decode($t->opening_plan??'null',true,32,JSON_THROW_ON_ERROR);
        return ($plan['book']??null)===2 ? $plan : null;
    }

    private static function guard(bool $ok,string $reason='INVALID'):void
    {
        if (!$ok) throw new \DomainException(Text::_('COM_MATEMATE_PLAN_'.$reason));
    }

    private static function encode(array $plan):string
    {
        ++$plan['revision'];
        return json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }

    private static function ranges(string $input):array
    {
        $parts=preg_split('/[,;\n]+/',strtoupper(trim($input)),-1,PREG_SPLIT_NO_EMPTY);
        self::guard($parts && count($parts)<=500,'RANGE_ERROR');
        $codes=[];
        foreach ($parts as $part) {
            self::guard((bool)preg_match('/^([A-E][0-9]{2})(?:\s*[-–]\s*([A-E][0-9]{2}))?$/uD',trim($part),$m),'RANGE_ERROR');
            $end=$m[2]??$m[1];
            self::guard($end>=$m[1],'RANGE_ERROR');
            for ($code=$m[1];$code<=$end;$code=str_increment($code)) $codes[$code]=true;
        }
        return $codes;
    }

    public static function create(array $options,int $rounds,?array $entries=null):string
    {
        $options+=['frequency'=>'round','method'=>'random','source'=>'club','manual'=>[],'selected'=>[],
            'unique'=>true,'release'=>'pairs','limit'=>0,'limits'=>[],'ranges'=>''];
        foreach (['frequency'=>['round','fixed'],'method'=>['random','manual','mixed'],
            'source'=>['club','selected','eco','catalog'],'release'=>['pairs','manual']] as $key=>$valid) {
            self::guard(in_array($options[$key],$valid,true));
        }
        self::guard(is_bool($options['unique']) && is_array($options['manual']) && is_array($options['limits'])
            && is_array($options['selected']) && is_string($options['ranges']) && mb_strlen($options['ranges'])<=5000);
        $source=$options['source'];
        $ranges=in_array($source,['eco','catalog'],true)?self::ranges($options['ranges']):null;
        $selected=[];
        foreach ($options['selected'] as $id) {
            self::guard(is_string($id)||is_int($id));
            $selected[$id]=true;
        }
        if ($source==='catalog') require_once __DIR__.'/EcoCatalog.php';
        $entries??=$source==='catalog'?EcoCatalog::all():OpeningBook::all();
        $pool=[];
        foreach ($entries as $entry) {
            $id=$entry->id;
            if (($source==='selected' && !isset($selected[$id])) || ($ranges && !isset($ranges[$entry->eco]))) continue;
            $result=$source==='catalog'?EcoCatalog::parse($entry):OpeningPosition::parse($entry->moves,$entry->notation);
            if ($result['error']!=='' || !$result['steps']) {
                // An invalid historical line remains in the library, never in a new draw.
                self::guard($source!=='selected','BAD_LINE');
                continue;
            }
            $limit=$options['limits'][$id]??$options['limit'];
            self::guard(is_int($limit) && $limit>=0 && $limit<=1000);
            $ply=$limit?min($limit,count($result['steps'])):count($result['steps']);
            $step=$result['steps'][$ply-1];
            $pool[$id]=['name'=>$entry->name,'eco'=>$entry->eco,'variant'=>$entry->variant??$entry->name,
                'moves'=>$step['moves'],'fen'=>$step['fen'],'position'=>$step['position'],'side'=>explode(' ',$step['fen'])[1],
                'notation'=>$result['notation'],'ply'=>$ply,'source'=>$source==='catalog'?'catalog':'club','id'=>$id];
        }
        self::guard($source!=='selected' || !array_diff_key($selected,$pool));
        $fixed=$options['frequency']==='fixed';
        $manual=$options['method']==='random'?[]:$options['manual'];
        foreach ($manual as $round=>$id) {
            self::guard(is_int($round) && $round>=1 && $round<=($fixed?1:$rounds)
                && (is_int($id)||is_string($id)) && isset($pool[$id]),'MISSING');
        }
        $plan=['book'=>2,'pool'=>$pool,'frequency'=>$options['frequency'],'method'=>$options['method'],'source'=>$source,
            'ranges'=>$ranges?$options['ranges']:'','unique'=>!$fixed && $options['unique'],'release'=>$options['release'],
            'assignments'=>$manual,'released'=>[],'revision'=>0];
        self::capacity($plan,$rounds);
        return self::encode($plan);
    }

    public static function capacity(array $plan,int $rounds):void
    {
        $slots=$plan['frequency']==='fixed'?1:$rounds;
        self::guard($slots>=1 && $slots<=30 && !array_diff(array_keys($plan['assignments']),range(1,$slots)));
        self::guard($plan['method']!=='manual' || count($plan['assignments'])===$slots,'MISSING');
        $positions=array_unique(array_column($plan['pool'],'position'));
        if (!$positions || ($plan['unique'] && count($positions)<$slots)) {
            throw new \DomainException(sprintf(Text::_('COM_MATEMATE_PLAN_SHORT'),count($positions),$slots));
        }
        if ($plan['unique']) {
            $used=[];
            foreach ($plan['assignments'] as $id) {
                $key=$plan['pool'][$id]['position'];
                self::guard(!isset($used[$key]),'DUPLICATE');
                $used[$key]=true;
            }
        }
    }

    private static function slot(array $plan,int $round):int
    {
        return $plan['frequency']==='fixed'?1:$round;
    }

    /** A position gets one ticket even when reached by several move orders. */
    private static function pick(array $plan,int $slot):string
    {
        $available=$excluded=[];
        foreach ($plan['pool'] as $id=>$item) $available[$item['position']]=(string)$id;
        foreach ($plan['assignments'] as $number=>$id) {
            if ($plan['unique'] || $number===$slot) $excluded[]=$available[$plan['pool'][$id]['position']];
        }
        return OpeningBook::choose($slot,[],$available,$excluded);
    }

    public static function draw(object $t,int $round,bool $published):string
    {
        $plan=self::read($t);
        self::guard($plan!==null && $round>=1 && $round<=(int)$t->rounds);
        $slot=self::slot($plan,$round);
        $plan['assignments'][$slot]??=self::pick($plan,$slot);
        if ($published && $plan['release']==='pairs') $plan['released'][$slot]=true;
        return self::encode($plan);
    }

    public static function automatic(object $t,object $round):?string
    {
        $plan=self::read($t);
        if (!$plan || ($round->phase??'')==='draft') return null;
        $slot=self::slot($plan,(int)$round->round_no);
        // A fresh pairing row still needs its compatibility text after a reset or fixed release.
        if (isset($plan['released'][$slot])) return $t->opening_plan;
        if ($plan['release']!=='pairs') return null;
        return self::change($t,$round,'publish','');
    }

    public static function editable(array $plan,object $round):bool
    {
        // Swiss round two requires round one to have finished. The fixed slot belongs to round one.
        return ($plan['frequency']!=='fixed' || (int)$round->round_no===1)
            && ($round->status??'open')==='open' && in_array($round->phase??'',['draft','published'],true);
    }

    public static function change(object $t,object $round,string $op,string $id):string
    {
        $plan=self::read($t);
        $number=(int)$round->round_no;
        self::guard($plan!==null && $number>=1 && $number<=(int)$t->rounds);
        $slot=self::slot($plan,$number);
        self::guard(!isset($plan['released'][$slot]) && isset($plan['assignments'][$slot]),'LOCKED');
        if ($op==='publish') {
            self::guard(($round->phase??'')!=='draft','LOCKED');
            $plan['released'][$slot]=true;
        } else {
            self::guard(self::editable($plan,$round),'LOCKED');
            if ($op==='redraw') $id=self::pick($plan,$slot);
            self::guard(in_array($op,['set','redraw'],true) && isset($plan['pool'][$id]));
            $plan['assignments'][$slot]=$id;
            self::capacity($plan,(int)$t->rounds);
        }
        return self::encode($plan);
    }

    public static function snapshot(object $t,object $round,bool $private=false):?array
    {
        if (($t->discipline??'')!=='opening' || (!$private && ($round->phase??'')==='draft')) return null;
        $plan=self::read($t);
        if (!$plan) {
            if (empty($round->opening_text)) return null;
            [$name,$moves]=array_pad(explode(' · ',$round->opening_text,2),2,'');
            // Legacy manual instructions are a single verbatim caption, sometimes ending in SAN.
            $line=$moves;
            if ($line==='' && preg_match('/(?:^|\s)(1\..+)$/usD',$name,$match)) $line=$match[1];
            $result=OpeningPosition::parse($line);
            $fen=$line && $result['error']==='' && $result['steps']?$result['fen']:'';
            return ['name'=>$name,'moves'=>$moves,'eco'=>'','variant'=>'','fen'=>$fen,
                'side'=>$fen?explode(' ',$fen)[1]:'','released'=>true,'source'=>'legacy','notation'=>$result['notation']];
        }
        $slot=self::slot($plan,(int)$round->round_no);
        $released=!empty($plan['released'][$slot]);
        $item=$plan['pool'][$plan['assignments'][$slot]??'']??null;
        return $item && ($private || $released)?$item+['released'=>$released]:null;
    }
}
