<?php
/** Only included by the local synthetic fixture after installation or upgrade. */
defined('_JEXEC') or die;
use MateMate\Component\MateMate\Administrator\Shared\Archive;
use MateMate\Component\MateMate\Administrator\Shared\HistoryTransfer;
use MateMate\Component\MateMate\Administrator\Shared\PlayerTransfer;

require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Archive.php';
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/HistoryTransfer.php';
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/PlayerTransfer.php';
$rows = Archive::rows($db);
$uuids = array_column($rows['tournaments'],'uuid','id');
verify(count($uuids)===count($rows['tournaments']) && count(array_unique($uuids))===count($uuids),'Unique UUIDs after installation and inserts');
Archive::migrate($db);
verify($rows===Archive::rows($db),'Repeated UUID migration preserves data');
Archive::checkpoint($db);
$copy = array_key_first(Archive::history($db));
$restore = Archive::inspect($db,Archive::load($db,$copy));
foreach ($rows as $table=>$items) {
    foreach ($items as $index=>$record) foreach ($record as $column=>$value) {
        $other=$restore[$table][$index][$column]??null;
        if ($other!==$value) throw new RuntimeException($table.'.'.$column.' '.get_debug_type($value).' vs '.get_debug_type($other));
    }
}
verify($restore===$rows,'Signed snapshot covers sports tables');
$series = (int)$db->setQuery('SELECT id FROM #__matemate_series WHERE title='.$db->quote('Series '.$suffix))->loadResult();
$package = HistoryTransfer::select($rows,'series',$series);
verify(count($package['tournaments'])===3 && !str_contains(json_encode($package),'SECRET'),'Selected series with historical address copies');
HistoryTransfer::apply($db,$package,'series',hash('sha256',serialize($rows)));
$after = Archive::rows($db);
verify(HistoryTransfer::plan($after,$package,'series')===[] && $after['ratings']===$rows['ratings'],'Historical import repeats without live rating changes');
$invalid = $restore;
$invalid['tournaments'][]=$restore['tournaments'][0];
$aborted = false;
try {
    Archive::restore($db,$invalid,hash('sha256',serialize($after)));
} catch (Throwable) {
    $aborted = true;
}
verify($aborted && Archive::rows($db)===$after,'Duplicate key mid-restore rolls back deletes and inserts');
Archive::restore($db,$restore,hash('sha256',serialize($after)));
verify(Archive::rows($db)===$rows,'Full local sports-table round trip');
