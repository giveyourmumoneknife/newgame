<?php
require_once __DIR__ . '/../wj/house.php';
include __DIR__ . '/../sql/mysql.php';

$furnitureLink = function ($page, $target = 0) use (&$cmid, &$cdid, &$clj, &$npc, $wjid, $a1) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $page;
    $npc[] = $target;
    return 'xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1);
};
$house = xiyou_owned_house($conn, $wjid);
if (!$house || !xiyou_inside_own_house($wjid, $house['fzfl'])) {
    echo '请在自己的住宅中查看家具。<br>';
} else {
    echo '我的家具：<br>';
    $type = (int) $house['fzfl'];
    $table = 'jj' . (int) $wjid;
    $furnitureRows = mysql_query("SELECT jjid,jjdj,jjbf FROM $table ORDER BY id", $conn);
    if (!$furnitureRows) {
        echo '无法读取家具，请稍后重试。<br>';
    } elseif (mysql_num_rows($furnitureRows) === 0) {
        echo '你还未拥有家具。<br>';
    } else {
        while ($furniture = mysql_fetch_assoc($furnitureRows)) {
            $jjid = (int) $furniture['jjid'];
            $level = (int) $furniture['jjdj'];
            include __DIR__ . '/../wp/jjxx.php';
            $name = htmlspecialchars($jjmz, ENT_QUOTES, 'UTF-8');
            if (!in_array($jjid, array(22, 23, 24, 37, 39, 41), true)) {
                $name .= '(' . $level . '级)';
            }
            echo '<a href="' . $furnitureLink(161, $jjid) . '">' . $name . '</a> ';
            if ((int) $furniture['jjbf'] === 2) {
                echo '(已摆放)|<a href="' . $furnitureLink(163, $jjid) . '">取消摆放</a>';
            } else {
                echo '(未摆放)';
                if (xiyou_furniture_type($jjid) === $type) {
                    echo '|<a href="' . $furnitureLink(162, $jjid) . '">摆放</a>';
                }
            }
            if ($level > 0 && $level < xiyou_furniture_level_cap($jjid, $type)) {
                echo '|<a href="' . $furnitureLink(164, $jjid) . '">升级</a>';
            }
            echo '<br>';
        }
    }
    echo '<br><a href="' . $furnitureLink(7, 5387) . '">返回管家</a><br>';
}
echo '<a href="' . $furnitureLink(2) . '">返回游戏</a><br>';
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
