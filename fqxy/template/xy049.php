<?php
require_once __DIR__ . '/../rw/quest_state.php';
include __DIR__ . '/../sql/mysql.php';

$ckmb = 49;
$detailPage = 44;
$questKey = is_scalar($npcc) ? (string) $npcc : '';
if (!preg_match('/^([0-9]+)_([12456])$/D', $questKey, $questParts)) {
    echo '无法找到这项任务。<br>';
} else {
    try {
        $record = xiyou_quest_row($conn, $wjid, $questParts[1], $questParts[2]);
        if (!$record) {
            echo '这项任务已经完成或取消。<br>';
        } else {
            include __DIR__ . '/../ini/zt_ini.php';
            $name = $iniFile->getItem('玩家信息', '玩家名字');
            include __DIR__ . '/../ini/zxrw_ini.php';
            $rw1 = (int) $record['rwid'];
            $rw2 = (int) $record['rwbl'];
            $rw3 = (int) $record['yisg'];
            $rw4 = (int) $record['ysg'];
            $rw5 = (int) $record['rwfl'];
            $rw6 = $record['rwmz'];
            if ((int) $iniFile->getItem('任务变量', $questKey) === $rw2) {
                $cachedTarget = (int) $iniFile->getItem('要杀怪', $questKey);
                if ($rw3 === 0 && $cachedTarget > 0) {
                    $rw4 = $cachedTarget;
                }
                $rw3 = max($rw3, (int) $iniFile->getItem('已杀怪', $questKey));
            }
            $details = array(1 => array('zxrwxx.php', 45), 2 => array('zzxrwxx.php', 46),
                5 => array('rcrwxx.php', 47), 4 => array('hdrwxx.php', 48), 6 => array('hidden_quest.php', 692));
            $detailPage = $details[$rw5][1];
            include __DIR__ . '/../rwxx/' . $details[$rw5][0];
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '任务详情读取失败，请稍后重试。<br>';
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = $detailPage;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回任务列表</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 44;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回任务分类</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
