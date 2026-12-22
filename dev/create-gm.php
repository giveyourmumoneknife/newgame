<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/gm_auth.php';

$input = json_decode(stream_get_contents(STDIN), true);
$username = isset($input['username']) ? $input['username'] : null;
$password = isset($input['password']) ? $input['password'] : null;
if (!is_string($username) || !preg_match('/^[a-zA-Z0-9_.-]{3,32}$/D', $username)) {
    fwrite(STDERR, "GM账号格式错误，请输入3-32位字母、数字、点、下划线或连字符。\n");
    exit(1);
}
if (!is_string($password) || $password === '' || strlen($password) > 72 || strpos($password, "\0") !== false) {
    fwrite(STDERR, "GM密码不能为空，UTF-8编码后的长度不得超过72字节。\n");
    exit(1);
}

try {
    $connection = xiyou_database('xxjyuser');
    try {
        $column = xiyou_gm_account_column($connection);
        $username = mysql_real_escape_string($username, $connection);
        $hash = password_hash($password, PASSWORD_BCRYPT);
        if ($hash === false) {
            throw new RuntimeException('无法加密GM密码。');
        }
        $hash = mysql_real_escape_string($hash, $connection);
        if (!mysql_query('LOCK TABLES gmuser WRITE', $connection)) {
            throw new RuntimeException('无法锁定GM账号表。');
        }
        try {
            $result = mysql_query("SELECT uid FROM gmuser WHERE $column='$username'", $connection);
            if (!$result) {
                throw new RuntimeException('无法读取GM账号表。');
            }
            if (mysql_num_rows($result) !== 0) {
                throw new RuntimeException('该GM账号已经存在，请使用其他账号名。');
            }
            $sql = $column === 'username'
                ? "INSERT INTO gmuser (username,name,password) VALUES ('$username','$username','$hash')"
                : "INSERT INTO gmuser (name,password) VALUES ('$username','$hash')";
            if (!mysql_query($sql, $connection)) {
                throw new RuntimeException('写入GM账号失败。');
            }
        } finally {
            mysql_query('UNLOCK TABLES', $connection);
        }
    } finally {
        mysql_close($connection);
    }
} catch (Exception $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
echo "GM账号创建成功，登录地址：http://127.0.0.1:8080/admin/login.php\n";
