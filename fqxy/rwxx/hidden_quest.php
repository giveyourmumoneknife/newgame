<?php
require_once __DIR__ . '/../rw/hidden_quest.php';
$hiddenCatalog = xiyou_hidden_quests();
if (!isset($hiddenCatalog[$rw1])) {
    echo '隐藏任务配置暂不可用。<br>';
    return;
}
$hiddenQuest = $hiddenCatalog[$rw1];
echo '【' . $hiddenQuest['name'] . '】<br>';
if ($rw2 === 4) {
    echo '任务已完成。<br>';
    return;
}
echo $hiddenQuest['objective'] . '<br>';
if (isset($hiddenQuest['kill'])) {
    $target = (int) $record['ysg'];
    echo '击杀进度：' . (int) $record['yisg'] . '/' . $target . '<br>';
} elseif (isset($hiddenQuest['material'])) {
    $material = $hiddenQuest['material'];
    $bag = 'wp' . (int) $wjid;
    $result = xiyou_gem_query($conn, "SELECT COALESCE(SUM(wpsl),0) FROM $bag WHERE wpid=" . $material['id'] . ' AND wpfl=' . $material['category'] . ' AND wpsl>0');
    $amount = mysql_fetch_row($result);
    echo '收集进度：' . min((int) $amount[0], $material['quantity']) . '/' . $material['quantity'] . '<br>';
}
echo '交付地点：' . $hiddenQuest['finish'][3] . '<br>';
echo '任务奖励：' . xiyou_hidden_quest_reward_text($hiddenQuest) . '<br>';
if (xiyou_hidden_quest_at($wjid, $hiddenQuest['finish']) && (!isset($hiddenQuest['kill']) || $rw2 === 3)) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 693;
    $npc[] = $rw1 . '_complete';
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>交付任务</a><br>";
}
