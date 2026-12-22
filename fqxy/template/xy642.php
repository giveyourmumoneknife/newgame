<?php
require_once __DIR__ . '/../rcrw/zhuxiantai.php';
include __DIR__ . '/../sql/mysql.php';
echo '<font color=red>【诛仙台】</font><br>';
try {
    xiyou_zhuxiantai_ensure_table($conn);
    include __DIR__ . '/../ini/user_ini.php';
    $zhuxiantaiMap = (int) $iniFile->getItem('地图坐标', 'x');
    if ($zhuxiantaiMap === 78 || $zhuxiantaiMap === 79) {
        echo '请先离开当前挑战。<br>';
    } else {
        if (is_string($npcc) && preg_match('/^claim_(\d{4}-\d{2}-\d{2})_([1-5])$/D', $npcc, $claim)) {
            echo xiyou_zhuxiantai_claim($conn, $wjid, $claim[1], (int) $claim[2]) . '<br>';
        }
        $state = xiyou_zhuxiantai_state($conn, $wjid, date('Y-m-d'));
        $bosses = xiyou_zhuxiantai_bosses();
        $cleared = (int) $state['cleared'];
        echo '今日通关：' . $cleared . '/' . count($bosses) . '<br>';
        if ($cleared >= count($bosses)) {
            echo '今日挑战已全部完成！<br>';
        } else {
            foreach ($bosses as $bossId => $boss) {
                if ($boss[0] !== $cleared + 1) {
                    continue;
                }
                echo '第' . $boss[0] . '层·' . $boss[1] . '（' . $boss[2] . '级）<br>';
                echo '首领体力：' . $boss[3] . '，攻击：' . $boss[4] . '，防御：' . $boss[5] . '<br>';
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 10;
                $npc[] = $bossId;
                echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>【挑战首领】</a><br>";
                break;
            }
        }
        $pending = xiyou_zhuxiantai_pending($conn, $wjid);
        if ($pending) {
            $floor = (int) $pending['claimed'] + 1;
            $boss = array_values($bosses)[$floor - 1];
            echo '待领取：' . $pending['challenge_date'] . '第' . $floor . '层，英雄牌×' . $boss[7] . '，银两' . $boss[8] . '<br>';
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 642;
            $npc[] = 'claim_' . $pending['challenge_date'] . '_' . $floor;
            echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>【领取通关奖励】</a><br>";
        }
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '诛仙台信息暂时无法处理，请稍后重试。<br>';
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 641;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回上级</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
include("fhgame.php");
