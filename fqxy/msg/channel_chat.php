<?php

function xiyou_chat_query($connection, $query)
{
    $result = mysql_query($query, $connection);
    if ($result === false) {
        throw new RuntimeException(mysql_error($connection));
    }
    return $result;
}

function xiyou_chat_storage($connection)
{
    xiyou_chat_query($connection, "CREATE TABLE IF NOT EXISTS all_channel_chat (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        channel VARCHAR(12) NOT NULL,
        scope_id VARCHAR(64) NOT NULL,
        sender_id INT NOT NULL,
        sender_name VARCHAR(64) NOT NULL,
        message VARCHAR(100) NOT NULL,
        sent_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY channel_history (channel, scope_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function xiyou_chat_mute($connection, $playerId)
{
    $playerId = (int) $playerId;
    $result = xiyou_chat_query($connection, "SELECT wjtime,utime,yj FROM all_user WHERE wjid=$playerId AND fl=1");
    while ($row = mysql_fetch_assoc($result)) {
        if ((int) $row['yj'] === 2) {
            return '你已被永久禁言。';
        }
        $start = strtotime($row['wjtime']);
        $remaining = $start === false ? 0 : $start + (int) $row['utime'] - time();
        if ($remaining > 0) {
            return '你正在禁言中，剩余' . $remaining . '秒。';
        }
    }
    return '';
}

function xiyou_chat_message($value)
{
    if (!is_string($value)) {
        return null;
    }
    $message = trim($value);
    if (!preg_match('/^[^\p{Cc}\x{10000}-\x{10FFFF}]{1,100}$/uD', $message)) {
        return null;
    }
    return $message;
}

function xiyou_chat_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function xiyou_country_chat_member($connection, $playerId)
{
    $playerId = (int) $playerId;
    $result = xiyou_chat_query($connection, "SELECT n.bpid,n.bpmz FROM all_zt AS p
        INNER JOIN all_bp AS n ON p.bpid=n.bpid
        WHERE p.wjid=$playerId AND p.bpid>0");
    return mysql_fetch_assoc($result);
}

function xiyou_country_chat_send($connection, $playerId, $countryId, $message)
{
    $playerId = (int) $playerId;
    $countryId = (int) $countryId;
    $escaped = mysql_real_escape_string($message, $connection);
    xiyou_chat_query($connection, "INSERT INTO all_channel_chat (channel,scope_id,sender_id,sender_name,message,sent_at)
        SELECT 'country','$countryId',p.wjid,p.username,'$escaped',NOW()
        FROM all_zt AS p INNER JOIN all_bp AS n ON p.bpid=n.bpid
        WHERE p.wjid=$playerId AND p.bpid=$countryId AND p.bpid>0");
    return mysql_affected_rows($connection) === 1;
}

function xiyou_country_chat_history($connection, $playerId, $countryId)
{
    $playerId = (int) $playerId;
    $countryId = (int) $countryId;
    $result = xiyou_chat_query($connection, "SELECT c.sender_id,c.sender_name,c.message,c.sent_at
        FROM all_channel_chat AS c
        INNER JOIN all_bp AS n ON n.bpid=$countryId
        INNER JOIN all_zt AS p ON p.bpid=n.bpid AND p.wjid=$playerId
        WHERE c.channel='country' AND c.scope_id='$countryId' ORDER BY c.id DESC LIMIT 50");
    $messages = array();
    while ($row = mysql_fetch_assoc($result)) {
        $messages[] = $row;
    }
    return $messages;
}

function xiyou_country_chat_reset($connection, $countryId)
{
    $countryId = (int) $countryId;
    xiyou_chat_storage($connection);
    xiyou_chat_query($connection, "DELETE FROM all_channel_chat WHERE channel='country' AND scope_id='$countryId'");
}
