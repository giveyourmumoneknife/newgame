<?php
$iniFile = new iniFile('ache/' . $wjid . '/user.ini');
$pages = array();
$targets = array();
foreach ($cdid as $index => $commandId) {
    if (!is_numeric($commandId) || (int) $commandId < 1
        || !isset($clj[$index]) || !is_numeric($clj[$index]) || (int) $clj[$index] < 1) {
        continue;
    }
    $pages[(int) $commandId] = (int) $clj[$index];
    $targets[(int) $commandId] = isset($npc[$index]) ? $npc[$index] : 0;
}
if (!$pages) {
    $pages[1] = 1;
    $targets[1] = 0;
}
$a4 = min(array_keys($pages));
$a5 = max(array_keys($pages));
$iniFile->iniFileHandle['验证信息']['xcmid值'] = $a4;
$iniFile->iniFileHandle['验证信息']['dcmid值'] = $a5;
$iniFile->iniFileHandle['超链接值'] = $pages;
$iniFile->iniFileHandle['超链接npc值'] = $targets;
$iniFile->save();
