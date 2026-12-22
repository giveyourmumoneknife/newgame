<?php
require_once __DIR__ . '/../wp/material_gem.php';
include __DIR__ . '/../sql/mysql.php';
if (!xiyou_gem_location($wjid, 23, 32)) {
    echo '请前往天宫星月宫。<br>';
    return;
}
echo $gemNpcMode === 'upgrade' ? '材料宝石：同类同级5个合成高一级1个。<br>' : '材料宝石：每个高等级宝石可分解为4个低一级宝石。<br>';
try {
    $stock = xiyou_material_gem_quantities(xiyou_material_gem_rows($conn, $wjid));
    $sources = $gemNpcMode === 'upgrade' ? range(22, 66) : range(31, 75);
    $plan = xiyou_material_gem_plan($stock, $sources, $gemNpcMode);
    if (!$plan) {
        echo '背包中暂时没有满足条件的材料宝石。<br>';
    }
    foreach ($plan as $conversion) {
        $item = $conversion['source'];
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 304;
        $npc[] = $gemNpcMode . '_' . $item;
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . xiyou_material_gem_name($item) . '（持有' . $stock[$item] . '个）</a><br>';
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '宝石背包读取失败，请稍后重试。<br>';
}
