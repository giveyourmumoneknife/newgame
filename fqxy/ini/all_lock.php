<?php
require_once __DIR__ . '/../../config/locks.php';
$allfp = xiyou_template_lock($path . '/' . $lockmz);
$all_lock2 = $allfp ? 1 : 2;
