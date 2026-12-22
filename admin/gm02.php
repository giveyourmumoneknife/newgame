<?php
require_once __DIR__ . '/../config/gm_auth.php';
$gmAccount = xiyou_gm_require_login(true);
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
include("../sql/mysql.php");//调用数据库连接

echo "<font color=red>【提取成功】</font>"."<br>";


//随机产生一个玩家的特征码写入数据库验证网址信息
function randomkeys($length) {
    $returnStr='';
    $pattern = '1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLOMNOPQRSTUVWXYZ';
    for($i = 0; $i < $length; $i ++) {
        $returnStr .= $pattern {mt_rand ( 0, 61 )}; //生成php随机数
    }
    return $returnStr;
}
$a1=randomkeys(35);	
$a2="【小|轩|家|园|注册码|】[".$a1."]";	
//获取最大值
$q2="zem";
mysql_query("set names utf8");
$sql1=mysql_query("select MAX(id) from $q2");
$abc=mysql_fetch_array($sql1);
$maxid=$abc[0];

if($maxid ==""){
$maxid=0;
$maxidd=$maxid+1;
} else{
$maxidd=$maxid+1;
}
$q2="zem";
mysql_query("set names utf8");
$sql = "insert into $q2 (id,zem,sy)  values('$maxidd','$a2','1')";
 if (!mysql_query($sql,$conn))
 {
   die('Error: ' . mysql_error());
 }












echo "<font color=black>【注册码】</font>"."<br>";


echo "<font color=red>恭喜你成功提取到一条注册码</font>"."<br>";
echo "<font color=red>请复制以下注册码进行注册:</font>"."<br>";
echo "<font color=black>$a2</font>"."<br>";
echo "<br>";
echo "<font color=black>---------------------</font>"."<br>";






echo "<a href=http://".$xxjyurl."/admin/index.php?wjid=$wjid&&pass=$password><font color=blue>返回GM管理平台</font></a>"."<br>";
?>
</div>

</body>
</html>




