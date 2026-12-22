<?php
require_once __DIR__ . '/../../config/locks.php';
if (isset($fp) && is_resource($fp)) {
    xiyou_template_unlock($fp);
} elseif (isset($zsspd) && $zsspd == 2) {
    echo '服务器开小差了';
}
