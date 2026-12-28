<?php
use MateMate\Component\MateMate\Administrator\Shared\MemberCsv;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/MemberCsv.php';
$rows=[['name'=>' +1','email'=>'hidden@example.org'],['name'=>'=1'],['name'=>"\t@a"],['name'=>'Müller; Meier']];
$csv=MemberCsv::make(['name'=>'Name'], $rows);
if (!str_starts_with($csv,"\xEF\xBB\xBFName\r\n") || str_contains($csv,'hidden') || !str_contains($csv,"'=1")
    || !str_contains($csv,"'\t@a") || !str_contains($csv,"' +1") || !str_contains($csv,'"Müller; Meier"')) throw new RuntimeException('CSV selection or escaping');
try { MemberCsv::make(['email'=>'E-Mail'],$rows); throw new RuntimeException('Mixed scope'); }
catch (DomainException) {}
echo "PASS membership CSV\n";
