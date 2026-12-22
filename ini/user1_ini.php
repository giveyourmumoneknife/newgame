<?php
require_once __DIR__ . '/../config/auth.php';
$pass = xiyou_community_login(array('uid' => $uid, 'password' => $pass1, 'name' => $name));
$iniFile = new iniFile(xiyou_community_cache_path($wjid));
