<?php
require_once __DIR__ . '/material_gem.php';

function xiyou_premium_vip_timestamp($value)
{
    if (!is_string($value) || !preg_match('/^[1-9]\d{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) {
        return 0;
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? 0 : $timestamp;
}

function xiyou_premium_vip_record($connection, $playerId, $cachedExpiry = null, $cachedSwitch = null, $days = 0, $requestedSwitch = null)
{
    $table = 'zgvip' . (int) $playerId;
    xiyou_gem_query($connection, "CREATE TABLE IF NOT EXISTS $table (id INT NOT NULL PRIMARY KEY, zgviptime DATETIME NOT NULL, xs INT NOT NULL DEFAULT 1) DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci");
    xiyou_gem_query($connection, "LOCK TABLES $table WRITE");
    try {
        // Older cache rebuilds could insert duplicate id=1 rows. Use the latest valid expiry.
        $row = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT zgviptime,xs FROM $table WHERE id=1 ORDER BY zgviptime DESC,xs DESC LIMIT 1"));
        $databaseTime = $row ? xiyou_premium_vip_timestamp($row['zgviptime']) : 0;
        $timestamp = max($databaseTime, xiyou_premium_vip_timestamp($cachedExpiry));
        if ($timestamp === 0) {
            $timestamp = time();
        }
        if ($days > 0) {
            $timestamp = strtotime('+' . (int) $days . ' days', max(time(), $timestamp));
        }
        $expiry = date('Y-m-d H:i:s', $timestamp);
        $switch = $row && (int) $row['xs'] === 2 ? 2 : 1;
        if (in_array((int) $cachedSwitch, array(1, 2), true)) {
            $switch = (int) $cachedSwitch;
        }
        if ($requestedSwitch !== null) {
            $switch = $requestedSwitch === 2 ? 2 : 1;
        }
        if ($row) {
            xiyou_gem_query($connection, "UPDATE $table SET zgviptime='$expiry',xs=$switch WHERE id=1");
        } else {
            xiyou_gem_query($connection, "INSERT INTO $table (id,zgviptime,xs) VALUES (1,'$expiry',$switch)");
        }
        return array('expiry' => $expiry, 'switch' => $switch);
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
}

function xiyou_premium_vip_cache($iniFile, array $record)
{
    $iniFile->iniFileHandle['尊贵vip'] = array('初始' => 123, 1 => $record['expiry']);
    $iniFile->iniFileHandle['尊贵vip开关'] = array('初始' => 123, 1 => $record['switch']);
    $iniFile->iniFileHandle['尊贵vip存档'] = array('版本' => 1);
    $iniFile->save();
}

function xiyou_premium_vip_apply($connection, $playerId, $iniFile, $days = 0, $requestedSwitch = null)
{
    $record = xiyou_premium_vip_record($connection, $playerId,
        $iniFile->getItem('尊贵vip', '1'), $iniFile->getItem('尊贵vip开关', '1'), $days, $requestedSwitch);
    try {
        xiyou_premium_vip_cache($iniFile, $record);
    } catch (Exception $error) {
        // The database write succeeded. Rebuild the cache from it on the next request.
        error_log($error->getMessage());
        @unlink($iniFile->iniFilePath);
    }
    return $record;
}
