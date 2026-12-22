<?php
require_once __DIR__ . '/../config/gm_auth.php';
$gmAccount = xiyou_gm_require_login(false);
chdir(__DIR__);
header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no" /> 
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

<!-- TemplateBeginEditable name="doctitle" -->
<title>小轩GM管理平台</title>
<!-- TemplateEndEditable -->
<!-- TemplateBeginEditable name="head" -->
<!-- TemplateEndEditable -->
</head>

<body>

<div style='width: device-width;display:block;word-break: break-all;word-wrap: break-word;'>
<?php

error_reporting(E_ALL & ~E_NOTICE); 

$wjid = (int) $gmAccount['uid'] + 10000000;
$password = $gmAccount['token'];
$name = $gmAccount['name'];
include("../url/url.php");



echo "<font color=red>【请选择你需要要管理的项目】</font>"."<br>";


echo "<a href=http://".$xxjyurl."/admin/gm01.php?wjid=$wjid&&pass=$password><font color=blue>社区管理（总站）</font></a>"."<br>";
echo "<br>";
$qy=1;
include("../url/yxurl.php");
echo "<a href=http://".$url."/fqxy/gm.php?wjid=$wjid&&pass=$password&&gid=1><font color=blue>1.公测一区西游管理（1区）</font></a>"."<br>";
echo "<br>";
$qy=2;
include("../url/yxurl.php");
echo "<a href=http://".$url."/fqxy/gm.php?wjid=$wjid&&pass=$password&&gid=1><font color=blue>2.花果山西游管理（2区）</font></a>"."<br>";
echo "<br>";
$qy=3;
include("../url/yxurl.php");
echo "<a href=http://".$url."/fqxy/gm.php?wjid=$wjid&&pass=$password&&gid=1><font color=blue>3.水帘洞西游管理（3区）</font></a>"."<br>";

echo "<br>";
$qy=4;
include("../url/yxurl.php");
echo "<a href=http://".$url."/fqxy/gm.php?wjid=$wjid&&pass=$password&&gid=1><font color=blue>4.乌鸡国西游管理（4区）</font></a>"."<br>";
?>
</div>

</body>
</html>




