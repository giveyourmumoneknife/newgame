<?php
require_once __DIR__ . '/equipment_craft.php';

function xiyou_npc_exchange_recipes()
{
    // Hero Hall exchanges use the existing recipe numbers, quantities and prices.
    $hero = array(
        1 => array(394, 10, 401, 1),
        2 => array(127, 1, 394, 10),
        63 => array(394, 100, 401, 10),
        64 => array(127, 10, 394, 100),
        65 => array(127, 1, 608, 1),
        66 => array(127, 10, 608, 10),
        245 => array(394, 100, 821, 1),
        246 => array(394, 1000, 821, 10)
    );
    $recipes = array();
    foreach ($hero as $id => $entry) {
        $recipes[$id] = array('map' => 1, 'room' => 29, 'silver' => '0',
            'materials' => array(array('id' => $entry[0], 'category' => 4, 'quantity' => $entry[1])),
            'reward' => array('id' => $entry[2], 'category' => 4, 'quantity' => $entry[3]));
    }
    foreach (array(67 => array('50000000', 1), 68 => array('500000000', 10)) as $id => $entry) {
        $recipes[$id] = array('map' => 1, 'room' => 29, 'silver' => $entry[0], 'materials' => array(),
            'reward' => array('id' => 608, 'category' => 4, 'quantity' => $entry[1]));
    }
    $recipes[1001] = array('map' => 24, 'room' => 22, 'silver' => '0',
        'materials' => array(array('id' => 127, 'category' => 4, 'quantity' => 1)),
        'reward' => array('id' => 110, 'category' => 2, 'quantity' => 1));
    $recipes[1002] = array('map' => 1, 'room' => 29, 'silver' => '0',
        'materials' => array(array('id' => 127, 'category' => 4, 'quantity' => 30)),
        'reward' => array('id' => 235, 'category' => 3, 'quantity' => 1));
    // Rebirth items are available through gold or materials earned from monsters.
    foreach (array(1003 => array(109, 1111), 1004 => array(108, 1112)) as $id => $entry) {
        $recipes[$id] = array('map' => 22, 'room' => 6, 'silver' => '0',
            'materials' => array(array('id' => $entry[0], 'category' => 2, 'quantity' => 10)),
            'reward' => array('id' => $entry[1], 'category' => 2, 'quantity' => 1));
    }
    foreach (array(1005 => array(10, 1113), 1006 => array(20, 1114)) as $id => $entry) {
        $recipes[$id] = array('map' => 22, 'room' => 6, 'silver' => '0',
            'materials' => array(array('id' => 127, 'category' => 4, 'quantity' => $entry[0])),
            'reward' => array('id' => $entry[1], 'category' => 4, 'quantity' => 1));
    }
    foreach (array(1007 => array(5, 1113), 1008 => array(10, 1114)) as $id => $entry) {
        $recipes[$id] = array('map' => 22, 'room' => 6, 'silver' => '0',
            'materials' => array(array('id' => 1111, 'category' => 2, 'quantity' => $entry[0]),
                array('id' => 1112, 'category' => 2, 'quantity' => $entry[0])),
            'reward' => array('id' => $entry[1], 'category' => 4, 'quantity' => 1));
    }
    return $recipes;
}

function xiyou_npc_exchange_item_info(array $item)
{
    if ($item['category'] === 3) {
        return xiyou_equipment_craft_info($item['id']);
    }
    $npcc = $item['id'];
    include __DIR__ . '/wpxx.php';
    if (!isset($wpmz, $wpzl, $wpfl) || (int) $wpfl !== $item['category']) {
        throw new RuntimeException('兑换物品配置异常：' . $item['id']);
    }
    return array('name' => $wpmz, 'weight' => (int) $wpzl);
}

function xiyou_npc_exchange_snapshot($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    $reward = $recipe['reward'];
    $rewardInfo = xiyou_npc_exchange_item_info($reward);
    $weightChange = $rewardInfo['weight'] * $reward['quantity'];
    foreach ($recipe['materials'] as $material) {
        $info = xiyou_npc_exchange_item_info($material);
        $weightChange -= $info['weight'] * $material['quantity'];
    }
    $snapshot['overweight'] = false;
    if ($weightChange > 0) {
        $capacity = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
        $snapshot['overweight'] = !$capacity || xiyou_inventory_weight($playerId, $connection) + $weightChange > (int) $capacity['bbrl'];
    }
    $bag = 'wp' . $playerId;
    $itemId = $reward['id'];
    $category = $reward['category'];
    if ($category === 3) {
        $table = 'zb' . $playerId;
        $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $table"));
        if ((int) $maximum[0] >= 2147483647) {
            $snapshot['invalidQuantity'] = true;
            return $snapshot;
        }
        $recordId = max(0, (int) $maximum[0]) + 1;
        $equipment = array('id' => $recordId, 'zbid' => $itemId, 'zbxj' => 0, 'zbpd' => 0);
        for ($slot = 1; $slot <= 5; $slot++) {
            $equipment['zbk' . $slot] = 0;
            $equipment['zbxq' . $slot] = 0;
        }
        $snapshot['changes'][] = array('table' => $table, 'where' => "id=$recordId", 'before' => array(), 'after' => array($equipment));
    } else {
        $where = "wpid=$itemId AND wpfl=$category";
        $rows = xiyou_gem_recipe_rows($connection, $bag, $where, 'id,wpid,wpsl,wpfl');
        $quantity = xiyou_gem_recipe_stock($rows) + $reward['quantity'];
        if ($quantity > 2147483647) {
            $snapshot['invalidQuantity'] = true;
            return $snapshot;
        }
        if ($rows) {
            $recordId = (int) $rows[0]['id'];
        } else {
            $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $bag"));
            if ((int) $maximum[0] >= 2147483647) {
                $snapshot['invalidQuantity'] = true;
                return $snapshot;
            }
            $recordId = max(0, (int) $maximum[0]) + 1;
        }
        $snapshot['changes'][] = array('table' => $bag, 'where' => $where, 'before' => $rows,
            'after' => array(array('id' => $recordId, 'wpid' => $itemId, 'wpsl' => $quantity, 'wpfl' => $category)));
    }
    return $snapshot;
}

function xiyou_npc_exchange_apply($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    if (!xiyou_gem_location($playerId, $recipe['map'], $recipe['room'])) {
        return '请到相应的兑换地点进行兑换。';
    }
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$gems READ,$equipment WRITE,all_yl WRITE,all_zt READ");
    try {
        $snapshot = xiyou_npc_exchange_snapshot($connection, $playerId, $recipe);
        if ($snapshot['missing']) {
            return '缺少：' . implode('、', $snapshot['missing']) . '。';
        }
        if ($snapshot['invalidQuantity']) {
            return '物品数量或装备编号已达上限。';
        }
        if ($snapshot['overweight']) {
            return '背包负重不足。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('cl.ini', 'sc.ini', 'zb.ini', 'yl.ini', 'bbrl.ini'));
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
