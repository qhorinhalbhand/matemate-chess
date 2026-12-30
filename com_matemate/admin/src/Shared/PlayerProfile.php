<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

require_once __DIR__.'/Membership.php';

final class PlayerProfile
{
    public const STATUS = ['unknown','member','guest','trial','former','other'];
    public const VISIBILITY = ['show_directory','show_ranking'];

    public static function visibilityFields(?object $p, bool $bulk=false): string
    {
        $html=$p && !$bulk ? '<input type="hidden" name="visibility_revision" value="'.self::visibilityRevision($p).'">' : '';
        if (!$bulk) $html.='<div class="matemate-player-visibility mb-3">';
        foreach (self::VISIBILITY as $field) {
            $html.='<label>'.self::label($field).'<select class="form-select" name="'.$field.'">';
            if ($bulk) $html.='<option value="">'.Text::_('COM_MATEMATE_MEMBERS_KEEP').'</option>';
            foreach ([1=>'JYES',0=>'JNO'] as $value=>$label) {
                $selected=!$bulk && (int)($p->$field??1)===$value;
                $html.='<option value="'.$value.'"'.($selected?' selected':'').'>'.Text::_($label).'</option>';
            }
            $html.='</select></label>';
        }
        return $bulk ? $html : $html.'</div>';
    }

    public static function visibilityRevision(object $p): string
    {
        return hash('sha256',json_encode([$p->id,$p->uuid??null,$p->active,$p->public_visibility??'full',
            $p->show_directory??1,$p->show_ranking??1]));
    }

    public const RATINGS = ['dwz','elo','rapid_elo','blitz_elo'];

    public static function authorize(object $user, int $id, array $data): array
    {
        $allow = static fn($code)=>Rights::allows($user,$code,['player'=>$id]);
        if ($id < 0 || !$allow($id ? 'B07':'B06') || !$allow('B03')
            || ($id && (!$allow('B02') || (!$allow('B20') && !MateMateService::player($id)?->active)))) {
            throw new \DomainException('COM_MATEMATE_CATALOG_DENIED');
        }
        foreach ([
            'B04'=>['birth_year'], 'B05'=>['birth_date'], 'B08'=>['active'], 'B10'=>['public_visibility','nickname','show_directory','show_ranking','visibility_revision'],
            'B11'=>self::RATINGS, 'B12'=>['tandem_elo','chess960_elo','reset_tandem','reset_chess960','estimate_960'],
        ] as $code=>$fields) {
            if (!$allow($code)) $data=array_diff_key($data,array_flip($fields));
        }
        if (defined('JPATH_ROOT') && Membership::enabled()) unset($data['membership_status'],$data['joined_on'],$data['eligible_from'],$data['permit_status']);
        if (Rights::central() && (!$allow('P01') || !$allow('P02'))) unset($data['membership_status'],$data['joined_on']);
        if (Rights::central() && (!$allow('P05') || !$allow('P06'))) unset($data['permit_status'],$data['eligible_from']);
        // A year change could erase a private full date.
        if (!$allow('B05')) unset($data['birth_year']);
        if (!$id) $data['active'] ??= 1;
        return $data;
    }

    public static function fields(array $data, object $record): void
    {
        foreach (self::VISIBILITY as $field) {
            if (!isset($data[$field])) continue;
            if (!in_array($data[$field],[0,1,'0','1'],true)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
            $record->$field=(int)$data[$field];
        }
        if (isset($data['membership_status'])) {
            if (!in_array($data['membership_status'],self::STATUS,true)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
            $record->membership_status = $data['membership_status'];
        }
        if (isset($data['permit_status'])) {
            if (!in_array($data['permit_status'],Membership::STATES,true)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
            $record->permit_status=$data['permit_status'];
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

    public static function membershipRevision(object $p):string
    {
        return hash('sha256',json_encode([(int)$p->id,$p->uuid??null,$p->membership_status??'unknown',$p->joined_on??null,$p->eligible_from??null,$p->permit_status??null]));
    }

    public static function permitSelect(?object $p=null,bool $bulk=false):string
    {
        $current=$bulk?'':Membership::legacy($p??(object)[])['permit'];
        $html='<label>'.self::label('permit').'<select class="form-select" name="permit_status">';
        if ($bulk) $html.='<option value="">'.Text::_('COM_MATEMATE_MEMBERS_KEEP').'</option>';
        foreach (Membership::STATES as $v) {
            $html.='<option value="'.$v.'"'.($current===$v?' selected':'').'>'.self::label('permit_'.$v).'</option>';
        }
        return $html.'</select></label>';
    }

    public static function membershipForm(array $players,object $user,string $hidden):string
    {
        $items='';
        $permit=true;
        foreach($players as $p){
            if ($p->membership_status==='' || (Rights::central() && !Rights::allows($user,'P02',['player'=>(int)$p->id]))) continue;
            if(!Rights::allows($user,'B07',['player'=>(int)$p->id])) continue;
            $read=!Rights::central() || Rights::allows($user,'P05',['player'=>(int)$p->id]);
            $permit=$permit && $read && (!Rights::central() || Rights::allows($user,'P06',['player'=>(int)$p->id]));
            $items.='<label class="d-block"><input type="checkbox" name="members['.(int)$p->id.']" value="'.self::membershipRevision($p).'"> '
                .MateMateService::h($p->first_name.' '.$p->last_name).' · '.self::label($p->membership_status).' · '
                .self::label('joined_on').' '.MateMateService::h($p->joined_on??'—').($read?' · '.self::label('permit').' '.self::label('permit_'.Membership::legacy($p)['permit']):'').'</label>';
        }
        if(!$items) return '';

        $options='';
        foreach(self::STATUS as $status) $options.='<option value="'.$status.'">'.self::label($status).'</option>';
        return '<details><summary>'.Text::_('COM_MATEMATE_MEMBERS_REVIEW').'</summary><form method="post">'
            .$hidden.'<div style="max-height:18rem;overflow:auto">'.$items.'</div><label>'.self::label('membership')
            .' <select name="membership_status"><option value="">'.Text::_('COM_MATEMATE_MEMBERS_KEEP').'</option>'.$options.'</select></label> '
            .'<label>'.self::label('joined_on').' <input type="date" name="joined_on"></label> '
            .($permit?self::permitSelect(null,true):'')
            .'<label><input type="checkbox" name="confirmed" required value="1"> '.Text::_('COM_MATEMATE_MEMBERS_CONFIRM').'</label> '
            .'<button class="btn btn-primary">'.Text::_('JSAVE').'</button></form></details>';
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
