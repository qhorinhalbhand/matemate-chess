<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Membership as M;
require __DIR__.'/../com_matemate/admin/src/Shared/Membership.php';

final class MemberStoreFixture
{
    private PDO $db;
    private string $q;
    public function __construct() {
        $this->db=new PDO('sqlite::memory:');
        $this->db->exec('CREATE TABLE players(id INTEGER PRIMARY KEY,uuid TEXT,membership_status TEXT,joined_on TEXT,eligible_from TEXT,permit_status TEXT)');
        $this->db->exec("INSERT INTO players VALUES (1,'q','guest',null,null,null),(2,'s','unknown',null,null,null)");
        $this->db->exec('CREATE TABLE members(id INTEGER PRIMARY KEY,member_no TEXT UNIQUE,revision TEXT,sport TEXT,details TEXT)');
        $this->db->exec('CREATE TABLE member_log(id INTEGER PRIMARY KEY,subject_id INT,created TEXT,actor INT,operation TEXT)');
    }
    public function setQuery(string $q):self {
        $this->q=str_replace(['#__matemate_',' FOR UPDATE','UTC_TIMESTAMP()'],['','','CURRENT_TIMESTAMP'],$q);
        return $this;
    }
    public function quoteName(string $s):string{return $s;}
    public function quote(string $s):string{return $this->db->quote($s);}
    public function execute():void{$this->db->exec($this->q);}
    public function loadObject():object|false{return $this->db->query($this->q)->fetchObject();}
    public function loadResult():mixed{return $this->db->query($this->q)->fetchColumn();}
    public function loadObjectList():array{return $this->db->query($this->q)->fetchAll(PDO::FETCH_OBJ);}
    public function loadAssocList():array{return $this->db->query($this->q)->fetchAll(PDO::FETCH_ASSOC);}
}
$db=new MemberStoreFixture();
$list=fn()=>M::records($db,$db->setQuery('SELECT * FROM players')->loadObjectList());
$start=$list();
$change=['periods'=>[['from'=>'2027-01-03','type'=>'regular']],'number'=>'003','contact'=>['phone'=>'1234567']];
M::save($db,1,$start[1]['revision'],$change,7);
$after=$list();
if ($after[1]['contact']['phone']!=='1234567'||$after[2]!==$start[2]||!M::managed($db,1)) throw new Exception('Persist member only');
if (str_contains($db->setQuery('SELECT sport FROM members')->loadResult(),'1234567')) throw new Exception('Sports privacy');
foreach ([1,2] as $i) {
    try { M::save($db,$i,$start[$i]['revision'],$change,8); throw new Exception('Stale save or duplicate internal number'); }
    catch (DomainException) {}
}
M::save($db,1,$after[1]['revision'],['address'=>['city'=>'Town']],9);
$new=$list();
if ($new[1]['contact']!==$after[1]['contact']||$new[1]['address']['city']!=='Town') throw new Exception('Change only one field');
M::erase($db,1,$new[1]['revision'],10);
$a=M::audit($db,1);
if (count($a)!==3 || (int)$a[0]['actor']!==10 || str_contains(json_encode($a),'1234567') || M::managed($db,1)) throw new Exception('Erasure or log privacy');
if ($list()[1]['contact']['phone']!=='') throw new Exception('Contact not erased');
echo "PASS RC7 member data isolation, stale revisions, uniqueness, selective edit and log\n";
