<?php
if ($npcc >= 1 && $npcc <= 12) {
    include __DIR__ . '/bossxx01.php';
} else {
    throw new RuntimeException('没有这个世界BOSS编号：' . (int) $npcc);
}
