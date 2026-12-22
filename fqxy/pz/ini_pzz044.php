<?php
$wpsy = 1;
try {
    include("./ini/zgvip_ini.php");
    include("./sql/mysql.php");
    $vipRecord = xiyou_premium_vip_apply($conn, $wjid, $iniFile, (int) $addtime);
    $viptime1 = $vipRecord['expiry'];
    $wpsy = 2;
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '<font color=red>尊享VIP开通失败，请稍后重试。</font><br>';
    return;
}
echo "<font color=red>恭喜你！！获得了尊享VIP特权" . $addtime . "天（到期时间：" . $viptime1 . "）</font><br>";
include("./ini/zt_ini.php");
$wjmz = $iniFile->getItem('玩家信息', '玩家名字');
$xtxx = "恭喜玩家" . $wjmz . "获得了尊享VIP特权" . $addtime . "天（到期时间：" . $viptime1 . "）";
include("./msg/msgg02.php");
