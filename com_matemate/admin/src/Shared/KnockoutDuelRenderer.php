<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class KnockoutDuelRenderer
{
    private static function label(string $key): string
    {
        return MateMateService::h(Text::_('COM_MATEMATE_DUEL_'.strtoupper($key)));
    }

    private static function options(array $keys): string
    {
        $html='';
        foreach ($keys as $key) $html.='<option value="'.$key.'">'.self::label($key).'</option>';
        return $html;
    }

    public static function common(): string
    {
        return '<label class="d-block">'.self::label('cohort').'<select class="form-select" name="ko_rules[cohort]">'
            .self::options(['shared','seed']).'</select></label><p class="small">'.self::label('reset_help').'</p>';
    }

    public static function fields(): string
    {
        $disciplines=self::options(['auto','event','classic','rapid','blitz','960']);
        $ratings=self::options(['event','none','classic','dwz','rapid','blitz','960']);
        $html='<details class="mb-3" data-duel><summary>'.self::label('rules').'</summary><fieldset>'
            .Qualification::fields().self::common()
            .'<label class="d-block">'.Text::_('COM_MATEMATE_KO_DE').'<select class="form-select" name="ko_rules[double]">'
            .'<option value="">'.Text::_('COM_MATEMATE_KO_NORMAL').'</option><option value="reset">'.Text::_('COM_MATEMATE_KO_RESET').'</option>'
            .'<option value="single">'.Text::_('COM_MATEMATE_KO_ONCE').'</option></select></label>'
            .'<label class="d-block">'.self::label('preset').'<select class="form-select" data-ko-preset>'
            .self::options(['custom','simple','pair','daehne','world','playoffs','blitzcup','de']).'</select></label>'
            .'<label class="d-block">'.self::label('main').'<input class="form-control" type="number" min="1" max="1000" name="ko_rules[games]"></label>'
            .'<label><input type="checkbox" name="ko_rules[early]" value="1"> '.self::label('early').'</label>'
            .'<label class="d-block">'.self::label('discipline').'<select class="form-select" name="ko_rules[discipline]">'.$disciplines.'</select></label>'
            .'<label class="d-block">'.self::label('rating').'<select class="form-select" name="ko_rules[rating]">'.$ratings.'</select></label>'
            .'<label class="d-block">'.self::label('time').'<input class="form-control" maxlength="160" name="ko_rules[time]" placeholder="15+10"></label>'
            .'<label class="d-block">'.self::label('place').'<select class="form-select" name="ko_rules[placements]">'
            .self::options(['0','3','4','8','16','all']).'</select></label>'
            .'<p class="small">'.self::label('help').'</p><div data-ko-stages></div>'
            .'<button type="button" class="btn btn-outline-secondary" data-ko-add>'.self::label('add').'</button>'
            .'<template data-ko-template><fieldset class="border rounded p-2 mb-2"><legend class="fs-6">'.self::label('stage').' <span></span></legend>';
        foreach (['mode'=>self::options(['aggregate','sudden','armageddon','decision']),'discipline'=>$disciplines,'rating'=>$ratings,'color'=>self::options(['alternate','same','random','manual','higher','lower','bid'])] as $key=>$options) {
            $html.='<label class="d-block">'.self::label($key).'<select class="form-select" data-key="'.$key.'">'.$options.'</select></label>';
        }
        $html.='<div data-normal><label>'.self::label('games').'<input type="number" class="form-control" min="1" max="1000" value="1" data-key="games" required></label>'
            .'<label>'.self::label('time').'<input class="form-control" maxlength="160" placeholder="15+10" data-key="time"></label>'
            .'<label class="d-block"><input type="checkbox" data-key="repeat"> '.self::label('repeat').'</label></div>'
            .'<div data-arm><label class="d-block">'.self::label('odds').'<select class="form-select" data-key="odds">'
            .self::options(['black','white']).'</select></label><small>'.self::label('armhelp').'</small>';
        foreach (['white'=>300,'black'=>240] as $side=>$base) {
            $html.='<h6>'.self::label($side).'</h6>';
            foreach ([''=>$base,'_inc'=>0,'_from'=>1] as $suffix=>$default) {
                $html.='<label>'.self::label($suffix?:'base').'<input type="number" class="form-control" required min="'.($suffix==='_inc'?0:1).'" value="'.$default.'" data-key="'.$side.$suffix.'"></label>';
            }
        }
        $phases=['preliminary'=>'PRELIMINARY','last256'=>256,'last128'=>128,'last64'=>64,'last32'=>32,'last16'=>16,'quarter'=>8,'semi'=>4,'final'=>2];
        $options='';
        foreach ($phases as $phase=>$key) $options.='<option value="'.$phase.'">'.Text::_('COM_MATEMATE_KO_STAGE_'.$key).'</option>';
        foreach (['bronze','placement'] as $phase) $options.='<option value="'.$phase.'">'.self::label($phase).'</option>';
        foreach (['upper','lower','grand','reset'] as $phase) $options.='<option value="'.$phase.'">'.Text::_('COM_MATEMATE_KO_'.strtoupper($phase)).'</option>';
        return $html.'</div><button type="button" class="btn btn-link" data-ko-remove>'.self::label('remove').'</button></fieldset></template>'
            .'<input type="hidden" name="ko_rules[stages]"><input type="hidden" name="ko_rules[overrides]">'
            .'<details><summary>'.self::label('overrides').'</summary><label>'.self::label('copy').'<select class="form-select" data-ko-source>'
            .'<option value="">'.self::label('default').'</option></select></label>'
            .'<label>'.self::label('target').'<select class="form-select" data-ko-target>'.$options.'</select></label>'
            .'<button type="button" class="btn btn-outline-secondary" data-ko-copy>'.self::label('apply').'</button>'
            .'<div data-ko-custom data-reset="'.self::label('restore').'"></div></details></fieldset></details>';
    }

    public static function game(object $g,int $number,callable $name): string
    {
        $m=KnockoutDuel::meta($g);
        $parts=[self::label('duel').' '.$number];
        if ($m['place']>1) $parts[]=self::label('rank').' '.$m['place'];
        if ($m['stage']) $parts[]=self::label('stage').' '.$m['stage'];
        $parts[]=self::label('game').' '.$m['game'].'/'.$m['games'];
        if ($m['mode']==='armageddon') {
            $parts[]='Armageddon';
            foreach (['white','black'] as $side) {
                $parts[]=self::label($side).' '.$m[$side].'s +'.$m[$side.'_inc'].'s '.self::label('_from').' '.$m[$side.'_from'];
            }
            $parts[]=self::label(($m['odds']??'black')==='white'?'draw_white':'draw');
        } elseif ($m['time']!=='') $parts[]=MateMateService::h($m['time']);
        if (isset($m['discipline']) && $m['discipline']!=='armageddon') $parts[]=self::label('discipline').' '.self::label($m['discipline']);
        $parts[]=self::label('rating').' '.self::label($m['rating']);
        if (!empty($m['decision'])) $parts[]=self::label('decision');
        if (!empty($g->ko_winner)) $parts[]=self::label('winner').' '.$name((int)$g->ko_winner);
        return implode(' · ',$parts);
    }

    public static function impact(object $game,array $games): string
    {
        $affected=[];
        foreach ($games as $later) {
            if ((int)$later->round_no<=(int)$game->round_no
                || !array_intersect([$later->white_id,$later->black_id],[$game->white_id,$game->black_id])) continue;
            $affected[]=(int)$later->round_no.' / '.(int)$later->board_no.' · '.(SingleEngine::RESULTS[$later->result??'']??'…');
        }
        if (!$affected) return '';
        return '<p>'.Text::_('COM_MATEMATE_KO_PROTECTED').'</p><label><input type="checkbox" name="duel[confirm]" value="1"> '
            .self::label('confirm').' '.implode(', ',$affected).'</label>';
    }

    public static function assign(object $g,callable $name,array $seeds): string
    {
        $m=KnockoutDuel::meta($g);
        $ids=['a'=>(int)$g->white_id,'b'=>(int)$g->black_id];
        $html='<p>'.self::label($m['color']);
        if (in_array($m['color'],['higher','lower'],true)) {
            $rank=array_flip($seeds);
            $html.=' · '.$name(($rank[$ids['a']]<$rank[$ids['b']])===($m['color']==='higher')?$ids['a']:$ids['b']);
        }
        $html.='</p>';
        foreach ($ids as $key=>$id) {
            $html.='<label class="d-block">'.$name($id).' ';
            $html.=$m['color']==='bid'
                ? '<input type="number" name="duel['.$key.']" min="1" max="'.$m['black'].'" required> s'
                : '<input type="radio" name="duel[black]" value="'.$id.'" required> '.self::label('black');
            $html.='</label>';
        }
        return $html.'<button type="submit" class="btn btn-primary" name="result" value="assign">'.self::label('assign').'</button>';
    }
}
