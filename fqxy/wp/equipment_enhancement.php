<?php
require_once __DIR__ . '/equipment_craft.php';

function xiyou_equipped_item($connection, $playerId, $key)
{
    if (!is_string($key) || !preg_match('/^([1-9][0-9]{0,3})_([0-9]{1,10})$/D', $key, $match)
        || (float) $match[2] > 2147483647) {
        return null;
    }
    $table = 'zbb' . (int) $playerId;
    $id = (int) $match[2];
    $equipmentId = (int) $match[1];
    $rows = xiyou_gem_recipe_rows($connection, $table, "id=$id AND zbid=$equipmentId", '*');
    return count($rows) === 1 ? $rows[0] : null;
}

function xiyou_equipped_change($playerId, array $before, array $after)
{
    $id = (int) $before['id'];
    $equipmentId = (int) $before['zbid'];
    return array('table' => 'zbb' . (int) $playerId, 'where' => "id=$id AND zbid=$equipmentId",
        'before' => array($before), 'after' => array($after));
}

function xiyou_equipment_enhancement_recipe($connection, $playerId, array $equipment, $mode)
{
    if ($mode === 'hole') {
        $opened = 0;
        $slot = 0;
        for ($index = 1; $index <= 5; $index++) {
            if ((int) $equipment['zbk' . $index] > 0) {
                $opened++;
            } elseif ($slot === 0 && (int) $equipment['zbxq' . $index] === 0) {
                $slot = $index;
            }
        }
        if (!$slot || $opened >= 5) {
            return null;
        }
        $ks = $opened + 1;
        include __DIR__ . '/../zbdz/dkcl.php';
        $recipe = array('silver' => (string) $xyylid, 'chance' => $cgl, 'slot' => $slot, 'holeNumber' => $ks,
            'materials' => array(array('id' => $xyclid, 'category' => 2, 'quantity' => $xyclsl)));
        return xiyou_equipment_luck($connection, $playerId, $recipe);
    }
    $xj = (int) $equipment['zbxj'];
    if ($xj < 0 || $xj >= 72) {
        return null;
    }
    if ($mode === 'symbol') {
        $symbols = array(314, 315, 316, 317, 318, 319, 824, 1011);
        return array('silver' => '0', 'chance' => 100,
            'materials' => array(array('id' => $symbols[(int) floor($xj / 9)], 'category' => 4, 'quantity' => 1)));
    }
    if ($mode !== 'star') {
        return null;
    }
    include __DIR__ . '/../zbdz/xycl.php';
    if (!isset($cgl, $xyclid, $xyclsl, $xyylid) || $cgl < 1) {
        return null;
    }
    $recipe = array('silver' => (string) $xyylid, 'chance' => $cgl,
        'materials' => array(array('id' => $xyclid, 'category' => 2, 'quantity' => $xyclsl)));
    if (isset($xyclsl1) && $xyclsl1 > 0) {
        $recipe['materials'][] = array('id' => 127, 'category' => 4, 'quantity' => $xyclsl1);
    }
    return xiyou_equipment_luck($connection, $playerId, $recipe);
}

function xiyou_equipment_luck($connection, $playerId, array $recipe)
{
    if ($recipe['chance'] >= 100) {
        return $recipe;
    }
    $table = 'wp' . (int) $playerId;
    foreach (array(126 => 5, 307 => 10) as $itemId => $bonus) {
        $rows = xiyou_gem_recipe_rows($connection, $table, "wpid=$itemId AND wpfl=4", 'wpsl');
        if (xiyou_gem_recipe_stock($rows) > 0) {
            $recipe['materials'][] = array('id' => $itemId, 'category' => 4, 'quantity' => 1);
            $recipe['chance'] = min(100, $recipe['chance'] + $bonus);
            break;
        }
    }
    return $recipe;
}

function xiyou_equipment_enhancement_snapshot($connection, $playerId, $key, $mode)
{
    $equipment = xiyou_equipped_item($connection, $playerId, $key);
    if (!$equipment) {
        return array('error' => '装备不存在或已卸下，请重新选择。');
    }
    $recipe = xiyou_equipment_enhancement_recipe($connection, $playerId, $equipment, $mode);
    if (!$recipe) {
        return array('error' => $mode === 'hole' ? '该装备没有可打孔的位置。' : '该装备已达到最高星级。');
    }
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    $snapshot['equipment'] = $equipment;
    $snapshot['recipe'] = $recipe;
    $snapshot['signature'] = hash('sha256', json_encode(array($equipment, $recipe)));
    return $snapshot;
}

function xiyou_equipment_enhancement_apply($connection, $playerId, $key, $mode, $signature)
{
    $playerId = (int) $playerId;
    $equipped = 'zbb' . $playerId;
    $bag = 'wp' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $equipped WRITE,$bag WRITE,all_yl WRITE");
    try {
        $snapshot = xiyou_equipment_enhancement_snapshot($connection, $playerId, $key, $mode);
        if (isset($snapshot['error'])) {
            return $snapshot;
        }
        if (!hash_equals($snapshot['signature'], $signature)) {
            return array('error' => '装备或所需材料已变化，请重新确认。');
        }
        if ($snapshot['missing']) {
            return array('error' => '缺少：' . implode('、', $snapshot['missing']));
        }
        if ($snapshot['invalidQuantity']) {
            return array('error' => '背包物品数量超出可保存范围。');
        }
        $equipment = $snapshot['equipment'];
        $recipe = $snapshot['recipe'];
        $success = mt_rand(1, 100) <= $recipe['chance'];
        $after = $equipment;
        if ($mode === 'hole') {
            if ($success) {
                $after['zbk' . $recipe['slot']] = 1;
            }
        } else {
            $after['zbxj'] = $success ? (int) $equipment['zbxj'] + 1 : max(0, (int) $equipment['zbxj'] - 1);
        }
        if ($after !== $equipment) {
            $snapshot['changes'][] = xiyou_equipped_change($playerId, $equipment, $after);
        }
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('cl.ini', 'sc.ini', 'yl.ini', 'bbrl.ini', 'zbb.ini', 'ztt.ini'));
        return array('success' => $success, 'equipment' => $after);
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
}
