<?php
require_once __DIR__ . '/../wp/equipment_socket.php';
include __DIR__ . '/../sql/mysql.php';

$operation = xiyou_socket_command($npcc, !$removeSocket);
$verb = $removeSocket ? '摘除' : '镶嵌';
$success = false;
if (!$operation) {
    echo '请重新选择要' . $verb . '的装备孔。<br>';
} else {
    if (isset($_POST['socket_action'])) {
        $signature = isset($_POST['socket_signature']) && is_string($_POST['socket_signature']) ? $_POST['socket_signature'] : '';
        if ($_POST['socket_action'] !== '1' || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
            echo '操作信息已变化，请重新确认。<br>';
        } else {
            $socketLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
            if (!$socketLock) {
                echo '装备正在处理中，请稍后重试。<br>';
            } else {
                try {
                    $error = xiyou_socket_apply($conn, $wjid, $operation, $removeSocket, $signature);
                    if ($error === null) {
                        $success = true;
                        echo $verb . '成功。<br>';
                    } else {
                        echo $error . '<br>';
                    }
                } catch (Exception $error) {
                    error_log($error->getMessage());
                    echo $verb . '未能完成，请核对装备和宝石。<br>';
                } finally {
                    xiyou_template_unlock($socketLock);
                }
            }
        }
    }
    if (!$success) {
        try {
            $snapshot = xiyou_socket_snapshot($conn, $wjid, $operation, $removeSocket);
            if (isset($snapshot['error'])) {
                echo $snapshot['error'] . '<br>';
            } else {
                $info = xiyou_equipment_craft_info($snapshot['equipment']['zbid']);
                echo $info['name'] . '第' . $operation['slot'] . '孔<br>';
                echo $verb . '：' . xiyou_socket_gem_name($snapshot['gem']) . '<br>';
                if ($removeSocket) {
                    echo '费用：50万银两，摘除后宝石返还背包。<br>';
                } else {
                    echo '当前持有：' . $snapshot['stock'] . '个，消耗1个。<br>';
                }
                if ($snapshot['missing']) {
                    echo '缺少：' . implode('、', $snapshot['missing']) . '<br>';
                } elseif ($snapshot['invalidQuantity']) {
                    echo '宝石数量超出可保存范围。<br>';
                } elseif ($snapshot['overweight']) {
                    echo '背包负重不足。<br>';
                } else {
                    $cmid++;
                    $cdid[] = $cmid;
                    $clj[] = $removeSocket ? 75 : 74;
                    $npc[] = $npcc;
                    $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                    ?>
                    <form action="<?php echo $action; ?>" method="post">
                        <input type="hidden" name="socket_action" value="1">
                        <input type="hidden" name="socket_signature" value="<?php echo $snapshot['signature']; ?>">
                        <input type="submit" id="search1" value="确认<?php echo $verb; ?>">
                    </form>
                    <?php
                }
            }
        } catch (Exception $error) {
            error_log($error->getMessage());
            echo '无法读取装备或宝石，请稍后重试。<br>';
        }
    }
    if (!$removeSocket && !$success) {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 73;
        $npc[] = $operation['key'] . '_' . $operation['slot'];
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宝石列表</a><br>";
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
