<?php
use MateMate\Component\MateMate\Administrator\Shared\ClubHistory;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/ClubHistory.php';
foreach ([
    ['boardIds'=>[1,8]],['previous'=>[['boardIds'=>[8]]]],['previous'=>[['available'=>[8=>'yes']]]],
    ['versions'=>[['roster'=>[8=>[]]]]],['leaders'=>[['captain'=>8]]],['player'=>8,'user'=>23]
] as $entry) {
    if (!ClubHistory::references($entry,8) || ClubHistory::references($entry,2)) throw new RuntimeException('Lost club history');
}
echo "PASS club player references\n";
