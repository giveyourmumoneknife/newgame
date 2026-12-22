<?php
require_once __DIR__ . '/../../config/locks.php';
if (isset($fp1) && is_resource($fp1)) {
    xiyou_template_unlock($fp1);
}
if (isset($fp) && is_resource($fp)) {
    xiyou_template_unlock($fp);
}
if ($zsspd != 1 || $zsspd1 != 1) {
    echo '服务器开小差了';
}
