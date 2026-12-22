<?php
require_once __DIR__ . '/../wj/house.php';
include __DIR__ . '/../sql/mysql.php';

$lock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
if (!$lock) {
    echo '家具正在处理中，请稍后重试。<br>';
} else {
    try {
        $notice = xiyou_furniture_place($conn, $wjid, $npcc, $furniturePlaced);
        echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') . '<br>';
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '家具操作暂时无法完成，请刷新确认。<br>';
    } finally {
        xiyou_template_unlock($lock);
    }
}
include __DIR__ . '/xy160.php';
