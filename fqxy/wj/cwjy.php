<?php
require_once __DIR__ . '/level_progress.php';
$zbid = $cwidd;
include __DIR__ . '/../ini/cw_ini.php';
$lvl = (int) $iniFile->getItem('宠物等级', $zbid);
$jy = (int) $iniFile->getItem('宠物经验', $zbid);
$lvl1 = xiyou_level_experience($lvl);
$cpl = xiyou_experience_percent($jy, $lvl1);
$cmid++;
$cdid[] = $cmid;
$clj[] = 368;
$npc[] = $zbid;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'><font color=blue>$cpl</font></a><br>";
