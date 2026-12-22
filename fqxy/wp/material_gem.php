<?php
require_once __DIR__ . '/inventory_weight.php';

function xiyou_material_gem_name($itemId)
{
    $itemId = (int) $itemId;
    if ($itemId < 22 || $itemId > 75) {
        return null;
    }
    $families = array('红宝石', '红水晶', '蓝宝石', '蓝水晶', '黄宝石', '黄水晶', '金刚石', '佛印石', '玄武石');
    $levels = array('一', '二', '三', '四', '五', '六');
    $offset = $itemId - 22;
    return $families[$offset % 9] . $levels[(int) floor($offset / 9)];
}

function xiyou_material_gem_group($group)
{
    $group = (int) $group;
    if ($group < 1 || $group > 10) {
        return array();
    }
    $first = 22 + (int) floor(($group - 1) / 2) * 9;
    return $group % 2 === 1 ? range($first, $first + 5) : range($first + 6, $first + 8);
}

function xiyou_gem_query($connection, $query)
{
    $result = mysql_query($query, $connection);
    if ($result === false) {
        throw new RuntimeException(mysql_error($connection));
    }
    return $result;
}

function xiyou_material_gem_rows($connection, $playerId)
{
    $table = 'wp' . (int) $playerId;
    $result = xiyou_gem_query($connection, "SELECT id,wpid,wpsl,wpfl FROM $table WHERE wpfl=2 AND wpid BETWEEN 22 AND 75 ORDER BY id");
    $rows = array();
    while ($row = mysql_fetch_assoc($result)) {
        $rows[(int) $row['wpid']][] = $row;
    }
    return $rows;
}

function xiyou_material_gem_quantities(array $rows)
{
    $stock = array();
    foreach ($rows as $itemId => $stacks) {
        $stock[$itemId] = 0;
        foreach ($stacks as $stack) {
            $stock[$itemId] += max(0, (int) $stack['wpsl']);
        }
    }
    return $stock;
}

function xiyou_material_gem_plan(array $stock, array $sources, $mode, $quantity = null)
{
    if ($mode !== 'upgrade' && $mode !== 'decompose') {
        return array();
    }
    $plan = array();
    $required = $mode === 'upgrade' ? 5 : 1;
    $produced = $mode === 'upgrade' ? 1 : 4;
    foreach ($sources as $source) {
        $source = (int) $source;
        $target = $source + ($mode === 'upgrade' ? 9 : -9);
        if (!xiyou_material_gem_name($source) || !xiyou_material_gem_name($target)) {
            continue;
        }
        $available = isset($stock[$source]) ? $stock[$source] : 0;
        $maximum = (int) floor($available / $required);
        $units = $quantity === null ? $maximum : (int) $quantity;
        if ($units > 0 && $units <= $maximum) {
            $plan[] = array('source' => $source, 'target' => $target, 'spent' => $units * $required, 'received' => $units * $produced);
        }
    }
    return $plan;
}

function xiyou_material_gem_plan_signature(array $plan)
{
    return hash('sha256', json_encode($plan));
}

function xiyou_gem_invalidate_inventory($playerId, array $files)
{
    $directory = __DIR__ . '/../ache/' . (int) $playerId;
    foreach ($files as $name) {
        $path = $directory . '/' . $name;
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException('无法更新宝石背包缓存');
        }
    }
}

function xiyou_material_gem_apply($connection, $playerId, array $sources, $mode, $quantity = null, $signature = null)
{
    $playerId = (int) $playerId;
    $bag = 'wp' . $playerId;
    $other = 'qt' . $playerId;
    $equipment = 'zb' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$other READ,$equipment READ,all_zt READ");
    try {
        $rows = xiyou_material_gem_rows($connection, $playerId);
        $stock = xiyou_material_gem_quantities($rows);
        $plan = xiyou_material_gem_plan($stock, $sources, $mode, $quantity);
        if (!$plan || ($signature !== null && !hash_equals(xiyou_material_gem_plan_signature($plan), $signature))) {
            return array('error' => '宝石数量不足或背包内容已变化，请重新确认。');
        }
        $deltas = array();
        $weightChange = 0;
        foreach ($plan as $conversion) {
            $source = $conversion['source'];
            $target = $conversion['target'];
            $deltas[$source] = (isset($deltas[$source]) ? $deltas[$source] : 0) - $conversion['spent'];
            $deltas[$target] = (isset($deltas[$target]) ? $deltas[$target] : 0) + $conversion['received'];
            // All 54 material gems have a weight of one in wpxx01.php.
            $weightChange += $conversion['received'] - $conversion['spent'];
        }
        $final = array();
        foreach ($deltas as $itemId => $delta) {
            $final[$itemId] = (isset($stock[$itemId]) ? $stock[$itemId] : 0) + $delta;
            if ($final[$itemId] < 0 || $final[$itemId] > 2147483647) {
                return array('error' => '宝石数量超出可保存范围。');
            }
        }
        if ($weightChange > 0) {
            $capacity = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT bbrl FROM all_zt WHERE wjid=$playerId"));
            if (!$capacity || xiyou_inventory_weight($playerId, $connection) + $weightChange > (int) $capacity['bbrl']) {
                return array('error' => '背包负重不足，请减少分解份数。');
            }
        }

        $maximum = mysql_fetch_row(xiyou_gem_query($connection, "SELECT COALESCE(MAX(id),0) FROM $bag"));
        $nextId = (int) $maximum[0];
        // Rebuild these files from the saved inventory on the next read, even if a write fails.
        xiyou_gem_invalidate_inventory($playerId, array('cl.ini', 'bbrl.ini'));
        $changed = array();
        try {
            foreach ($final as $itemId => $amount) {
                $before = isset($rows[$itemId]) ? $rows[$itemId] : array();
                $changed[$itemId] = $before;
                xiyou_gem_query($connection, "DELETE FROM $bag WHERE wpid=$itemId AND wpfl=2");
                if ($amount > 0) {
                    $stackId = $before ? (int) $before[0]['id'] : ++$nextId;
                    xiyou_gem_query($connection, "INSERT INTO $bag (id,wpid,wpsl,wpfl) VALUES ($stackId,$itemId,$amount,2)");
                }
            }
        } catch (Exception $error) {
            // Restore every touched stack if a later write fails on a legacy MyISAM table.
            foreach ($changed as $itemId => $before) {
                xiyou_gem_query($connection, "DELETE FROM $bag WHERE wpid=$itemId AND wpfl=2");
                foreach ($before as $stack) {
                    $stackId = (int) $stack['id'];
                    $amount = (int) $stack['wpsl'];
                    xiyou_gem_query($connection, "INSERT INTO $bag (id,wpid,wpsl,wpfl) VALUES ($stackId,$itemId,$amount,2)");
                }
            }
            throw $error;
        }
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return array('plan' => $plan);
}

function xiyou_gem_location($playerId, $x, $y)
{
    $file = __DIR__ . '/../ache/' . (int) $playerId . '/user.ini';
    if (!is_file($file)) {
        return false;
    }
    $user = new iniFile($file);
    return (int) $user->getItem('地图坐标', 'x') === $x && (int) $user->getItem('地图坐标', 'y') === $y;
}
