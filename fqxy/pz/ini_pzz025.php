<?php
require_once __DIR__ . '/../rw/quest_state.php';
include __DIR__ . '/../sql/mysql.php';

$table = 'yxrw' . (int) $wjid;
$q2 = $table;
$taskId = (int) $rw1;
$category = (int) $rw5;
$stage = (int) $rwjc1;
$count = (int) $rwjc2;
$target = (int) $rwjc3;
$taskName = mysql_real_escape_string($rwjc4, $conn);
$strsql = "UPDATE $table SET rwbl=$stage,yisg=$count,ysg=$target,rwmz='$taskName'
    WHERE rwid=$taskId AND rwfl=$category";
$result = mysql_query($strsql, $conn);
if (!$result) {
    throw new RuntimeException(mysql_error($conn));
}
$questRow = xiyou_quest_row($conn, $wjid, $taskId, $category);
if (!$questRow) {
    throw new RuntimeException('无法保存任务：' . $taskId . '_' . $category);
}
include __DIR__ . '/../ini/zxrw_ini.php';
xiyou_quest_cache_record($iniFile, $questRow);
$rwcurl = $taskId . '_' . $category;
