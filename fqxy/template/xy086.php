<?php
require_once __DIR__ . '/../rw/quest_state.php';
require_once __DIR__ . '/../fb/dungeon_state.php';
include __DIR__ . '/../sql/mysql.php';

$rid = (int) $npcc;
$definition = xiyou_dungeon_definition($rid);
if (!$definition) {
    echo '无法找到这项副本任务。<br>';
} else {
    try {
        $quests = xiyou_quest_entries($conn, $wjid);
        $run = xiyou_dungeon_saved_run($conn, $wjid, $rid);
        $name = $definition['name'] . '【' . $definition['difficulty'] . '】';
        echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '<br>';
        if (!$run || (int) $run['wc'] === 3) {
            echo '该副本尚未激活。<br>';
        } elseif ((int) $run['wc'] === 2) {
            echo '该副本奖励已经领取。<br>';
        } elseif ((int) $run['wc'] !== 1 || !isset($quests[$rid . '_3'])) {
            echo '该副本当前没有有效的日常任务。<br>';
        } else {
            $progress = xiyou_dungeon_progress($wjid, $definition, $run);
            if ($progress === null) {
                echo '当前副本的击杀记录尚未载入，请进入该难度的副本查看。<br>';
            } else {
                $complete = array_sum($progress);
                $total = count($progress);
                echo '击杀进度：' . $complete . '/' . $total . '<br>';
                foreach ($progress as $boss => $done) {
                    echo '【' . htmlspecialchars($boss, ENT_QUOTES, 'UTF-8') . '】（';
                    echo $definition['difficulty'] . '）x1，已完成x' . $done . '<br>';
                }
                if ($complete === $total) {
                    echo '击杀任务已完成，请返回对应副本 NPC 领取奖励。<br>';
                }
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '副本进度读取失败，请稍后刷新。<br>';
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 47;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回日常任务</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
