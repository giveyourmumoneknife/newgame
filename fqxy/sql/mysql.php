<?php
require_once __DIR__ . '/../../config/database.php';
if (!isset($xiyouGameConnection) || !is_resource($xiyouGameConnection)) {
    $xiyouGameConnection = xiyou_database('xyy');
}
$conn = $xiyouGameConnection;
