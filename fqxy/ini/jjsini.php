<?php
require_once __DIR__ . '/../../config/locks.php';
if (isset($fp5) && is_resource($fp5)) {
    xiyou_template_unlock($fp5);
} elseif (isset($zsspd5) && $zsspd5 == 2) {
    echo '服务器开小差了';
}
