<?php
require_once __DIR__ . '/../wp/premium_vip.php';

$inina = 'zgvip.ini';
$path = 'ache/' . $wjid;
$file = $path . '/' . $inina;
if (!is_file($file)) {
    include("./sql/mysql.php");
    $record = xiyou_premium_vip_record($conn, $wjid);
    if (file_put_contents($file, '[玩家修炼]', LOCK_EX) === false) {
        throw new RuntimeException('无法创建尊贵VIP缓存');
    }
    $iniFile = new iniFile($file);
    xiyou_premium_vip_cache($iniFile, $record);
} else {
    $iniFile = new iniFile($file);
    // Preserve active cards from versions which only saved their correct expiry in the cache.
    if ((int) $iniFile->getItem('尊贵vip存档', '版本') !== 1) {
        try {
            include("./sql/mysql.php");
            xiyou_premium_vip_apply($conn, $wjid, $iniFile);
        } catch (Exception $error) {
            error_log($error->getMessage());
        }
    }
}
