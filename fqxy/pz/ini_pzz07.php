<?php
require_once __DIR__ . '/../wj/house.php';
include __DIR__ . '/../sql/mysql.php';

$jjid = (int) $jjid;
$furniture = xiyou_house_furniture($conn, $wjid, $jjid);
if (!$furniture) {
    throw new RuntimeException('家具升级时未找到原家具');
}
$previousLevel = (int) $furniture['jjdj'];
$jjdj = $previousLevel + 1;
$q2 = 'jj' . (int) $wjid;
$result = mysql_query("UPDATE $q2 SET jjdj=$jjdj WHERE jjid=$jjid AND jjdj=$previousLevel", $conn);
if (!$result || mysql_affected_rows($conn) !== 1) {
    throw new RuntimeException('家具等级保存失败');
}
xiyou_furniture_invalidate($wjid);
