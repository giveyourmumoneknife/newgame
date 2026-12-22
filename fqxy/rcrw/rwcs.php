<?php
require_once __DIR__ . '/daily_activity.php';
include __DIR__ . '/../sql/mysql.php';
$hdid = (int) $npcc;
$dailyActivity = xiyou_daily_activity_prepare($conn, $wjid, $hdid);
$dailyActivityDay = $dailyActivity['day'];
$dailyActivityTime = $dailyActivity['time'];
$hdtime = $dailyActivityTime;
$hdcs = $dailyActivity['count'];
include __DIR__ . '/../ini/hd_ini.php';
