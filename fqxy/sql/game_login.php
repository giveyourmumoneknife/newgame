<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/locks.php';

function xiyou_game_session($communityId, $token, $zone)
{
    if (!is_scalar($zone) || !in_array((string) $zone, array('1', '2', '3', '4'), true)) {
        return null;
    }
    $communityConnection = xiyou_database('xxjyuser');
    $account = xiyou_community_validate($communityId, $token, $communityConnection);
    mysql_close($communityConnection);
    if (!$account) {
        return null;
    }

    $conn = xiyou_database('xyy');
    $mapping = (int) $communityId . '_' . (int) $zone;
    $hash = mysql_real_escape_string($account['password'], $conn);
    $locked = mysql_fetch_row(mysql_query("SELECT GET_LOCK('xiyou:game-registration', 10)", $conn));
    if (!$locked || (int) $locked[0] !== 1) {
        mysql_close($conn);
        throw new RuntimeException('角色初始化服务繁忙，请稍后重试');
    }
    try {
        $result = mysql_query("SELECT uid FROM o_user_list WHERE sqid='$mapping'", $conn);
        if (!$result) {
            throw new RuntimeException(mysql_error($conn));
        }
        $existing = mysql_fetch_assoc($result);
        if ($existing) {
            $uid = (int) $existing['uid'];
            if (!mysql_query("UPDATE o_user_list SET password='$hash' WHERE uid=$uid", $conn)) {
                throw new RuntimeException(mysql_error($conn));
            }
        } else {
            $row = mysql_fetch_row(mysql_query('SELECT COALESCE(MAX(uid), 1) FROM o_user_list', $conn));
            $uid = max(2, (int) $row[0] + 1);
            $date = date('Y,n,j,G,i,s');
            if (!mysql_query("INSERT INTO o_user_list (uid,sqid,m_id,password,n,y,r,s,f,m)
                              VALUES ($uid,'$mapping','0','$hash',$date)", $conn)) {
                throw new RuntimeException(mysql_error($conn));
            }
        }
        $mysql002 = $uid + 10000000;
        // The initializer is idempotent so an interrupted first login can be retried.
        require __DIR__ . '/../xxsql/xxsql.php';
    } finally {
        mysql_query("SELECT RELEASE_LOCK('xiyou:game-registration')", $conn);
        mysql_close($conn);
    }

    $directory = __DIR__ . '/../ache/' . $mysql002;
    if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
        throw new RuntimeException('无法创建角色存档目录');
    }
    $requestLock = xiyou_lock($directory . '/request_lock.txt');
    if (!$requestLock) {
        throw new RuntimeException('角色正在处理请求，请稍后重试');
    }
    try {
        $file = $directory . '/user.ini';
        $newGame = !is_file($file);
        if ($newGame) {
            file_put_contents($file, '[' . $mysql002 . ']', LOCK_EX);
        }
        $ini = new iniFile($file);
        $sid = xiyou_random_token();
        $ini->updItem('验证信息', array(
            '玩家id' => $mysql002, '玩家验证' => $mysql002, '玩家游戏码' => $sid,
            '社区账号' => (int) $communityId, '凭据版本' => hash('sha256', $account['password']),
            'cmid值' => 0, 'xcmid值' => 1, 'dcmid值' => 1,
            '年' => date('Y'), '月' => date('m'), '日' => date('d'),
            '时' => date('H'), '分' => date('i'), '秒' => date('s')
        ));
        if ($newGame || !$ini->getCategory('地图坐标')) {
            $ini->updItem('地图坐标', array('x' => 0, 'y' => 0));
        }
        $ini->updItem('最后页面id', array('页面id' => 0, 'npcid' => 0));
        $ini->delCategory('超链接值');
        $ini->delCategory('超链接npc值');
        $ini->addItem('超链接值', array(1 => 1));
        $ini->addItem('超链接npc值', array(1 => 0));
        // A fresh login can enter immediately.
        $refreshFile = $directory . '/sjyz.ini';
        if (is_file($refreshFile)) {
            $refresh = new iniFile($refreshFile);
            $refresh->updItem('毫秒时间', array('时间' => 0));
        }
    } finally {
        xiyou_unlock($requestLock);
    }
    return array('uid' => $mysql002, 'sid' => $sid);
}

function xiyou_render_game_login($communityId, $token, $zone)
{
    try {
        $game = xiyou_game_session($communityId, $token, $zone);
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '<p>角色初始化失败，请稍后重试。</p>';
        return;
    }
    if (!$game) {
        echo '<p>当前验证信息失效，请<a href="/xxjy/login.php">重新登录</a>。</p>';
        return;
    }
    $url = '/fqxy/xy.php?uid=' . $game['uid'] . '&amp;cmd=1&amp;sid=' . $game['sid'];
    echo '<p>小轩西游</p><p>请妥善保存游戏书签。</p><p><a href="' . $url . '">【开启游戏之旅】</a></p>';
}
