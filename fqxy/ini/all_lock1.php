<?php
require_once __DIR__ . '/../../config/locks.php';
if (isset($allfp) && is_resource($allfp)) {
    xiyou_template_unlock($allfp);
} elseif (isset($all_lock2) && $all_lock2 == 2) {
    echo '服务器开小差了';
}
