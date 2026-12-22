<?php
require_once __DIR__ . '/dungeon_state.php';
require_once __DIR__ . '/../wp/socket_gem.php';

function xiyou_dungeon_reward_snapshot($connection, $playerId, array $definition, array $reward)
{
    $playerId = (int) $playerId;
    $run = xiyou_dungeon_saved_run($connection, $playerId, $definition['id']);
    if (!$run || (int) $run['wc'] !== 1) {
        return array('error' => '该副本尚未激活或奖励已经领取。');
    }
    $progress = xiyou_dungeon_progress($playerId, $definition, $run);
    if (array_sum($progress) !== count($progress)) {
        return array('error' => '尚未击败该难度的全部首领。');
    }
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, array('silver' => '0', 'materials' => array()));
    $capacity = mysql_fetch_assoc(xiyou_dungeon_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
    if (!$capacity || xiyou_inventory_weight($playerId, $connection) + $reward['hero'] > (int) $capacity['bbrl']) {
        return array('error' => '背包负重不足，请腾出空间后领取副本奖励。');
    }
    $bag = 'wp' . $playerId;
    $where = 'wpid=394 AND wpfl=4';
    $rows = xiyou_gem_recipe_rows($connection, $bag, $where, 'id,wpid,wpsl,wpfl');
    $quantity = xiyou_gem_recipe_stock($rows) + $reward['hero'];
    if ($quantity > 2147483647) {
        return array('error' => '英雄牌数量已达上限。');
    }
    if ($rows) {
        $id = (int) $rows[0]['id'];
    } else {
        $maximum = mysql_fetch_row(xiyou_dungeon_query($connection, "SELECT COALESCE(MAX(id),0) FROM $bag"));
        if ((int) $maximum[0] >= 2147483647) {
            return array('error' => '背包物品编号已达上限。');
        }
        $id = max(0, (int) $maximum[0]) + 1;
    }
    $snapshot['heroChange'] = array('table' => $bag, 'where' => $where, 'before' => $rows,
        'after' => array(array('id' => $id, 'wpid' => 394, 'wpsl' => $quantity, 'wpfl' => 4)));
    $snapshot['run'] = $run;
    return $snapshot;
}

// The legacy experience helpers keep experience in the INI files and levels in MySQL.
function xiyou_dungeon_experience_snapshot($connection, $playerId)
{
    $playerId = (int) $playerId;
    $directory = __DIR__ . '/../ache/' . $playerId;
    $files = array();
    foreach (array('zt.ini', 'cw.ini') as $name) {
        $path = $directory . '/' . $name;
        $files[$name] = is_file($path) ? file_get_contents($path) : null;
        if ($files[$name] === false) {
            throw new RuntimeException('无法读取经验存档');
        }
    }
    $character = mysql_fetch_assoc(xiyou_dungeon_query($connection, "SELECT dj,bbrl FROM all_zt WHERE wjid=$playerId"));
    if (!$character || $files['zt.ini'] === null) {
        throw new RuntimeException('无法读取角色等级');
    }
    $result = xiyou_dungeon_query($connection, 'SELECT id,cwid,cwdj FROM cw' . $playerId);
    $pets = array();
    while ($row = mysql_fetch_assoc($result)) {
        $pets[] = $row;
    }
    return array('files' => $files, 'character' => $character, 'pets' => $pets);
}

function xiyou_dungeon_restore_experience($connection, $playerId, array $snapshot)
{
    $playerId = (int) $playerId;
    $level = (int) $snapshot['character']['dj'];
    $capacity = (int) $snapshot['character']['bbrl'];
    xiyou_dungeon_query($connection, "UPDATE all_zt SET dj=$level,bbrl=$capacity WHERE wjid=$playerId");
    $cacheFiles = array('ztt.ini');
    $table = 'cw' . $playerId;
    foreach ($snapshot['pets'] as $pet) {
        $id = (int) $pet['id'];
        $species = (int) $pet['cwid'];
        $level = (int) $pet['cwdj'];
        xiyou_dungeon_query($connection, "UPDATE $table SET cwdj=$level WHERE id=$id AND cwid=$species");
        $cacheFiles[] = 'cwztt_' . $species . '_' . $id . '.ini';
    }
    $directory = __DIR__ . '/../ache/' . $playerId;
    foreach ($snapshot['files'] as $name => $contents) {
        $path = $directory . '/' . $name;
        if ($contents === null) {
            if (is_file($path) && !unlink($path)) {
                throw new RuntimeException('经验缓存恢复失败');
            }
        } elseif (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('经验存档恢复失败');
        }
    }
    xiyou_gem_invalidate_inventory($playerId, $cacheFiles);
}

function xiyou_dungeon_settle_reward($connection, $playerId, array $definition, array $reward, array $expectedRun)
{
    $playerId = (int) $playerId;
    $table = 'fb' . $playerId;
    $bag = 'wp' . $playerId;
    $equipment = 'zb' . $playerId;
    $gems = 'qt' . $playerId;
    $quests = 'yxrw' . $playerId;
    $id = $definition['id'];
    xiyou_dungeon_query($connection, "LOCK TABLES $table WRITE,$bag WRITE,$equipment READ,$gems READ,$quests WRITE,all_yl WRITE,all_zt READ");
    try {
        $snapshot = xiyou_dungeon_reward_snapshot($connection, $playerId, $definition, $reward);
        if (isset($snapshot['error'])) {
            return $snapshot['error'];
        }
        if ($snapshot['run']['fb'] !== $expectedRun['fb'] || (int) $snapshot['run']['cs'] !== (int) $expectedRun['cs']) {
            return '副本记录已变化，请重新确认。';
        }
        $oldSilver = $snapshot['silver'];
        $newSilver = bcadd($oldSilver, $reward['silver'], 0);
        xiyou_gem_invalidate_inventory($playerId, array('sc.ini', 'yl.ini', 'bbrl.ini', 'yxrw.ini'));
        $marked = false;
        try {
            xiyou_gem_recipe_replace_rows($connection, $snapshot['heroChange'], 'after');
            xiyou_dungeon_query($connection, "UPDATE all_yl SET bbyl='$newSilver' WHERE wjid=$playerId");
            xiyou_dungeon_query($connection, "UPDATE $table SET wc=2 WHERE id=$id AND wc=1");
            if (mysql_affected_rows($connection) !== 1) {
                throw new RuntimeException('副本奖励状态已变化');
            }
            $marked = true;
            xiyou_dungeon_query($connection, "DELETE FROM $quests WHERE rwid=$id AND rwfl=3");
        } catch (Exception $error) {
            if ($marked) {
                xiyou_dungeon_query($connection, "UPDATE $table SET wc=1 WHERE id=$id AND wc=2");
            }
            xiyou_dungeon_query($connection, "UPDATE all_yl SET bbyl='$oldSilver' WHERE wjid=$playerId");
            xiyou_gem_recipe_replace_rows($connection, $snapshot['heroChange'], 'before');
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    $expectedRun['wc'] = 2;
    try {
        xiyou_dungeon_write_cache($playerId, $definition, $expectedRun);
    } catch (Exception $error) {
        error_log($error->getMessage());
    }
    return null;
}
