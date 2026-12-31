<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Reusable, immutable club presets. Writes are part of the locked change_ranking action. */
final class RankingTemplates
{
    private static function scope(object $t): array
    {
        $profile=!empty($t->rule_profile)?json_decode($t->rule_profile,true,512,JSON_THROW_ON_ERROR)['id']:'club';
        $formats=match (true) {
            $profile!=='club'=>[$t->format],
            $t->format==='team_boards'=>['team_boards'],
            S::isDyp($t)=>array_keys(S::ROTATIONS),
            S::isSingle($t)=>['single_swiss','single_swiss_double','single_rr','single_rr_double'],
            default=>['swiss_fixed','swiss_random','rr_fixed','rr_fixed_double','rr_random'],
        };
        return compact('profile','formats');
    }

    public static function save(object $t,string $title,array $config,int $userId): void
    {
        $title=trim(strip_tags($title));
        if (!$title || mb_substr($title,0,120)!==$title) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        $definition=json_encode(self::scope($t)+$config,JSON_THROW_ON_ERROR);
        $row=(object)['title'=>$title,'definition'=>$definition,'created_by'=>$userId];
        S::db()->insertObject('#__matemate_ranking_templates',$row,'id');
    }

    private static function compatible(object $t): array
    {
        $choices=[];
        if (S::isDyp($t)) $choices['monster']=['title'=>'Monster-DYP','active'=>Ranking::MONSTER,'info'=>[]];
        $profile=self::scope($t)['profile'];
        $rows=S::db()->setQuery('SELECT * FROM #__matemate_ranking_templates ORDER BY id DESC')->loadObjectList();
        foreach ($rows as $row) {
            $data=json_decode($row->definition,true);
            if (($data['profile']??null)!==$profile || !in_array($t->format,$data['formats']??[],true)) continue;
            try {
                $choices[$row->id]=Ranking::validate($t,$data['active'],$data['info'])+['title'=>$row->title];
            } catch (\InvalidArgumentException) {
                // A preset with retired criteria cannot be used in a newer release.
            }
        }
        return $choices;
    }

    public static function preferred(object $t): ?array
    {
        $profile=self::scope($t)['profile'];
        foreach (S::db()->setQuery('SELECT definition FROM #__matemate_ranking_templates ORDER BY id DESC')->loadColumn() as $json) {
            $data=json_decode($json,true);
            if (!empty($data['default']) && $profile===$data['profile'] && in_array($t->format,$data['formats'],true)) {
                return Ranking::validate($t,$data['active'],$data['info']);
            }
        }
        return null;
    }

    public static function apply(object $t,string $key): array
    {
        $data=self::compatible($t)[$key]??throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        return Ranking::validate($t,$data['active'],$data['info']);
    }

    public static function fields(object $t): string
    {
        $html='<label class="d-block">'.Text::_('COM_MATEMATE_RANK_TEMPLATE')
            .'<select class="form-select" name="ranking_template"><option value="">–</option>';
        foreach (self::compatible($t) as $key=>$preset) {
            $html.='<option value="'.$key.'">'.S::h($preset['title']).'</option>';
        }
        return $html.'</select></label><label class="d-block mb-2">'.Text::_('COM_MATEMATE_RANK_TEMPLATE_SAVE')
            .'<input class="form-control" maxlength="120" name="ranking_title"></label>';
    }
}
