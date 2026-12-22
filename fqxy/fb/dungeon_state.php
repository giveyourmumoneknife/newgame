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
    $result = mysql_query("SELECT fb,wc,cs,boss_mask FROM $table WHERE id=$dungeonId", $connection);
    if (!$result && mysql_errno($connection) === 1054) {
        xiyou_dungeon_query($connection, "ALTER TABLE $table ADD boss_mask INT NOT NULL DEFAULT -1");
        $result = xiyou_dungeon_query($connection, "SELECT fb,wc,cs,boss_mask FROM $table WHERE id=$dungeonId");
    }
    if (!$result) {
        throw new RuntimeException(mysql_error($connection));
    }
    if (mysql_num_rows($result) > 1) {
        throw new RuntimeException('副本记录重复');
    }
    $run = mysql_fetch_assoc($result);
    if ($run && (int) $run['boss_mask'] < 0) {
        $definition = xiyou_dungeon_definition($dungeonId);
        $mask = 0;
        if ($definition && (int) $run['wc'] === 2) {
            $mask = (1 << count($definition['bosses'])) - 1;
        } elseif ($definition && (int) $run['wc'] === 1) {
            $file = __DIR__ . '/../ache/' . (int) $playerId . '/' . $definition['family'] . '_fb.ini';
            if (is_file($file)) {
                $cache = new iniFile($file);
                $section = $cache->getCategory($dungeonId);
                if (isset($section['激活时间']) && $section['激活时间'] === $run['fb']) {
                    foreach ($definition['bosses'] as $index => $boss) {
                        $key = '怪物' . ($index + 1);
                        if (isset($section[$key]) && (int) $section[$key] === 2) {
                            $mask |= 1 << $index;
                        }
                    }
                }
            }
        }
        xiyou_dungeon_query($connection, "UPDATE $table SET boss_mask=$mask WHERE id=$dungeonId AND boss_mask<0");
        $run['boss_mask'] = $mask;
    }
    return $run;
}

function xiyou_dungeon_progress($playerId, array $definition, array $savedRun)
{
    $mask = (int) $savedRun['boss_mask'];
    $progress = array();
    foreach ($definition['bosses'] as $index => $boss) {
        $progress[$boss] = ($mask & (1 << $index)) ? 1 : 0;
    }
    return $progress;
}

function xiyou_dungeon_query($connection, $sql)
{
    $result = mysql_query($sql, $connection);
    if ($result === false) {
        throw new RuntimeException(mysql_error($connection));
    }
    return $result;
}

function xiyou_dungeon_initial_run($connection, $playerId, $dungeonId)
{
    $run = xiyou_dungeon_saved_run($connection, $playerId, $dungeonId);
    if (!$run) {
        $table = 'fb' . (int) $playerId;
        $dungeonId = (int) $dungeonId;
        $date = date('Y-m-d H:i:s', strtotime('-1 day'));
        xiyou_dungeon_query($connection, "INSERT INTO $table (id,fb,wc,cs,boss_mask) VALUES ($dungeonId,'$date',3,0,0)");
        $run = array('fb' => $date, 'wc' => 3, 'cs' => 0, 'boss_mask' => 0);
    }
    return $run;
}

function xiyou_dungeon_write_cache($playerId, array $definition, array $run)
{
    $path = __DIR__ . '/../ache/' . (int) $playerId . '/' . $definition['family'] . '_fb.ini';
    if (!is_file($path) && file_put_contents($path, '[玩家副本]', LOCK_EX) === false) {
        throw new RuntimeException('副本缓存创建失败');
    }
    $cache = new iniFile($path);
    $section = array('初始' => 123, '激活时间' => $run['fb'], '完成情况' => (int) $run['wc'], '重置次数' => (int) $run['cs']);
    for ($index = 0; $index < 9; $index++) {
        $section['怪物' . ($index + 1)] = ((int) $run['boss_mask'] & (1 << $index)) ? 2 : 1;
    }
    if ($cache->getCategory($definition['id']) != $section) {
        $cache->updItem($definition['id'], $section);
    }
    return $cache;
}

function xiyou_dungeon_boss_objective($npcId)
{
    static $bosses;
    if ($bosses === null) {
        $bosses = array();
        $catalog = require __DIR__ . '/boss_catalog.php';
        foreach ($catalog as $dungeonId => $ids) {
            foreach ($ids as $index => $id) {
                $bosses[$id] = array('dungeon' => $dungeonId, 'bit' => 1 << $index);
            }
        }
    }
    $npcId = (int) $npcId;
    return isset($bosses[$npcId]) ? $bosses[$npcId] : null;
}

function xiyou_dungeon_record_boss($connection, $playerId, array $objective)
{
    $dungeonId = $objective['dungeon'];
    $run = xiyou_dungeon_saved_run($connection, $playerId, $dungeonId);
    if (!$run || (int) $run['wc'] !== 1) {
        return;
    }
    $table = 'fb' . (int) $playerId;
    $bit = $objective['bit'];
    xiyou_dungeon_query($connection, "UPDATE $table SET boss_mask=boss_mask | $bit WHERE id=$dungeonId AND wc=1");
    $run = xiyou_dungeon_saved_run($connection, $playerId, $dungeonId);
    xiyou_dungeon_write_cache($playerId, xiyou_dungeon_definition($dungeonId), $run);
}

