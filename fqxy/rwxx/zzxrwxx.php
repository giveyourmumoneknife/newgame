<?php
$rid = (int) $rw2;
$xysg = $rw4;
$ysg = $rw3;
if ((int) $rw1 === 1 && $rid >= 1 && $rid <= 100) {
    include __DIR__ . '/zzxrw01_1.php';
} else {
    include __DIR__ . '/task_summary.php';
}
