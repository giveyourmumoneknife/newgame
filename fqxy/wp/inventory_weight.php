<?php

function xiyou_inventory_weight($playerId, $conn, $warehouse = false)
{
    $id = (int) $playerId;
    $prefix = $warehouse ? 'ck' : '';
    $weight = 0;

    $result = mysql_query("SELECT wpid,wpsl FROM {$prefix}wp$id WHERE wpsl>0", $conn);
    if (!$result) {
        throw new RuntimeException(mysql_error($conn));
    }
    while ($row = mysql_fetch_assoc($result)) {
        $npcc = $row['wpid'];
        $wpzl = 0;
        include __DIR__ . '/wpxx.php';
        $weight += $row['wpsl'] * $wpzl;
    }

    $result = mysql_query("SELECT wpid,wpsl FROM {$prefix}qt$id WHERE wpsl>0", $conn);
    if (!$result) {
        throw new RuntimeException(mysql_error($conn));
    }
    while ($row = mysql_fetch_assoc($result)) {
        $bsid = $row['wpid'];
        $bszl = 0;
        include __DIR__ . '/zbbs.php';
        $weight += $row['wpsl'] * $bszl;
    }

    $result = mysql_query("SELECT zbid FROM {$prefix}zb$id", $conn);
    if (!$result) {
        throw new RuntimeException(mysql_error($conn));
    }
    while ($row = mysql_fetch_assoc($result)) {
        $npcc = $row['zbid'];
        $wp25 = 0;
        include __DIR__ . '/zbxx.php';
        $weight += $wp25;
    }
    return $weight;
}
