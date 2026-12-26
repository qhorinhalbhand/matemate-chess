<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\PlayerProfile;
require_once __DIR__.'/../com_matemate/admin/src/Shared/PlayerProfile.php';
$p=(object)['id'=>5,'membership_status'=>'unknown','joined_on'=>null,'eligible_from'=>null];
$stamp=PlayerProfile::membershipRevision($p);
$p->membership_status='member';
if(PlayerProfile::membershipRevision($p)===$stamp)throw new Exception('Stale membership');
$record=(object)[];
PlayerProfile::fields(['joined_on'=>'2024-02-29','membership_status'=>'member'],$record);
if(isset($record->eligible_from)||isset($record->dwz)||isset($record->active)) throw new Exception('Unrelated patch');
echo "PASS membership revision\n";
