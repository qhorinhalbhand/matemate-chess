<?php
declare(strict_types=1);

namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

/** Resolve once on creation. Keep the inputs with the result, independent of later catalog updates. */
final class InitialRating
{
    public const DEFAULT_VALUE = 1200;
    private const FALLBACKS = [
        'rapid_blitz'=>['rapid_elo','blitz_elo'], 'blitz_rapid'=>['blitz_elo','rapid_elo'],
        'rapid'=>['rapid_elo'], 'blitz'=>['blitz_elo'], 'fixed'=>[],
    ];

    public static function config(string $discipline): array
    {
        $params = ComponentHelper::getParams('com_matemate');
        $prefix = 'initial_'.$discipline.'_';
        $fixed = self::integer($params->get($prefix.'fixed',self::DEFAULT_VALUE),100,5000);
        $weight = self::integer($params->get($prefix.'weight',80),0,100);
        $order = $params->get($prefix.'order','rapid_blitz');
        $mode = $params->get($prefix.'mode','weighted');
        if ($fixed===null || $weight===null || !is_string($order) || !isset(self::FALLBACKS[$order])
            || !in_array($mode,['weighted','dwz','classic','fixed'],true)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_INITIAL_INVALID'));
        }
        return compact('fixed','weight','order','mode');
    }

    private static function integer(mixed $value,int $min,int $max): ?int
    {
        if (!is_int($value) && !is_string($value)) return null;
        $number = filter_var($value,FILTER_VALIDATE_INT);
        return $number!==false && $number>=$min && $number<=$max ? $number : null;
    }

    public static function resolve(string $discipline,array $data,string $origin): array
    {
        $config = self::config($discipline);
        $field = $discipline.'_elo';
        if ($origin==='manual' && ($discipline!=='chess960' || (isset($data[$field]) && empty($data['estimate_960'])))) {
            $value = $data[$field] ?? $config['fixed'];
            if (!is_numeric($value) || !is_finite((float)$value) || $value<100 || $value>5000) {
                throw new \InvalidArgumentException(Text::_('COM_MATEMATE_INITIAL_INVALID'));
            }
            return ['origin'=>$origin,'source'=>isset($data[$field])?'manual':'fixed','value'=>(float)$value];
        }
        return ['origin'=>$origin]+self::estimate($data,$config);
    }

    public static function estimate(array $data,array $config=[]): array
    {
        $config += ['fixed'=>self::DEFAULT_VALUE,'weight'=>80,'order'=>'rapid_blitz','mode'=>'weighted'];
        $inputs = [];
        foreach (['dwz','elo','rapid_elo','blitz_elo'] as $key) {
            $number = self::integer($data[$key]??null,100,$key==='dwz'?4000:5000);
            if ($number!==null) $inputs[$key]=$number;
        }
        $source = 'fixed';
        $value = $config['fixed'];
        if ($config['mode']!=='fixed') {
            if ($config['mode']==='weighted' && isset($inputs['dwz'],$inputs['elo'])) {
                $source = 'weighted';
                $value = (int)round(($inputs['dwz']*$config['weight']+$inputs['elo']*(100-$config['weight']))/100);
            } else {
                $preferred = $config['mode']==='classic' ? ['elo','dwz'] : ['dwz','elo'];
                foreach ([...$preferred,...self::FALLBACKS[$config['order']]] as $key) {
                    if (!isset($inputs[$key])) continue;
                    $source = $key;
                    $value = $inputs[$key];
                    break;
                }
            }
        }
        return compact('source','value','inputs')+$config;
    }
}
