<?php

//获取自己属性
//调用zt.ini是否存在
include("./ini/zt_ini.php");
include("./wj/ztt.php");

include("./ini/zt_ini.php");
$wjxx=($iniFile->getCategory('玩家信息'));
//动态祝福加成数据
include("./wj/zfzt.php");

//获取返回战斗页面
include("./ini/npc_ini.php");
$yymid=($iniFile->getItem('怪物2号属性','初始'));
$cljpost=$yymid;
//获取返回战斗页面






if($cljpost ==389){


if($ncww02 >0){//优先获得宠物数据
//获取玩家属性
include("./ini/pkxx_ini.php");
# 获取一个分类下所有数据$
$guaiwu=($iniFile->getCategory('怪物2号属性'));

} else{
//获取玩家属性
include("./ini/pkxx_ini.php");	
# 获取一个分类下所有数据$
$guaiwu=($iniFile->getCategory('怪物1号属性'));

} 


} else{
//获取怪物属性
include("./ini/npc_ini.php");	
# 获取一个分类下所有数据$
$guaiwu=($iniFile->getCategory('怪物1号属性'));
} 


$gw1=$guaiwu[冰攻]-$wjxx1[冰防];
$gw2=$guaiwu[火攻]-$wjxx1[火防];
$gw3=$guaiwu[雷攻]-$wjxx1[雷防];
$gw4=$wjxx1[冰攻]-$guaiwu[冰防];
$gw5=$wjxx1[火攻]-$guaiwu[火防];
$gw6=$wjxx1[雷攻]-$guaiwu[雷防];
$gg1=$gw1+$gw2+$gw3;
$gg2=$gw4+$gw5+$gw6;
//伤害公式


require_once __DIR__ . '/../wp/character_skill_rules.php';
include("./ini/jn_ini.php");
$combatSkillId = isset($jnidd) ? (int) $jnidd : 0;
$jnlvl = $iniFile->getItem('技能等级', $combatSkillId);
$characterSkillEffect = xiyou_character_skill_effect($combatSkillId, $jnlvl);
$jnsh = $characterSkillEffect['damage'];
$kcmp = $characterSkillEffect['mp'];
