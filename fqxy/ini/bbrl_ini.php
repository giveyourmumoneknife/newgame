<?php
$inina = "bbrl.ini";
$path = 'ache/' . $wjid;
$file = $path . '/' . $inina;
if (!is_file($file) || !empty($forceInventoryWeight)) {
    include("./sql/mysql.php");
    require_once __DIR__ . '/../wp/inventory_weight.php';
    $bwp3 = xiyou_inventory_weight($wjid, $conn, false);
    if (!is_file($file)) {
        file_put_contents($file, '[玩家]', LOCK_EX);
    }
    $iniFile = new iniFile($file);
    $iniFile->addItem('背包容量', array('初始' => 123));
    $iniFile->updItem('背包已用容量', array('容量' => $bwp3));
}
$iniFile = new iniFile($file);
