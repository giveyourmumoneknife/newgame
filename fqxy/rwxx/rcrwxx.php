<?php
$dailyTasks = require __DIR__ . '/../rcrw/daily_task_catalog.php';
$dailyId = (int) $rw1;
if (!isset($dailyTasks[$dailyId])) {
    // Other daily categories keep their existing task route.
    include __DIR__ . '/../rw/rcrw.php';
    return;
}
include __DIR__ . '/../sql/mysql.php';
$daily = $dailyTasks[$dailyId];
$playerId = (int) $wjid;
$activityId = $dailyId + 8;
$dailyStage = (int) $rw2;
$questTitle = htmlspecialchars((string) $rw6, ENT_QUOTES, 'UTF-8');
echo '<font color="black">【' . $questTitle . '】</font><br>';
echo '任务 NPC：长安城白虎大街·' . $daily['npc'] . '<br>';

$goal = $daily['amount'];
$ready = false;
if (isset($daily['item'])) {
    $bag = 'wp' . $playerId;
    $item = (int) $daily['item'];
    $category = (int) $daily['itemCategory'];
    $result = mysql_query("SELECT COALESCE(SUM(wpsl),0) FROM $bag WHERE wpid=$item AND wpfl=$category AND wpsl>0", $conn);
    if (!$result) {
        echo '暂时无法读取背包材料，请稍后刷新。<br>';
        return;
    }
    $amount = mysql_fetch_row($result);
    $owned = max(0, (int) $amount[0]);
    echo '收集：' . $daily['target'] . '（' . min($owned, $goal) . '/' . $goal . '）<br>';
    $ready = $dailyStage === 2 && $owned >= $goal;
} else {
    // Saved kill targets take precedence for quests accepted before this change.
    if ($dailyStage >= 2 && $dailyStage <= 3 && (int) $rw4 > 0) {
        $goal = (int) $rw4;
    }
    $killed = $dailyStage === 3 ? $goal : min($goal, max(0, (int) $rw3));
    echo '击杀：' . $daily['target'] . '（' . $killed . '/' . $goal . '）<br>';
    $ready = $dailyStage === 3;
}
if (isset($daily['experience'])) {
    echo '任务奖励：' . number_format($daily['experience']) . '经验<br>';
} elseif (isset($daily['silver'])) {
    echo '任务奖励：' . number_format($daily['silver']) . '银两<br>';
} else {
    echo '任务奖励：随机材料<br>';
}

$completedToday = 0;
$today = date('Y-m-d');
$result = mysql_query("SELECT hdtime,hdcs FROM hd$playerId WHERE hdid=$activityId", $conn);
if (!$result) {
    echo '暂时无法读取每日任务次数，请稍后刷新。<br>';
    return;
}
while ($activity = mysql_fetch_assoc($result)) {
    if (substr($activity['hdtime'], 0, 10) === $today) {
        $completedToday = max($completedToday, (int) $activity['hdcs']);
    }
}
$remaining = max(0, 10 - $completedToday);
echo '今日剩余：' . $remaining . '次<br>';
if ($dailyStage >= 4) {
    echo '这项任务已经结算。<br>';
    return;
}
if ($remaining === 0) {
    echo '今日次数已用完，请明日继续。<br>';
    return;
}

include __DIR__ . '/../ini/user_ini.php';
$currentX = (int) $iniFile->getItem('地图坐标', 'x');
$currentY = (int) $iniFile->getItem('地图坐标', 'y');
$atQuestNpc = $currentX === 1 && $currentY === 10;
if ($dailyStage === 1 || $ready) {
    if ($atQuestNpc) {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 302;
        $npc[] = $activityId;
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . ($ready ? '交付任务' : '接取任务') . '</a><br>';
    } else {
        echo $ready ? '任务已完成，请返回国师领取奖励。<br>' : '请前往国师处领取任务。<br>';
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 313;
        $npc[] = '1_10_100';
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回国师（100两）</a><br>";
    }
} elseif ($dailyStage === 2) {
    list($destinationX, $destinationY, $travelFee) = $daily['travel'];
    if ($currentX === $destinationX && $currentY === $destinationY) {
        echo '你已到达任务目标地点。<br>';
    } else {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 313;
        $npc[] = $destinationX . '_' . $destinationY . '_' . $travelFee;
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>前往任务地点（" . $travelFee . '两）</a><br>';
    }
}
