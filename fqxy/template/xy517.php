<?php
require_once __DIR__ . '/../wp/socket_gem.php';

if (!xiyou_gem_location($wjid, 1, 6)) {
    echo '请前往长安城朱雀大街的镶嵌宝石升级处。<br>';
} else {
    echo '镶嵌宝石升级<br>每次消耗5个指定宝石和配方材料，获得1个高级镶嵌宝石。<br>';
    foreach (xiyou_socket_gem_upgrade_recipes() as $recipeId => $recipe) {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 518;
        $npc[] = $recipe['target'];
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . xiyou_socket_gem_name($recipe['target']) . '</a> = ';
        echo xiyou_gem_recipe_description($recipe);
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 519;
        $npc[] = $recipeId;
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>【升级】</a><br>";
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
