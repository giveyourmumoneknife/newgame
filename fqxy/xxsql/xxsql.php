<?php
// Called after the account mapping has been created, while the registration lock is held.
if (!isset($mysql002) || !xiyou_valid_player_id($mysql002)) {
    throw new RuntimeException('无效的游戏角色编号');
}
$mysql002 = (int) $mysql002;
$sql = "INSERT INTO all_zt (wjid,username,sex,tx,peiou,peiouid,zzmz,zzid,zzfl,dj,mpp,bpmz,bpid,vip,vipjy,gsrl,bbrl,ckrl,emz,lh)
        SELECT $mysql002,'',0,'','',0,'',0,0,1,0,'',0,0,0,500,1000,2000,0,0
        FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM all_zt WHERE wjid=$mysql002)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

$sql = "INSERT INTO all_yl (wjid,bbyl,ckyl) SELECT $mysql002,'88888','0'
        FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM all_yl WHERE wjid=$mysql002)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

//仓库其他
$mysql003 = "ckqt" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库其他ID',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库其他数量')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//仓库物品
$mysql003 = "ckwp" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库物品ID',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库物品数量',
`wpfl` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库物品分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//仓库装备
$mysql003 = "ckzb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`zbid` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备ID',
`zbxj` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备星级',
`zbk1` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备孔1',
`zbxq1` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库镶嵌1',
`zbk2` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备孔2',
`zbxq2` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库镶嵌2',
`zbk3` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备孔3',
`zbxq3` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库镶嵌3',
`zbk4` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备孔4',
`zbxq4` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库镶嵌4',
`zbk5` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备孔5',
`zbxq5` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库镶嵌5',
`zbpd` int( 11  )  NOT  NULL default  '0' COMMENT  '仓库装备佩戴')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//丹药使用限制表
$mysql003 = "dyxx" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '丹药ID',
`sycs` int( 11  )  NOT  NULL default  '0' COMMENT  '丹药使用次数')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//挂售其他
$mysql003 = "gsqt" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售其他id',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售其他数量',
 `gsjg` text NOT  NULL  COMMENT  '挂售价格')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//挂售物品
$mysql003 = "gswp" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售物品id',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售物品数量',
 `gsjg` text NOT  NULL  COMMENT  '挂售价格')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//挂售装备
$mysql003 = "gszb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`zbid` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备ID',
`zbxj` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备星级',
`zbk1` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备孔1',
`zbxq1` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售镶嵌1',
`zbk2` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备孔2',
`zbxq2` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售镶嵌2',
`zbk3` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备孔3',
`zbxq3` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售镶嵌3',
`zbk4` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备孔4',
`zbxq4` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售镶嵌4',
`zbk5` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备孔5',
`zbxq5` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售镶嵌5',
`zbpd` int( 11  )  NOT  NULL default  '0' COMMENT  '挂售装备佩戴',
 `gsjg` text NOT  NULL  COMMENT  '挂售价格')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//好友
$mysql003 = "hy" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`hyid` int( 11  )  NOT  NULL default  '0' COMMENT  '好友id',
 `hymz` text NOT  NULL  COMMENT  '好友名字',
`hyfl` int( 11  )  NOT  NULL default  '0' COMMENT  '好友分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//技能
$mysql003 = "jnn" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`jnid` int( 11  )  NOT  NULL default  '0' COMMENT  '技能id',
`jndj` int( 11  )  NOT  NULL default  '0' COMMENT  '技能等级')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }
$sql = "INSERT INTO $mysql003 (id,jnid,jndj) SELECT '1','15','1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE jnid=15)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (id,jnid,jndj) SELECT '2','1','1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE jnid=1)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

//技能

//其他
$mysql003 = "qt" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '其他ID',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '其他数量')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//声望
$mysql003 = "sw" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `swid` int( 11  )  NOT  NULL default  '0' COMMENT  '声望ID',
`swzz` int( 11  )  NOT  NULL default  '0' COMMENT  '声望值')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '1','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=1)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '2','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=2)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '3','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=3)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '4','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=4)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '5','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=5)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '6','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=6)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '7','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=7)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '8','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=8)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '9','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=9)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '10','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=10)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '11','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=11)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '12','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=12)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}
$sql = "INSERT INTO $mysql003 (swid,swzz) SELECT '13','0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM $mysql003 WHERE swid=13)";
if (!mysql_query($sql, $conn)) {
    throw new RuntimeException(mysql_error($conn));
}

