<?php
// Map every action to the authenticated game's regular command dispatcher.
$chatLink = function ($page, $target = 0) use (&$cmid, &$cdid, &$clj, &$npc, $wjid, $a1) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $page;
    $npc[] = $target;
    return 'xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1);
};

echo '<font color="black">' . xiyou_chat_escape($chatTitle) . '</font> ';
echo '<a href="' . $chatLink($chatPage) . '">刷新信息</a><br>';
if ($chatNotice !== '') {
    echo '<font color="red">' . xiyou_chat_escape($chatNotice) . '</font><br>';
}
foreach ($chatMessages as $chatMessage) {
    $senderName = xiyou_chat_escape($chatMessage['sender_name']);
    $senderId = (int) $chatMessage['sender_id'];
    if ($senderId !== (int) $wjid) {
        $senderName = '<a href="' . $chatLink(93, $senderId) . '">' . $senderName . '</a>';
    }
    echo '[' . xiyou_chat_escape(substr($chatMessage['sent_at'], 11, 5)) . '] ';
    echo $senderName . '：' . xiyou_chat_escape($chatMessage['message']) . '<br>';
}
if (!$chatMessages && $chatScope !== '') {
    echo '当前暂无聊天记录。<br>';
}
if ($chatCanSend) {
    $chatForm = $chatLink($chatPage);
    ?>
    <form action="<?php echo $chatForm; ?>" method="post">
        <input type="hidden" name="chat_scope" value="<?php echo xiyou_chat_escape($chatScope); ?>">
        <input type="text" name="wjtoke" maxlength="100" id="search" placeholder="请输入你要说的话" required><br>
        <input type="submit" name="submit" id="search1" value="发送">
    </form>
    <?php
}

echo '-----------<br>';
$chatTabs = array(21 => '公共', 22 => '组队', 23 => '国家', 24 => '私聊');
foreach ($chatTabs as $page => $label) {
    if ($page !== 21) {
        echo '|';
    }
    echo $page === $chatPage ? $label : '<a href="' . $chatLink($page) . '">' . $label . '</a>';
}
echo '<br><a href="' . $chatLink(2) . '">返回游戏</a><br>';
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
