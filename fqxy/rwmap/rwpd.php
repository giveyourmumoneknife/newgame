<?php
require_once __DIR__ . '/../rw/quest_state.php';
include __DIR__ . '/../sql/mysql.php';

$rwstr = (int) $rwidd . '_' . (int) $rwfl;
$questCache = $iniFile;
$questRow = xiyou_quest_row($conn, $wjid, $rwidd, $rwfl);
if (!$questRow) {
    $taskId = (int) $rwidd;
    $category = (int) $rwfl;
    $table = 'yxrw' . (int) $wjid;
    $taskName = mysql_real_escape_string($rwmz, $conn);
    $result = mysql_query("SELECT COALESCE(MAX(id),0) FROM $table", $conn);
    if (!$result) {
        throw new RuntimeException(mysql_error($conn));
    }
    $maximum = mysql_fetch_row($result);
    $maxidd = (int) $maximum[0] + 1;
    $result = mysql_query("INSERT INTO $table (id,rwid,rwbl,rwmz,ysg,yisg,rwfl)
        SELECT $maxidd,$taskId,1,'$taskName',0,0,$category FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM $table WHERE rwid=$taskId AND rwfl=$category)", $conn);
    if (!$result) {
        throw new RuntimeException(mysql_error($conn));
    }
    $questRow = xiyou_quest_row($conn, $wjid, $rwidd, $rwfl);
    if (!$questRow) {
        throw new RuntimeException('无法初始化任务：' . $rwstr);
    }
    xiyou_quest_cache_record($questCache, $questRow);
} elseif ((int) $questCache->getItem('任务变量', $rwstr) !== (int) $questRow['rwbl']) {
    xiyou_quest_cache_record($questCache, $questRow);
}
$iniFile = $questCache;
$m = isset($m) ? $m + 1 : 1;
