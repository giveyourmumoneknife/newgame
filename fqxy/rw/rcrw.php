<?php
include __DIR__ . '/../rwxx/task_summary.php';
$taskId = (int) $rw1;
if ($taskId >= 1 && $taskId <= 28) {
    $activityId = $taskId <= 21 ? $taskId + 8 : $taskId + 267;
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 302;
    $npc[] = $activityId;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>前往日常任务</a><br>";
}
