<?php
require_once __DIR__ . '/../wj/level_progress.php';
include __DIR__ . '/../ini/zt_ini.php';

$experienceAward = max(0, (int) $jy);
$lvl = (int) $iniFile->getItem('玩家信息', '等级');
$jykg = (int) $iniFile->getItem('玩家信息', '修炼经验开关');

if ($jykg === 0) {
    $jy1 = max(0, (int) $iniFile->getItem('玩家信息', '经验'));
    $progress = xiyou_level_progress($lvl, $jy1, $experienceAward, $jfdj);
    $lvl = $progress['level'];
    $changes = array('经验' => $progress['experience']);
    if ($progress['levelsGained'] > 0) {
        $bbrlb = (int) $iniFile->getItem('玩家信息', '背包容量') + 50 * $progress['levelsGained'];
        include __DIR__ . '/../sql/mysql.php';
        $playerId = (int) $wjid;
        if (!mysql_query("UPDATE all_zt SET dj=$lvl,bbrl=$bbrlb WHERE wjid=$playerId", $conn)) {
            throw new RuntimeException('角色等级保存失败');
        }
        $changes['等级'] = $lvl;
        $changes['背包容量'] = $bbrlb;
    }
    $iniFile->updItem('玩家信息', $changes);
    if ($progress['applied'] > 0) {
        if (!empty($jyts)) {
            echo '<font color="red">祝福：' . $jyts . '</font><br>';
        }
        $yl = $progress['applied'];
        include __DIR__ . '/ylts.php';
        echo '<font color="black">获得：' . $ylxx . '经验</font><br>';
    }
    if ($progress['levelsGained'] > 0) {
        echo '<font color="red">恭喜你！升级了（目前等级：' . $lvl . '级）</font><br>';
        $attributes = 'ache/' . (int) $wjid . '/ztt.ini';
        if (is_file($attributes)) {
            unlink($attributes);
        }
        include __DIR__ . '/../wj/ztt.php';
        include __DIR__ . '/../ini/zt_ini.php';
        $iniFile->updItem('玩家信息', array('红' => $wjxx1['血'], '蓝' => $wjxx1['蓝']));
    }
    if ($progress['atCap']) {
        echo '<font color="red">当前等级已达到目前未解封等级' . (int) $jfdj . '级，经验储备已满。</font><br>';
        if (!empty($experienceItemAward) && $progress['applied'] === 0 && $progress['levelsGained'] === 0) {
            $wpsy = 1;
        }
    }
} elseif ($jykg === 1) {
    $trainingCap = xiyou_training_experience($lvl);
    $training = max(0, (int) $iniFile->getItem('玩家信息', '修炼经验'));
    $newTraining = min($trainingCap, $training + $experienceAward);
    $appliedTraining = max(0, $newTraining - $training);
    $iniFile->updItem('玩家信息', array('修炼经验' => $newTraining));
    if ($appliedTraining > 0) {
        if (!empty($jyts)) {
            echo '<font color="red">祝福：' . $jyts . '</font><br>';
        }
        $yl = $appliedTraining;
        include __DIR__ . '/ylts.php';
        echo '<font color="black">获得：' . $ylxx . '修炼经验</font><br>';
    } elseif (!empty($experienceItemAward) && $newTraining >= $trainingCap) {
        $wpsy = 1;
    }
    if ($newTraining >= $trainingCap) {
        echo '<font color="red">修炼经验已满，请升级提升经验储备。</font><br>';
    }
}
// Pet experience is awarded from the same original reward, rather than the character's remainder.
$jy = $experienceAward;
