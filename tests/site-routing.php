<?php
namespace Joomla\CMS\Component\Router { interface RouterInterface {public function preprocess($query);public function build(&$query);public function parse(&$segments);} }
namespace Joomla\CMS\Menu { class AbstractMenu {public array $items=[]; public function getItems($a,$b){return array_values(array_filter($this->items,fn($i)=>$i->component===$b));} public function getItem($id){foreach($this->items as $i)if($i->id===$id)return $i;return null;}} }
namespace {
    define('_JEXEC',1);
    $path=__DIR__.'/../com_matemate/site/src/Service/Router.php';
    if (!is_file($path)) {echo "FAIL: missing native component router\n";exit(1);}
    require $path;
    $menu=new \Joomla\CMS\Menu\AbstractMenu();
    foreach([[1,'tournaments',0],[2,'tournament',7],[3,'archive',0],[4,'ranking',0],[5,'players',0],[6,'series',11]] as [$id,$view,$tid]){
        $q=['option'=>'com_matemate','view'=>$view];if($tid)$q['id']=$tid;
        $menu->items[]=(object)['id'=>$id,'component'=>'com_matemate','type'=>'component','query'=>$q];
    }
    $router=new \MateMate\Component\MateMate\Site\Service\Router($menu);
    $checks=[];
    foreach (['serieslist', 'seriesarchive','runningseries','calendar'] as $view) {
        $query = $router->preprocess(['option'=>'com_matemate', 'view'=>$view]);
        $segments = $router->build($query);
        $checks[$view.' roundtrips under the default menu'] = $router->parse($segments) === ['view'=>$view] && $segments === [];
    }
    $q=$router->preprocess(['option'=>'com_matemate','Itemid'=>4]);$checks['Itemid-only menu links retain the requested menu']=$q['Itemid']===4;
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'tournament','id'=>7]);$checks['exact single tournament menu selected']=$q['Itemid']===2;
    $segments=$router->build($q);$checks['matching menu needs no extra route segments']=$segments===[]&&!isset($q['view'],$q['id']);
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'tournament','id'=>8]);$checks['other tournament uses list menu']=$q['Itemid']===1;
    $segments=$router->build($q);$checks['other tournament retains route identity']=$segments===['tournament','8'];
    $parsed=$router->parse($segments);$checks['detail route roundtrip']=$parsed===['view'=>'tournament','id'=>8]&&$segments===[];
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'ranking']);$checks['ranking menu selected']=$q['Itemid']===4;
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'player','id'=>3]);$checks['player falls back to tournament list menu']=$q['Itemid']===1;
    $segments=$router->build($q);$checks['player route roundtrip']=$router->parse($segments)===['view'=>'player','id'=>3]&&$segments===[];
    foreach([0,8] as $id){$q=$router->preprocess(['option'=>'com_matemate','view'=>'manage','id'=>$id]);$segments=$router->build($q);$checks['protected management route '.$id]=$router->parse($segments)===(['view'=>'manage']+($id?['id'=>$id]:[]))&&$segments===[];}
    $segments=['nonsense'];$checks['unknown route not silently consumed']=$router->parse($segments)===[]&&$segments===['nonsense'];
    foreach ([17,18] as $menuId) $menu->items[]=(object)['id'=>$menuId,'type'=>'component','component'=>'com_matemate','query'=>['view'=>'calendar']];
    $calendar=['option'=>'com_matemate','view'=>'calendar'];
    $checks['internal calendar never adopts a filtered menu']=$router->preprocess($calendar)['Itemid']===1;
    $checks['explicit calendar context survives']=$router->preprocess($calendar+['Itemid'=>18])['Itemid']===18;
    $menu->items=array_reverse($menu->items);
    $checks['menu order cannot change calendar context']=$router->preprocess($calendar)['Itemid']===1;
    array_pop($menu->items);
    $checks['no general calendar menu required']=!isset($router->preprocess($calendar)['Itemid']);
    $manifest=file_get_contents(__DIR__.'/../com_matemate/matemate.xml');
    $checks['manifest installs menu layout directory']=str_contains($manifest,'<folder>tmpl</folder>');
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'series','id'=>11]);
    $checks['series menu preserves selected series']=$q['Itemid']===6&&$router->build($q)===[];
    $q=$router->preprocess(['option'=>'com_matemate','view'=>'series','id'=>12]);
    $segments=$router->build($q);
    $checks['series route without dedicated menu roundtrips']=$router->parse($segments)===['view'=>'series','id'=>12]&&$segments===[];
    foreach(['tournaments','tournament','archive','players','ranking','series','runningseries'] as $view)$checks['menu layout '.$view]=is_file(__DIR__.'/../com_matemate/site/tmpl/'.$view.'/default.xml');
    foreach($checks as $name=>$ok)echo ($ok?'PASS: ':'FAIL: ').$name."\n";
    exit(in_array(false,$checks,true)?1:0);
}
