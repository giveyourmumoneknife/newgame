<?php
require_once __DIR__ . '/../wp/npc_exchange.php';
include __DIR__ . '/../sql/mysql.php';

$exchangeId = (int) $npcc;
$recipes = xiyou_npc_exchange_recipes();
$recipe = isset($recipes[$exchangeId]) ? $recipes[$exchangeId] : null;
if (!$recipe || !xiyou_gem_location($wjid, $recipe['map'], $recipe['room'])) {
    echo '请到相应的兑换地点选择兑换项目。<br>';
} else {
    try {
        $reward = xiyou_npc_exchange_item_info($recipe['reward']);
        echo '兑换' . $reward['name'] . 'x' . $recipe['reward']['quantity'] . '<br>';
        echo '需要：' . xiyou_equipment_craft_description($recipe) . '<br>';
        if (isset($_POST['npc_exchange'])) {
            if ($_POST['npc_exchange'] !== (string) $exchangeId) {
                echo '兑换项目已变化，请重新选择。<br>';
            } else {
                $exchangeLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
                if (!$exchangeLock) {
                    echo '背包正在处理中，请稍后再试。<br>';
                } else {
                    try {
                        $notice = xiyou_npc_exchange_apply($conn, $wjid, $recipe);
                        echo $notice === null ? '兑换成功，获得' . $reward['name'] . 'x' . $recipe['reward']['quantity'] . '。<br>' : $notice . '<br>';
                    } finally {
                        xiyou_template_unlock($exchangeLock);
                    }
                }
            }
        } else {
            $snapshot = xiyou_npc_exchange_snapshot($conn, $wjid, $recipe);
            if ($snapshot['missing']) {
                echo '缺少：' . implode('、', $snapshot['missing']) . '。<br>';
            } elseif ($snapshot['invalidQuantity']) {
                echo '物品数量或装备编号已达上限。<br>';
            } elseif ($snapshot['overweight']) {
                echo '背包负重不足。<br>';
            } else {
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 689;
                $npc[] = $exchangeId;
                $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                ?>
                <form action="<?php echo $action; ?>" method="post">
                    <input type="hidden" name="npc_exchange" value="<?php echo $exchangeId; ?>">
                    <input type="submit" id="search1" value="确认兑换">
                </form>
                <?php
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '兑换未能完成，请返回核对背包。<br>';
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
