<?php
require_once __DIR__ . '/../fb/dungeon_state.php';
$dungeonBoss = xiyou_dungeon_boss_objective($npcc);
if ($dungeonBoss) {
    include __DIR__ . '/../sql/mysql.php';
    try {
        xiyou_dungeon_record_boss($conn, $wjid, $dungeonBoss);
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '副本击杀进度保存失败，请稍后刷新确认。<br>';
    }
}
