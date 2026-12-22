<?php

// Housing IDs can overlap between ordinary and official residences.
function xiyou_owned_house($connection, $playerId)
{
    $playerId = (int) $playerId;
    $result = mysql_query("SELECT zzfl,zzid FROM all_zt WHERE wjid=$playerId", $connection);
    $character = $result ? mysql_fetch_assoc($result) : null;
    if (!$character || !in_array((int) $character['zzfl'], array(1, 2, 3), true) || (int) $character['zzid'] < 1) {
        return null;
    }
    $type = (int) $character['zzfl'];
    $houseId = (int) $character['zzid'];
    $table = $type === 3 ? 'all_gzhoures' : 'all_houres';
    $result = mysql_query("SELECT fzid,fzmz,fzfl,fzgm FROM $table
        WHERE fzid=$houseId AND wjid=$playerId AND fzfl=$type", $connection);
    return $result ? mysql_fetch_assoc($result) : null;
}

function xiyou_inside_own_house($playerId, $type)
{
    $directory = __DIR__ . '/../ache/' . (int) $playerId;
    $userFile = $directory . '/user.ini';
    if (!is_file($userFile)) {
        return false;
    }
    $user = new iniFile($userFile);
    if ((int) $user->getItem('地图坐标', 'x') !== 70 + (int) $type) {
        return false;
    }
    $visitFile = $directory . '/fz.ini';
    if (!is_file($visitFile)) {
        return true;
    }
    $visit = new iniFile($visitFile);
    return (int) $visit->getItem('所处房间人id', '初始') === 123;
}

function xiyou_house_name($value)
{
    if (!is_string($value)) {
        return null;
    }
    $name = trim($value);
    if (!preg_match('/^[\p{L}\p{N}]{1,7}$/uD', $name) || preg_match('/[\x{10000}-\x{10FFFF}]/u', $name)) {
        return null;
    }
    return $name;
}

function xiyou_rename_house($connection, $playerId, $houseId, $name)
{
    $playerId = (int) $playerId;
    $houseId = (int) $houseId;
    $escapedName = mysql_real_escape_string($name, $connection);
    // Both the residence and character records are updated in the same SQL statement.
    $result = mysql_query("UPDATE all_houres AS h INNER JOIN all_zt AS p
        ON p.wjid=h.wjid AND p.zzid=h.fzid AND p.zzfl=h.fzfl
        SET h.fzmz='$escapedName', p.zzmz='$escapedName', h.fzgm=h.fzgm-1
        WHERE h.wjid=$playerId AND h.fzid=$houseId AND h.fzfl=2 AND h.fzgm>0", $connection);
    if (!$result || mysql_affected_rows($connection) < 1) {
        return false;
    }
    $cacheFile = __DIR__ . '/../ache/' . $playerId . '/zt.ini';
    if (is_file($cacheFile)) {
        $cache = new iniFile($cacheFile);
        $cache->updItem('玩家信息', array('住宅名字' => $name));
    }
    return true;
}

function xiyou_furniture_type($furnitureId)
{
    $types = array(
        1 => array(1, 2, 3, 4, 5, 6, 7, 22, 25, 36, 37),
        2 => array(8, 9, 10, 11, 12, 13, 14, 23, 26, 27, 38, 39),
        3 => array(15, 16, 17, 18, 19, 20, 21, 24, 28, 29, 30, 31, 32, 33, 34, 35, 40, 41)
    );
    foreach ($types as $type => $ids) {
        if (in_array((int) $furnitureId, $ids, true)) {
            return $type;
        }
    }
    return 0;
}

function xiyou_furniture_level_cap($furnitureId, $type)
{
    $caps = array(1 => 3, 2 => 5, 3 => 10);
    if (!isset($caps[(int) $type]) || xiyou_furniture_type($furnitureId) !== (int) $type) {
        return 0;
    }
    if (in_array((int) $furnitureId, array(22, 23, 24, 36, 37, 38, 39, 40, 41), true)) {
        return 1;
    }
    return $caps[(int) $type];
}

function xiyou_house_furniture($connection, $playerId, $furnitureId)
{
    $table = 'jj' . (int) $playerId;
    $furnitureId = (int) $furnitureId;
    $result = mysql_query("SELECT jjid,jjdj,jjbf FROM $table WHERE jjid=$furnitureId", $connection);
    return $result ? mysql_fetch_assoc($result) : null;
}

function xiyou_furniture_invalidate($playerId, $attributes = true)
{
    $directory = __DIR__ . '/../ache/' . (int) $playerId;
    $files = $attributes ? array('jj.ini', 'ztt.ini') : array('jj.ini');
    foreach ($files as $name) {
        $path = $directory . '/' . $name;
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException('无法更新家具缓存');
        }
    }
}

function xiyou_furniture_place($connection, $playerId, $furnitureId, $placed)
{
    $house = xiyou_owned_house($connection, $playerId);
    if (!$house || !xiyou_inside_own_house($playerId, $house['fzfl'])) {
        return '请在自己的住宅中管理家具。';
    }
    $furnitureId = (int) $furnitureId;
    $furniture = xiyou_house_furniture($connection, $playerId, $furnitureId);
    if (!$furniture) {
        return '你尚未拥有这件家具。';
    }
    if ($placed && xiyou_furniture_type($furnitureId) !== (int) $house['fzfl']) {
        return '这件家具与住宅类型不匹配。';
    }
    $expected = $placed ? 2 : 1;
    $table = 'jj' . (int) $playerId;
    $result = mysql_query("UPDATE $table SET jjbf=$expected WHERE jjid=$furnitureId", $connection);
    if (!$result) {
        return '家具操作失败，请稍后重试。';
    }
    // The next house/character page rebuilds both caches from saved furniture.
    xiyou_furniture_invalidate($playerId);
    return $placed ? '家具已摆放。' : '家具已取消摆放。';
}
