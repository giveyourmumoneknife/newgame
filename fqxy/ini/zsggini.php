<?php
require_once __DIR__ . '/../../config/locks.php';
$fp1 = xiyou_template_lock('./acher/lock/' . $ininalock1);
$zsspd1 = $fp1 ? 1 : 2;
