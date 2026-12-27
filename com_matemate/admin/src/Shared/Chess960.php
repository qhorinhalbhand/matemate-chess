<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;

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

    public static function create(string $mode,int $number,bool $confirmed,string $publication='pairs',bool $unique=true,bool $exclude518=false):string
    {
        if (!in_array($mode,['random','round','manual','select'],true)
            || !in_array($publication,['pairs','start','manual'],true)) throw new \InvalidArgumentException('Chess960');
        $plan=compact('mode','publication','unique','exclude518')+['numbers'=>[],'released'=>[],'revision'=>1];
        if (in_array($mode,['manual','select'],true)) {
            if (!$confirmed) throw new \InvalidArgumentException(self::tr('Stellung bestätigen','Confirm position'));
            self::rank($number);
            $plan['numbers'][1]=$number;
        } elseif ($mode==='random') $plan['numbers'][1]=self::draw($plan);
        return self::encode($plan);
    }

    private static function draw(array $plan):int
    {
        $blocked=!empty($plan['unique'])?array_flip($plan['numbers']):[];
        if (!empty($plan['exclude518'])) $blocked[518]=true;
        $pool=array_values(array_diff_key(range(0,959),$blocked));
        if (!$pool) throw new \DomainException(self::tr(
            'Keine Stellung mehr verfügbar. Unter Chess960 die Zufallsauswahl anpassen oder die Stellung manuell festlegen.',
            'No positions left. Adjust the random draw settings under Chess960 or set the position manually.'));
        return $pool[random_int(0,count($pool)-1)];
    }

    /** Rounds arrive in playing order, including all precomputed Berger fixtures. */
    public static function current(array $rounds):?object
    {
        foreach ($rounds as $round) if ($round->status!=='completed') return $round;
        return end($rounds)?:null;
    }

    /** Called only by sporting transitions under the tournament lock. Legacy plans stay manual. */
    public static function automatic(object $t,array $rounds):?string
    {
        $r=self::current($rounds);
        if (!$r || ($t->discipline??'')!=='960') return null;
        $plan=self::plan($t);
        $due=match ($plan['publication']??'manual') {
            'pairs'=>in_array($r->phase??'',['published','running'],true),
            'start'=>($r->phase??'')==='running',
            default=>false,
        };
        $key=self::key($plan,(int)$r->round_no);
        if (!$due || !isset($plan['numbers'][$key]) || isset($plan['released'][$key])) return null;
        $plan['released'][$key]=true;
        $plan['revision']++;
        return self::encode($plan);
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
            if (in_array($plan['mode'],['select','manual'],true)) throw new \DomainException(self::tr('Stellung fehlt für Runde ','Missing position for round ').$round);
            $plan['numbers'][$key]=self::draw($plan);
            $plan['revision']++;
        }
        return self::encode($plan);
    }

    public static function change(object $t,int $round,string $op,int $n,array $rounds,array $options=[]):string
    {
        $plan=self::plan($t);
        $key=self::key($plan,$round);
        if ($op==='options') {
            $plan['unique']=!empty($options['unique']);
            $plan['exclude518']=!empty($options['exclude518']);
            $plan['revision']++;
            return self::encode($plan);
        }
        if ($round<1 || $round>2000 || $key!==$round || !empty($plan['released'][$key])) throw new \DomainException('Chess960 · 🔒');
        if ($op==='publish' && isset($plan['numbers'][$key])) {
            if ($round>(int)(self::current($rounds)->round_no??1)) throw new \DomainException('Chess960 · 🔒');
            $plan['released'][$key]=true;
        } else {
            foreach ($rounds as $r) {
                if ($key===self::key($plan,(int)$r->round_no) && !in_array(MateMateService::roundPhase($r),['draft','published'],true)) {
                    throw new \DomainException('Chess960 · 🔒');
                }
            }
            if ($op==='random') $n=self::draw($plan);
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

    private static function picker(?int $n=null):string
    {
        return '<div class="mm960" data-picker960><label>'.self::tr('Stellung','Position').' * <input type="number" required name="position960" min="0" max="959" value="'.$n.'"></label>'
            .'<button type="button" class="btn btn-secondary" data-step="-1">−1</button><button type="button" class="btn btn-secondary" data-step="1">+1</button>'
            .'<button type="button" class="btn btn-secondary" data-step="0">'.self::tr('Vorschlag','Suggest').'</button>'
            .'<div data-diagram role="img"></div><label><input required name="confirm960" value="1" type="checkbox"> '.self::tr('Stellung bestätigen','Confirm position').'</label></div>';
    }

    private static function modes():array
    {
        return [
            'random'=>self::tr('Zufall · Turnier','Random · event'),
            'round'=>self::tr('Zufall · je Runde','Random · per round'),
            'manual'=>self::tr('Manuell · Turnier','Manual · event'),
            'select'=>self::tr('Manuell · je Runde','Manual · per round'),
        ];
    }

    private static function publications():array
    {
        return [
            'pairs'=>self::tr('Automatisch mit den Paarungen','Automatically with pairings'),
            'start'=>self::tr('Automatisch bei Rundenbeginn','Automatically at round start'),
            'manual'=>self::tr('Manuell durch die Turnierleitung','Manually by the director'),
        ];
    }

    private static function options(array $plan):string
    {
        return '<input type="hidden" name="unique960" value="0">'
            .'<label class="d-block"><input type="checkbox" name="unique960" value="1"'.(!empty($plan['unique'])?' checked':'').'> '
            .self::tr('Bei Zufall bereits verwendete Stellungen ausschließen','Exclude previously used positions from random draws').'</label>'
            .'<label class="d-block"><input type="checkbox" name="exclude518" value="1"'.(!empty($plan['exclude518'])?' checked':'').'> '
            .self::tr('Bei Zufall die klassische Stellung Nr. 518 ausschließen','Exclude classical position #518 from random draws').'</label>';
    }

    public static function fields():string
    {
        self::assets();
        $html='<fieldset hidden disabled data-variant960><legend>Chess960</legend>';
        foreach (['mode960'=>[self::tr('Auswahl','Selection'),self::modes()],
                  'publish960'=>[self::tr('Veröffentlichung','Publication'),self::publications()]] as $name=>[$title,$values]) {
            $html.='<label class="d-block mb-2">'.$title.'<select name="'.$name.'" class="form-select">';
            foreach ($values as $value=>$label) $html.='<option value="'.$value.'">'.$label.'</option>';
            $html.='</select></label>';
        }
        return $html.self::options(['unique'=>true]).'<fieldset hidden disabled><legend>'
            .self::tr('Manuelle Vorschau · Runde 1','Manual preview · round 1').'</legend>'.self::picker(518).'</fieldset></fieldset>';
    }

    private static function publishForm(string $form,int $key):string
    {
        return $form.'<input type="hidden" name="round960" value="'.$key.'">'
            .'<label><input type="checkbox" required name="confirm960" value="1"> '
            .self::tr('Unwiderruflich freigeben','Release permanently').'</label> '
            .'<button class="btn btn-primary" name="op960" value="publish">'.self::tr('Stellung veröffentlichen','Publish position').'</button></form>';
    }

    public static function editor(object $t,string $hidden,array $rounds):string
    {
        self::assets();
        $plan=self::plan($t);
        $multi=self::key($plan,2)===2;
        $current=self::current($rounds);
        $round=(int)($current->round_no??1);
        $key=self::key($plan,$round);
        $number=$plan['numbers'][$key]??null;
        $released=isset($plan['released'][$key]);
        $form='<form method="post" class="my-2">'.$hidden.'<input type="hidden" name="tournament_id" value="'.(int)$t->id.'">'
            .'<input type="hidden" name="revision960" value="'.$plan['revision'].'">';
        $position=$form.'<input type="hidden" name="round960" value="'.$key.'">';
        $html='<section class="mm-current960 my-3"><h3>Chess960 – '
            .($current?self::tr('Aktuelle Ausgangsstellung','Current starting position'):self::tr('Vorbereitung','Preparation')).'</h3>';
        $html.='<h4 data-current960>'.self::tr('Runde ','Round ').$round
            .($number===null?'':' · '.self::tr('Stellung Nr. ','Position #').$number).'</h4>';
        $html.=$number===null?'<p>'.self::tr('Noch keine Ausgangsstellung erzeugt.','No starting position generated yet.').'</p>':self::figure($number);
        $html.='<p>'.self::modes()[$plan['mode']].' · '.self::publications()[$plan['publication']??'manual'].' · <strong>'
            .($released?self::tr('Veröffentlicht und gesperrt','Published and locked'):self::tr('Nicht veröffentlicht','Unpublished')).'</strong></p>';
        if (!$released) {
            if ($current && $number!==null) $html.=self::publishForm($form,$key);
            if (!$current || in_array(MateMateService::roundPhase($current),['draft','published'],true)) {
                $html.=$position.'<label><input type="checkbox" required name="confirm960" value="1"> '
                    .self::tr('Neue Auslosung bestätigen','Confirm a fresh draw').'</label> '
                    .'<button class="btn btn-secondary" name="op960" value="random">'.self::tr('Neu auslosen','Redraw').'</button></form>'
                    .'<details data-manual960><summary>'.self::tr('Manuell ändern','Change manually').'</summary>'.$position
                    .self::picker().'<button class="btn btn-secondary" name="op960" value="set">'.self::tr('Stellung speichern','Save position').'</button></form></details>';
            }
        }
        $past=$future='';
        $next=$round+1;
        ksort($plan['numbers']);
        foreach ($plan['numbers'] as $r=>$n) {
            if ($r===$key) continue;
            if ($r===$next) $next++;
            $item='<details><summary>'.self::tr('Runde ','Round ').$r.' · #'.$n.' · '
                .(isset($plan['released'][$r])?self::tr('Veröffentlicht','Published'):self::tr('Nicht veröffentlicht','Unpublished'))
                .'</summary>'.self::figure($n);
            if ($r<$round) {
                if (!isset($plan['released'][$r])) $item.=self::publishForm($form,$r);
                $past.=$item.'</details>';
            } else $future.=$item.'</details>';
        }
        if ($past) $html.='<details><summary>'.self::tr('Bisherige Ausgangsstellungen','Previous positions').'</summary>'.$past.'</details>';
        if ($multi && $round<2000) {
            $html.='<details data-future960><summary>'.self::tr('Zukünftige Ausgangsstellungen bearbeiten','Edit future positions').'</summary>'
                .$future.$form.'<label>'.self::tr('Runde','Round').' <input type="number" name="round960" min="'.($round+1).'" max="2000" required value="'.min($next,2000).'"></label>'
                .self::picker().'<button class="btn btn-secondary" name="op960" value="set">'.self::tr('Stellung speichern','Save position').'</button></form></details>';
        }
        if ($multi || !$released) {
            $html.='<details><summary>'.self::tr('Zufallsauswahl','Random draw settings').'</summary>'.$form.self::options($plan)
                .'<input type="hidden" name="confirm960" value="1"><button class="btn btn-secondary" name="op960" value="options">'
                .self::tr('Auswahlregeln speichern','Save draw settings').'</button></form></details>';
        }
        return $html.'</section>';
    }
}
