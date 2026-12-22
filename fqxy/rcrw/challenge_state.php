<?php
require_once __DIR__ . '/daily_activity.php';

function xiyou_challenge_floors($mapId)
{
    static $catalog;
    if ($catalog === null) {
        $catalog = require __DIR__ . '/challenge_catalog.php';
    }
    return isset($catalog[$mapId]) ? $catalog[$mapId] : array();
}

function xiyou_challenge_floor_complete(array $counts, array $activityIds)
{
    foreach ($activityIds as $id) {
        if (!isset($counts[$id]) || $counts[$id] < 2) {
            return false;
        }
    }
    return true;
}

function xiyou_challenge_progress($mapId, array $counts)
{
    $floors = xiyou_challenge_floors($mapId);
    $completeFloors = 0;
    $bosses = 0;
    $total = 0;
    foreach ($floors as $index => $floor) {
        $activityIds = array_keys($floor);
        if ($completeFloors === $index && xiyou_challenge_floor_complete($counts, $activityIds)) {
            $completeFloors++;
        }
        foreach ($activityIds as $id) {
            if (isset($counts[$id]) && $counts[$id] >= 2) {
                $bosses++;
            }
            $total++;
        }
    }
    return array('floors' => $completeFloors, 'totalFloors' => count($floors), 'bosses' => $bosses, 'totalBosses' => $total);
}

function xiyou_challenge_validate_position($playerId, $mapId, $position, array $counts)
{
    $progress = xiyou_challenge_progress($mapId, $counts);
    $position = (int) $position;
    $maximumFloor = min($progress['floors'], $progress['totalFloors'] - 1);
    if ($position >= 0 && $position <= $maximumFloor * 2 + 1) {
        return $position;
    }
    $position = max(0, $maximumFloor * 2);
    $file = __DIR__ . '/../ache/' . (int) $playerId . '/user.ini';
    $user = new iniFile($file);
    $user->updItem('地图坐标', array('x' => (int) $mapId, 'y' => $position));
    echo '今日挑战进度已更新，返回当前可挑战楼层。<br>';
    return $position;
}

function xiyou_challenge_objective($npcId)
{
    static $objectives;
    if ($objectives === null) {
        $objectives = array();
        foreach (array(78, 79) as $mapId) {
            foreach (xiyou_challenge_floors($mapId) as $index => $floor) {
                foreach ($floor as $activityId => $id) {
                    $objectives[$id] = array('map' => $mapId, 'floor' => $index, 'activity' => $activityId);
                }
            }
        }
    }
    $npcId = (int) $npcId;
    return isset($objectives[$npcId]) ? $objectives[$npcId] : null;
}

function xiyou_challenge_record_boss($connection, $playerId, array $objective)
{
    $playerId = (int) $playerId;
    $user = new iniFile(__DIR__ . '/../ache/' . $playerId . '/user.ini');
    $mapId = (int) $user->getItem('地图坐标', 'x');
    $floor = (int) floor((int) $user->getItem('地图坐标', 'y') / 2);
    if ($mapId !== $objective['map'] || $floor !== $objective['floor']) {
        return;
    }
    $counts = xiyou_daily_today_counts($connection, $playerId);
    $progress = xiyou_challenge_progress($mapId, $counts);
    if ($floor > $progress['floors']) {
        return;
    }
    $activityId = $objective['activity'];
    $state = xiyou_daily_activity_prepare($connection, $playerId, $activityId);
    if ($state['count'] >= 2) {
        return;
    }
    $table = 'hd' . $playerId;
    $day = mysql_real_escape_string($state['day'], $connection);
    $result = mysql_query("UPDATE $table SET hdcs=2 WHERE hdid=$activityId AND LEFT(hdtime,10)='$day' AND hdcs<2", $connection);
    if (!$result || mysql_affected_rows($connection) < 1) {
        throw new RuntimeException('挑战首领进度保存失败');
    }
    xiyou_daily_activity_cache($playerId, $activityId, $state['time'], 2);
}
