<?php
require_once __DIR__ . '/../../config/locks.php';
$fp = xiyou_template_lock('./ache/' . $wjid . '/' . $ininalock);
$zsspd = $fp ? 1 : 2;
