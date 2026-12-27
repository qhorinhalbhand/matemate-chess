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
            $planned=in_array($code,['K09','K10','K13','K16'],true)
                || in_array($code,['A02','C08','D05','G09','G10'],true);
            $matrix[$code]=compact('area','name','roles','planned');
        }
        if (count($matrix)!==222) throw new \LogicException('Incomplete permissions matrix');
        return $rows=$matrix;
    }

    public static function policy(): array
    {
        if (!class_exists(ComponentHelper::class)) return [];
        $value=ComponentHelper::getParams('com_matemate')->get('rights_policy',[]);
        return (array)json_decode(json_encode($value,JSON_THROW_ON_ERROR),true,32,JSON_THROW_ON_ERROR);
    }

    public static function central(): bool
    {
        return (self::policy()['version']??0)===2 && self::configured();
    }

    /** Joomla distinguishes an inherited unset rule (null) from a veto (false). */
    public static function denied(object $user,string $action): bool
    {
        if (!class_exists(\Joomla\CMS\Access\Access::class)) return false;
        $ids=array_merge($user->getAuthorisedGroups(),[-(int)$user->id]);
        return \Joomla\CMS\Access\Access::getAssetRules('com_matemate',true,true)->allow($action,$ids)===false;
    }

    public static function sport(object $user,string $action): bool
    {
        return self::central() ? !($user->guest??false) && !self::denied($user,$action)
            : (bool)$user->authorise($action,'com_matemate');
    }

    public static function veto(string $code): ?string
    {
        return match($code) {
            'A03','F01'=>'matemate.run',
            'B06','B17','B18','C02','C04','I03','J02','J07'=>'core.create',
            'B09','C06','C07','C08','I06','J04','J09','C19','H10'=>'core.delete',
            'E08'=>'matemate.report','E02','E03'=>'matemate.pair','E04','E07','E09','E11'=>'matemate.correct',
            default=>match($code[0]){
                'K'=>'core.edit',
                'O'=>'matemate.organize',
                'G','H','I'=>in_array($code,['H01','H02','I01'],true)?null:'matemate.organize',
                'B','C','D','E','J'=>in_array($code,['B01','B02','B03','B04','B05','B13','B20','D13','C01','J01','J06'],true)?null:'core.edit',
                default=>null,
            },
        };
    }

    public static function bindings(): ?array
    {
        if (!class_exists(ComponentHelper::class)) return null;
        $value=ComponentHelper::getParams('com_matemate')->get('rights_bindings',null);
        return $value===null ? null : json_decode(json_encode($value,JSON_THROW_ON_ERROR),true,32,JSON_THROW_ON_ERROR);
    }

    public static function youth(): array
    {
        if (!class_exists(ComponentHelper::class)) return [];
        return (array)ComponentHelper::getParams('com_matemate')->get('youth_defaults',[]);
    }

    public static function bindingsForRestore(): array
    {
        $rows=self::bindings()??[];
        if (!class_exists(ComponentHelper::class)) return $rows;
        foreach (['rights_previous','rights_draft'] as $name) {
            $state=(array)ComponentHelper::getParams('com_matemate')->get($name,[]);
            foreach ($state['bindings']??[] as $binding) $rows[]=(array)$binding;
        }
        return $rows;
    }

    public static function youthEvent(int $id): bool
    {
        $policy=self::policy();
        foreach (self::bindings()??[] as $row) {
            $role=$row['role'];
            if (($policy['roles'][$role]['base']??$role)===5 && in_array($id,$row['tournament']??[],true)) return true;
        }
        return false;
    }

    /** Called under the tournament creation transaction. Only the explicit youth area inherits a new event. */
    public static function registerYouthEvent(object $db,int $id): void
    {
        $where=" WHERE type='component' AND element='com_matemate'";
        $raw=$db->setQuery('SELECT params FROM #__extensions'.$where.' FOR UPDATE')->loadResult();
        $params=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if (($params['rights_bindings']??null)!==self::bindings()) throw new \RuntimeException('C02',403);
        foreach (['active','rights_draft'] as $name) {
            if ($name==='active') {
                $rows=&$params['rights_bindings'];
                $policy=$params['rights_policy']??[];
            } else {
                if (!isset($params[$name])) continue;
                $rows=&$params[$name]['bindings'];
                $policy=$params[$name]['policy'];
            }
            foreach ($rows as &$row) {
                $role=$row['role'];
                if (($policy['roles'][$role]['base']??$role)===5 && in_array(1,$row['area']??[],true)) $row['tournament'][]=$id;
            }
            unset($row,$rows);
        }
        $db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode($params,JSON_THROW_ON_ERROR)).$where)->execute();
        \Joomla\CMS\Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
            ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
    }

    public static function configured(): bool
    {
        return self::bindings()!==null;
    }

    /** Refresh any serialized Joomla identity once per HTTP request, before using ACL caches. */
    private static function refresh(object $user): void
    {
        static $checked;
        if (!$user instanceof \Joomla\CMS\User\User) return;
        $checked??=new \WeakMap();
        if (isset($checked[$user])) return;
        $user->clearAccessRights();
        $checked[$user]=true;
    }

    private static ?array $appointments=null;

    public static function clearAppointments(array $locked=[]): void
    {
        self::$appointments=null;
        if ($locked) self::indexAppointments(array_column(array_filter($locked,fn($r)=>$r['kind']==='entry'),'payload'));
    }

    /** Derived only from local appointments. Never included in editable manual bindings. */
    public static function appointments(int $uid): array
    {
        if ($uid<1 || !class_exists(MateMateService::class)) return [];
        $db=MateMateService::db();
        if (!method_exists($db,'loadColumn')) return [];
        if (self::$appointments===null) {
            self::indexAppointments($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='entry'")->loadColumn());
        }
        return self::$appointments[$uid]??[];
    }

    private static function indexAppointments(array $payloads): void
    {
            $today=gmdate('Y-m-d');
            $byUser=[];
            foreach ($payloads as $raw) {
                $entry=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
                if (!in_array($entry['stage']??'',['draft','submitted','approved','active'],true)) continue;
                foreach ($entry['leaders']??[] as $l) {
                    if (!empty($l['revoked']) || $today<$l['start'] || $today>$l['end']) continue;
                    foreach (['captain','deputy'] as $role) {
                        $account=$l['accounts'][$role]??0;
                        if (!$account || empty($l[$role]) || ($l['grant'][$role]??false)!==true) continue;
                        $byUser[$account][]=['role'=>9,'user'=>$account,'team'=>[$entry['team']],
                            'season'=>[$entry['season']],'automatic'=>true,'omit'=>$l['omit']??[]];
                    }
                }
            }
            self::$appointments=$byUser;
    }

    /** Navigation only. Each operation still checks its own trusted team and season. */
    public static function teamAccess(object $user): bool
    {
        if (($user->guest??false) || ($user->block??false)) return false;
        $policy=self::policy();
        $bindings=self::bindings();
        self::refresh($user);
        if ($user->authorise('core.admin','com_matemate')) return self::allows($user,'O03');
        if ($bindings===null || ($policy['version']??0)!==2) return false;
        $bindings=array_merge($bindings,self::appointments((int)$user->id));
        $groups=array_map('intval',$user->getAuthorisedGroups());
        foreach ($bindings as $binding) {
            if (($binding['user']??0)!==(int)$user->id && !in_array($binding['group']??0,$groups,true)) continue;
            $base=$policy['roles'][$binding['role']]['base']??$binding['role'];
            if (!in_array($base,[2,3,4,5,9],true)) continue;
            $context=match ($base) {
                5=>['area'=>1],
                9=>['team'=>$binding['team'][0]??0,'season'=>$binding['season'][0]??0],
                default=>[],
            };
            foreach (self::matrix() as $code=>$task) {
                if ($code[0]==='O' && self::sources($user,$code,$context,[$binding],$policy)) return true;
            }
        }
        return false;
    }

    public static function allows(object $user,string $code,array $context=[]): bool
    {
        return self::sources($user,$code,$context)!==[];
    }

    public static function sources(object $user,string $code,array $context=[],?array $preview=null,?array $policy=null): array
    {
        $row=self::matrix()[$code]??null;
        if (!$row || $row['planned']) return [];
        if (in_array($code,['A01','B01','H01','K01'],true) && ($context['public']??false)===true) return ['P'];
        if (($user->guest??false) || ($user->block??false)) return [];
        self::refresh($user);
        $acl=static fn(string $action)=>$user->authorise($action,'com_matemate');
        $policy??=self::policy();
        if (($policy['version']??0)===2 && ($action=self::veto($code)) && self::denied($user,$action)) return [];
        if ($code==='A04' && !$acl('core.manage')) return [];
        if ($acl('core.admin')) return ['Joomla core.admin'];
        if ($code==='N08' || ($code[0]==='O' && ($policy['version']??0)!==2)) return [];
        $bindings=$preview??self::bindings();
        if ($bindings===null) {
            if (in_array($code,['D13','D14'],true)) return [];
            // Preserve legacy gates. Additional transfer and administration powers are opt-in.
            $ok=match($code[0]){
                'L','M','N','O'=>false,
                'K'=>$acl('core.manage') && $acl('core.edit'),
                'I'=>match($code){
                    'I01'=>$acl('matemate.run') || $acl('matemate.organize'),
                    'I06'=>$acl('core.delete') && $acl('matemate.organize'),
                    'I08','I09'=>false,
                    default=>$acl('matemate.organize'),
                },
                'J'=>match($code){
                    'J04','J09'=>$acl('core.delete'),
                    'J02','J07'=>$acl('core.create') || $acl('matemate.organize'),
                    'J03','J08'=>$acl('core.edit') || $acl('matemate.organize'),
                    default=>$acl('core.manage'),
                },
                'H'=>match($code){
                    'H02'=>$context['internal']??false,
                    'H10','H23','H24'=>false,
                    default=>$acl('matemate.organize'),
                },
                'C'=>match($code){
                    'C19'=>$acl('core.delete') && $acl('matemate.organize'),
                    'C02','C04','C18'=>$acl('core.create') || $acl('matemate.organize'),
                    default=>$acl('core.manage') || $acl('matemate.run') || $acl('matemate.organize'),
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
        if ($code[0]==='O' && isset($context['team'],$context['season'])) {
            $bindings=array_merge($bindings,self::appointments((int)$user->id));
        }
        $grants=[];
        foreach ($bindings as $binding) {
            $role=$binding['role']??0;
            $group=$binding['group']??0;
            $uid=$binding['user']??0;
            if ($uid ? ($group || $uid!==(int)($user->id??0)) : ($group<=0 || !in_array($group,$groups,true))) continue;
            $custom=$policy['roles'][$role]??[];
            $base=$custom['base']??$role;
            if (!is_int($role) || $base<2 || $base>15 || $role<2) continue;
            $scope=$custom['changes'][$code]??$row['roles'][$base];
            if ($code[0]==='O') {
                // Template overrides may narrow but never widen the factory boundary.
                if ($scope!==$row['roles'][$base]) continue;
                if ($scope==='J') {
                    if (($context['area']??0)!==1 || !in_array(1,$binding['area']??[],true)) continue;
                }
            }
            if ($base===8 && $code==='E14' && ($binding['delegate']??false)!==true) continue;
            if ($base===5 && str_starts_with($code,'N') && !in_array(1,$binding['area']??[],true)) continue;
            if ($base===5 && str_starts_with($code,'N') && ($context['area']??0)!==1) continue;
            if (in_array($code,$binding['omit']??[],true)) continue;
            if ($base===6 && $scope==='E' && ($context['area']??0)!==1) continue;
            $matches=match($scope){
                '+'=>true,
                'S'=>($context['import']??null)==='player',
                'P'=>($context['public']??false)===true,
                'I'=>($context['internal']??false)===true,
                'J'=>$code[0]==='O' || self::assigned($binding,$context),
                'A'=>self::assigned($binding,$context),
                'T'=>($policy['version']??0)===2 && isset($context['team'],$context['season'])
                    && is_int($context['season']) && $context['season']>0
                    && ($binding['season']??null)===[$context['season']]
                    && ($binding['team']??null)===[$context['team']]
                    && self::assigned($binding,array_diff_key($context,['area'=>true])),
                'E'=>self::assigned($binding,$context) && ($context['draft']??false)===true
                    && ($user->id??0)>0 && (int)$user->id===($context['owner']??null),
                default=>false,
            };
            if ($matches) $grants[]=(!empty($binding['automatic'])?'~':($uid?'@':'#'.$group)).' · '.($custom['name']??self::PROFILES[$base]).' ('.$scope.')';
        }
        return $grants;
    }

    private static function assigned(array $binding,array $context): bool
    {
        $found=false;
        foreach (['tournament','series','player','team','venue','area','calendar'] as $type) {
            if (!array_key_exists($type,$context)) continue;
            $id=$context[$type];
            if (!is_int($id) || $id<1 || !in_array($id,$binding[$type]??[],true)) return false;
            $found=true;
        }
        return $found;
    }
}
