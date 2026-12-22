<?php
require_once __DIR__ . '/socket_gem.php';

function xiyou_equipment_craft_recipe($recipeId)
{
    $recipeId = (int) $recipeId;
    if ($recipeId < 1 || $recipeId > 80) {
        return null;
    }
    $group = (int) ceil($recipeId / 10);
    $recipes = require __DIR__ . '/zbdz0' . $group . '.php';
    return isset($recipes[$recipeId]) ? $recipes[$recipeId] : null;
}

function xiyou_equipment_craft_info($equipmentId)
{
    $npcc = (int) $equipmentId;
    include __DIR__ . '/zbxx.php';
    if (!isset($wp1, $wp25, $wp24)) {
        throw new RuntimeException('无法读取目标装备信息');
    }
    return array('name' => $wp1, 'weight' => (int) $wp25, 'level' => (int) $wp24);
}

function xiyou_equipment_craft_reputation_name($id)
{
    $swid = (int) $id;
    include __DIR__ . '/swxx.php';
    return $swmz;
}

function xiyou_equipment_craft_description(array $recipe)
{
    $parts = array();
    if ($recipe['silver'] !== '0') {
        $parts[] = $recipe['silver'] . '银两';
    }
    if (!empty($recipe['reputation'])) {
        $parts[] = xiyou_equipment_craft_reputation_name($recipe['reputation']['id']) . 'x' . $recipe['reputation']['quantity'];
    }
    foreach ($recipe['materials'] as $material) {
        $parts[] = xiyou_gem_recipe_material_name($material) . 'x' . $material['quantity'];
    }
    return implode('，', $parts);
}

function xiyou_equipment_craft_snapshot($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    if ($recipe['reputation']) {
        $id = $recipe['reputation']['id'];
        $required = $recipe['reputation']['quantity'];
        $rows = xiyou_gem_recipe_rows($connection, 'sw' . $playerId, "swid=$id", 'swid,swzz');
        if (count($rows) > 1) {
            throw new RuntimeException('声望记录异常');
        }
        if (!$rows || (int) $rows[0]['swzz'] < $required) {
            $snapshot['missing'][] = xiyou_equipment_craft_reputation_name($id);
        } else {
            $snapshot['changes'][] = array('table' => 'sw' . $playerId, 'where' => "swid=$id", 'before' => $rows,
                'after' => array(array('swid' => $id, 'swzz' => (int) $rows[0]['swzz'] - $required)));
        }
    }
    $info = xiyou_equipment_craft_info($recipe['target']);
    $weightChange = $info['weight'];
    foreach ($recipe['materials'] as $material) {
        $npcc = $material['id'];
        $wpzl = 0;
        include __DIR__ . '/wpxx.php';
        $weightChange -= (int) $wpzl * $material['quantity'];
    }
    $snapshot['overweight'] = false;
    if ($weightChange > 0) {
        $capacity = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
        $snapshot['overweight'] = !$capacity || xiyou_inventory_weight($playerId, $connection) + $weightChange > (int) $capacity['bbrl'];
    }
    $table = 'zb' . $playerId;
    $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $table"));
    if ((int) $maximum[0] >= 2147483647) {
        $snapshot['invalidQuantity'] = true;
        return $snapshot;
    }
    $id = max(0, (int) $maximum[0]) + 1;
    $equipment = array('id' => $id, 'zbid' => $recipe['target'], 'zbxj' => 0,
        'zbk1' => 0, 'zbxq1' => 0, 'zbk2' => 0, 'zbxq2' => 0, 'zbk3' => 0, 'zbxq3' => 0,
        'zbk4' => 0, 'zbxq4' => 0, 'zbk5' => 0, 'zbxq5' => 0, 'zbpd' => 0);
    $snapshot['changes'][] = array('table' => $table, 'where' => "id=$id", 'before' => array(), 'after' => array($equipment));
    return $snapshot;
}

function xiyou_equipment_craft_apply($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $bag = 'wp' . $playerId;
    $reputation = 'sw' . $playerId;
    $equipment = 'zb' . $playerId;
    $gems = 'qt' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$reputation WRITE,$equipment WRITE,$gems READ,all_yl WRITE,all_zt READ");
    try {
        $snapshot = xiyou_equipment_craft_snapshot($connection, $playerId, $recipe);
        if ($snapshot['missing']) {
            return '材料不足：' . implode('、', $snapshot['missing']) . '。';
        }
        if ($snapshot['invalidQuantity']) {
            return '背包物品数量或装备编号超出可保存范围。';
        }
        if ($snapshot['overweight']) {
            return '背包负重不足。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('zb.ini', 'cl.ini', 'sc.ini', 'rw.ini', 'sw.ini', 'yl.ini', 'bbrl.ini'));
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
