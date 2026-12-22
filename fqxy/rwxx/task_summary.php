<?php
echo '<font color="black">任务：' . htmlspecialchars((string) $rw6, ENT_QUOTES, 'UTF-8') . '</font><br>';
if ((int) $rw4 > 0) {
    echo '<font color="black">任务进度：' . (int) $rw3 . '/' . (int) $rw4 . '</font><br>';
}
