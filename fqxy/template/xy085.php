<?php
require_once __DIR__ . '/../fb/dungeon_state.php';
include __DIR__ . '/../sql/mysql.php';
$dungeonId = (int) $npcc;
$definition = xiyou_dungeon_definition($dungeonId);
$lock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
if (!$lock) {
    echo '副本正在处理中，请稍后再试。<br>';
} else {
    try {
        $notice = xiyou_dungeon_begin($conn, $wjid, $dungeonId);
        if ($notice === null) {
            echo '成功激活' . $definition['name'] . '【' . $definition['difficulty'] . '】。<br>';
        } else {
            echo $notice . '<br>';
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '激活副本时出现异常，请刷新确认状态。<br>';
    } finally {
        xiyou_template_unlock($lock);
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
