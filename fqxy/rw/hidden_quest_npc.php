<?php
$hiddenCatalog = require __DIR__ . '/hidden_quest_catalog.php';
foreach ($hiddenCatalog as $hiddenId => $hiddenQuest) {
    if ($hiddenNpcId !== $hiddenQuest['start'][0] && $hiddenNpcId !== $hiddenQuest['finish'][0]) {
        continue;
    }
    require_once __DIR__ . '/hidden_quest.php';
    include __DIR__ . '/../sql/mysql.php';
    try {
        $atStart = $hiddenNpcId === $hiddenQuest['start'][0] && xiyou_hidden_quest_at($wjid, $hiddenQuest['start']);
        $atFinish = $hiddenNpcId === $hiddenQuest['finish'][0] && xiyou_hidden_quest_at($wjid, $hiddenQuest['finish']);
        if (!$atStart && !$atFinish) {
            continue;
        }
        $hiddenRow = xiyou_quest_row($conn, $wjid, $hiddenId, 6);
        if (!$hiddenRow) {
            if (!$atStart || !xiyou_hidden_quest_available($conn, $wjid, $hiddenQuest)) {
                continue;
            }
            echo $hiddenQuest['hint'] . '<br>';
            $hiddenPage = 693;
            $hiddenTarget = $hiddenId . '_accept';
            $hiddenLabel = $hiddenQuest['discover'];
        } elseif ((int) $hiddenRow['rwbl'] === 4) {
            continue;
        } elseif ($atFinish && (!isset($hiddenQuest['kill']) || (int) $hiddenRow['rwbl'] === 3)) {
            $hiddenPage = 693;
            $hiddenTarget = $hiddenId . '_complete';
            $hiddenLabel = '交付【' . $hiddenQuest['name'] . '】';
        } else {
            $hiddenPage = 49;
            $hiddenTarget = $hiddenId . '_6';
            $hiddenLabel = '查看【' . $hiddenQuest['name'] . '】';
        }
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = $hiddenPage;
        $npc[] = $hiddenTarget;
        echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>$hiddenLabel</a><br>";
    } catch (Exception $error) {
        error_log($error->getMessage());
    }
}
