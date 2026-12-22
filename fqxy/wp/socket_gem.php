<?php
require_once __DIR__ . '/material_gem.php';

function xiyou_socket_gem_name($id)
{
    $bsid = (int) $id;
    include __DIR__ . '/zbbs.php';
    return $bsmz;
}

function xiyou_socket_gem_upgrade_recipes()
{
    $recipes = array();
    foreach (array(20, 9, 10, 19) as $index => $source) {
        $recipes[$index + 1] = array('target' => 25, 'source' => $source, 'silver' => '100000000', 'materials' => array());
    }
    $goldCosts = array(5, 15, 30, 50, 60, 100);
    foreach (array('500000000', '1500000000', '3000000000', '5000000000', '6000000000', '10000000000') as $index => $silver) {
        $materials = array(array('id' => 127, 'category' => 4, 'quantity' => $goldCosts[$index]));
        if ($index === 5) {
            $materials[] = array('id' => 939, 'category' => 2, 'quantity' => 20);
        }
        $recipes[$index + 5] = array('target' => 26 + $index, 'source' => 25 + $index, 'silver' => $silver, 'materials' => $materials);
    }
    return $recipes;
}

function xiyou_gem_recipe_material_name(array $material)
{
    $npcc = $material['id'];
    include __DIR__ . '/wpxx.php';
    return $wpmz;
}

function xiyou_gem_recipe_description(array $recipe)
{
    $parts = array();
    if ($recipe['source']) {
        $parts[] = xiyou_socket_gem_name($recipe['source']) . 'x5';
    }
    foreach ($recipe['materials'] as $material) {
        $parts[] = xiyou_gem_recipe_material_name($material) . 'x' . $material['quantity'];
    }
    $parts[] = $recipe['silver'] . '银两';
    return implode('，', $parts);
}

