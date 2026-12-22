<?php
$forceInventoryWeight = true;
include("./ini/ckrl_ini.php");
unset($forceInventoryWeight);
$bbrla1 = $iniFile->getItem('仓库已用容量', '容量');
