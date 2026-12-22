<?php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../class/iniclass.php';

function xiyou_password_matches($password, $hash)
{
    if (!is_string($password) || !is_string($hash) || $hash === '') {
        return false;
    }
    if (preg_match('/^[a-f0-9]{32}$/D', $hash)) {
        return hash_equals($hash, md5($password . 'ALL_PS'));
    }
    return password_verify($password, $hash);
}

function xiyou_valid_account_text($value)
{
    return is_string($value) && preg_match('/^[\w.-]{6,12}$/D', $value);
}

function xiyou_valid_player_id($id)
{
    return is_scalar($id) && preg_match('/^[0-9]{8,10}$/D', (string) $id)
        && (float) $id > 10000000 && (float) $id <= 2147483647;
}

function xiyou_random_token()
{
    if (function_exists('openssl_random_pseudo_bytes')) {
        $bytes = openssl_random_pseudo_bytes(32, $strong);
        if ($bytes !== false && $strong) {
            return bin2hex($bytes);
        }
    }
    if (function_exists('mcrypt_create_iv')) {
        $bytes = mcrypt_create_iv(32, MCRYPT_DEV_URANDOM);
        if ($bytes !== false) {
            return bin2hex($bytes);
        }
    }
    throw new RuntimeException('无法生成安全的登录凭证');
}

function xiyou_community_account($playerId, $connection)
{
    if (!xiyou_valid_player_id($playerId)) {
        return null;
    }
    $uid = (int) $playerId - 10000000;
    $result = mysql_query("SELECT uid, password, name FROM o_user_list WHERE uid=$uid", $connection);
    return $result ? mysql_fetch_assoc($result) : null;
}

function xiyou_community_cache_path($playerId)
{
    return __DIR__ . '/../ache/' . (int) $playerId . '/user.ini';
}

function xiyou_community_login($account)
{
    $playerId = (int) $account['uid'] + 10000000;
    $file = xiyou_community_cache_path($playerId);
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0777, true);
    }
    if (!is_file($file)) {
        file_put_contents($file, '[验证信息]', LOCK_EX);
    }
    $token = xiyou_random_token();
    $cache = new iniFile($file);
    $cache->updItem('验证信息', array(
        '玩家id' => $playerId,
        '玩家验证' => $token,
        '玩家昵称' => $account['name'],
        '凭据版本' => hash('sha256', $account['password'])
    ));
    return $token;
}

function xiyou_community_validate($playerId, $token, $connection)
{
    if (!xiyou_valid_player_id($playerId) || !is_string($token) || !preg_match('/^[a-f0-9]{32,64}$/D', $token)) {
        return null;
    }
    $account = xiyou_community_account($playerId, $connection);
    if (!$account || $account['password'] === '') {
        return null;
    }
    $file = xiyou_community_cache_path($playerId);
    if (!is_file($file)) {
        return null;
    }
    $cache = new iniFile($file);
    $cachedId = $cache->getItem('验证信息', '玩家id');
    $cachedToken = $cache->getItem('验证信息', '玩家验证');
    $version = $cache->getItem('验证信息', '凭据版本');
    if ((int) $cachedId !== (int) $playerId || !is_string($cachedToken) || !hash_equals($cachedToken, $token)) {
        return null;
    }
    // Existing bookmarks used the password hash directly. Validate it against the current account.
    if ($version === null || $version === '') {
        if (!hash_equals($account['password'], $token)) {
            return null;
        }
    } elseif (!hash_equals(hash('sha256', $account['password']), $version)) {
        return null;
    }
    return $account;
}

function xiyou_update_password(array $form, $recovery)
{
    $username = isset($form['zc1']) ? $form['zc1'] : '';
    $proofField = $recovery ? 'zc4' : 'zc2';
    $passwordField = $recovery ? 'zc2' : 'zc3';
    $confirmField = $recovery ? 'zc3' : 'zc4';
    $proof = isset($form[$proofField]) ? $form[$proofField] : '';
    $password = isset($form[$passwordField]) ? $form[$passwordField] : '';
    $confirmation = isset($form[$confirmField]) ? $form[$confirmField] : '';
    if (!is_string($username) || $username === '' || !is_string($proof) || $proof === '') {
        return '请输入账号和验证信息';
    }
    if (!xiyou_valid_account_text($password)) {
        return '新密码必须为6-12位字母、数字或允许的符号';
    }
    if ($password !== $confirmation) {
        return '两次新密码不一致';
    }
    $conn = xiyou_database('xxjyuser');
    try {
        $escaped = mysql_real_escape_string($username, $conn);
        $result = mysql_query("SELECT uid,password,aqm FROM o_user_list WHERE username='$escaped'", $conn);
        if (!$result) {
            throw new RuntimeException(mysql_error($conn));
        }
        $account = mysql_fetch_assoc($result);
        if (!$account || !xiyou_password_matches($proof, $account[$recovery ? 'aqm' : 'password'])) {
            return $recovery ? '账号或安全码不正确' : '账号或原密码不正确';
        }
        if ($recovery && xiyou_password_matches('12345678', $account['aqm'])) {
            return '旧版默认安全码无法用于找回密码，请使用原密码修改';
        }
        $uid = (int) $account['uid'];
        $previous = mysql_real_escape_string($account['password'], $conn);
        $hash = mysql_real_escape_string(password_hash($password, PASSWORD_BCRYPT), $conn);
        if (!mysql_query("UPDATE o_user_list SET password='$hash',ma='$hash' WHERE uid=$uid AND BINARY password='$previous'", $conn)) {
            throw new RuntimeException(mysql_error($conn));
        }
        if (mysql_affected_rows($conn) !== 1) {
            return '账号密码已变更，请重新验证';
        }
        // Community and game sessions check the current credential version on each request.
        return '';
    } finally {
        mysql_close($conn);
    }
}
