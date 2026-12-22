<?php

function xiyou_database($database)
{
    $override = getenv($database === 'xyy' ? 'XIYOU_GAME_DB' : 'XIYOU_COMMUNITY_DB');
    if ($override !== false && $override !== '') {
        $database = $override;
    }
    $host = getenv('XIYOU_DB_HOST');
    $user = getenv('XIYOU_DB_USER');
    $password = getenv('XIYOU_DB_PASSWORD');
    $connection = @mysql_connect(
        $host === false ? '127.0.0.1' : $host,
        $user === false ? 'root' : $user,
        $password === false ? ($host === false ? 'root' : '') : $password,
        true
    );
    if (!$connection || !mysql_select_db($database, $connection) || !mysql_set_charset('utf8', $connection)) {
        throw new RuntimeException('数据库连接失败');
    }
    return $connection;
}
