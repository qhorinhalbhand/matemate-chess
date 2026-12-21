<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Component\ComponentHelper;

/** An assignment supplies both the action and its scope. Object IDs are typed. */
final class Rights
{
    public const PROFILES = [1=>'Administrator','Vereinsvorstand','Spielleiter','Stellvertretung','Jugendwart',
        'Jugendsprecher','Turnierleiter','Schiedsrichter','Mannschaftsführer','Trainer','Ergebnishelfer',
        'Kalenderredakteur','Spielerverwalter','Vereinsmitglied','Gast'];

    public static function matrix(): array
    {
        static $rows;
        if ($rows !== null) return $rows;
        $matrix=[];
        foreach (array_slice(file(__DIR__.'/rights-1.1.tsv',FILE_IGNORE_NEW_LINES),1) as $line) {
            $fields=explode("\t",$line);
            [$code,$area,$name]=$fields;
            if (count($fields)!==18 || isset($matrix[$code])) throw new \LogicException('Invalid permissions matrix');
            $roles=array_combine(range(1,15),array_slice($fields,3));
            $planned=in_array($code[0],['H','K','O'],true)
                || in_array($code,['A02','C04','C08','C18','C19','C20','D05','D08','F06','G09','G10','J08','J09','L08'],true);
            $matrix[$code]=compact('area','name','roles','planned');
        }
        if (count($matrix)!==220) throw new \LogicException('Incomplete permissions matrix');
        return $rows=$matrix;
    }

    public static function bindings(): ?array
    {
        if (!class_exists(ComponentHelper::class)) return null;
        $value=ComponentHelper::getParams('com_matemate')->get('rights_bindings',null);
        return $value===null ? null : json_decode(json_encode($value,JSON_THROW_ON_ERROR),true,32,JSON_THROW_ON_ERROR);
    }

    public static function configured(): bool
    {
        return self::bindings()!==null;
    }

    public static function allows(object $user,string $code,array $context=[]): bool
    {
        return self::sources($user,$code,$context)!==[];
    }

    public static function sources(object $user,string $code,array $context=[],?array $preview=null): array
    {
        $row=self::matrix()[$code]??null;
        if (!$row || $row['planned']) return [];
        if (in_array($code,['A01','B01'],true) && ($context['public']??false)===true) return ['P'];
        if ($user->guest??false) return [];
        $acl=static fn(string $action)=>$user->authorise($action,'com_matemate');
        if ($acl('core.admin')) return ['Joomla core.admin'];
        if ($code==='N08' || ($code==='A04' && !$acl('core.manage'))) return [];
        $bindings=$preview??self::bindings();
        if ($bindings===null) {
            // Preserve legacy gates. Additional transfer and administration powers are opt-in.
            $ok=match($code[0]){
                'L','M','N'=>false,
                'I'=>match($code){
                    'I01'=>$acl('matemate.run') || $acl('matemate.organize'),
                    'I06'=>$acl('core.delete') && $acl('matemate.organize'),
                    'I08','I09'=>false,
                    default=>$acl('matemate.organize'),
                },
                'J'=>match($code){
                    'J04'=>$acl('core.delete'),
                    'J02'=>$acl('core.create') || $acl('matemate.organize'),
                    'J03'=>$acl('core.edit') || $acl('matemate.organize'),
                    default=>$acl('core.manage'),
                },
                'G'=>$acl('matemate.organize'),
                'B'=>match($code){
                    'B06'=>$acl('core.create'),
                    'B09'=>$acl('core.delete'),
                    'B07'=>$acl('core.edit'),
                    'B14','B15','B16','B17','B18','B19'=>false,
                    default=>$acl('core.edit') || $acl('core.create'),
                },
                default=>$acl('core.manage') || $acl('matemate.run') || $acl('matemate.organize'),
            };
            return $ok ? ['Joomla 1.0.7'] : [];
        }
        $groups=array_map('intval',$user->getAuthorisedGroups());
        $grants=[];
        foreach ($bindings as $binding) {
            $role=$binding['role']??0;
            $group=$binding['group']??0;
            if (!is_int($role) || $role===1 || $group<=0 || !in_array($group,$groups,true)) continue;
            $scope=$row['roles'][$role]??'-';
            if ($role===8 && $code==='E14' && ($binding['delegate']??false)!==true) continue;
            if (in_array($code,$binding['omit']??[],true)) continue;
            $matches=match($scope){
                '+'=>true,
                'S'=>($context['import']??null)==='player',
                'P'=>($context['public']??false)===true,
                'I'=>($context['internal']??false)===true,
                'J','A'=>self::assigned($binding,$context),
                'T'=>self::assigned($binding,$context) && ($context['season']??0)>0
                    && $context['season']===($binding['season']??null) && isset($context['team']),
                'E'=>self::assigned($binding,$context) && ($context['draft']??false)===true
                    && ($user->id??0)>0 && $user->id===($context['owner']??null),
                default=>false,
            };
            if ($matches) $grants[]='#'.$group.' · '.self::PROFILES[$role].' ('.$scope.')';
        }
        return $grants;
    }

    private static function assigned(array $binding,array $context): bool
    {
        $found=false;
        foreach (['tournament','series','player','team','venue','area'] as $type) {
            if (!array_key_exists($type,$context)) continue;
            $id=$context[$type];
            if (!is_int($id) || $id<1 || !in_array($id,$binding[$type]??[],true)) return false;
            $found=true;
        }
        return $found;
    }
}
