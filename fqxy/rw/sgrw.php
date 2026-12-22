<?php
require_once __DIR__ . '/quest_state.php';
$questKillRules = require __DIR__ . '/quest_kill_rules.php';
$defeatedMonster = (int) $npcc;
if (isset($questKillRules[$defeatedMonster])) {
    include __DIR__ . '/../sql/mysql.php';
    include __DIR__ . '/../ini/zxrw_ini.php';
    $questCache = $iniFile;
    $processedQuests = array();
    foreach ($questKillRules[$defeatedMonster] as $killRule) {
        $questKey = $killRule['task'] . '_' . $killRule['category'];
        if (isset($processedQuests[$questKey])) {
            continue;
        }
        try {
            $progress = xiyou_quest_record_kill($conn, $wjid, $questCache, $killRule);
        } catch (Exception $error) {
            error_log($error->getMessage());
            echo '<font color="red">任务进度保存失败，请刷新后查看。</font><br>';
            continue;
        }
        if ($progress === null) {
            continue;
        }
        $processedQuests[$questKey] = true;
        echo '<font color="black">' . sprintf($killRule['message'], $progress['count'], $progress['target']) . '</font><br>';
        if ($progress['complete'] && isset($killRule['travel'])) {
            list($ydx, $ydy, $ydfy) = $killRule['travel'];
            $yl = $ydfy;
            include __DIR__ . '/../pz/ylts.php';
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 313;
            $npc[] = $ydx . '_' . $ydy . '_' . $ydfy;
            echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'><font color=blue>快速进行任务（" . $ylxx . "两）</font></a><br>";
        }
    }
    $iniFile = $questCache;
}
