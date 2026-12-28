<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\PlayerTransfer;
require __DIR__.'/../com_matemate/admin/src/Shared/ArchiveZip.php';
require __DIR__.'/../com_matemate/admin/src/Shared/PlayerTransfer.php';
$alice=['id'=>1,'uuid'=>'abcdef12-0000-4000-8000-000000000001','first_name'=>'Alice','last_name'=>'Test'];
$bob=['id'=>1,'uuid'=>'abcdef12-0000-4000-8000-000000000002','first_name'=>'Bob','last_name'=>'Test'];
$link=['player_id'=>1,'source'=>'fide','external_id'=>'1234'];
$local=['players'=>[$alice],'catalog_links'=>[$link]];
$incoming=PlayerTransfer::select(['players'=>[$bob],'catalog_links'=>[]],[1]);
if (count(PlayerTransfer::plan($local,$incoming))!==1) throw new Exception('ID collision');
if (PlayerTransfer::plan($local,PlayerTransfer::select($local,[1]))) throw new Exception('Repeat import');
$old=$incoming;
$old['players'][0]+=['membership_status'=>'member','joined_on'=>'2024-01-01','eligible_from'=>'2024-01-01'];
if (PlayerTransfer::select($old,[1])!==$incoming || PlayerTransfer::plan($local,$old)!==PlayerTransfer::plan($local,$incoming)) {
    throw new Exception('Player transfer leaked or granted membership');
}
$incoming['catalog_links'][]=$link;
try { PlayerTransfer::plan($local,$incoming); throw new Exception('Conflict accepted'); }
catch (DomainException) {}
echo "Player transfer checks passed\n";
