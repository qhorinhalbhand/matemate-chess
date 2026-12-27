<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

defined('_JEXEC') or die;

final class OpeningDisplay
{
    /** No future assignments, reservations or unplayed pool entries in history transfers. */
    public static function history(array $plan): array
    {
        if (($plan['book']??0)!==2) return [];
        $public=array_intersect_key($plan['assignments']??[],array_filter($plan['released']??[]));
        $copy=array_intersect_key($plan,array_flip(['book','frequency','method','unique','release','revision']));
        $copy['assignments']=$public;
        $copy['released']=array_fill_keys(array_keys($public),true);
        $copy['pool']=array_intersect_key($plan['pool']??[],array_flip($public));
        return $copy;
    }

    /** The projector receives a deliberately small public view, never the plan. */
    public static function data(?array $entry): ?array
    {
        if (empty($entry['released'])) return null;
        $title=implode(' · ',array_filter([$entry['name']??'',($entry['variant']??'')===($entry['name']??'')?'':($entry['variant']??''),
            empty($entry['eco'])?'':'ECO '.$entry['eco']]));
        $fen=$entry['fen']??'';
        $de=!class_exists(Factory::class) || str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $turn=$fen===''?'':(explode(' ',$fen)[1]==='b'
            ? ($de?'Schwarz am Zug':'Black to move') : ($de?'Weiß am Zug':'White to move'));
        return ['title'=>$title,'position'=>$fen,'moves'=>$entry['moves']??'','turn'=>$turn];
    }

    public static function figure(array $board,bool $print=false): string
    {
        $caption='<figcaption><strong>'.S::h($board['title']).'</strong><br>'.S::h($board['moves'])
            .' <strong>'.S::h($board['turn']).'</strong></figcaption>';
        $fen=$board['position'];
        if (!$print && $fen!=='') Chess960::assets();
        return '<figure class="mm960 mm-opening">'.$caption.($fen===''?'':($print?Documents::board($fen)
            :'<div role="img" data-diagram data-position="'.S::h($fen).'"></div>')).'</figure>';
    }
}
