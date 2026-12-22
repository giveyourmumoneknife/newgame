<?php
require_once __DIR__ . '/../rw/hidden_quest.php';
include __DIR__ . '/../sql/mysql.php';
$hiddenCatalog = xiyou_hidden_quests();
$hiddenEndpoint = null;
if (!is_string($npcc) || !preg_match('/^([0-9]+)_(accept|complete)$/D', $npcc, $hiddenAction)
    || !isset($hiddenCatalog[(int) $hiddenAction[1]])) {
    echo '任务信息无效。<br>';
} else {
    $hiddenId = (int) $hiddenAction[1];
    $hiddenQuest = $hiddenCatalog[$hiddenId];
    try {
        if ($hiddenAction[2] === 'accept') {
            $hiddenEndpoint = $hiddenQuest['start'];
            echo xiyou_hidden_quest_accept($conn, $wjid, $hiddenId, $hiddenQuest) . '<br>';
        } else {
            $hiddenEndpoint = $hiddenQuest['finish'];
            echo xiyou_hidden_quest_complete($conn, $wjid, $hiddenId, $hiddenQuest) . '<br>';
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '任务暂时无法处理，请稍后重试。<br>';
    }
}
if ($hiddenEndpoint && xiyou_hidden_quest_at($wjid, $hiddenEndpoint)) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 7;
    $npc[] = $hiddenEndpoint[0];
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回对话</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 692;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>查看隐藏任务</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
include("fhgame.php");
