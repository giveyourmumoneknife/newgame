<?php
require_once __DIR__ . '/config/auth.php';
$target = '/xxjy/index.php';
if (isset($_GET['wjid'], $_GET['pass']) && xiyou_valid_player_id($_GET['wjid']) && is_string($_GET['pass'])) {
    $target .= '?wjid=' . (int) $_GET['wjid'] . '&pass=' . rawurlencode($_GET['pass']);
}
header('Location: ' . $target);
exit;