function xiyou_gem_recipe_rows($connection, $table, $where, $columns)
{
    $result = xiyou_gem_query($connection, "SELECT $columns FROM $table WHERE $where");
    $rows = array();
    while ($row = mysql_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function xiyou_gem_recipe_stock(array $rows)
{
    $quantity = 0;
    foreach ($rows as $row) {
        $quantity += max(0, (int) $row['wpsl']);
    }
    return $quantity;
}

function xiyou_craft_payment_snapshot($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $wallets = xiyou_gem_recipe_rows($connection, 'all_yl', "wjid=$playerId", 'bbyl');
    if (count($wallets) !== 1 || !preg_match('/^[0-9]+$/D', trim($wallets[0]['bbyl']))) {
        throw new RuntimeException('银两记录异常');
    }
    $silver = trim($wallets[0]['bbyl']);
    $changes = array();
    $missing = array();
    if (bccomp($silver, $recipe['silver'], 0) < 0) {
        $missing[] = '银两';
    }
    $invalidQuantity = false;
    foreach ($recipe['materials'] as $material) {
        $id = $material['id'];
        $category = $material['category'];
        $where = "wpid=$id AND wpfl=$category";
        $rows = xiyou_gem_recipe_rows($connection, 'wp' . $playerId, $where, 'id,wpid,wpsl,wpfl');
        $stock = xiyou_gem_recipe_stock($rows);
        if ($stock < $material['quantity']) {
            $missing[] = xiyou_gem_recipe_material_name($material);
        }
        $remaining = $stock - $material['quantity'];
        if ($remaining > 2147483647) {
            $invalidQuantity = true;
        }
        $after = $rows && $remaining > 0 ? array(array('id' => (int) $rows[0]['id'], 'wpid' => $id, 'wpsl' => $remaining, 'wpfl' => $category)) : array();
        $changes[] = array('table' => 'wp' . $playerId, 'where' => $where, 'before' => $rows, 'after' => $after);
    }
    return array('silver' => $silver, 'changes' => $changes, 'missing' => $missing, 'invalidQuantity' => $invalidQuantity);
}

function xiyou_gem_recipe_snapshot($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $snapshot = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    if ($recipe['source']) {
        $source = $recipe['source'];
        $rows = xiyou_gem_recipe_rows($connection, 'qt' . $playerId, "wpid=$source", 'wpid,wpsl');
        $stock = xiyou_gem_recipe_stock($rows);
        if ($stock < 5) {
            $snapshot['missing'][] = xiyou_socket_gem_name($source);
        }
        if ($stock - 5 > 2147483647) {
            $snapshot['invalidQuantity'] = true;
        }
        $snapshot['changes'][] = array('table' => 'qt' . $playerId, 'where' => "wpid=$source", 'before' => $rows,
            'after' => $stock > 5 ? array(array('wpid' => $source, 'wpsl' => $stock - 5)) : array());
    }
    $target = $recipe['target'];
    $rows = xiyou_gem_recipe_rows($connection, 'qt' . $playerId, "wpid=$target", 'wpid,wpsl');
    $stock = xiyou_gem_recipe_stock($rows);
    $snapshot['changes'][] = array('table' => 'qt' . $playerId, 'where' => "wpid=$target", 'before' => $rows,
        'after' => array(array('wpid' => $target, 'wpsl' => $stock + 1)));
    if ($stock + 1 > 2147483647) {
        $snapshot['invalidQuantity'] = true;
    }
    return $snapshot;
}

function xiyou_gem_recipe_replace_rows($connection, array $change, $key)
{
    $table = $change['table'];
    $where = $change['where'];
    xiyou_gem_query($connection, "DELETE FROM $table WHERE $where");
    foreach ($change[$key] as $row) {
        $columns = implode(',', array_keys($row));
        $values = implode(',', array_map('intval', array_values($row)));
        xiyou_gem_query($connection, "INSERT INTO $table ($columns) VALUES ($values)");
    }
}

// Call with the relevant table locks held. Restore old rows if any write fails.
function xiyou_craft_commit($connection, $playerId, array $snapshot, $silverCost, array $cacheFiles, $afterPayment = null)
{
    $oldSilver = $snapshot['silver'];
    $newSilver = bcsub($oldSilver, $silverCost, 0);
    xiyou_gem_invalidate_inventory($playerId, $cacheFiles);
    $changed = array();
    try {
        foreach ($snapshot['changes'] as $change) {
            $changed[] = $change;
            xiyou_gem_recipe_replace_rows($connection, $change, 'after');
        }
        if ($silverCost !== '0') {
            xiyou_gem_query($connection, "UPDATE all_yl SET bbyl='$newSilver' WHERE wjid=$playerId");
        }
        if ($afterPayment !== null) {
            $afterPayment();
        }
    } catch (Exception $error) {
        foreach (array_reverse($changed) as $change) {
            xiyou_gem_recipe_replace_rows($connection, $change, 'before');
        }
        if ($silverCost !== '0') {
            xiyou_gem_query($connection, "UPDATE all_yl SET bbyl='$oldSilver' WHERE wjid=$playerId");
        }
        throw $error;
    }
}

function xiyou_gem_recipe_apply($connection, $playerId, array $recipe)
{
    $playerId = (int) $playerId;
    $bag = 'wp' . $playerId;
    $gems = 'qt' . $playerId;
    xiyou_gem_query($connection, "LOCK TABLES $bag WRITE,$gems WRITE,all_yl WRITE");
    try {
        $snapshot = xiyou_gem_recipe_snapshot($connection, $playerId, $recipe);
        if ($snapshot['missing']) {
            return '材料不足：' . implode('、', $snapshot['missing']) . '。';
        }
        if ($snapshot['invalidQuantity']) {
            return '背包物品数量超出可保存范围。';
        }
        // All current recipes consume at least five items and produce one gem of weight one.
        xiyou_craft_commit($connection, $playerId, $snapshot, $recipe['silver'], array('cl.ini', 'qt.ini', 'sc.ini', 'yl.ini', 'bbrl.ini'));
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
