<?php


//阻塞代码防止出现脏数据
$ininalock=$wjid."_lock".".txt";
include("./ini/zsini.php");
if($zsspd==1){

try {
    include("./ini/zgvip_ini.php");
    include("./sql/mysql.php");
    $vipRecord = xiyou_premium_vip_apply($conn, $wjid, $iniFile, 0, 2);
    if (xiyou_premium_vip_timestamp($vipRecord['expiry']) > time()) {
        echo '<font color=red>恭喜你打开了尊贵VIP特权显示</font><br>';
    } else {
        echo '尊贵VIP开关已开启，请先使用尊享VIP卡获得有效期。<br>';
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '尊贵VIP开启失败，请稍后重试。<br>';
}
include("template/xy060.php");
//不走xy.php直接调用xy文件需要加pz01配置
include("./pz/pz01.php");




} else{	
}
//解锁当前使用的ini
include("./ini/jsini.php");
//解锁当前使用的ini


?>
