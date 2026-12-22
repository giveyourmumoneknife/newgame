<?php
require_once __DIR__ . '/../config/auth.php';
$hf = 1;
$iniFile = new iniFile(null);
if (isset($wjid, $password) && xiyou_valid_player_id($wjid)) {
    $communityConnection = xiyou_database('xxjyuser');
    $account = xiyou_community_validate($wjid, $password, $communityConnection);
    mysql_close($communityConnection);
    if ($account) {
        $hf = 2;
        $iniFile = new iniFile(xiyou_community_cache_path($wjid));
    }
}
