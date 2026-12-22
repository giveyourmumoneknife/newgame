<?php
require_once __DIR__ . '/../wp/npc_exchange.php';

function xiyou_zhuxiantai_bosses()
{
    return require __DIR__ . '/zhuxiantai_catalog.php';
}

function xiyou_zhuxiantai_ensure_table($connection)
{
    xiyou_gem_query($connection, 'CREATE TABLE IF NOT EXISTS all_zhuxiantai (
        wjid INT UNSIGNED NOT NULL,
        challenge_date DATE NOT NULL,
        cleared TINYINT UNSIGNED NOT NULL DEFAULT 0,
        claimed TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (wjid, challenge_date)
    ) ENGINE=InnoDB');
}

function xiyou_zhuxiantai_state($connection, $playerId, $day)
{
    $playerId = (int) $playerId;
    $day = mysql_real_escape_string($day, $connection);
    $row = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT cleared,claimed FROM all_zhuxiantai
        WHERE wjid=$playerId AND challenge_date='$day'"));
    return $row ?: array('cleared' => 0, 'claimed' => 0);
}

function xiyou_zhuxiantai_start($connection, $playerId, $npcId)
{
    $bosses = xiyou_zhuxiantai_bosses();
    $playerId = (int) $playerId;
    if (!isset($bosses[$npcId])) {
        return null;
    }
    $user = new iniFile(__DIR__ . '/../ache/' . $playerId . '/user.ini');
    $map = (int) $user->getItem('地图坐标', 'x');
    if ($map === 78 || $map === 79) {
        return null;
    }
    xiyou_zhuxiantai_ensure_table($connection);
    $day = date('Y-m-d');
    $state = xiyou_zhuxiantai_state($connection, $playerId, $day);
    if ($bosses[$npcId][0] !== (int) $state['cleared'] + 1) {
        return null;
    }
    xiyou_gem_query($connection, "INSERT INTO all_zhuxiantai (wjid,challenge_date) VALUES ($playerId,'$day')
        ON DUPLICATE KEY UPDATE wjid=VALUES(wjid)");
    return $day;
}

function xiyou_zhuxiantai_win($connection, $playerId, $npcId, $day)
{
    $bosses = xiyou_zhuxiantai_bosses();
    if (!isset($bosses[$npcId]) || !is_string($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
        return false;
    }
    $playerId = (int) $playerId;
    $floor = $bosses[$npcId][0];
    $previous = $floor - 1;
    xiyou_gem_query($connection, "UPDATE all_zhuxiantai SET cleared=$floor
        WHERE wjid=$playerId AND challenge_date='$day' AND cleared=$previous");
    return mysql_affected_rows($connection) === 1;
}

function xiyou_zhuxiantai_pending($connection, $playerId)
{
    $playerId = (int) $playerId;
    return mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT challenge_date,cleared,claimed FROM all_zhuxiantai
        WHERE wjid=$playerId AND claimed<cleared ORDER BY challenge_date LIMIT 1"));
}

function xiyou_zhuxiantai_claim($connection, $playerId, $day, $floor)
{
    $playerId = (int) $playerId;
    $bosses = array_values(xiyou_zhuxiantai_bosses());
    if (!is_string($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day) || !isset($bosses[$floor - 1])) {
        return '奖励信息有误，请重新选择。';
    }
    $boss = $bosses[$floor - 1];
    $recipe = array('silver' => '-' . $boss[8], 'materials' => array(),
        'reward' => array('id' => 394, 'category' => 4, 'quantity' => $boss[7]));
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES all_zhuxiantai WRITE,$bag WRITE,$gems READ,$equipment READ,all_yl WRITE,all_zt READ");
    try {
        $state = xiyou_zhuxiantai_state($connection, $playerId, $day);
        if ((int) $state['claimed'] + 1 !== $floor || (int) $state['cleared'] < $floor) {
            return '该奖励已经领取或尚未解锁。';
        }
        $snapshot = xiyou_npc_exchange_snapshot($connection, $playerId, $recipe);
        if ($snapshot['overweight'] || $snapshot['invalidQuantity']) {
            return '背包负重不足或物品数量已达上限，请整理背包后再领取。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('sc.ini', 'yl.ini', 'bbrl.ini'),
            function () use ($connection, $playerId, $day, $floor) {
                $previous = $floor - 1;
                xiyou_gem_query($connection, "UPDATE all_zhuxiantai SET claimed=$floor
                    WHERE wjid=$playerId AND challenge_date='$day' AND claimed=$previous AND cleared>=$floor");
                if (mysql_affected_rows($connection) !== 1) {
                    throw new RuntimeException('诛仙台奖励进度保存失败');
                }
            });
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return '领取成功：英雄牌×' . $boss[7] . '，银两' . $boss[8] . '。';
}