function xiyou_dungeon_begin($connection, $playerId, $dungeonId, $reset = false)
{
    require_once __DIR__ . '/../wp/socket_gem.php';
    $definition = xiyou_dungeon_definition($dungeonId);
    $dungeonId = (int) $dungeonId;
    $playerId = (int) $playerId;
    if (!$definition || ($reset && $dungeonId > 30)) {
        return '没有找到对应的副本。';
    }
    xiyou_dungeon_initial_run($connection, $playerId, $dungeonId);
    $table = 'fb' . $playerId;
    $quests = 'yxrw' . $playerId;
    $bag = 'wp' . $playerId;
    $locks = "$table WRITE,$quests WRITE" . ($reset ? ",$bag WRITE,all_zt READ" : '');
    xiyou_dungeon_query($connection, 'LOCK TABLES ' . $locks);
    try {
        $run = xiyou_dungeon_saved_run($connection, $playerId, $dungeonId);
        $today = date('Y-m-d');
        $sameDay = substr($run['fb'], 0, 10) === $today;
        $state = (int) $run['wc'];
        if ($state === 1) {
            return '该副本已经激活，请先完成击杀任务并领取奖励。';
        }
        $ticketChange = null;
        $count = 0;
        if ($reset) {
            if ($state !== 2 || !$sameDay) {
                return '请在领取今日副本奖励后使用重置令。';
            }
            $status = mysql_fetch_assoc(xiyou_dungeon_query($connection, "SELECT vip FROM all_zt WHERE wjid=$playerId"));
            $vip = $status ? (int) $status['vip'] : 0;
            $limit = $vip >= 6 ? 3 : ($vip >= 4 ? 2 : ($vip >= 1 ? 1 : 0));
            $count = (int) $run['cs'] + 1;
            if ($count > $limit) {
                return '今日副本重置次数已达上限。';
            }
            $rows = xiyou_gem_recipe_rows($connection, $bag, 'wpid=409 AND wpfl=4', 'id,wpid,wpsl,wpfl');
            $stock = xiyou_gem_recipe_stock($rows);
            if ($stock < 1 || $stock - 1 > 2147483647) {
                return '背包中缺少可用的副本重置令。';
            }
            $ticketChange = array('table' => $bag, 'where' => 'wpid=409 AND wpfl=4', 'before' => $rows,
                'after' => $stock > 1 ? array(array('id' => (int) $rows[0]['id'], 'wpid' => 409, 'wpsl' => $stock - 1, 'wpfl' => 4)) : array());
        } elseif ($state !== 3 && ($state !== 2 || $sameDay)) {
            return '该副本今日已经完成。';
        }
        $name = $definition['name'] . '【' . $definition['difficulty'] . '】';
        $name = mysql_real_escape_string($name, $connection);
        $existing = xiyou_dungeon_query($connection, "SELECT id FROM $quests WHERE rwid=$dungeonId AND rwfl=3");
        $inserted = null;
        $ticketTouched = false;
        $now = date('Y-m-d H:i:s');
        xiyou_gem_invalidate_inventory($playerId, $reset ? array('yxrw.ini', 'sc.ini', 'bbrl.ini') : array('yxrw.ini'));
        try {
            if ($ticketChange) {
                $ticketTouched = true;
                xiyou_gem_recipe_replace_rows($connection, $ticketChange, 'after');
            }
            if (mysql_num_rows($existing) === 0) {
                $maximum = mysql_fetch_row(xiyou_dungeon_query($connection, "SELECT COALESCE(MAX(id),0) FROM $quests"));
                if ((int) $maximum[0] >= 2147483647) {
                    throw new RuntimeException('任务编号已达上限');
                }
                $questId = max(0, (int) $maximum[0]) + 1;
                xiyou_dungeon_query($connection, "INSERT INTO $quests (id,rwid,rwbl,rwmz,ysg,yisg,rwfl)
                    VALUES ($questId,$dungeonId,0,'$name',0,0,3)");
                $inserted = $questId;
            }
            xiyou_dungeon_query($connection, "UPDATE $table SET fb='$now',wc=1,cs=$count,boss_mask=0 WHERE id=$dungeonId AND wc=$state");
            if (mysql_affected_rows($connection) !== 1) {
                throw new RuntimeException('副本状态已变化');
            }
        } catch (Exception $error) {
            if ($inserted !== null) {
                xiyou_dungeon_query($connection, "DELETE FROM $quests WHERE id=$inserted AND rwid=$dungeonId AND rwfl=3");
            }
            if ($ticketTouched) {
                xiyou_gem_recipe_replace_rows($connection, $ticketChange, 'before');
            }
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    try {
        xiyou_dungeon_write_cache($playerId, $definition, array('fb' => $now, 'wc' => 1, 'cs' => $count, 'boss_mask' => 0));
    } catch (Exception $error) {
        error_log($error->getMessage());
    }
    return null;
}
