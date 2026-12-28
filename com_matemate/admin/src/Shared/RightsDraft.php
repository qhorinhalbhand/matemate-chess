<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

/** The live bindings retain their RC1 shape. Only local differences are stored. */
final class RightsDraft
{
    public const OBJECTS=['tournament','series','venue','player','calendar','area','team','season'];

    public static function start(array $params): array
    {
        $draft=$params['rights_draft']??[
            'policy'=>['version'=>2,'roles'=>$params['rights_policy']['roles']??[]],
            'bindings'=>$params['rights_bindings']??[],
        ];
        // Before RC7, the first custom template had ID 16. Keep that template
        // and its assignments together when the next draft is displayed and activated.
        $old=$draft['policy']['roles'][16]??null;
        if ($old && $old['base']!==16) {
            $next=max(array_keys($draft['policy']['roles']))+1;
            $draft['policy']['roles'][$next]=$old;
            unset($draft['policy']['roles'][16]);
            foreach ($draft['bindings'] as $i=>$row) {
                if ($row['role']===16) $draft['bindings'][$i]['role']=$next;
            }
        }
        return $draft;
    }

    public static function scopes(int $base,string $code): array
    {
        $row=Rights::matrix()[$code];
        $default=$row['roles'][$base];
        if ($row['planned']) return ['-'];
        if ($base===1) return [$default];
        $options=array_unique(array_slice($row['roles'],1));
        if (in_array($code[0],['O','P'],true) || in_array($base,[5,6,8,11,13,14,15,16],true)
            || ($base===7 && in_array($code[0],['C','D','E'],true))
            || $code[0]==='N' || in_array($code,['A01','B01','H01','D03','E16'],true)) {
            return array_unique(['-',$default]);
        }
        return array_unique(array_merge(['-',$default],array_diff($options,['T','J','E','S'])));
    }

    public static function roles(array $draft): array
    {
        $roles=Rights::PROFILES;
        foreach ($draft['policy']['roles'] as $id=>$row) $roles[$id]=$row['name'];
        return $roles;
    }

    public static function validate(array $draft,array $choices): void
    {
        $rows=$draft['bindings'];
        if ((!$rows && ($draft['removeLast']??false)!==true) || !array_is_list($rows) || count($rows)>500) throw new \InvalidArgumentException();
        foreach ($draft['policy']['roles'] as $id=>$role) {
            if ($id<2 || !in_array($role['base'],range(2,16),true) || !trim($role['name'])) throw new \InvalidArgumentException();
            foreach ($role['changes'] as $code=>$scope) {
                if (!isset(Rights::matrix()[$code]) || !in_array($scope,self::scopes($role['base'],$code),true)) {
                    throw new \InvalidArgumentException();
                }
            }
        }
        foreach ($rows as $row) self::validateRow($row,$draft,$choices);
    }

    private static function validateRow(array $row,array $draft,array $choices): void
    {
        $target=isset($row['user'])?'user':'group';
        if (array_diff(array_keys($row),[$target,'role','delegate','omit',...self::OBJECTS])
            || !is_int($row[$target]??null) || !isset($choices[$target][$row[$target]])
            || !is_int($row['role']??null) || $row['role']<2 || !isset(self::roles($draft)[$row['role']])
            || !is_bool($row['delegate']??false)) throw new \InvalidArgumentException();
        foreach (['omit',...self::OBJECTS] as $key) {
            $items=$row[$key]??[];
            if (!is_array($items) || !array_is_list($items)) throw new \InvalidArgumentException();
            foreach ($items as $item) {
                if ($key==='omit'?(!is_string($item) || !isset(Rights::matrix()[$item]))
                    :(!is_int($item) || $item<1 || !isset($choices[$key][$item]))) throw new \InvalidArgumentException();
            }
        }
        if (isset($row['team']) || isset($row['season'])) {
            $base=$draft['policy']['roles'][$row['role']]['base']??$row['role'];
            if ($base!==9 || count($row['team']??[])!==1 || count($row['season']??[])!==1) {
                throw new \InvalidArgumentException();
            }
        }
    }

    public static function edit(array $draft,object $post,array $choices): array
    {
        $op=$post->getCmd('operation');
        $id=$post->getInt('role');
        $roles=self::roles($draft);
        $base=$draft['policy']['roles'][$id]['base']??$id;
        $index=$post->getInt('assignment',-1);
        $existing=$draft['bindings'][$index]??null;
        if ($op==='remove') {
            if (!$existing || !$post->getInt('confirm')) throw new \InvalidArgumentException();
            array_splice($draft['bindings'],$index,1);
            if (!$draft['bindings']) $draft['removeLast']=true;
            return $draft;
        }
        if ($id<2 || !isset($roles[$id])) throw new \InvalidArgumentException();
        if ($op==='assign') {
            if (!$post->getInt('complete')) throw new \InvalidArgumentException();
            $target=$post->getCmd('pane')==='users'?'user':'group';
            $row=[$target=>$post->getInt('subject'),'role'=>$id,'delegate'=>(bool)$post->getInt('delegate')];
            foreach (['omit',...self::OBJECTS] as $key) {
                $items=$post->get($key,[],'array');
                if (in_array($key,['team','season'],true) && $items===['']) continue;
                if ($items) $row[$key]=$key==='omit'?$items:array_map('intval',$items);
            }
            if ($base===9 && !isset($row['team'],$row['season'])) throw new \InvalidArgumentException();
            self::validateRow($row,$draft,$choices);
            unset($draft['removeLast']);
            if ($index===-1) $draft['bindings'][]=$row;
            else {
                if (!$existing || !isset($existing[$target]) || array_diff(array_keys($existing),[$target,'role','delegate','omit',...self::OBJECTS])) {
                    throw new \InvalidArgumentException();
                }
                $draft['bindings'][$index]=$row;
            }
        } elseif ($op==='clone') {
            $name=trim($post->getString('name'));
            if ($name==='' || mb_strlen($name)>80 || in_array($name,$roles,true)) throw new \InvalidArgumentException();
            $changes=$draft['policy']['roles'][$id]['changes']??[];
            $draft['policy']['roles'][max(array_keys($roles))+1]=compact('name','base','changes');
        } elseif ($op==='matrix' || $op==='reset') {
            $changes=[];
            if ($op==='reset' && !$post->getInt('confirm')) throw new \InvalidArgumentException();
            if ($op==='matrix') {
                $values=$post->get('grant',[],'array');
                foreach (Rights::matrix() as $code=>$row) {
                    if ($row['planned']) continue;
                    $value=$values[$code]??null;
                    if (!in_array($value,self::scopes($base,$code),true)) throw new \InvalidArgumentException();
                    if ($value!==$row['roles'][$base]) $changes[$code]=$value;
                }
            }
            $name=$roles[$id];
            if (!$changes && $id<=16) unset($draft['policy']['roles'][$id]);
            else $draft['policy']['roles'][$id]=compact('name','base','changes');
        } else throw new \InvalidArgumentException();
        return $draft;
    }
}
