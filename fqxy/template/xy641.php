<?php
require_once __DIR__ . '/../rcrw/zhuxiantai.php';
echo '<font color=red>【诛仙台】四海八荒，你在何方？</font><br>';
echo '单人挑战共五层，按顺序击败首领。每日重置挑战进度，失败可重试。<br>';
echo '通关后可领取英雄牌和银两；未领取的奖励会保留。<br>';
foreach (xiyou_zhuxiantai_bosses() as $boss) {
    echo '第' . $boss[0] . '层·' . $boss[1] . '：英雄牌×' . $boss[7] . '，银两' . $boss[8] . '<br>';
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 642;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>【开始挑战／领取奖励】</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 450;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回挑战</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
include("fhgame.php");
