<?php
require_once __DIR__ . '/equipment_refinement.php';

function xiyou_pet_refinement_ensure_column($connection, $playerId)
{
    $table = 'cw' . (int) $playerId;
    $result = xiyou_gem_query($connection, "SHOW COLUMNS FROM $table LIKE 'cwrefine'");
    if (mysql_num_rows($result) === 0) {
        xiyou_gem_query($connection, "ALTER TABLE $table ADD cwrefine VARCHAR(512) NOT NULL DEFAULT '{}'");
    }
}

function xiyou_pet_refinement_record($connection, $playerId, $petKey)
{
    if (!is_string($petKey) || !preg_match('/^([1-9][0-9]{0,3})_([0-9]{1,10})$/D', $petKey, $match)
        || (float) $match[2] > 2147483647) {
        return null;
    }
    $table = 'cw' . (int) $playerId;
    $species = (int) $match[1];
    $id = (int) $match[2];
    $where = "id=$id AND cwid=$species";
    $result = mysql_query("SELECT id,cwid,cwrefine FROM $table WHERE $where", $connection);
    if (!$result && mysql_errno($connection) === 1054) {
        $result = xiyou_gem_query($connection, "SELECT id,cwid FROM $table WHERE $where");
    } elseif (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    if (mysql_num_rows($result) !== 1) {
        return null;
    }
    $pet = mysql_fetch_assoc($result);
    $pet['cwrefine'] = isset($pet['cwrefine']) ? $pet['cwrefine'] : '{}';
    $levels = json_decode($pet['cwrefine'], true);
    if (!is_array($levels)) {
        throw new RuntimeException('宠物精炼存档异常');
    }
    foreach ($levels as $slot => $level) {
        if ((int) $slot < 1 || !is_int($level) || $level < 0 || $level > 10) {
            throw new RuntimeException('宠物精炼等级异常');
        }
    }
    $pet['levels'] = $levels;
    return $pet;
}

function xiyou_pet_refinement_equipment($connection, $playerId, $equipmentKey)
{
    if (!is_string($equipmentKey) || !preg_match('/^([1-9][0-9]{0,3})_([0-9]{1,10})_([1-9][0-9]{0,3}_[0-9]{1,10})$/D', $equipmentKey, $match)
        || (float) $match[2] > 2147483647) {
        return null;
    }
    $pet = xiyou_pet_refinement_record($connection, $playerId, $match[3]);
    if (!$pet) {
        return null;
    }
    $table = 'cwzbb' . (int) $playerId;
    $equipmentId = (int) $match[1];
    $recordId = (int) $match[2];
    $petKey = $match[3];
    $result = xiyou_gem_query($connection, "SELECT id,zbid,zbfl,cwid FROM $table WHERE id=$recordId AND zbid=$equipmentId AND cwid='$petKey'");
    if (mysql_num_rows($result) !== 1) {
        return null;
    }
    $equipment = mysql_fetch_assoc($result);
    if ((int) $equipment['zbfl'] < 1) {
        return null;
    }
    return array('equipment' => $equipment, 'pet' => $pet, 'petKey' => $petKey);
}

function xiyou_pet_refinement_snapshot($connection, $playerId, $equipmentKey)
{
    $state = xiyou_pet_refinement_equipment($connection, $playerId, $equipmentKey);
    if (!$state) {
        return array('error' => '宠物装备不存在或已经卸下。');
    }
    $slot = (int) $state['equipment']['zbfl'];
    $levels = $state['pet']['levels'];
    $level = isset($levels[$slot]) ? $levels[$slot] : 0;
    if ($level >= 10) {
        return array('error' => '该宠物装备部位已达到精炼上限。');
    }
    $recipe = xiyou_refinement_recipe($level + 1);
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    $snapshot['state'] = $state;
    $snapshot['level'] = $level;
    $snapshot['slot'] = $slot;
    $snapshot['recipe'] = $recipe;
    $snapshot['signature'] = hash('sha256', json_encode(array($state, $slot, $recipe)));
    return $snapshot;
}

function xiyou_pet_refinement_apply($connection, $playerId, $equipmentKey, $signature)
{
    $playerId = (int) $playerId;
    xiyou_pet_refinement_ensure_column($connection, $playerId);
    $pets = 'cw' . $playerId;
    $equipped = 'cwzbb' . $playerId;
    $bag = 'wp' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $pets WRITE,$equipped READ,$bag WRITE,all_yl WRITE");
    try {
        $snapshot = xiyou_pet_refinement_snapshot($connection, $playerId, $equipmentKey);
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
        $pet = $snapshot['state']['pet'];
        $levels = $pet['levels'];
        $levels[$snapshot['slot']] = $snapshot['level'] + 1;
        ksort($levels, SORT_NUMERIC);
        $old = mysql_real_escape_string($pet['cwrefine'], $connection);
        $new = mysql_real_escape_string(json_encode((object) $levels), $connection);
        $petId = (int) $pet['id'];
        $species = (int) $pet['cwid'];
        $save = function () use ($connection, $pets, $petId, $species, $old, $new) {
            xiyou_gem_query($connection, "UPDATE $pets SET cwrefine='$new' WHERE id=$petId AND cwid=$species AND cwrefine='$old'");
            if (mysql_affected_rows($connection) !== 1) {
                throw new RuntimeException('宠物精炼状态已变化');
            }
        };
        $cacheFiles = array('cl.ini', 'yl.ini', 'bbrl.ini', 'cwztt_' . $snapshot['state']['petKey'] . '.ini');
        xiyou_craft_commit($connection, $playerId, $snapshot, $snapshot['recipe']['silver'], $cacheFiles, $save);
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
