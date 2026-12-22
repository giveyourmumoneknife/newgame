<?php
require_once __DIR__ . '/../wp/equipment_enhancement.php';
include __DIR__ . '/../sql/mysql.php';

$equipmentKey = is_string($npcc) ? $npcc : '';
$actionName = $enhanceMode === 'hole' ? '打孔' : '升星';
if (isset($_POST['enhance_confirm'])) {
    $signature = isset($_POST['enhance_signature']) && is_string($_POST['enhance_signature']) ? $_POST['enhance_signature'] : '';
    if ($_POST['enhance_confirm'] !== '1' || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
        echo '操作信息已变化，请重新确认。<br>';
    } else {
        $enhanceLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
        if (!$enhanceLock) {
            echo '装备正在处理中，请稍后重试。<br>';
        } else {
            try {
                $result = xiyou_equipment_enhancement_apply($conn, $wjid, $equipmentKey, $enhanceMode, $signature);
                if (isset($result['error'])) {
                    echo $result['error'] . '<br>';
                } elseif ($enhanceMode === 'hole') {
                    echo $result['success'] ? '打孔成功！<br>' : '打孔失败。<br>';
                } else {
                    echo $result['success'] ? '升星成功！<br>' : '升星失败，装备下降一星。<br>';
                    echo '当前星级：' . $result['equipment']['zbxj'] . '<br>';
                }
            } catch (Exception $error) {
                error_log($error->getMessage());
                echo $actionName . '未能完成，请核对装备和材料。<br>';
            } finally {
                xiyou_template_unlock($enhanceLock);
            }
        }
    }
}
try {
    $snapshot = xiyou_equipment_enhancement_snapshot($conn, $wjid, $equipmentKey, $enhanceMode);
    if (isset($snapshot['error'])) {
        echo $snapshot['error'] . '<br>';
    } else {
        $equipment = $snapshot['equipment'];
        $info = xiyou_equipment_craft_info($equipment['zbid']);
        $recipe = $snapshot['recipe'];
        echo '装备：' . $info['name'] . '<br>';
        if ($enhanceMode === 'hole') {
            echo '本次打第' . $recipe['holeNumber'] . '个孔。<br>';
        } else {
            echo '当前星级：' . $equipment['zbxj'] . '，目标星级：' . ((int) $equipment['zbxj'] + 1) . '<br>';
        }
        echo '消耗：' . xiyou_equipment_craft_description($recipe) . '<br>';
        echo '成功率：' . $recipe['chance'] . '%<br>';
        if ($enhanceMode !== 'symbol') {
            echo '基础成功率低于100%时，优先自动使用小幸运草（+5%），其次大幸运草（+10%）。<br>';
            if ($enhanceMode === 'star') {
                echo '升星失败时下降一星。<br>';
            }
        }
        if ($snapshot['missing']) {
            echo '缺少：' . implode('、', $snapshot['missing']) . '<br>';
        } elseif ($snapshot['invalidQuantity']) {
            echo '背包物品数量超出可保存范围。<br>';
        } else {
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = $enhanceActionPage;
            $npc[] = $equipmentKey;
            $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
            ?>
            <form action="<?php echo $action; ?>" method="post">
                <input type="hidden" name="enhance_confirm" value="1">
                <input type="hidden" name="enhance_signature" value="<?php echo $snapshot['signature']; ?>">
                <input type="submit" id="search1" value="确认<?php echo $actionName; ?>">
            </form>
            <?php
        }
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '暂时无法读取装备及材料。<br>';
}
if ($equipmentKey !== '') {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 83;
    $npc[] = $equipmentKey;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回装备</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
