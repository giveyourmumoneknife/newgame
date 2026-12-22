<?php
require_once __DIR__ . '/../wp/material_gem.php';
include __DIR__ . '/../sql/mysql.php';

if (!xiyou_gem_location($wjid, 1, 15)) {
    echo '请前往长安城青龙大街的宝石合成处。<br>';
} else {
    echo '材料宝石合成<br>同类同级宝石5个可合成高一级宝石1个，最高六级。<br>';
    try {
        $stock = xiyou_material_gem_quantities(xiyou_material_gem_rows($conn, $wjid));
        for ($group = 1; $group <= 10; $group++) {
            $level = (int) floor(($group - 1) / 2) + 1;
            $family = $group % 2 === 1 ? '红黄蓝宝石及水晶' : '金刚佛印玄武石';
            $plan = xiyou_material_gem_plan($stock, xiyou_material_gem_group($group), 'upgrade');
            $amount = 0;
            foreach ($plan as $conversion) {
                $amount += $conversion['received'];
            }
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 304;
            $npc[] = $group;
            echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . $level . '级' . $family . '（可合成' . $amount . '个）</a><br>';
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '暂时无法读取背包，请稍后重试。<br>';
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
