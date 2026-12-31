<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\EventDocument as Doc;
require __DIR__.'/../com_matemate/admin/src/Shared/EventDocument.php';
$pdf="%PDF-1.4\n";
$offsets=[];
foreach (['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Count 1 /Kids [3 0 R] >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] >>'] as $i=>$obj) {
    $offsets[]=strlen($pdf);
    $pdf.=($i+1)." 0 obj\n$obj\nendobj\n";
}
$x=strlen($pdf);
$pdf.="xref\n0 4\n0000000000 65535 f \n";
foreach ($offsets as $offset) $pdf.=sprintf("%010d 00000 n \n",$offset);
$pdf.="trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n";
if (!Doc::valid($pdf,strlen($pdf)) || Doc::valid($pdf,100) || Doc::valid('%PDF-1.4 <?php exit; ?>',100)
    || Doc::valid($pdf.'trailing',4096) || Doc::valid(str_replace('/Page ','/JavaScript ',$pdf),4096)) throw new RuntimeException('PDF validation');
foreach (['javascript:alert(1)','file:///folder/file.pdf','https://user@site.test/x.pdf','https://site.test/x.exe'] as $bad)
    if (Doc::external($bad)) throw new RuntimeException('External URL');
if (!Doc::external('https://site.test/x.PDF?download=1')) throw new RuntimeException('PDF URL');
echo "PASS PDF type, size, trailer, active content and URL checks\n";
