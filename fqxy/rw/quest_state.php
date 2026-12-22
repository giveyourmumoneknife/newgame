<?php

function xiyou_quest_row($connection, $playerId, $taskId, $category)
{
    $table = 'yxrw' . (int) $playerId;
    $taskId = (int) $taskId;
    $category = (int) $category;
    $result = mysql_query("SELECT rwid,rwbl,rwmz,ysg,yisg,rwfl FROM $table WHERE rwid=$taskId AND rwfl=$category", $connection);
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    if (mysql_num_rows($result) > 1) {
        throw new RuntimeException('任务记录重复：' . $taskId . '_' . $category);
    }
    return mysql_fetch_assoc($result);
}

function xiyou_quest_entries($connection, $playerId)
{
    $table = 'yxrw' . (int) $playerId;
    $result = mysql_query("SELECT rwid,rwbl,rwmz,ysg,yisg,rwfl FROM $table ORDER BY id", $connection);
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    $entries = array();
    while ($row = mysql_fetch_assoc($result)) {
        $key = (int) $row['rwid'] . '_' . (int) $row['rwfl'];
        if (!isset($entries[$key])) {
            $entries[$key] = $row;
        }
    }
    return $entries;
}

function xiyou_quest_cache_record($cache, array $row)
{
    $key = (int) $row['rwid'] . '_' . (int) $row['rwfl'];
    $fields = array(
        '任务id' => $row['rwid'],
        '任务变量' => $row['rwbl'],
        '任务名字' => $row['rwmz'],
        '已杀怪' => $row['yisg'],
        '要杀怪' => $row['ysg'],
        '任务分类' => $row['rwfl']
    );
    foreach ($fields as $section => $value) {
        $cache->iniFileHandle[$section][$key] = $value;
    }
    $cache->save();
}

function xiyou_quest_record_kill($connection, $playerId, $cache, array $rule)
{
    $taskId = (int) $rule['task'];
    $category = (int) $rule['category'];
    $stage = (int) $rule['stage'];
    $key = $taskId . '_' . $category;
    $row = xiyou_quest_row($connection, $playerId, $taskId, $category);
    if (!$row) {
        return null;
    }
    $savedStage = (int) $row['rwbl'];
    if ($savedStage !== $stage) {
        if ((int) $cache->getItem('任务变量', $key) !== $savedStage) {
            xiyou_quest_cache_record($cache, $row);
        }
        return null;
    }

    $savedCount = (int) $row['yisg'];
    $savedTarget = (int) $row['ysg'];
    $count = max(0, $savedCount);
    $target = $savedTarget;
    // Before this change, some active quest progress existed only in the player's cache.
    // Preserve that progress only when it belongs to the same saved stage.
    if ((int) $cache->getItem('任务变量', $key) === $savedStage) {
        $cachedTarget = (int) $cache->getItem('要杀怪', $key);
        if ($cachedTarget > 0 && $savedCount === 0) {
            $target = $cachedTarget;
        }
        $count = max($count, (int) $cache->getItem('已杀怪', $key));
    }
    if ($target < 1) {
        return null;
    }

    $count = min($target, $count + 1);
    $complete = $count === $target;
    $nextStage = $complete ? (int) $rule['next'] : $stage;
    $reset = $complete && isset($rule['nextTarget']);
    $nextCount = $reset ? 0 : $count;
    $nextTarget = $reset ? (int) $rule['nextTarget'] : $target;
    $table = 'yxrw' . (int) $playerId;

    // The stage, kill count and next-stage target are committed together.
    $result = mysql_query("UPDATE $table SET rwbl=$nextStage,yisg=$nextCount,ysg=$nextTarget
        WHERE rwid=$taskId AND rwfl=$category AND rwbl=$savedStage AND yisg=$savedCount AND ysg=$savedTarget", $connection);
    if (!$result || mysql_affected_rows($connection) !== 1) {
        throw new RuntimeException('任务进度保存失败：' . $key);
    }

    $row['rwbl'] = $nextStage;
    $row['yisg'] = $nextCount;
    $row['ysg'] = $nextTarget;
    xiyou_quest_cache_record($cache, $row);
    return array('count' => $count, 'target' => $target, 'complete' => $complete);
}
