<?php
require_once __DIR__ . '/house.php';
require_once __DIR__ . '/../wp/socket_gem.php';

function xiyou_gem_workbench_recipes()
{
    $recipes = array();
    $groups = array(
        22 => array('targets' => array(12, 1, 2, 11), 'materials' => array(22, 24, 26), 'quantity' => 5, 'silver' => '1000000'),
        23 => array('targets' => array(16, 5, 6, 15), 'materials' => array(31, 33, 35), 'quantity' => 10, 'silver' => '2000000'),
        24 => array('targets' => array(20, 9, 10, 19), 'materials' => array(40, 42, 44), 'quantity' => 40, 'silver' => '8000000')
    );
    foreach ($groups as $bench => $group) {
        $materials = array();
        foreach ($group['materials'] as $itemId) {
            $materials[] = array('id' => $itemId, 'category' => 2, 'quantity' => $group['quantity']);
        }
        foreach ($group['targets'] as $target) {
            $recipes[$target] = array('bench' => $bench, 'target' => $target, 'source' => 0,
                'silver' => $group['silver'], 'materials' => $materials);
        }
    }
    return $recipes;
}

function xiyou_gem_workbench_available($connection, $playerId, $bench)
{
    $type = xiyou_furniture_type($bench);
    if (!in_array((int) $bench, array(22, 23, 24), true) || !xiyou_gem_location($playerId, 70 + $type, 8)) {
        return false;
    }
    $ownerId = (int) $playerId;
    $visitFile = __DIR__ . '/../ache/' . $ownerId . '/fz.ini';
    if (is_file($visitFile)) {
        $visit = new iniFile($visitFile);
        $host = (int) $visit->getItem('所处房间人id', '初始');
        if ($host !== 123) {
            $ownerId = $host;
        }
    }
    if (!xiyou_valid_player_id($ownerId)) {
        return false;
    }
    $house = xiyou_owned_house($connection, $ownerId);
    if (!$house || (int) $house['fzfl'] !== $type) {
        return false;
    }
    $furniture = xiyou_house_furniture($connection, $ownerId, $bench);
    return $furniture && (int) $furniture['jjbf'] === 2 && (int) $furniture['jjdj'] > 0;
}