//头衔
$mysql003 = "tx" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `txid` int( 11  )  NOT  NULL default  '0' COMMENT  '头衔ID',
`txxs` int( 11  )  NOT  NULL default  '0' COMMENT  '头衔显示')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//物品
$mysql003 = "wp" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '物品ID',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '物品数量',
`wpfl` int( 11  )  NOT  NULL default  '0' COMMENT  '物品分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//每日物品使用次数
$mysql003 = "wpp" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '物品ID',
`n` int( 11  )  NOT  NULL default  '0' COMMENT  '年',
`y` int( 11  )  NOT  NULL default  '0' COMMENT  '月',
`r` int( 11  )  NOT  NULL default  '0' COMMENT  '日',
`s` int( 11  )  NOT  NULL default  '0' COMMENT  '时',
`f` int( 11  )  NOT  NULL default  '0' COMMENT  '分',
`m` int( 11  )  NOT  NULL default  '0' COMMENT  '秒',
`wpcs` int( 11  )  NOT  NULL default  '0' COMMENT  '物品使用次数')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//背包装备
$mysql003 = "zb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`zbid` int( 11  )  NOT  NULL default  '0' COMMENT  '装备ID',
`zbxj` int( 11  )  NOT  NULL default  '0' COMMENT  '装备星级',
`zbk1` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔1',
`zbxq1` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌1',
`zbk2` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔2',
`zbxq2` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌2',
`zbk3` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔3',
`zbxq3` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌3',
`zbk4` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔4',
`zbxq4` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌4',
`zbk5` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔5',
`zbxq5` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌5',
`zbpd` int( 11  )  NOT  NULL default  '0' COMMENT  '装备佩戴')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//身上装备
$mysql003 = "zbb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`zbid` int( 11  )  NOT  NULL default  '0' COMMENT  '装备ID',
`zbxj` int( 11  )  NOT  NULL default  '0' COMMENT  '装备星级',
`zbk1` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔1',
`zbxq1` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌1',
`zbk2` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔2',
`zbxq2` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌2',
`zbk3` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔3',
`zbxq3` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌3',
`zbk4` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔4',
`zbxq4` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌4',
`zbk5` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔5',
`zbxq5` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌5',
`zbfl` int( 11  )  NOT  NULL default  '0' COMMENT  '装备分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//祝福状态
$mysql003 = "zf" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '祝福id',
`n` int( 11  )  NOT  NULL default  '0' COMMENT  '年',
`y` int( 11  )  NOT  NULL default  '0' COMMENT  '月',
`r` int( 11  )  NOT  NULL default  '0' COMMENT  '日',
`s` int( 11  )  NOT  NULL default  '0' COMMENT  '时',
`f` int( 11  )  NOT  NULL default  '0' COMMENT  '分',
`m` int( 11  )  NOT  NULL default  '0' COMMENT  '秒')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//增值仓库
$mysql003 = "zzck" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`wpid` int( 11  )  NOT  NULL default  '0' COMMENT  '物品ID',
`wpsl` int( 11  )  NOT  NULL default  '0' COMMENT  '物品数量',
`wpfl` int( 11  )  NOT  NULL default  '0' COMMENT  '物品分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//副本
$mysql003 = "fb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`fb` datetime  NOT  NULL  COMMENT  '副本时间',
`wc` int( 11  )  NOT  NULL default  '0' COMMENT  '副本完成',
`cs` int( 11  )  NOT  NULL default  '0' COMMENT  '副本次数',
`boss_mask` int( 11  )  NOT  NULL default  '0' COMMENT  '已击杀首领')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//家具
$mysql003 = "jj" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`jjid` int( 11  )  NOT  NULL default  '0' COMMENT  '家具ID',
`jjdj` int( 11  )  NOT  NULL default  '0' COMMENT  '家具等级',
`jjbf` int( 11  )  NOT  NULL default  '0' COMMENT  '家具摆放')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//游戏任务
$mysql003 = "yxrw" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`rwid` int( 11  )  NOT  NULL default  '0' COMMENT  '任务ID',
`rwbl` int( 11  )  NOT  NULL default  '0' COMMENT  '任务变量',
 `rwmz` text NOT  NULL  COMMENT  '任务名字',
`yisg` int( 11  )  NOT  NULL default  '0' COMMENT  '已杀怪',
`ysg` int( 11  )  NOT  NULL default  '0' COMMENT  '要杀怪',
`rwfl` int( 11  )  NOT  NULL default  '0' COMMENT  '任务分类')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//活动
$mysql003 = "hd" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `hdid` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`hdtime` datetime  NOT  NULL  COMMENT  '活动时间',
`hdcs` int( 11  )  NOT  NULL default  '0' COMMENT  '活动次数')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//宠物
$mysql003 = "cw" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`cwid` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物id',
 `cwmz` text NOT  NULL  COMMENT  '宠物名字',
`cwdj` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物等级',
`cwxj` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物星级',
`cwby` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物变异',
`cwxb` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物品质',
`cwcz` int( 11  )  NOT  NULL default  '0' COMMENT  '宠物出战',
`cwskills` int( 11  )  NOT  NULL default  '0' COMMENT  '已学宠物技能',
`cwrefine` varchar(512) NOT NULL default '{}' COMMENT '宠物部位精炼等级',
`cwrebirth` int( 11  ) NOT NULL default '0' COMMENT '宠物转生次数')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

//宠物身上装备
$mysql003 = "cwzbb" . $mysql002;
mysql_query("set names utf8");
$sql = " CREATE TABLE IF NOT EXISTS $mysql003 
(  `id` int( 11  )  NOT  NULL default  '0' COMMENT  '编号ID',
`zbid` int( 11  )  NOT  NULL default  '0' COMMENT  '装备ID',
`zbxj` int( 11  )  NOT  NULL default  '0' COMMENT  '装备星级',
`zbk1` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔1',
`zbxq1` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌1',
`zbk2` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔2',
`zbxq2` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌2',
`zbk3` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔3',
`zbxq3` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌3',
`zbk4` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔4',
`zbxq4` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌4',
`zbk5` int( 11  )  NOT  NULL default  '0' COMMENT  '装备孔5',
`zbxq5` int( 11  )  NOT  NULL default  '0' COMMENT  '镶嵌5',
`zbfl` int( 11  )  NOT  NULL default  '0' COMMENT  '装备分类',
 `cwid` text NOT  NULL  COMMENT  '宠物ID')
DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
if (!mysql_query($sql, $conn)) { throw new RuntimeException(mysql_error($conn)); }

?>




