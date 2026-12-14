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

    public static function fields(): string
    {
        $ratings=self::options(['event','none','classic','dwz','rapid','blitz','960']);
        $html='<details class="mb-3" data-duel><summary>'.self::label('rules').'</summary><fieldset>'
            .Qualification::fields()
            .'<label class="d-block">'.Text::_('COM_MATEMATE_KO_DE').'<select class="form-select" name="ko_rules[double]">'
            .'<option value="">'.Text::_('COM_MATEMATE_KO_NORMAL').'</option><option value="reset">'.Text::_('COM_MATEMATE_KO_RESET').'</option>'
            .'<option value="single">'.Text::_('COM_MATEMATE_KO_ONCE').'</option></select></label>'
            .'<label class="d-block">'.self::label('preset').'<select class="form-select" data-ko-preset>'
            .self::options(['custom','simple','pair','daehne','world','playoffs','blitzcup','de']).'</select></label>'
            .'<label class="d-block">'.self::label('main').'<input class="form-control" type="number" min="1" max="1000" name="ko_rules[games]"></label>'
            .'<label><input type="checkbox" name="ko_rules[early]" value="1"> '.self::label('early').'</label>'
            .'<label class="d-block">'.self::label('rating').'<select class="form-select" name="ko_rules[rating]">'.$ratings.'</select></label>'
            .'<label class="d-block">'.self::label('place').'<select class="form-select" name="ko_rules[placements]">'
            .self::options(['0','3','4','8','16','all']).'</select></label>'
            .'<p class="small">'.self::label('help').'</p><div data-ko-stages></div>'
            .'<button type="button" class="btn btn-outline-secondary" data-ko-add>'.self::label('add').'</button>'
            .'<template data-ko-template><fieldset class="border rounded p-2 mb-2"><legend class="fs-6">'.self::label('stage').' <span></span></legend>';
        foreach (['mode'=>self::options(['aggregate','sudden','armageddon']),'rating'=>$ratings,'color'=>self::options(['alternate','same','random','manual','higher','lower','bid'])] as $key=>$options) {
            $html.='<label class="d-block">'.self::label($key).'<select class="form-select" data-key="'.$key.'">'.$options.'</select></label>';
        }
        $html.='<div data-normal><label>'.self::label('games').'<input type="number" class="form-control" min="1" max="1000" value="1" data-key="games" required></label>'
            .'<label>'.self::label('time').'<input class="form-control" maxlength="160" placeholder="15+10" data-key="time"></label>'
            .'<label class="d-block"><input type="checkbox" data-key="repeat"> '.self::label('repeat').'</label></div>'
            .'<div data-arm><small>'.self::label('armhelp').'</small>';
        foreach (['white'=>300,'black'=>240] as $side=>$base) {
            $html.='<h6>'.self::label($side).'</h6>';
            foreach ([''=>$base,'_inc'=>0,'_from'=>1] as $suffix=>$default) {
                $html.='<label>'.self::label($suffix?:'base').'<input type="number" class="form-control" required min="'.($suffix==='_inc'?0:1).'" value="'.$default.'" data-key="'.$side.$suffix.'"></label>';
            }
        }
        return $html.'</div><button type="button" class="btn btn-link" data-ko-remove>'.self::label('remove').'</button></fieldset></template>'
            .'<input type="hidden" name="ko_rules[stages]">'
            .'<details><summary>'.self::label('overrides').'</summary><small>'.self::label('example').'</small>'
            .'<textarea class="form-control" rows="4" name="ko_rules[overrides]" placeholder=\'{"2":{"games":4},"final":{"games":6},"bronze":{"games":2,"time":"10+5","rating":"rapid"}}\'></textarea></details></fieldset></details>';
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
            $parts[]=self::label('draw');
        } elseif ($m['time']!=='') $parts[]=MateMateService::h($m['time']);
        $parts[]=self::label($m['rating']);
        if (!empty($g->ko_winner)) $parts[]=self::label('winner').' '.$name((int)$g->ko_winner);
        return implode(' · ',$parts);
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
