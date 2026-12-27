<?php
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPosition;
define('_JEXEC',1);
class EcoForm {
    public static function _($key){return $key;}
    public static function getApplication(){return new self();}
    public static function getContainer(){return new self();}
    public function get($name){return $this;}
    public function insertObject($table,$row,$key){self::$stored=$row;}
    public static $stored;
    public function getInput(){return $this;}
    public function getInt($key){return 0;}
    public function getCmd($key,$default){return 'new';}
    public function getDocument(){return $this;}
    public function getWebAssetManager(){return $this;}
    public function registerAndUseStyle(...$args){}
    public function registerAndUseScript(...$args){}
    public function authorise(...$args){return true;}
}
foreach (['Language\\Text','Router\\Route','Factory'] as $name) class_alias(EcoForm::class,'Joomla\\CMS\\'.$name);
require __DIR__.'/../../com_matemate/admin/src/Shared/MateMateService.php';
if (isset($argv[1])) {
    echo json_encode(OpeningPosition::parse($argv[1],$argv[2]),JSON_THROW_ON_ERROR);
    exit;
}
class_alias(EcoForm::class,'Joomla\\Database\\DatabaseInterface');
OpeningBook::save(0,'Vereinsvariante','1.d4 d5 2.c4');
if (EcoForm::$stored->eco!=='' || EcoForm::$stored->moves!=='1.d4 d5 2.c4') throw new RuntimeException('Manual entry');
echo OpeningBook::library(fn($task)=>'',new EcoForm);
