<?php
require_once __DIR__ . '/../msg/channel_chat.php';
include __DIR__ . '/../sql/mysql.php';

$chatTitle = '国家聊天';
$chatPage = 23;
$chatScope = '';
$chatMessages = array();
$chatNotice = '';
$chatCanSend = false;

try {
    $country = xiyou_country_chat_member($conn, $wjid);
    if (!$country) {
        $chatNotice = '你还未加入任何国家。';
    } else {
        $countryId = (int) $country['bpid'];
        $chatScope = (string) $countryId;
        $chatTitle .= ' - ' . $country['bpmz'];
        xiyou_chat_storage($conn);
        $chatMute = xiyou_chat_mute($conn, $wjid);
        $chatCanSend = $chatMute === '';
        if (isset($_POST['submit'])) {
            $message = xiyou_chat_message(isset($_POST['wjtoke']) ? $_POST['wjtoke'] : null);
            $submittedScope = isset($_POST['chat_scope']) ? $_POST['chat_scope'] : null;
            if (!$chatCanSend) {
                $chatNotice = $chatMute;
            } elseif ($submittedScope !== $chatScope) {
                $chatNotice = '国家信息已变化，请重新输入。';
            } elseif ($message === null) {
                $chatNotice = '请输入1至100个有效字符。';
            } elseif (!xiyou_country_chat_send($conn, $wjid, $countryId, $message)) {
                $chatNotice = '国家成员身份已变化，请刷新页面。';
                $chatCanSend = false;
            } else {
                $chatNotice = '发送成功。';
            }
        } elseif (!$chatCanSend) {
            $chatNotice = $chatMute;
        }
        $chatMessages = xiyou_country_chat_history($conn, $wjid, $countryId);
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    $chatNotice = '国家聊天暂时无法使用，请稍后刷新。';
    $chatCanSend = false;
}

include __DIR__ . '/channel_chat.php';
