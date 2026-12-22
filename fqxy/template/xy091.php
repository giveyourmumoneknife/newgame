<?php
require_once __DIR__ . '/../wp/equipment_craft.php';
include __DIR__ . '/../sql/mysql.php';

$recipeId = (int) $npcc;
$recipe = xiyou_equipment_craft_recipe($recipeId);
$success = false;
if (!$recipe) {
    echo '没有找到对应的装备打造配方。<br>';
} else {
    try {
        $equipmentInfo = xiyou_equipment_craft_info($recipe['target']);
        echo '打造' . $equipmentInfo['name'] . '<br>';
        echo '穿戴等级：' . $equipmentInfo['level'] . '级，重量：' . $equipmentInfo['weight'] . '<br>';
        echo '需要：' . xiyou_equipment_craft_description($recipe) . '<br>';
        if (isset($_POST['craft_confirm'])) {
            if ($_POST['craft_confirm'] !== '1' || !isset($_POST['craft_recipe'])
                || $_POST['craft_recipe'] !== (string) $recipeId) {
                echo '配方信息已变化，请重新选择。<br>';
            } else {
                $craftLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
                if (!$craftLock) {
                    echo '背包正在处理中，请稍后再试。<br>';
                } else {
                    try {
                        $notice = xiyou_equipment_craft_apply($conn, $wjid, $recipe);
                        if ($notice === null) {
                            $success = true;
                            echo '打造成功，获得' . $equipmentInfo['name'] . 'x1。<br>';
                        } else {
                            echo $notice . '<br>';
                        }
                    } finally {
                        xiyou_template_unlock($craftLock);
                    }
                }
            }
        }
        if (!$success) {
            $snapshot = xiyou_equipment_craft_snapshot($conn, $wjid, $recipe);
            echo '当前银两：' . $snapshot['silver'] . '<br>';
            foreach ($recipe['materials'] as $index => $material) {
                $count = xiyou_gem_recipe_stock($snapshot['changes'][$index]['before']);
                echo xiyou_gem_recipe_material_name($material) . '：' . $count . '/' . $material['quantity'] . '<br>';
            }
            if ($snapshot['missing']) {
                echo '缺少：' . implode('、', $snapshot['missing']) . '<br>';
            } elseif ($snapshot['invalidQuantity']) {
                echo '背包物品数量或装备编号超出可保存范围。<br>';
            } elseif ($snapshot['overweight']) {
                echo '背包负重不足。<br>';
            } else {
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 91;
                $npc[] = $recipeId;
                $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                ?>
                <form action="<?php echo $action; ?>" method="post">
                    <input type="hidden" name="craft_confirm" value="1">
                    <input type="hidden" name="craft_recipe" value="<?php echo $recipeId; ?>">
                    <input type="submit" id="search1" value="确认打造">
                </form>
                <?php
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '装备打造未能完成，请返回后核对背包及材料。<br>';
    }
}

$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
