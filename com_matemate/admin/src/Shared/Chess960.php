<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

defined('_JEXEC') or die;

final class Chess960
{
    private static function tr(string $de,string $en):string
    {
        return !class_exists(Factory::class) || str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')?$de:$en;
    }

    public static function rank(int $n):string
    {
        if ($n<0 || $n>959) throw new \InvalidArgumentException('Chess960 · 0–959');
        $rank=array_fill(0,8,'');
        $rank[2*($n%4)+1]='B';
        $rank[2*(intdiv($n,4)%4)]='B';
        $rank[array_keys($rank,'')[intdiv($n,16)%6]]='Q';
        $skeleton=['NNRKR','NRNKR','NRKNR','NRKRN','RNNKR','RNKNR','RNKRN','RKNNR','RKNRN','RKRNN'][intdiv($n,96)];
        foreach (array_keys($rank,'') as $i=>$file) $rank[$file]=$skeleton[$i];
        return implode($rank);
    }

    public static function board(int $n):string
    {
        $rank=self::rank($n);
        return strtolower($rank).'/pppppppp/8/8/8/8/PPPPPPPP/'.$rank;
    }

    private static function encode(array $plan):string
    {
        $json=json_encode($plan,JSON_THROW_ON_ERROR);
        if (strlen($json)>65000) throw new \LengthException('Chess960');
        return $json;
    }

    public static function create(string $mode,int $number,bool $confirmed):string
    {
        if (!in_array($mode,['random','round','manual','select'],true)) throw new \InvalidArgumentException('Chess960');
        if (in_array($mode,['manual','select'],true)) {
            if (!$confirmed) throw new \InvalidArgumentException(self::tr('Stellung bestätigen','Confirm position'));
            self::rank($number);
        } else $number=random_int(0,959);
        return self::encode(['mode'=>$mode,'numbers'=>[1=>$number],'released'=>[],'revision'=>1]);
    }

    private static function plan(object $t):array
    {
        if (($t->discipline??'')!=='960') throw new \DomainException('Chess960');
        $raw=$t->opening_plan??null;
        if ($raw===null || $raw==='') return ['mode'=>'round','numbers'=>[],'released'=>[],'revision'=>0];
        $plan=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if (!in_array($plan['mode']??null,['random','manual','round','select'],true)
            || !is_int($plan['revision']??null) || !is_array($plan['numbers']??null) || !is_array($plan['released']??null)
            || array_diff_key($plan['released'],$plan['numbers'])) throw new \DomainException('Chess960');
        foreach ($plan['numbers'] as $r=>$number) {
            if (!is_int($r) || $r<1 || !is_int($number) || $number<0 || $number>959
                || (array_key_exists($r,$plan['released']) && $plan['released'][$r]!==true)) throw new \DomainException('Chess960');
        }
        return $plan;
    }

    private static function key(array $plan,int $round):int
    {
        return in_array($plan['mode'],['manual','random'],true)?1:$round;
    }

    public static function published(object $t,int $round):?int
    {
        if (($t->discipline??'')!=='960' || empty($t->opening_plan)) return null;
        $plan=self::plan($t);
        $key=self::key($plan,$round);
        return !empty($plan['released'][$key])?$plan['numbers'][$key]:null;
    }

    /** Only this projection may enter the public series result set. */
    public static function releases(object $t):array
    {
        if (($t->discipline??'')!=='960') return [];
        $plan=self::plan($t);
        $released=array_intersect_key($plan['numbers'],$plan['released']);
        ksort($released);
        return $released;
    }

    // Only during round generation under the tournament row lock.
    public static function prepare(object $t,array $rounds):string
    {
        $plan=self::plan($t);
        foreach ($rounds as $round) {
            $key=self::key($plan,$round);
            if (isset($plan['numbers'][$key])) continue;
            if ($plan['mode']==='select') throw new \DomainException(self::tr('Stellung fehlt für Runde ','Missing position for round ').$round);
            $plan['numbers'][$key]=random_int(0,959);
            $plan['revision']++;
        }
        return self::encode($plan);
    }

