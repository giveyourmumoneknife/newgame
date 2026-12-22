<?php
require_once __DIR__ . '/../../config/locks.php';
if (isset($fp2) && is_resource($fp2)) {
    xiyou_template_unlock($fp2);
} elseif (isset($zsspd2) && $zsspd2 == 2) {
    echo '服务器开小差了';
}
