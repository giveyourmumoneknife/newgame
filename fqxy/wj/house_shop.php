<?php
require_once __DIR__ . '/house.php';
require_once __DIR__ . '/../wp/inventory_weight.php';

function xiyou_house_shop_products()
{
    return array(
        1 => array('type' => 1, 'name' => '民宅', 'silver' => 10000000, 'gold' => 0, 'coupon' => 0, 'price' => '1000万银两'),
        2 => array('type' => 2, 'name' => '豪宅', 'silver' => 0, 'gold' => 188, 'coupon' => 0, 'price' => '188金豆'),
        3 => array('type' => 2, 'name' => '豪宅', 'silver' => 0, 'gold' => 88, 'coupon' => 1, 'price' => '88金豆和1张豪宅优惠券')
    );
}

function xiyou_house_shop_query($connection, $sql)
{
    $result = mysql_query($sql, $connection);
    if ($result === false) {
        throw new RuntimeException(mysql_error($connection));
    }
    return $result;
}

function xiyou_house_shop_change($connection, $sql)
{
    xiyou_house_shop_query($connection, $sql);
    if (mysql_affected_rows($connection) !== 1) {
        throw new RuntimeException('住宅操作的数据库状态已变化');
    }
}

function xiyou_house_shop_row($connection, $sql)
{
    $result = xiyou_house_shop_query($connection, $sql);
    if (mysql_num_rows($result) > 1) {
        throw new RuntimeException('住宅或余额记录存在重复数据');
    }
    return mysql_fetch_assoc($result);
}

function xiyou_house_shop_item($connection, $table, $itemId)
{
    return xiyou_house_shop_row($connection, "SELECT id,wpsl FROM $table WHERE wpid=" . (int) $itemId . ' AND wpfl=4');
}

function xiyou_house_shop_location($playerId)
{
    $file = __DIR__ . '/../ache/' . (int) $playerId . '/user.ini';
    if (!is_file($file)) {
        return false;
    }
    $user = new iniFile($file);
    return (int) $user->getItem('地图坐标', 'x') === 70 && (int) $user->getItem('地图坐标', 'y') === 4;
}

function xiyou_house_shop_cache($playerId, array $house, $silver, $goldChanged, $sold)
{
    $directory = __DIR__ . '/../ache/' . (int) $playerId;
    if (is_file($directory . '/zt.ini')) {
        $cache = new iniFile($directory . '/zt.ini');
        $cache->updItem('玩家信息', $house);
    }
    if ($silver !== null && is_file($directory . '/yl.ini')) {
        $cache = new iniFile($directory . '/yl.ini');
        $cache->updItem('背包仓库银两', array('背包银两' => $silver));
    }
    if ($goldChanged) {
        foreach (array('sc.ini', 'bbrl.ini') as $name) {
            $path = $directory . '/' . $name;
            if (is_file($path) && !unlink($path)) {
                throw new RuntimeException('住宅交易后的物品缓存无法更新');
            }
        }
    }
    if ($sold) {
        xiyou_furniture_invalidate($playerId);
    }
}

