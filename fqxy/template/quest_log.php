<?php
require_once __DIR__ . '/../rw/quest_state.php';
include __DIR__ . '/../sql/mysql.php';

$questLink = function ($page, $target = 0) use (&$cmid, &$cdid, &$clj, &$npc, $wjid, $a1) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $page;
    $npc[] = $target;
    return 'xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1);
};
$groups = array(
    45 => array('label' => '主线任务', 'categories' => array(1)),
    46 => array('label' => '支线任务', 'categories' => array(2)),
    47 => array('label' => '日常任务', 'categories' => array(5, 3)),
    48 => array('label' => '活动任务', 'categories' => array(4)),
    692 => array('label' => '隐藏任务', 'categories' => array(6))
);

try {
    $quests = xiyou_quest_entries($conn, $wjid);
    $byCategory = array(1 => array(), 2 => array(), 3 => array(), 4 => array(), 5 => array(), 6 => array());
    foreach ($quests as $key => $quest) {
        $category = (int) $quest['rwfl'];
        if (isset($byCategory[$category])) {
            $byCategory[$category][$key] = $quest;
        }
    }
    if ($questLogPage === 44) {
        foreach ($groups as $page => $group) {
            $total = 0;
            foreach ($group['categories'] as $category) {
                $total += count($byCategory[$category]);
            }
            echo '<a href="' . $questLink($page) . '">' . $group['label'] . '（' . $total . '）</a><br>';
        }
    } else {
        $group = $groups[$questLogPage];
        echo '我的【' . $group['label'] . '】<br>';
        $number = 0;
        foreach ($group['categories'] as $category) {
            if ($questLogPage === 47) {
                echo ($category === 5 ? '每日日常任务' : '副本日常任务') . '<br>';
            }
            if (!$byCategory[$category]) {
                echo '暂时还未接受此类任务。<br>';
            }
            foreach ($byCategory[$category] as $key => $quest) {
                $number++;
                $page = $category === 3 ? 86 : 49;
                $target = $category === 3 ? (int) $quest['rwid'] : $key;
                echo $number . '. <a href="' . $questLink($page, $target) . '">';
                echo htmlspecialchars($quest['rwmz'], ENT_QUOTES, 'UTF-8') . '</a>';
                if ($category === 6 && (int) $quest['rwbl'] === 4) {
                    echo '（已完成）';
                }
                echo '<br>';
            }
        }
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '任务列表读取失败，请稍后刷新。<br>';
}

echo '----------<br>';
if ($questLogPage !== 44) {
    echo '<a href="' . $questLink(44) . '">返回任务分类</a><br>';
}
echo '<a href="' . $questLink(2) . '">返回游戏</a><br>';
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
