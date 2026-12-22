<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Common.php';
$data = explode('|', file_get_contents('php://input'));
if (count($data) !== 4 || $data[2] !== config_item('host')) {
    http_response_code(403);
    exit('身份验证失败');
}
$conn = xiyou_database('xxjyuser');
$valid = xiyou_community_validate($data[0], $data[1], $conn);
mysql_close($conn);
if (!$valid) {
    http_response_code(403);
    exit('身份验证失败');
}
echo '2';
