<?php

function xiyou_dungeon_definition($dungeonId)
{
    static $catalog;
    if ($catalog === null) {
        $catalog = require __DIR__ . '/catalog.php';
    }
    $dungeonId = (int) $dungeonId;
    foreach ($catalog as $family => $entry) {
        $index = array_search($dungeonId, $entry['ids'], true);
        if ($index !== false) {
            return array(
                'id' => $dungeonId,
                'family' => $family,
                'ids' => $entry['ids'],
                'name' => $entry['name'],
                'difficulty' => $entry['difficulty'][$index],
                'bosses' => $entry['bosses']
            );
        }
    }
    return null;
}

function xiyou_dungeon_saved_run($connection, $playerId, $dungeonId)
{
    $table = 'fb' . (int) $playerId;
    $dungeonId = (int) $dungeonId;
    $result = mysql_query("SELECT fb,wc,cs FROM $table WHERE id=$dungeonId", $connection);
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    if (mysql_num_rows($result) > 1) {
        throw new RuntimeException('副本记录重复');
    }
    return mysql_fetch_assoc($result);
}

function xiyou_dungeon_progress($playerId, array $definition, array $savedRun)
{
    $file = __DIR__ . '/../ache/' . (int) $playerId . '/' . $definition['family'] . '_fb.ini';
    if (!is_file($file)) {
        return null;
    }
    $cache = new iniFile($file);
    $section = $cache->getCategory($definition['id']);
    if (!isset($section['激活时间']) || $section['激活时间'] !== $savedRun['fb']) {
        return null;
    }
    $progress = array();
    foreach ($definition['bosses'] as $index => $boss) {
        $key = '怪物' . ($index + 1);
        $state = isset($section[$key]) ? (int) $section[$key] : 0;
        if (!in_array($state, array(1, 2), true)) {
            return null;
        }
        $progress[$boss] = $state === 2 ? 1 : 0;
    }
    return $progress;
}
