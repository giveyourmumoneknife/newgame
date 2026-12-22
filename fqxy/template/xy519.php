<?php
require_once __DIR__ . '/../wp/socket_gem.php';
include __DIR__ . '/../sql/mysql.php';

$recipes = xiyou_socket_gem_upgrade_recipes();
$recipeId = (int) $npcc;
if (!isset($recipes[$recipeId]) || !xiyou_gem_location($wjid, 1, 6)) {
    echo '请前往长安城朱雀大街选择正确的镶嵌宝石配方。<br>';
} else {
    $recipe = $recipes[$recipeId];
    $recipePage = 519;
    $recipeAction = '升级';
    include __DIR__ . '/gem_recipe_confirmation.php';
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
