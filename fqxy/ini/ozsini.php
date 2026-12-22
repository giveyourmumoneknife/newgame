<?php
require_once __DIR__ . '/../../config/locks.php';
$fp2 = xiyou_template_lock('./ache/' . $wjid . '/' . $ininalock2);
$zsspd2 = $fp2 ? 1 : 2;
