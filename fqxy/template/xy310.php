<?php
require_once __DIR__ . '/../wj/gem_workbench.php';
include __DIR__ . '/../sql/mysql.php';

$recipes = xiyou_gem_workbench_recipes();
$recipeId = (int) $npcc;
if (!isset($recipes[$recipeId])) {
    echo '没有找到需要打磨的宝石配方。<br>';
} else {
    $recipe = $recipes[$recipeId];
    if (!xiyou_gem_workbench_available($conn, $wjid, $recipe['bench'])) {
        echo '请前往摆放相应宝石打磨台的珠宝房或珠宝阁。<br>';
    } else {
        $recipePage = 310;
        $recipeAction = '打磨';
        include __DIR__ . '/gem_recipe_confirmation.php';

        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 161;
        $npc[] = $recipe['bench'];
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回打磨台</a><br>";
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
