<?php
require_once __DIR__ . '/pet_skill_catalog.php';
require_once __DIR__ . '/socket_gem.php';

function xiyou_pet_skill_ensure_column($connection, $playerId)
{
    $table = 'cw' . (int) $playerId;
    $result = xiyou_gem_query($connection, "SHOW COLUMNS FROM $table LIKE 'cwskills'");
    if (mysql_num_rows($result) === 0) {
        xiyou_gem_query($connection, "ALTER TABLE $table ADD cwskills INT NOT NULL DEFAULT 0");
    }
}

function xiyou_pet_skill_pet($connection, $playerId, $key, $withSkills = true)
{
    if (!is_string($key) || !preg_match('/^([1-9][0-9]{0,3})_([0-9]{1,10})$/D', $key, $match)
        || (float) $match[2] > 2147483647) {
        return null;
    }
    $table = 'cw' . (int) $playerId;
    $species = (int) $match[1];
    $id = (int) $match[2];
    $columns = $withSkills ? 'id,cwid,cwmz,cwskills' : 'id,cwid,cwmz';
    $result = mysql_query("SELECT $columns FROM $table WHERE id=$id AND cwid=$species", $connection);
    if (!$result) {
        if ($withSkills && mysql_errno($connection) === 1054) {
            $pet = xiyou_pet_skill_pet($connection, $playerId, $key, false);
            if ($pet) {
                $pet['cwskills'] = 0;
            }
            return $pet;
        }
        throw new RuntimeException(mysql_error($connection));
    }
    return mysql_num_rows($result) === 1 ? mysql_fetch_assoc($result) : null;
}

function xiyou_pet_skill_book_stock($connection, $playerId, $bookId)
{
    $table = 'wp' . (int) $playerId;
    return xiyou_gem_recipe_rows($connection, $table, 'wpid=' . (int) $bookId . ' AND wpfl=4', 'id,wpid,wpsl,wpfl');
}

function xiyou_pet_skill_purchase($connection, $playerId, $bookId)
{
    $playerId = (int) $playerId;
    $bookId = (int) $bookId;
    $books = xiyou_pet_skill_books();
    if (!isset($books[$bookId]) || !xiyou_gem_location($playerId, 70, 0)) {
        return '请到开封广场的宠物贩子处购买。';
    }
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$gems READ,$equipment READ,all_yl WRITE,all_zt READ");
    try {
        $price = '5000000';
        $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, array('silver' => $price, 'materials' => array()));
        if ($snapshot['missing']) {
            return '银两不足。';
        }
        $capacity = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
        if (!$capacity || xiyou_inventory_weight($playerId, $connection) + 1 > (int) $capacity['bbrl']) {
            return '背包负重不足。';
        }
        $rows = xiyou_pet_skill_book_stock($connection, $playerId, $bookId);
        $stock = xiyou_gem_recipe_stock($rows);
        if ($stock >= 2147483647) {
            return '技能书数量已达上限。';
        }
        if ($rows) {
            $rowId = (int) $rows[0]['id'];
        } else {
            $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $bag"));
            if ((int) $maximum[0] >= 2147483647) {
                return '背包物品编号已达上限。';
            }
            $rowId = max(0, (int) $maximum[0]) + 1;
        }
        $snapshot['changes'][] = array('table' => $bag, 'where' => "wpid=$bookId AND wpfl=4", 'before' => $rows,
            'after' => array(array('id' => $rowId, 'wpid' => $bookId, 'wpsl' => $stock + 1, 'wpfl' => 4)));
        xiyou_craft_commit($connection, $playerId, $snapshot, $price, array('sc.ini', 'yl.ini', 'bbrl.ini'));
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}

function xiyou_pet_skill_learn($connection, $playerId, $petKey, $bookId)
{
    $playerId = (int) $playerId;
    $bookId = (int) $bookId;
    $books = xiyou_pet_skill_books();
    if (!isset($books[$bookId])) {
        return '未知的技能书。';
    }
    xiyou_pet_skill_ensure_column($connection, $playerId);
    $pets = 'cw' . $playerId;
    $bag = 'wp' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $pets WRITE,$bag WRITE");
    try {
        $pet = xiyou_pet_skill_pet($connection, $playerId, $petKey);
        if (!$pet) {
            return '宠物不存在，请重新选择。';
        }
        $mask = (int) $pet['cwskills'];
        $bit = $books[$bookId]['bit'];
        if ($mask & $bit) {
            return '该宠物已经学会这项技能。';
        }
        $rows = xiyou_pet_skill_book_stock($connection, $playerId, $bookId);
        $stock = xiyou_gem_recipe_stock($rows);
        if ($stock < 1 || $stock - 1 > 2147483647) {
            return '背包中没有可用的技能书。';
        }
        $after = $stock > 1 ? array(array('id' => (int) $rows[0]['id'], 'wpid' => $bookId, 'wpsl' => $stock - 1, 'wpfl' => 4)) : array();
        $change = array('table' => $bag, 'where' => "wpid=$bookId AND wpfl=4", 'before' => $rows, 'after' => $after);
        $id = (int) $pet['id'];
        $species = (int) $pet['cwid'];
        $nextMask = $mask | $bit;
        xiyou_gem_invalidate_inventory($playerId, array('sc.ini', 'bbrl.ini', 'cwztt_' . $petKey . '.ini'));
        try {
            xiyou_gem_recipe_replace_rows($connection, $change, 'after');
            xiyou_gem_query($connection, "UPDATE $pets SET cwskills=$nextMask WHERE id=$id AND cwid=$species AND cwskills=$mask");
            if (mysql_affected_rows($connection) !== 1) {
                throw new RuntimeException('宠物技能记录已变化');
            }
        } catch (Exception $error) {
            xiyou_gem_recipe_replace_rows($connection, $change, 'before');
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
