<?php
require_once __DIR__ . '/pet_rebirth_catalog.php';
require_once __DIR__ . '/socket_gem.php';

function xiyou_pet_rebirth_ensure_column($connection, $playerId)
{
    $table = 'cw' . (int) $playerId;
    $result = xiyou_gem_query($connection, "SHOW COLUMNS FROM $table LIKE 'cwrebirth'");
    if (mysql_num_rows($result) === 0) {
        xiyou_gem_query($connection, "ALTER TABLE $table ADD cwrebirth INT NOT NULL DEFAULT 0");
    }
}

function xiyou_pet_rebirth_record($connection, $playerId, $petKey)
{
    if (!is_string($petKey) || !preg_match('/^([1-9][0-9]{0,3})_([0-9]{1,10})$/D', $petKey, $match)
        || (float) $match[2] > 2147483647) {
        return null;
    }
    $table = 'cw' . (int) $playerId;
    $species = (int) $match[1];
    $id = (int) $match[2];
    $where = "id=$id AND cwid=$species";
    $result = mysql_query("SELECT id,cwid,cwmz,cwdj,cwcz,cwrebirth FROM $table WHERE $where", $connection);
    if (!$result && mysql_errno($connection) === 1054) {
        $result = xiyou_gem_query($connection, "SELECT id,cwid,cwmz,cwdj,cwcz FROM $table WHERE $where");
    } elseif (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    if (mysql_num_rows($result) !== 1) {
        return null;
    }
    $pet = mysql_fetch_assoc($result);
    $pet['cwrebirth'] = isset($pet['cwrebirth']) ? (int) $pet['cwrebirth'] : 0;
    if ($pet['cwrebirth'] < 0 || $pet['cwrebirth'] > 2) {
        throw new RuntimeException('宠物转生记录异常');
    }
    return $pet;
}

function xiyou_pet_rebirth_name(array $pet)
{
    $cwid = (int) $pet['cwid'];
    include __DIR__ . '/../cw/cwxx.php';
    $nickname = trim($pet['cwmz']);
    return $nickname !== '' && $nickname !== $nname ? $nname . '（' . $nickname . '）' : $nname;
}

function xiyou_pet_rebirth_snapshot($connection, $playerId, $petKey)
{
    $pet = xiyou_pet_rebirth_record($connection, $playerId, $petKey);
    if (!$pet) {
        return array('error' => '没有找到该宠物。');
    }
    $rule = xiyou_pet_rebirth_rule($pet['cwrebirth']);
    if (!$rule) {
        return array('error' => '这只宠物已完成两次转生。');
    }
    if ((int) $pet['cwdj'] < $rule['level']) {
        return array('error' => '宠物需达到' . $rule['level'] . '级才能转生。');
    }
    if ((int) $pet['cwcz'] >= 2) {
        return array('error' => '请先召回出战的宠物。');
    }
    $recipe = array('silver' => '0', 'materials' => array(array('id' => $rule['item'], 'category' => 4, 'quantity' => 1)));
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    $snapshot['pet'] = $pet;
    $snapshot['recipe'] = $recipe;
    $snapshot['signature'] = hash('sha256', json_encode(array($pet, $recipe)));
    return $snapshot;
}

function xiyou_pet_rebirth_apply($connection, $playerId, $petKey, $signature)
{
    $playerId = (int) $playerId;
    if (!xiyou_gem_location($playerId, 22, 6)) {
        return '请到地府轮回司进行宠物转生。';
    }
    xiyou_pet_rebirth_ensure_column($connection, $playerId);
    $pets = 'cw' . $playerId;
    $bag = 'wp' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $pets WRITE,$bag WRITE,all_yl READ");
    try {
        $snapshot = xiyou_pet_rebirth_snapshot($connection, $playerId, $petKey);
        if (isset($snapshot['error'])) {
            return $snapshot['error'];
        }
        if (!hash_equals($snapshot['signature'], $signature)) {
            return '宠物状态已经变化，请重新确认。';
        }
        if ($snapshot['missing']) {
            return '缺少：' . implode('、', $snapshot['missing']);
        }
        if ($snapshot['invalidQuantity']) {
            return '背包物品数量超出可保存范围。';
        }
        $cache = new iniFile(__DIR__ . '/../ache/' . $playerId . '/cw.ini');
        if (!$cache->getItem('宠物id', $petKey)) {
            return '宠物存档尚未载入，请重新打开宠物列表。';
        }
        $pet = $snapshot['pet'];
        $petId = (int) $pet['id'];
        $cwid = (int) $pet['cwid'];
        $level = (int) $pet['cwdj'];
        $stage = $pet['cwrebirth'];
        $nextStage = $stage + 1;
        include __DIR__ . '/../cw/cwxx.php';
        $cache->iniFileHandle['宠物等级'][$petKey] = 1;
        $cache->iniFileHandle['宠物经验'][$petKey] = 0;
        // Remain within the pet's level-one vitals until the refreshed stats are loaded.
        $cache->iniFileHandle['宠物hp'][$petKey] = $nhp;
        $cache->iniFileHandle['宠物mp'][$petKey] = $nmp;
        $save = function () use ($connection, $pets, $petId, $cwid, $level, $stage, $nextStage, $cache) {
            xiyou_gem_query($connection, "UPDATE $pets SET cwdj=1,cwrebirth=$nextStage WHERE id=$petId AND cwid=$cwid AND cwdj=$level AND cwrebirth=$stage AND cwcz<2");
            if (mysql_affected_rows($connection) !== 1) {
                throw new RuntimeException('宠物转生状态已变化');
            }
            try {
                $cache->save();
            } catch (Exception $error) {
                xiyou_gem_query($connection, "UPDATE $pets SET cwdj=$level,cwrebirth=$stage WHERE id=$petId AND cwid=$cwid AND cwdj=1 AND cwrebirth=$nextStage");
                throw $error;
            }
        };
        xiyou_craft_commit($connection, $playerId, $snapshot, '0', array('sc.ini', 'bbrl.ini', 'cwztt_' . $petKey . '.ini'), $save);
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
