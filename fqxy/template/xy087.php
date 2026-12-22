<?php
require_once __DIR__ . '/../fb/dungeon_rewards.php';
include __DIR__ . '/../sql/mysql.php';
$claimPlayerId = (int) $wjid;
$claimDungeonId = (int) $npcc;
$claimDefinition = xiyou_dungeon_definition($claimDungeonId);
$claimRewards = require __DIR__ . '/../wj/fbwc.php';
$claimLock = xiyou_template_lock(__DIR__ . '/../ache/' . $claimPlayerId . '/' . $claimPlayerId . '_lock.txt');
if (!$claimLock) {
    echo '副本正在处理中，请稍后重试。<br>';
} else {
    $claimExperienceSnapshot = null;
    $claimBufferLevel = ob_get_level();
    $claimNotice = '';
    try {
        if (!$claimDefinition || !isset($claimRewards[$claimDungeonId])) {
            echo '没有找到对应的副本奖励。<br>';
        } else {
            $claimReward = $claimRewards[$claimDungeonId];
            $claimState = xiyou_dungeon_reward_snapshot($conn, $claimPlayerId, $claimDefinition, $claimReward);
            if (isset($claimState['error'])) {
                echo $claimState['error'] . '<br>';
            } else {
                include __DIR__ . '/../ini/zt_ini.php';
                $claimExperienceSnapshot = xiyou_dungeon_experience_snapshot($conn, $claimPlayerId);
                ob_start();
                $jy = $claimReward['experience'];
                include __DIR__ . '/../pz/ini_pzz023.php';
                $claimMessages = ob_get_clean();
                $claimNotice = xiyou_dungeon_settle_reward($conn, $claimPlayerId, $claimDefinition, $claimReward, $claimState['run']);
                if ($claimNotice !== null) {
                    throw new RuntimeException($claimNotice);
                }
                $claimExperienceSnapshot = null;
                echo '恭喜你！完成了' . $claimDefinition['name'] . '【' . $claimDefinition['difficulty'] . '】。<br>';
                echo $claimMessages;
                echo '获得银两：' . $claimReward['silver'] . '<br>';
                echo '获得：【英雄牌】x' . $claimReward['hero'] . '<br>';
            }
        }
    } catch (Exception $error) {
        while (ob_get_level() > $claimBufferLevel) {
            ob_end_clean();
        }
        error_log($error->getMessage());
        if ($claimExperienceSnapshot !== null) {
            try {
                xiyou_dungeon_restore_experience($conn, $claimPlayerId, $claimExperienceSnapshot);
            } catch (Exception $restoreError) {
                error_log($restoreError->getMessage());
                echo '奖励恢复出现异常，请联系管理员核对经验。<br>';
            }
        }
        echo $claimNotice ? $claimNotice . '<br>' : '副本奖励领取未能完成，请刷新后确认状态。<br>';
    } finally {
        xiyou_template_unlock($claimLock);
    }
}
$wjid = $claimPlayerId;
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
