<?php
require_once __DIR__ . '/../wp/socket_gem.php';
include __DIR__ . '/../sql/mysql.php';

$recipes = xiyou_socket_gem_upgrade_recipes();
$recipeId = (int) $npcc;
$recipe = isset($recipes[$recipeId]) ? $recipes[$recipeId] : null;
$success = false;

if (!$recipe || !xiyou_gem_location($wjid, 1, 6)) {
    echo '请前往长安城朱雀大街选择正确的镶嵌宝石配方。<br>';
} else {
    $targetName = xiyou_socket_gem_name($recipe['target']);
    echo '升级' . $targetName . '<br>每次消耗：' . xiyou_gem_recipe_description($recipe) . '<br>';
    if (isset($_POST['socket_confirm'])) {
        if ($_POST['socket_confirm'] !== '1' || !isset($_POST['socket_recipe'])
            || $_POST['socket_recipe'] !== (string) $recipeId) {
            echo '配方信息已变化，请重新确认。<br>';
        } else {
            $gemLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
            if (!$gemLock) {
                echo '背包正在处理中，请稍后重试。<br>';
            } else {
                try {
                    $error = xiyou_gem_recipe_apply($conn, $wjid, $recipe);
                    if ($error === null) {
                        $success = true;
                        echo '升级成功，获得' . $targetName . 'x1。<br>';
                    } else {
                        echo $error . '<br>';
                    }
                } catch (Exception $error) {
                    error_log($error->getMessage());
                    echo '升级未能完成，请刷新后核对背包。<br>';
                } finally {
                    xiyou_template_unlock($gemLock);
                }
            }
        }
    }
    if (!$success) {
        try {
            $snapshot = xiyou_gem_recipe_snapshot($conn, $wjid, $recipe);
            echo '当前银两：' . $snapshot['silver'] . '<br>';
            if ($snapshot['missing']) {
                echo '缺少：' . implode('、', $snapshot['missing']) . '<br>';
            } elseif ($snapshot['invalidQuantity']) {
                echo '背包物品数量超出可保存范围。<br>';
            } else {
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 519;
                $npc[] = $recipeId;
                $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                ?>
                <form action="<?php echo $action; ?>" method="post">
                    <input type="hidden" name="socket_confirm" value="1">
                    <input type="hidden" name="socket_recipe" value="<?php echo $recipeId; ?>">
                    <input type="submit" id="search1" value="确认升级">
                </form>
                <?php
            }
        } catch (Exception $error) {
            error_log($error->getMessage());
            echo '无法读取升级所需的材料，请稍后重试。<br>';
        }
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 517;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宝石升级</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
