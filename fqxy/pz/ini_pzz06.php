<?php
require_once __DIR__ . '/../wj/house.php';
include __DIR__ . '/../sql/mysql.php';

$jjid = (int) $jjid;
$jjdj = 1;
$jjbf = 1;
$q2 = 'jj' . (int) $wjid;
$result = mysql_query("SELECT COALESCE(MAX(id),0) FROM $q2", $conn);
if (!$result) {
    throw new RuntimeException('无法分配家具编号');
}
$row = mysql_fetch_row($result);
$maxidd = (int) $row[0] + 1;
$result = mysql_query("INSERT INTO $q2 (id,jjid,jjdj,jjbf)
    SELECT $maxidd,$jjid,$jjdj,$jjbf FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $q2 WHERE jjid=$jjid)", $conn);
if (!$result || mysql_affected_rows($conn) !== 1) {
    throw new RuntimeException('家具打造数据保存失败');
}
xiyou_furniture_invalidate($wjid, false);
