<?php
require_once __DIR__ . '/level_progress.php';
$lvl = (int) $wjxx['等级'];
$jy = (int) $wjxx['经验'];
$lvl1 = xiyou_level_experience($lvl);
$cpl = xiyou_experience_percent($jy, $lvl1);
$cmid++;
$cdid[] = $cmid;
$clj[] = 50;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'><font color=blue>$cpl</font></a><br>";
