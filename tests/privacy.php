<?php
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity as P;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/PublicIdentity.php';
$participant=(object)['snapshot_first'=>'Old','snapshot_last'=>'Snapshot','public_first_name'=>'Émile','public_visibility'=>'hidden'];
if(P::restrictedLabel($participant)!=='É.'||P::listed($participant)) throw new RuntimeException('Hidden');
$participant->public_visibility='first';
if(P::restrictedLabel($participant)!=='Émile'||!P::listed($participant)) throw new RuntimeException('First name');
$participant->public_visibility='full';
if(P::restrictedLabel($participant)!==null||!P::listed($participant)) throw new RuntimeException('Normal');
$participant->public_visibility='malformed';
if(P::restrictedLabel($participant)!=='É.'||P::listed($participant)) throw new RuntimeException('Invalid policy exposed data');
try { P::validate('invalid'); throw new RuntimeException('Invalid visibility accepted'); }
catch (InvalidArgumentException $expected) {}
echo "PASS: public identity, UTF-8 initials and invalid policy\n";
