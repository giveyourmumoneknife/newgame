<?php
require_once __DIR__ . '/../wj/level_progress.php';

$petKey = (string) $cwidd;
if (!preg_match('/^([0-9]+)_([0-9]+)$/D', $petKey, $petParts)) {
    return;
}
$petSpecies = (int) $petParts[1];
$petRecord = (int) $petParts[2];
include __DIR__ . '/../ini/cw_ini.php';
$petLevel = $iniFile->getItem('宠物等级', $petKey);
if (!is_numeric($petLevel) || (int) $petLevel < 1) {
    return;
}
$petExperience = $iniFile->getItem('宠物经验', $petKey);
$petReward = max(0, (int) $jy) * 3;
$petProgress = xiyou_level_progress($petLevel, $petExperience, $petReward, $jfdj);
$lvl = $petProgress['level'];

if ($petProgress['levelsGained'] > 0) {
    include __DIR__ . '/../sql/mysql.php';
    $petTable = 'cw' . (int) $wjid;
    $oldLevel = (int) $petLevel;
    $result = mysql_query("UPDATE $petTable SET cwdj=$lvl WHERE id=$petRecord AND cwid=$petSpecies AND cwdj=$oldLevel", $conn);
    if (!$result || mysql_affected_rows($conn) !== 1) {
        throw new RuntimeException('宠物等级保存失败');
    }
    $iniFile->iniFileHandle['宠物等级'][$petKey] = $lvl;
}
$iniFile->iniFileHandle['宠物经验'][$petKey] = $petProgress['experience'];
$iniFile->save();

if ($petProgress['applied'] > 0) {
    $yl = $petProgress['applied'];
    include __DIR__ . '/ylts.php';
    echo '<font color="black">宠物获得：' . $ylxx . '经验</font><br>';
}
if ($petProgress['levelsGained'] > 0) {
    echo '<font color="red">升级了（目前宠物等级：' . $lvl . '级）</font><br>';
    $zbid = $petKey;
    $cwidd = $petKey;
    $attributes = 'ache/' . (int) $wjid . '/cwztt_' . $petKey . '.ini';
    if (is_file($attributes)) {
        unlink($attributes);
    }
    include __DIR__ . '/../wj/cwztt.php';
    $cwhp = $iniFile->getItem('宠物信息', '血');
    include __DIR__ . '/../ini/cw_ini.php';
    $iniFile->updItem('宠物hp', array($petKey => $cwhp));
}
if ($petProgress['atCap']) {
    echo '<font color="red">当前宠物等级已达到目前未解封等级' . (int) $jfdj . '级，经验储备已满。</font><br>';
}
$cwidd = $petKey;
