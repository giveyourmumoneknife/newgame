<?php
require_once __DIR__ . '/equipment_enhancement.php';

function xiyou_socket_command($command, $withGem = false)
{
    $pattern = $withGem ? '/^([1-9][0-9]{0,3}_[0-9]{1,10})_([1-5])_([1-9][0-9]?)$/D' : '/^([1-9][0-9]{0,3}_[0-9]{1,10})_([1-5])$/D';
    if (!is_string($command) || !preg_match($pattern, $command, $match)) {
        return null;
    }
    return array('key' => $match[1], 'slot' => (int) $match[2], 'gem' => $withGem ? (int) $match[3] : 0);
}

function xiyou_socket_snapshot($connection, $playerId, array $operation, $remove)
{
    $playerId = (int) $playerId;
    $equipment = xiyou_equipped_item($connection, $playerId, $operation['key']);
    $slot = $operation['slot'];
    if (!$equipment || $slot < 1 || $slot > 5 || (int) $equipment['zbk' . $slot] < 1) {
        return array('error' => '装备不存在或该孔尚未开启。');
    }
    $current = (int) $equipment['zbxq' . $slot];
    if (!$remove && $current !== 0) {
        return array('error' => '这个孔已经镶嵌宝石，请先摘除。');
    }
    $gem = $remove ? $current : $operation['gem'];
    if ($gem < 1 || $gem > 31) {
        return array('error' => '未找到有效的镶嵌宝石。');
    }
    $silver = $remove ? '500000' : '0';
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, array('silver' => $silver, 'materials' => array()));
    $table = 'qt' . $playerId;
    $where = "wpid=$gem";
    $rows = xiyou_gem_recipe_rows($connection, $table, $where, 'wpid,wpsl');
    $stock = xiyou_gem_recipe_stock($rows);
    $quantity = $stock + ($remove ? 1 : -1);
    if (!$remove && $stock < 1) {
        $snapshot['missing'][] = xiyou_socket_gem_name($gem);
    }
    if ($quantity > 2147483647) {
        $snapshot['invalidQuantity'] = true;
    }
    $after = $equipment;
    $after['zbxq' . $slot] = $remove ? 0 : $gem;
    $snapshot['changes'][] = array('table' => $table, 'where' => $where, 'before' => $rows,
        'after' => $quantity > 0 ? array(array('wpid' => $gem, 'wpsl' => $quantity)) : array());
    $snapshot['changes'][] = xiyou_equipped_change($playerId, $equipment, $after);
    $snapshot['overweight'] = false;
    if ($remove) {
        $capacity = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
        $snapshot['overweight'] = !$capacity || xiyou_inventory_weight($playerId, $connection) + 1 > (int) $capacity['bbrl'];
    }
    $snapshot['equipment'] = $equipment;
    $snapshot['gem'] = $gem;
    $snapshot['cost'] = $silver;
    $snapshot['stock'] = $stock;
    $snapshot['signature'] = hash('sha256', json_encode(array($equipment, $operation['slot'], $gem, $remove)));
    return $snapshot;
}

function xiyou_socket_apply($connection, $playerId, array $operation, $remove, $signature)
{
    $playerId = (int) $playerId;
    $equipped = 'zbb' . $playerId;
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $equipped WRITE,$bag READ,$gems WRITE,$equipment READ,all_yl WRITE,all_zt READ");
    try {
        $snapshot = xiyou_socket_snapshot($connection, $playerId, $operation, $remove);
        if (isset($snapshot['error'])) {
            return $snapshot['error'];
        }
        if (!hash_equals($snapshot['signature'], $signature)) {
            return '装备上的宝石已变化，请重新确认。';
        }
        if ($snapshot['missing']) {
            return '缺少：' . implode('、', $snapshot['missing']);
        }
        if ($snapshot['invalidQuantity']) {
            return '宝石数量超出可保存范围。';
        }
        if ($snapshot['overweight']) {
            return '背包负重不足。';
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $snapshot['cost'], array('qt.ini', 'yl.ini', 'bbrl.ini', 'zbb.ini', 'ztt.ini'));
        return null;
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
}
