<?php

function xiyou_area_portal($command, $map, $room)
{
    // Existing destinations whose local map entrances were placeholders.
    $routes = array(
        203 => array(0, 6, 1, 128),      // 东海渔村码头 -> 长安青石路
        204 => array(27, 18, 81, 0),     // 灵感室 -> 通天水府
        205 => array(81, 0, 27, 18),
        206 => array(1, 109, 35, 12),    // 嘉峪关 -> 双叉岭
        207 => array(35, 12, 1, 109),
        208 => array(29, 16, 59, 12),    // 祭赛国西门 -> 荆棘岭
        209 => array(59, 12, 29, 16),
        210 => array(1, 128, 0, 6)
    );
    $command = (int) $command;
    if (!isset($routes[$command])) {
        return null;
    }
    $route = $routes[$command];
    if ((int) $map !== $route[0] || (int) $room !== $route[1]) {
        return null;
    }
    return array('x' => $route[2], 'y' => $route[3]);
}
