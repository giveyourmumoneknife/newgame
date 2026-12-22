<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/gm_auth.php';

$input = json_decode(stream_get_contents(STDIN), true);
$username = isset($input['username']) ? $input['username'] : null;
$password = isset($input['password']) ? $input['password'] : null;
if (!is_string($username) || !preg_match('/^[a-zA-Z0-9_.-]{3,32}$/D', $username)
    || !is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Use a 3-32 character GM account name and an 8-72 byte password.\n");
    exit(1);
}

try {
    $connection = xiyou_database('xxjyuser');
    try {
        $column = xiyou_gm_account_column($connection);
        $username = mysql_real_escape_string($username, $connection);
        $hash = password_hash($password, PASSWORD_BCRYPT);
        if ($hash === false) {
            throw new RuntimeException('Could not hash the GM password.');
        }
        $hash = mysql_real_escape_string($hash, $connection);
        if (!mysql_query('LOCK TABLES gmuser WRITE', $connection)) {
            throw new RuntimeException('Could not lock the GM account table.');
        }
        try {
            $result = mysql_query("SELECT uid FROM gmuser WHERE $column='$username'", $connection);
            if (!$result) {
                throw new RuntimeException('Could not read GM accounts.');
            }
            if (mysql_num_rows($result) !== 0) {
                throw new RuntimeException('This GM account already exists.');
            }
            $sql = $column === 'username'
                ? "INSERT INTO gmuser (username,name,password) VALUES ('$username','$username','$hash')"
                : "INSERT INTO gmuser (name,password) VALUES ('$username','$hash')";
            if (!mysql_query($sql, $connection)) {
                throw new RuntimeException('Could not create the GM account.');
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
echo "GM account created. Login at http://127.0.0.1:8080/admin/login.php\n";
