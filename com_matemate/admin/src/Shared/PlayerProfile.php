<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

final class PlayerProfile
{
    public const STATUS = ['unknown','member','guest','trial','former','other'];
    public const RATINGS = ['dwz','elo','rapid_elo','blitz_elo'];

    public static function authorize(object $user, int $id, array $data): array
    {
        $allow = static fn($code)=>Rights::allows($user,$code,['player'=>$id]);
        if ($id < 0 || !$allow($id ? 'B07':'B06') || !$allow('B03')
            || ($id && (!$allow('B02') || (!$allow('B20') && !MateMateService::player($id)?->active)))) {
            throw new \DomainException('COM_MATEMATE_CATALOG_DENIED');
        }
        foreach ([
            'B04'=>['birth_year'], 'B05'=>['birth_date'], 'B08'=>['active'], 'B10'=>['public_visibility','nickname'],
            'B11'=>self::RATINGS, 'B12'=>['tandem_elo','chess960_elo','reset_tandem','reset_chess960','estimate_960'],
        ] as $code=>$fields) {
            if (!$allow($code)) $data=array_diff_key($data,array_flip($fields));
        }
        // A year change could erase a private full date.
        if (!$allow('B05')) unset($data['birth_year']);
        if (!$id) $data['active'] ??= 1;
        return $data;
    }

    public static function fields(array $data, object $record): void
    {
        if (isset($data['membership_status'])) {
            if (!in_array($data['membership_status'],self::STATUS,true)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
            $record->membership_status = $data['membership_status'];
        }
        foreach (['joined_on','eligible_from'] as $field) {
            if (!isset($data[$field])) continue;
            $value = $data[$field];
            if ($value !== '' && (!preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/D',$value,$m)
                || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]))) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
            $record->$field = $value ?: null;
        }
    }

    /** Log in the same transaction. An empty initial rating is unknown. */
    public static function log(object $db, int $id, ?object $old, object $next, string $source): void
    {
        foreach (self::RATINGS as $field) {
            $before = (int)($old->$field ?? 0);
            if (!isset($next->$field) || $before === (int)$next->$field) continue;
            $after = (int)$next->$field;
            $previous=$before ? 'rated' : 'unknown';
            if (!$before && $old) {
                $last=$db->setQuery('SELECT status_after FROM #__matemate_external_history WHERE player_id='.$id
                    .' AND discipline='.$db->quote($field).' ORDER BY id DESC LIMIT 1')->loadResult();
                if ($last==='unrated') $previous='unrated';
            }
            $entry = (object)['player_id'=>$id,'source'=>$source,'discipline'=>$field,
                'value_before'=>$before,'value_after'=>$after,
                'status_before'=>$previous,'status_after'=>$after ? 'rated' : 'unrated',
                'created'=>Factory::getDate()->toSql()];
            $db->insertObject('#__matemate_external_history',$entry,'id');
        }
    }

    public static function label(string $value): string
    {
        return Text::_('COM_MATEMATE_PICK_'.strtoupper($value));
    }

    public static function history(int $id): string
    {
        $rows=MateMateService::db()->setQuery('SELECT * FROM #__matemate_external_history WHERE player_id='.$id.' ORDER BY id DESC')->loadObjectList();
        if (!$rows) return '';
        $html='<details><summary>'.self::label('external_history').'</summary><ul>';
        foreach ($rows as $row) {
            $html.='<li>'.MateMateService::h($row->created.' · '.strtoupper($row->source).' · '.self::label($row->discipline)
                .' · '.($row->value_before ?: self::label($row->status_before)).' → '.($row->value_after ?: self::label($row->status_after))).'</li>';
        }
        return $html.'</ul></details>';
    }

    public static function editor(?object $p): string
    {
        $html = '<label>'.self::label('membership').'<select class="form-select" name="membership_status">';
        foreach (self::STATUS as $status) {
            $html .= '<option value="'.$status.'"'.(($p->membership_status ?? '')===$status?' selected':'').'>'.self::label($status).'</option>';
        }
        return $html.'</select></label>';
    }
}
