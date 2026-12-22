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
