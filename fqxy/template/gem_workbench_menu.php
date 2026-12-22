<?php
require_once __DIR__ . '/../wj/gem_workbench.php';
include __DIR__ . '/../sql/mysql.php';

echo '可用于打磨镶嵌宝石。<br>';
if ($ymid == 160) {
    return;
}
if (!xiyou_gem_workbench_available($conn, $wjid, $jjid)) {
    echo '请在已摆放打磨台的珠宝房或珠宝阁使用。<br>';
    return;
}
foreach (xiyou_gem_workbench_recipes() as $recipeId => $recipe) {
    if ($recipe['bench'] !== (int) $jjid) {
        continue;
    }
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 80;
    $npc[] = $recipeId;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . xiyou_socket_gem_name($recipeId) . '</a><br>';
    echo '需要：' . xiyou_gem_recipe_description($recipe) . '。';
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 310;
    $npc[] = $recipeId;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>打磨</a><br>";
}
