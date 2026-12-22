<?php
require_once __DIR__ . '/auth.php';

function xiyou_gm_account_column($connection)
{
    $result = mysql_query("SHOW COLUMNS FROM gmuser LIKE 'username'", $connection);
    if (!$result) {
        throw new RuntimeException('无法读取GM账号表');
    }
    // The original database stores the login name in name.
    return mysql_num_rows($result) ? 'username' : 'name';
}

function xiyou_gm_start_session()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('XIYOUGM');
        ini_set('session.use_strict_mode', '1');
        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(0, '/', '', $https, true);
        if (!session_start()) {
            throw new RuntimeException('无法初始化GM登录会话');
        }
    }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
}

function xiyou_gm_login($username, $password)
{
    if (!is_string($username) || $username === '' || !is_string($password) || $password === '') {
        return false;
    }
    $connection = xiyou_database('xxjyuser');
    try {
        $column = xiyou_gm_account_column($connection);
        $username = mysql_real_escape_string($username, $connection);
        $result = mysql_query("SELECT uid,name,password FROM gmuser WHERE $column='$username'", $connection);
        if (!$result || mysql_num_rows($result) !== 1) {
            return false;
        }
        $account = mysql_fetch_assoc($result);
        if (!xiyou_password_matches($password, $account['password'])) {
            return false;
        }
    } finally {
        mysql_close($connection);
    }
    xiyou_gm_start_session();
    session_regenerate_id(true);
    $_SESSION['gm'] = array(
        'uid' => (int) $account['uid'],
        'version' => hash('sha256', $account['password']),
        'token' => xiyou_random_token()
    );
    session_write_close();
    return true;
}

function xiyou_gm_require_login($requireToken = true)
{
    xiyou_gm_start_session();
    $session = isset($_SESSION['gm']) ? $_SESSION['gm'] : null;
    session_write_close();
    if (!is_array($session) || empty($session['uid']) || empty($session['version']) || empty($session['token'])) {
        header('Location: /admin/login.php');
        exit;
    }
    $connection = xiyou_database('xxjyuser');
    try {
        $uid = (int) $session['uid'];
        $result = mysql_query("SELECT uid,name,password FROM gmuser WHERE uid=$uid", $connection);
        $account = $result ? mysql_fetch_assoc($result) : null;
    } finally {
        mysql_close($connection);
    }
    if (!$account || !hash_equals(hash('sha256', $account['password']), $session['version'])) {
        header('Location: /admin/login.php');
        exit;
    }
    if ($requireToken && (!isset($_GET['pass']) || !is_string($_GET['pass']) || !hash_equals($session['token'], $_GET['pass']))) {
        http_response_code(403);
        exit('GM操作凭证已失效，请<a href="/admin/index.php">返回GM管理平台</a>。');
    }
    unset($account['password']);
    $account['token'] = $session['token'];
    return $account;
}
