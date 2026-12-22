<?php
require_once __DIR__ . '/equipment_enhancement.php';

function xiyou_refinement_create_table($connection)
{
    xiyou_gem_query($connection, 'CREATE TABLE IF NOT EXISTS all_equipment_refinement (
        wjid INT NOT NULL, slot_id INT NOT NULL, refine_level INT NOT NULL DEFAULT 0,
        PRIMARY KEY (wjid,slot_id)
    ) DEFAULT CHARACTER SET utf8');
}

function xiyou_refinement_levels($connection, $playerId)
{
    $playerId = (int) $playerId;
    $result = mysql_query("SELECT slot_id,refine_level FROM all_equipment_refinement WHERE wjid=$playerId", $connection);
    if (!$result) {
        // Old characters have no refined slots before this table is first created.
        if (mysql_errno($connection) === 1146) {
            return array();
        }
        throw new RuntimeException(mysql_error($connection));
    }
    $levels = array();
    while ($row = mysql_fetch_assoc($result)) {
        $levels[(int) $row['slot_id']] = max(0, min(10, (int) $row['refine_level']));
    }
    return $levels;
}

function xiyou_refinement_bonus($base, $starBonus, $level)
{
    return (int) floor(max(0, $base + $starBonus) * max(0, min(10, (int) $level)) / 100);
}

function xiyou_refinement_recipe($nextLevel)
{
    $materials = array();
    foreach (array(22, 24, 26) as $itemId) {
        $materials[] = array('id' => $itemId, 'category' => 2, 'quantity' => 5 * $nextLevel);
    }
    return array('silver' => (string) (1000000 * $nextLevel), 'materials' => $materials);
}

function xiyou_refinement_snapshot($connection, $playerId, $equipmentKey)
{
    $playerId = (int) $playerId;
    $equipment = xiyou_equipped_item($connection, $playerId, $equipmentKey);
    if (!$equipment || (int) $equipment['zbfl'] < 1) {
        return array('error' => '请先穿戴需要精炼的装备。');
    }
    $slot = (int) $equipment['zbfl'];
    $where = "wjid=$playerId AND slot_id=$slot";
    $rows = xiyou_gem_recipe_rows($connection, 'all_equipment_refinement', $where, 'wjid,slot_id,refine_level');
    $level = $rows ? (int) $rows[0]['refine_level'] : 0;
    if ($level < 0 || $level >= 10) {
        return array('error' => '该装备部位已达到精炼上限。');
    }
    $next = $level + 1;
    $recipe = xiyou_refinement_recipe($next);
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    $snapshot['changes'][] = array('table' => 'all_equipment_refinement', 'where' => $where, 'before' => $rows,
        'after' => array(array('wjid' => $playerId, 'slot_id' => $slot, 'refine_level' => $next)));
    $snapshot['level'] = $level;
    $snapshot['equipment'] = $equipment;
    $snapshot['recipe'] = $recipe;
    $snapshot['signature'] = hash('sha256', json_encode(array($equipment, $level, $recipe)));
    return $snapshot;
}

function xiyou_refinement_apply($connection, $playerId, $equipmentKey, $signature)
{
    $playerId = (int) $playerId;
    $bag = 'wp' . $playerId;
    $equipped = 'zbb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$equipped READ,all_yl WRITE,all_equipment_refinement WRITE");
    try {
        $snapshot = xiyou_refinement_snapshot($connection, $playerId, $equipmentKey);
        if (isset($snapshot['error'])) {
            return $snapshot['error'];
        }
        if (!hash_equals($snapshot['signature'], $signature)) {
            return '装备或精炼等级已变化，请重新确认。';
        }
        if ($snapshot['missing']) {
            return '缺少：' . implode('、', $snapshot['missing']);
        }
        if ($snapshot['invalidQuantity']) {
            return '背包物品数量超出可保存范围。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $snapshot['recipe']['silver'], array('cl.ini', 'yl.ini', 'bbrl.ini', 'ztt.ini'));
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
