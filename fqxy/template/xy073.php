<?php
require_once __DIR__ . '/../wp/equipment_socket.php';
include __DIR__ . '/../sql/mysql.php';

$operation = xiyou_socket_command($npcc);
if (!$operation) {
    echo '请重新选择要镶嵌的装备孔。<br>';
} else {
    try {
        $equipment = xiyou_equipped_item($conn, $wjid, $operation['key']);
        $slot = $operation['slot'];
        if (!$equipment || (int) $equipment['zbk' . $slot] < 1 || (int) $equipment['zbxq' . $slot] !== 0) {
            echo '装备或孔位已变化，请重新选择。<br>';
        } else {
            $info = xiyou_equipment_craft_info($equipment['zbid']);
            echo $info['name'] . '第' . $slot . '孔，请选择镶嵌宝石。<br>';
            $table = 'qt' . (int) $wjid;
            $gems = xiyou_gem_query($conn, "SELECT wpid,SUM(wpsl) AS quantity FROM $table WHERE wpid BETWEEN 1 AND 31 AND wpsl>0 GROUP BY wpid ORDER BY wpid");
            $found = false;
            while ($row = mysql_fetch_assoc($gems)) {
                $found = true;
                $gemId = (int) $row['wpid'];
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 74;
                $npc[] = $operation['key'] . '_' . $slot . '_' . $gemId;
                echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . xiyou_socket_gem_name($gemId) . '</a>x' . $row['quantity'] . '<br>';
            }
            if (!$found) {
                echo '背包中暂无可镶嵌的宝石。<br>';
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '无法读取镶嵌宝石，请稍后重试。<br>';
    }
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 83;
    $npc[] = $operation['key'];
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回装备</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
