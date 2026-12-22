<?php
require_once __DIR__ . '/game_login.php';
$data = explode('|', file_get_contents('php://input'));
if (count($data) !== 4 || $data[0] !== '2') {
    http_response_code(403);
    exit('身份验证失败');
}
xiyou_render_game_login($data[1], $data[2], $data[3]);
