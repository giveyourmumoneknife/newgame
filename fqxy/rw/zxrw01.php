<?php
if (isset($rw1) && (int) $rw1 === 1) {
    include __DIR__ . '/zxrw.php';
} else {
    include __DIR__ . '/../rwxx/task_summary.php';
}
