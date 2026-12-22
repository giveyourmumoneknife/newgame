<?php
require_once __DIR__ . '/quest_state.php';
require_once __DIR__ . '/../wp/npc_exchange.php';

function xiyou_hidden_quests()
{
    return require __DIR__ . '/hidden_quest_catalog.php';
}

function xiyou_hidden_quest_available($connection, $playerId, array $quest)
{
    if (!isset($quest['mainStage'])) {
        return true;
    }
    $main = xiyou_quest_row($connection, $playerId, 1, 1);
    return $main && (int) $main['rwbl'] >= $quest['mainStage'];
}

function xiyou_hidden_quest_at($playerId, array $endpoint)
{
    return xiyou_gem_location($playerId, $endpoint[1], $endpoint[2]);
}

function xiyou_hidden_quest_accept($connection, $playerId, $taskId, array $quest)
{
    $playerId = (int) $playerId;
    $taskId = (int) $taskId;
    if (!xiyou_hidden_quest_at($playerId, $quest['start'])) {
        return '请前往任务的发现地点。';
    }
    $table = 'yxrw' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $table WRITE");
    try {
        if (!xiyou_hidden_quest_available($connection, $playerId, $quest)) {
            return '当前还无法发现这条线索。';
        }
        if (xiyou_quest_row($connection, $playerId, $taskId, 6)) {
            return '这条线索已经发现过了。';
        }
        $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $table"));
        if ((int) $maximum[0] >= 2147483647) {
            throw new RuntimeException('任务编号已达上限');
        }
        $id = max(0, (int) $maximum[0]) + 1;
        $name = mysql_real_escape_string($quest['name'], $connection);
        $target = isset($quest['kill']) ? $quest['kill']['quantity'] : 0;
        xiyou_gem_query($connection, "INSERT INTO $table (id,rwid,rwbl,rwmz,ysg,yisg,rwfl)
            VALUES ($id,$taskId,2,'$name',$target,0,6)");
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    xiyou_hidden_quest_refresh_cache($connection, $playerId, $taskId);
    return '发现隐藏任务【' . $quest['name'] . '】！' . $quest['objective'];
}

function xiyou_hidden_quest_refresh_cache($connection, $playerId, $taskId)
{
    $path = __DIR__ . '/../ache/' . (int) $playerId . '/zxrw.ini';
    if (is_file($path)) {
        try {
            $row = xiyou_quest_row($connection, $playerId, $taskId, 6);
            xiyou_quest_cache_record(new iniFile($path), $row);
        } catch (Exception $error) {
            error_log($error->getMessage());
        }
    }
}

function xiyou_hidden_quest_reward_text(array $quest)
{
    $info = xiyou_npc_exchange_item_info($quest['reward']);
    return $info['name'] . '×' . $quest['reward']['quantity'] . '，银两' . $quest['silver'];
}

function xiyou_hidden_quest_complete($connection, $playerId, $taskId, array $quest)
{
    $playerId = (int) $playerId;
    $taskId = (int) $taskId;
    if (!xiyou_hidden_quest_at($playerId, $quest['finish'])) {
        return '请前往任务交付地点。';
    }
    $table = 'yxrw' . $playerId;
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    $recipe = array('silver' => '-' . $quest['silver'], 'reward' => $quest['reward'],
        'materials' => isset($quest['material']) ? array($quest['material']) : array());
    xiyou_gem_query($connection, "LOCK TABLES $table WRITE,$bag WRITE,$gems READ,$equipment READ,all_yl WRITE,all_zt READ");
    try {
        $row = xiyou_quest_row($connection, $playerId, $taskId, 6);
        $stage = isset($quest['kill']) ? 3 : 2;
        if (!$row || (int) $row['rwbl'] !== $stage) {
            return '该任务尚未完成要求或已经结算。';
        }
        if (isset($quest['kill']) && (int) $row['yisg'] < (int) $row['ysg']) {
            return '请先完成击杀目标。';
        }
        $snapshot = xiyou_npc_exchange_snapshot($connection, $playerId, $recipe);
        if ($snapshot['missing']) {
            return '缺少：' . implode('、', $snapshot['missing']) . '。';
        }
        if ($snapshot['overweight'] || $snapshot['invalidQuantity']) {
            return '请整理背包后再交付任务。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('cl.ini', 'wp.ini', 'sc.ini', 'yl.ini', 'bbrl.ini'),
            function () use ($connection, $table, $taskId, $stage) {
                xiyou_gem_query($connection, "UPDATE $table SET rwbl=4 WHERE rwid=$taskId AND rwfl=6 AND rwbl=$stage");
                if (mysql_affected_rows($connection) !== 1) {
                    throw new RuntimeException('隐藏任务结算失败');
                }
            });
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    xiyou_hidden_quest_refresh_cache($connection, $playerId, $taskId);
    return $quest['ending'] . '<br>任务完成，获得' . xiyou_hidden_quest_reward_text($quest) . '。';
}
