<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Private tournament controls. Only IDs and ply limits are accepted on submission. */
trait OpeningPlanPanel
{
    private static function label(string $key):string
    {
        return S::h(Text::_('COM_MATEMATE_PLAN_'.strtoupper($key)));
    }

    public static function input(object $post):array
    {
        $json=$post->get('opening_config','{}','raw');
        self::guard(is_string($json) && strlen($json)<=1000000);
        $config=json_decode($json,true,8);
        self::guard(is_array($config));
        return $config;
    }

    /** Fetch lines only when needed. This endpoint never returns tournament plans. */
    public static function preview(object $app,object $post):void
    {
        $user=$app->getIdentity();
        $tid=$post->getInt('tournament_id');
        if ($tid) {
            if (!$app->isClient('administrator') && !TournamentRules::canFrontendTask($user,'change_opening')) {
                throw new \RuntimeException('E19',403);
            }
            if ($app->isClient('administrator') && !TournamentRules::canAdminTask($user,'change_opening')) throw new \RuntimeException('E19',403);
            TaskRights::check($user,'change_opening',$post);
        } else {
            if (!$app->isClient('administrator') || !TournamentRules::canAdminTask($user,'create_tournament')) throw new \RuntimeException('C02',403);
            if (Rights::configured()) {
                $scope=$post->getInt('youth_event')===1?['area'=>1]:[];
                foreach (['C02','E19','J05'] as $code) TaskRights::demand($user,$code,$scope);
            }
        }
        $catalog=$post->getCmd('source')==='catalog';
        if ($catalog) require_once __DIR__.'/EcoCatalog.php';
        $rows=[];
        foreach ($catalog?EcoCatalog::all():OpeningBook::all() as $entry) {
            $result=$catalog?EcoCatalog::parse($entry):OpeningPosition::parse($entry->moves,$entry->notation);
            if ($result['error']!=='' || !$result['steps']) continue;
            $steps=[];
            $prefix='';
            foreach ($result['steps'] as $step) {
                // Transport only the added move, not the entire prefix at every step.
                $steps[]=[substr($step['moves'],strlen($prefix)),$step['fen'],hash('xxh3',$step['position'])];
                $prefix=$step['moves'];
            }
            $rows[]=['id'=>(string)$entry->id,'name'=>$entry->name,'eco'=>$entry->eco,'moves'=>$prefix,'steps'=>$steps];
        }
        $app->setHeader('Content-Type','application/json',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->sendHeaders();
        echo json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $app->close();
    }

    private static function choices(string $field,array $values):string
    {
        $html='<label>'.self::label($field).'<select class="form-select" data-'.$field.'>';
        foreach ($values as $value) $html.='<option value="'.$value.'">'.self::label($value).'</option>';
        return $html.'</select></label>';
    }

    private static function picker(bool $config):string
    {
        $html='<div class="mm-plan-picker"><div><label class="d-block">'.self::label('search')
            .'<input class="form-control" type="search" data-filter></label><div class="mm-plan-list" data-list></div>'
            .'<button type="button" class="btn btn-link" data-more hidden>'.self::label('more').'</button></div>'
            .'<div data-preview hidden><strong data-title></strong><div data-diagram role="img"></div><p data-line aria-live="polite"></p>';
        if ($config) {
            $html.='<div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-secondary" data-prev>'.self::label('prev')
                .'</button><button type="button" class="btn btn-secondary" data-next>'.self::label('next')
                .'</button><button type="button" class="btn btn-link" data-full>'.self::label('full').'</button></div>'
                .'<small>'.self::label('steps').'</small>';
        }
        return $html.'</div></div>';
    }

    private static function labels():string
    {
        $attr='';
        foreach (['white','black','ply','count','loading','failed','shortage','duplicate','missing','roundlabel','assign','clear','empty','unavailable'] as $key) {
            $attr.=' data-'.$key.'="'.self::label($key).'"';
        }
        return $attr;
    }

    public static function fields(int $rounds=0):string
    {
        return '<fieldset class="mm-plan mm960" '.($rounds?'':'hidden disabled').' data-plan="'.$rounds.'"'.self::labels().'>'
            .'<legend>'.self::label('heading').'</legend><input type="hidden" name="opening_config" value="{}">'
            .'<div class="mm-plan-settings">'.self::choices('frequency',['round','fixed']).self::choices('method',['random','manual','mixed'])
            .self::choices('release',['pairs','manual']).self::choices('source',['club','selected','eco','catalog'])
            .'<label hidden>'.self::label('ranges').'<input class="form-control" data-ranges placeholder="B20-B99, C00-C19, D06" maxlength="5000"></label>'
            .'<label>'.self::label('limit').'<input type="number" class="form-control" data-limit min="0" max="1000" value="0"></label></div>'
            .'<label ><input type="checkbox" checked data-unique> '.self::label('unique').'</label>'
            .'<label hidden><input type="checkbox" data-selected> '.self::label('only').'</label>'
            .'<p role="status" data-count-text></p>'.self::picker(true).'<div data-slots></div></fieldset>';
    }

    public static function management(object $t,array $rounds,string $form):string
    {
        if (($t->discipline??'')!=='opening') return '';
        $plan=self::read($t);
        $editable=!$t->archived && $t->status!=='completed';
        $fields=$form.'<input type="hidden" name="tournament_id" value="'.(int)$t->id.'">'
            .'<input type="hidden" name="plan_revision" value="'.(int)($plan['revision']??0).'">';
        $html='';
        if (!$rounds && $editable && empty($plan['released']) && ($plan || !json_decode($t->opening_plan??'null',true))) {
            $html.='<details><summary>'.self::label('configure').'</summary><form method="post">'.$fields
                .self::fields((int)$t->rounds).'<button class="btn btn-primary" name="plan_op" value="configure">'.self::label('replace').'</button></form></details>';
        }
        if (!$plan) return $html;
        $mode=array_map(self::label(...),[$plan['frequency'],$plan['method'],$plan['release'],$plan['source']]);
        $html.='<section class="mm-plan mm960" data-plan-manage'.self::labels().'><h3>'.self::label('heading').'</h3><p>'
            .implode(' · ',$mode).' '.S::h($plan['ranges']??'').' · '.count($plan['pool']).' '.self::label('count').'</p>';
        $current=null;
        foreach ($rounds as $round) {
            $item=self::snapshot($t,$round,true);
            if (!$item) continue;
            $html.='<details'.(!$item['released']?' open':'').'><summary>'.self::label('roundlabel').' '.(int)$round->round_no
                .' · '.self::label($item['released']?'released':'secret').' · '.S::h($item['eco'].' '.$item['name']).'</summary>'
                .'<p>'.S::h($item['moves']).' · '.self::label($item['side']==='w'?'white':'black').'</p>'
                .'<div data-diagram role="img" data-position="'.S::h($item['fen']).'"></div></details>';
            if (!$editable || $item['released']) continue;
            $html.='<form method="post" class="d-flex flex-wrap gap-2 my-2">'.$fields
                .'<input type="hidden" name="plan_round" value="'.(int)$round->id.'">';
            if ($round->phase!=='draft') $html.='<button class="btn btn-primary" name="plan_op" value="publish">'.self::label('publish').' · '.(int)$round->round_no.'</button>';
            if (in_array($round->phase,['published','draft'],true)) {
                $current=$item;
                $html.='<button class="btn btn-secondary" name="plan_op" value="redraw">'.self::label('redraw').'</button>'
                    .'<input type="hidden" name="plan_id"><button disabled data-set class="btn btn-secondary" name="plan_op" value="set">'.self::label('set').'</button>';
            }
            $html.='</form>';
        }
        $reserved=[];
        foreach ($plan['assignments'] as $number=>$id) {
            if ($plan['unique'] && (!$current || $id!=$current['id'])) $reserved[$plan['pool'][$id]['position']]=true;
            if ($number>count($rounds)) $html.='<p>'.self::label('roundlabel').' '.$number.' · '.S::h($plan['pool'][$id]['name']).'</p>';
        }
        $rows=[];
        foreach ($plan['pool'] as $entry) {
            $rows[]=['id'=>(string)$entry['id'],'name'=>$entry['name'],'eco'=>$entry['eco'],'moves'=>$entry['moves'],
                'fen'=>$entry['fen'],'ply'=>$entry['ply'],'reserved'=>isset($reserved[$entry['position']])];
        }
        return $html.'<details'.($current?' open':'').'><summary>'.self::label('preview').'</summary>'
            .'<input type="hidden" data-pool value="'.S::h(json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)).'">'
            .self::picker(false).'</details></section>';
    }
}