function xiyou_house_shop_purchase($connection, $playerId, $productId)
{
    $playerId = (int) $playerId;
    $products = xiyou_house_shop_products();
    if (!isset($products[$productId]) || !xiyou_house_shop_location($playerId)) {
        return '请到房屋管理所选择要购买的住宅。';
    }
    $product = $products[$productId];
    $bag = 'wp' . $playerId;
    $type = $product['type'];
    $name = $product['name'];
    $rename = $type === 2 ? 1 : 0;
    $newSilver = null;
    $paid = array();

    // The seed tables use MyISAM. Serialize the balance, ownership and ID allocation.
    xiyou_house_shop_query($connection, "LOCK TABLES all_zt WRITE, all_houres WRITE, all_gzhoures READ, all_yl WRITE, $bag WRITE");
    try {
        $character = xiyou_house_shop_row($connection, "SELECT username,zzid,zzfl FROM all_zt WHERE wjid=$playerId");
        if (!$character || (int) $character['zzid'] !== 0 || (int) $character['zzfl'] !== 0) {
            return '每个角色限购一套住宅。';
        }
        if (xiyou_house_shop_row($connection, "SELECT id FROM all_houres WHERE wjid=$playerId")
            || xiyou_house_shop_row($connection, "SELECT id FROM all_gzhoures WHERE wjid=$playerId")) {
            return '你已经拥有住宅，请核对住宅信息。';
        }
        $payment = array();
        if ($product['silver']) {
            $wallet = xiyou_house_shop_row($connection, "SELECT bbyl FROM all_yl WHERE wjid=$playerId");
            if (!$wallet || (int) $wallet['bbyl'] < $product['silver']) {
                return '银两不足。';
            }
            $newSilver = (int) $wallet['bbyl'] - $product['silver'];
            $payment[] = array('all_yl', 'bbyl', $newSilver, (int) $wallet['bbyl'], "wjid=$playerId");
        } else {
            foreach (array(127 => $product['gold'], 396 => $product['coupon']) as $itemId => $cost) {
                if ($cost === 0) {
                    continue;
                }
                $item = xiyou_house_shop_item($connection, $bag, $itemId);
                if (!$item || (int) $item['wpsl'] < $cost) {
                    return $itemId === 127 ? '金豆不足。' : '缺少豪宅优惠券。';
                }
                $rowId = (int) $item['id'];
                $old = (int) $item['wpsl'];
                $payment[] = array($bag, 'wpsl', $old - $cost, $old, "id=$rowId AND wpid=$itemId AND wpfl=4", $rowId, $itemId);
            }
        }
        $maximum = mysql_fetch_row(xiyou_house_shop_query($connection, 'SELECT COALESCE(MAX(id),0) FROM all_houres'));
        $houseId = (int) $maximum[0] + 1;
        $ownerName = mysql_real_escape_string($character['username'], $connection);
        xiyou_house_shop_change($connection, "INSERT INTO all_houres (id,wjid,fzid,wjmz,fzmz,fzfl,fzgm)
            VALUES ($houseId,$playerId,$houseId,'$ownerName','$name',$type,$rename)");
        try {
            foreach ($payment as $entry) {
                list($table, $column, $amount, $previous, $where) = $entry;
                if ($table === $bag && $amount === 0) {
                    xiyou_house_shop_change($connection, "DELETE FROM $bag WHERE $where AND wpsl=$previous");
                } else {
                    xiyou_house_shop_change($connection, "UPDATE $table SET $column=$amount WHERE $where AND $column=$previous");
                }
                $paid[] = $entry;
            }
            xiyou_house_shop_change($connection, "UPDATE all_zt SET zzid=$houseId,zzmz='$name',zzfl=$type
                WHERE wjid=$playerId AND zzid=0 AND zzfl=0");
        } catch (Exception $error) {
            foreach (array_reverse($paid) as $entry) {
                list($table, $column, $amount, $previous, $where) = $entry;
                if ($table === $bag && $amount === 0) {
                    $rowId = $entry[5];
                    $itemId = $entry[6];
                    xiyou_house_shop_change($connection, "INSERT INTO $bag (id,wpid,wpsl,wpfl) VALUES ($rowId,$itemId,$previous,4)");
                } else {
                    xiyou_house_shop_change($connection, "UPDATE $table SET $column=$previous WHERE $where AND $column=$amount");
                }
            }
            xiyou_house_shop_change($connection, "DELETE FROM all_houres WHERE id=$houseId AND wjid=$playerId");
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    xiyou_house_shop_cache($playerId, array('住宅id' => $houseId, '住宅名字' => $name, '住宅分类' => $type), $newSilver, $product['gold'] > 0, false);
    return '购买' . $name . '成功，花费' . $product['price'] . '。';
}

function xiyou_house_shop_sell($connection, $playerId, $expectedType, $expectedId)
{
    $playerId = (int) $playerId;
    $type = (int) $expectedType;
    $houseId = (int) $expectedId;
    if (!in_array($type, array(1, 2), true) || !xiyou_house_shop_location($playerId)) {
        return '请到房屋管理所出售民宅或豪宅。';
    }
    $bag = 'wp' . $playerId;
    $furniture = 'jj' . $playerId;
    $newSilver = null;
    $walletCreated = false;
    $otherItems = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_house_shop_query($connection, "LOCK TABLES all_zt WRITE, all_houres WRITE, all_yl WRITE, $bag WRITE, $furniture WRITE, $otherItems READ, $equipment READ");
    try {
        $character = xiyou_house_shop_row($connection, "SELECT zzid,zzfl,zzmz,bbrl FROM all_zt WHERE wjid=$playerId");
        $house = xiyou_house_shop_row($connection, "SELECT id,wjmz,fzmz,fzgm FROM all_houres WHERE fzid=$houseId AND wjid=$playerId AND fzfl=$type");
        if (!$character || !$house || (int) $character['zzid'] !== $houseId || (int) $character['zzfl'] !== $type) {
            return '住宅信息已变化，请重新选择要出售的住宅。';
        }
        $name = mysql_real_escape_string($character['zzmz'], $connection);
        $ownerName = mysql_real_escape_string($house['wjmz'], $connection);
        $houseName = mysql_real_escape_string($house['fzmz'], $connection);
        $recordId = (int) $house['id'];
        $rename = (int) $house['fzgm'];
        if ($type === 1) {
            $wallet = xiyou_house_shop_row($connection, "SELECT bbyl FROM all_yl WHERE wjid=$playerId");
            if (!$wallet) {
                return '银两账户不存在，请联系管理员。';
            }
            $table = 'all_yl';
            $column = 'bbyl';
            $previous = (int) $wallet['bbyl'];
            $newSilver = $previous + 1000000;
            if ($newSilver > 99999999999) {
                return '背包银两不足以存放回售价，请先存入仓库。';
            }
            $amount = $newSilver;
            $where = "wjid=$playerId";
            $refund = '100万银两';
        } else {
            if (xiyou_inventory_weight($playerId, $connection) + 50 > (int) $character['bbrl']) {
                return '背包负重不足，请先腾出50点空间。';
            }
            $item = xiyou_house_shop_item($connection, $bag, 127);
            $table = $bag;
            $column = 'wpsl';
            $previous = $item ? (int) $item['wpsl'] : 0;
            $amount = $previous + 50;
            if ($amount > 2147483647) {
                return '金豆数量已达上限。';
            }
            if (!$item) {
                $maximum = mysql_fetch_row(xiyou_house_shop_query($connection, "SELECT COALESCE(MAX(id),0) FROM $bag"));
                $rowId = (int) $maximum[0] + 1;
                xiyou_house_shop_change($connection, "INSERT INTO $bag (id,wpid,wpsl,wpfl) VALUES ($rowId,127,0,4)");
                $walletCreated = true;
            } else {
                $rowId = (int) $item['id'];
            }
            $where = "id=$rowId AND wpid=127 AND wpfl=4";
            $refund = '50金豆';
        }
        $credited = false;
        $cleared = false;
        $deleted = false;
        try {
            xiyou_house_shop_change($connection, "UPDATE $table SET $column=$amount WHERE $where AND $column=$previous");
            $credited = true;
            xiyou_house_shop_change($connection, "UPDATE all_zt SET zzid=0,zzmz='0',zzfl=0 WHERE wjid=$playerId AND zzid=$houseId AND zzfl=$type");
            $cleared = true;
            xiyou_house_shop_change($connection, "DELETE FROM all_houres WHERE id=$recordId AND wjid=$playerId AND fzid=$houseId AND fzfl=$type");
            $deleted = true;
            xiyou_house_shop_query($connection, "DELETE FROM $furniture");
        } catch (Exception $error) {
            if ($deleted) {
                xiyou_house_shop_change($connection, "INSERT INTO all_houres (id,wjid,fzid,wjmz,fzmz,fzfl,fzgm)
                    VALUES ($recordId,$playerId,$houseId,'$ownerName','$houseName',$type,$rename)");
            }
            if ($cleared) {
                xiyou_house_shop_change($connection, "UPDATE all_zt SET zzid=$houseId,zzmz='$name',zzfl=$type WHERE wjid=$playerId AND zzid=0 AND zzfl=0");
            }
            if ($walletCreated) {
                xiyou_house_shop_change($connection, "DELETE FROM $bag WHERE $where");
            } elseif ($credited) {
                xiyou_house_shop_change($connection, "UPDATE $table SET $column=$previous WHERE $where AND $column=$amount");
            }
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    xiyou_house_shop_cache($playerId, array('住宅id' => 0, '住宅名字' => 0, '住宅分类' => 0), $newSilver, $type === 2, true);
    return '住宅出售成功，获得' . $refund . '。';
}
