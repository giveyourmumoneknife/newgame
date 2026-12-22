<?php
require_once __DIR__ . '/../wp/equipment_refinement.php';
include __DIR__ . '/../sql/mysql.php';
$equipmentKey = is_string($npcc) ? $npcc : '';
echo '装备部位精炼<br>每级提升该部位装备基础与升星属性1%，最高10级，换装时保留部位等级。<br>';
try {
    xiyou_refinement_create_table($conn);
    if (isset($_POST['refine_confirm'])) {
        $signature = isset($_POST['refine_signature']) && is_string($_POST['refine_signature']) ? $_POST['refine_signature'] : '';
        if ($_POST['refine_confirm'] !== '1' || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
            echo '操作信息已变化，请重新确认。<br>';
        } else {
            $refineLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
            if (!$refineLock) {
                echo '装备正在处理中，请稍后重试。<br>';
            } else {
                try {
                    $notice = xiyou_refinement_apply($conn, $wjid, $equipmentKey, $signature);
                    echo $notice === null ? '精炼成功！<br>' : $notice . '<br>';
                } finally {
                    xiyou_template_unlock($refineLock);
                }
            }
        }
    }
    $snapshot = xiyou_refinement_snapshot($conn, $wjid, $equipmentKey);
    if (isset($snapshot['error'])) {
        echo $snapshot['error'] . '<br>';
    } else {
        $info = xiyou_equipment_craft_info($snapshot['equipment']['zbid']);
        $level = $snapshot['level'];
        echo '装备：' . $info['name'] . '<br>当前精炼：+' . $level . '，下一级：+' . ($level + 1) . '<br>';
        echo '需要：' . xiyou_equipment_craft_description($snapshot['recipe']) . '<br>成功率：100%<br>';
        if ($snapshot['missing']) {
            echo '缺少：' . implode('、', $snapshot['missing']) . '<br>';
        } elseif ($snapshot['invalidQuantity']) {
            echo '背包物品数量超出可保存范围。<br>';
        } else {
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 686;
            $npc[] = $equipmentKey;
            $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
            ?>
            <form action="<?php echo $action; ?>" method="post">
                <input type="hidden" name="refine_confirm" value="1">
                <input type="hidden" name="refine_signature" value="<?php echo $snapshot['signature']; ?>">
                <input type="submit" id="search1" value="确认精炼">
            </form>
            <?php
        }
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '暂时无法完成精炼，请核对装备和材料。<br>';
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 83;
$npc[] = $equipmentKey;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回装备</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
