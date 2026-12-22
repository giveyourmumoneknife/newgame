<?php

function xiyou_daily_today_counts($connection, $playerId, $day = null)
{
    $day = $day === null ? date('Y-m-d') : $day;
    $table = 'hd' . (int) $playerId;
    $result = mysql_query("SELECT hdid,hdtime,hdcs FROM $table", $connection);
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    $counts = array();
    while ($row = mysql_fetch_assoc($result)) {
        if (substr($row['hdtime'], 0, 10) !== $day) {
            continue;
        }
        $activityId = (int) $row['hdid'];
        $count = max(0, (int) $row['hdcs']);
        $counts[$activityId] = isset($counts[$activityId]) ? max($counts[$activityId], $count) : $count;
    }
    return $counts;
}

function xiyou_daily_activity_cache($playerId, $activityId, $time, $count)
{
    $path = __DIR__ . '/../ache/' . (int) $playerId . '/hd.ini';
    if (!is_file($path)) {
        return;
    }
    $cache = new iniFile($path);
    $cache->iniFileHandle['活动id'][$activityId] = $activityId;
    $cache->iniFileHandle['活动时间'][$activityId] = $time;
    $cache->iniFileHandle['活动次数'][$activityId] = $count;
    $cache->save();
}

function xiyou_daily_activity_prepare($connection, $playerId, $activityId)
{
    $table = 'hd' . (int) $playerId;
    $activityId = (int) $activityId;
    $time = date('Y-m-d H:i:s');
    $day = substr($time, 0, 10);
    $result = mysql_query("SELECT hdtime,hdcs FROM $table WHERE hdid=$activityId", $connection);
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    $hasRecords = false;
    $oldRecords = false;
    $latestToday = null;
    $count = 0;
    while ($row = mysql_fetch_assoc($result)) {
        $hasRecords = true;
        if (substr($row['hdtime'], 0, 10) !== $day) {
            $oldRecords = true;
        } else {
            $count = max($count, (int) $row['hdcs']);
            $latestToday = $latestToday === null ? $row['hdtime'] : max($latestToday, $row['hdtime']);
        }
    }
    if (!$hasRecords) {
        $result = mysql_query("INSERT INTO $table (hdid,hdtime,hdcs)
            SELECT $activityId,'$time',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $table WHERE hdid=$activityId)", $connection);
        if (!$result || mysql_affected_rows($connection) !== 1) {
            throw new RuntimeException('无法初始化每日任务次数');
        }
    } elseif ($oldRecords) {
        // If older duplicate records exist, retain today's highest completed count.
        $result = mysql_query("UPDATE $table SET hdtime='$time',hdcs=$count WHERE hdid=$activityId", $connection);
        if (!$result) {
            throw new RuntimeException('无法更新每日任务日期');
        }
    } elseif ($latestToday !== null) {
        $time = $latestToday;
    }
    xiyou_daily_activity_cache($playerId, $activityId, $time, $count);
    return array('time' => $time, 'day' => $day, 'count' => $count);
}

function xiyou_daily_activity_complete($connection, $playerId, $activityId, $day, $time)
{
    $table = 'hd' . (int) $playerId;
    $activityId = (int) $activityId;
    $counts = xiyou_daily_today_counts($connection, $playerId, $day);
    if (!isset($counts[$activityId]) || $counts[$activityId] >= 10) {
        throw new RuntimeException('每日任务次数已变化，无法重复结算');
    }
    $before = $counts[$activityId];
    $count = $before + 1;
    $escapedDay = mysql_real_escape_string($day, $connection);
    $result = mysql_query("UPDATE $table SET hdcs=$count
        WHERE hdid=$activityId AND LEFT(hdtime,10)='$escapedDay' AND hdcs<=$before", $connection);
    if (!$result || mysql_affected_rows($connection) < 1) {
        throw new RuntimeException('每日任务次数保存失败');
    }
    xiyou_daily_activity_cache($playerId, $activityId, $time, $count);
    return $count;
}
