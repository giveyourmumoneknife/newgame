<?php
require_once __DIR__ . '/../msg/channel_chat.php';
include __DIR__ . '/../sql/mysql.php';

$chatTitle = '组队聊天';
$chatPage = 22;
$chatScope = '';
$chatMessages = array();
$chatNotice = '';
$chatCanSend = false;

try {
    $scope = xiyou_team_chat_scope($wjid);
    if ($scope === null) {
        $chatNotice = '你当前没有可以聊天的队伍。';
    } else {
        $chatScope = $scope;
        xiyou_chat_storage($conn);
        $chatMute = xiyou_chat_mute($conn, $wjid);
        $chatCanSend = $chatMute === '';
        if (isset($_POST['submit'])) {
            $message = xiyou_chat_message(isset($_POST['wjtoke']) ? $_POST['wjtoke'] : null);
            $submittedScope = isset($_POST['chat_scope']) ? $_POST['chat_scope'] : null;
            if (!$chatCanSend) {
                $chatNotice = $chatMute;
            } elseif ($submittedScope !== $chatScope) {
                $chatNotice = '队伍已变化，请重新输入。';
            } elseif ($message === null) {
                $chatNotice = '请输入1至100个有效字符。';
            } elseif (xiyou_team_chat_send($conn, $wjid, $scope, $message)) {
                $chatNotice = '发送成功。';
            } else {
                $chatNotice = '发送失败，请刷新页面。';
            }
        } elseif (!$chatCanSend) {
            $chatNotice = $chatMute;
        }
        $chatMessages = xiyou_team_chat_history($conn, $scope);
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    $chatNotice = '组队聊天暂时无法使用，请稍后刷新。';
    $chatCanSend = false;
}

include __DIR__ . '/channel_chat.php';
