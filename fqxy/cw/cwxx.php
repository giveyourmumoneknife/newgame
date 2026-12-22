<?php
if ($cwid >= 1 && $cwid <= 15) {
    include __DIR__ . '/cwxx01.php';
} else {
    throw new RuntimeException('没有这个宠物编号：' . (int) $cwid);
}