    public static function change(object $t,int $round,string $op,int $n,array $rounds):string
    {
        $plan=self::plan($t);
        $key=self::key($plan,$round);
        if ($round<1 || $round>2000 || $key!==$round || !empty($plan['released'][$key])) throw new \DomainException('Chess960 · 🔒');
        if ($op==='publish' && isset($plan['numbers'][$key])) {
            $plan['released'][$key]=true;
        } else {
            foreach ($rounds as $r) {
                if ($key===self::key($plan,(int)$r->round_no) && !in_array(MateMateService::roundPhase($r),['draft','published'],true)) {
                    throw new \DomainException('Chess960 · 🔒');
                }
            }
            if ($op==='random') $n=random_int(0,959);
            elseif ($op!=='set') throw new \DomainException('Chess960');
            self::rank($n);
            $plan['numbers'][$key]=$n;
        }
        $plan['revision']++;
        return self::encode($plan);
    }

    public static function assets():void
    {
        $wa=Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_matemate.diagram','com_matemate/diagram.css',['version'=>'auto']);
        $wa->registerAndUseScript('com_matemate.diagram','com_matemate/diagram.js',['version'=>'auto'],['defer'=>true]);
    }

    public static function diagram(object $t,int $round):string
    {
        $n=self::published($t,$round);
        return $n===null?'':self::figure($n);
    }

    public static function figure(int $n):string
    {
        self::assets();
        return '<figure class="mm960"><figcaption>Chess960 #'.$n.' · '.self::rank($n).'</figcaption><div role="img" data-diagram data-position="'.self::board($n).'"></div></figure>';
    }

    private static function picker(int $n):string
    {
        return '<div class="mm960" data-picker960><label>'.self::tr('Stellung','Position').' * <input type="number" required name="position960" min="0" max="959" value="'.$n.'"></label>'
            .'<button type="button" class="btn btn-secondary" data-step="-1">−1</button><button type="button" class="btn btn-secondary" data-step="1">+1</button>'
            .'<button type="button" class="btn btn-secondary" data-step="0">'.self::tr('Vorschlag','Suggest').'</button>'
            .'<div data-diagram role="img"></div><label><input required name="confirm960" value="1" type="checkbox"> '.self::tr('Stellung bestätigen','Confirm position').'</label></div>';
    }

    public static function fields():string
    {
        self::assets();
        return '<fieldset hidden disabled data-variant960><legend>Chess960</legend><label>'.self::tr('Auswahl','Selection')
            .'<select name="mode960" class="form-select"><option value="random">'.self::tr('Zufall · Turnier','Random · event').'</option>'
            .'<option value="round">'.self::tr('Zufall · je Runde','Random · per round').'</option>'
            .'<option value="manual">'.self::tr('Manuell · Turnier','Manual · event').'</option>'
            .'<option value="select">'.self::tr('Manuell · je Runde (hier Runde 1)','Manual · per round (round 1 here)').'</option></select></label>'
            .'<p>'.self::tr('Weitere Runden und Freigabe in der Turnierverwaltung.','Set further rounds and publish in event management.').'</p><fieldset>'.self::picker(518).'</fieldset></fieldset>';
    }

    public static function editor(object $t,string $hidden):string
    {
        self::assets();
        $plan=self::plan($t);
        $multi=self::key($plan,2)===2;
        $html='<details><summary>Chess960 · '.self::tr('Stellungen','Positions').'</summary>';
        $form='<form method="post">'.$hidden.'<input type="hidden" name="tournament_id" value="'.(int)$t->id.'"><input type="hidden" name="revision960" value="'.$plan['revision'].'">';
        $next=1;
        ksort($plan['numbers']);
        foreach ($plan['numbers'] as $r=>$n) {
            if ($next===$r) $next++;
            $html.='<details><summary>'.($multi?self::tr('Runde ','Round ').$r:'Chess960').' · #'.$n.' · '.self::rank($n).'</summary>'
                .'<div class="mm960"><div role="img" data-diagram data-position="'.self::board($n).'"></div></div>';
            if (empty($plan['released'][$r])) {
                $html.=$form.'<input type="hidden" name="round960" value="'.$r.'"><label><input type="checkbox" required name="confirm960" value="1"> '
                    .self::tr('Unwiderruflich freigeben','Release permanently').'</label> <button class="btn btn-primary" name="op960" value="publish">'.Text::_('JPUBLISH').'</button></form>';
            } else $html.='🔒';
            $html.='</details>';
        }
        if ($multi || empty($plan['released'][1])) {
            $html.=$form.($multi?'<label>'.self::tr('Runde','Round').' <input type="number" name="round960" min="1" max="2000" required value="'.$next.'"></label>':'<input type="hidden" name="round960" value="1">')
                .self::picker(518).'<button class="btn btn-secondary" name="op960" value="set">'.Text::_('JSAVE').'</button></form>';
        }
        return $html.'</details>';
    }
}
