<?php
$forceInventoryWeight = true;
include("./ini/bbrl_ini.php");
unset($forceInventoryWeight);
$bbrla = $iniFile->getItem('背包已用容量', '容量');
$wprl = $bbrla;
