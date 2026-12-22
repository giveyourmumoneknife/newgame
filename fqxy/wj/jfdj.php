<?php
include("./ini/jfdj_ini.php");
$unlock = (int) $iniFile->getItem('玩家等级上限', '上限');
$stages = array(159 => 159, 179 => 199, 199 => 220, 220 => 300);
$jfdj = isset($stages[$unlock]) ? $stages[$unlock] : 159;
