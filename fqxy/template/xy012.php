<?php
require_once __DIR__ . '/../wp/character_skill_rules.php';
$ininalock = $wjid . '_lock.txt';
include("./ini/zsini.php");
if ($zsspd == 1) {
    include("./ini/jn_ini.php");
    $skillIds = $iniFile->getCategory('技能id');
    $skillLevels = $iniFile->getCategory('技能等级');
    echo '我的技能<br>----------<br>';
    $index = 0;
    foreach ($skillIds as $key => $skillId) {
        if ($key === '初始') {
            continue;
        }
        $info = xiyou_character_skill_info($skillId);
        if ($info['name'] === '') {
            continue;
        }
        $index++;
        $label = $info['name'];
        if (xiyou_character_skill_can_upgrade($skillId)) {
            $level = isset($skillLevels[$skillId]) ? max(1, (int) $skillLevels[$skillId]) : 1;
            $label .= '（' . $level . '级）';
        }
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 13;
        $npc[] = (int) $skillId;
        echo $index . ".<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . $label . '</a><br>';
    }
    if ($index === 0) {
        echo '你还没有学会任何技能<br>';
    }
    echo '----------<br>';
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 11;
    $npc[] = 0;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>我的状态</a><br>";
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 2;
    $npc[] = 0;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
    include __DIR__ . '/fhgame.php';
}
include("./ini/jsini.php");
