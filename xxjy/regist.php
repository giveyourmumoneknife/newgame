<?php
header("Content-type: text/html; charset=utf-8");
error_reporting(E_ALL & ~E_NOTICE);
require_once __DIR__ . '/../config/auth.php';
date_default_timezone_set('PRC');
$zcxx = '';
if (isset($_POST['submit'])) {
    $username = isset($_POST['zc1']) ? $_POST['zc1'] : '';
    $password = isset($_POST['zc2']) ? $_POST['zc2'] : '';
    $confirmation = isset($_POST['zc3']) ? $_POST['zc3'] : '';
    $security = isset($_POST['zc4']) ? $_POST['zc4'] : '';
    $nickname = isset($_POST['zc6']) && is_string($_POST['zc6']) ? trim($_POST['zc6']) : '';
    $error = '';
    if (!xiyou_valid_account_text($username) || !xiyou_valid_account_text($password)
        || !xiyou_valid_account_text($security)) {
        $error = '账号、密码和安全码必须为6-12位字母、数字或允许的符号';
    } elseif ($password !== $confirmation) {
        $error = '两次密码不一致';
    } elseif ($security === '12345678' || $security === $password) {
        $error = '请设置独立的安全码';
    } elseif (!preg_match('/^[\p{L}\p{N}_-]{1,16}$/uD', $nickname)) {
        $error = '昵称必须为1至16个字母、汉字或数字';
    } else {
        $conn = xiyou_database('xxjyuser');
        $name = mysql_real_escape_string($nickname, $conn);
        $user = mysql_real_escape_string($username, $conn);
        $lock = mysql_fetch_row(mysql_query("SELECT GET_LOCK('xiyou:register', 10)", $conn));
        if (!$lock || (int) $lock[0] !== 1) {
            $error = '注册服务繁忙，请稍后重试';
        } else {
            try {
                $existing = mysql_query("SELECT uid FROM o_user_list WHERE username='$user' OR name='$name'", $conn);
                if (!$existing) {
                    throw new RuntimeException(mysql_error($conn));
                }
                if (mysql_num_rows($existing)) {
                    $error = '该账号或昵称已存在';
                } else {
                    // ID 10000001 is reserved by the original game for GM privileges.
                    $row = mysql_fetch_row(mysql_query('SELECT COALESCE(MAX(uid), 1) FROM o_user_list', $conn));
                    $uid = max(2, (int) $row[0] + 1);
                    $hash = mysql_real_escape_string(password_hash($password, PASSWORD_BCRYPT), $conn);
                    $securityHash = mysql_real_escape_string(password_hash($security, PASSWORD_BCRYPT), $conn);
                    $date = date('Y,n,j,G,i,s');
                    $query = "INSERT INTO o_user_list (uid,m_id,name,username,password,n,y,r,s,f,m,ma,aqm)
                              VALUES ($uid,'0','$name','$user','$hash',$date,'$hash','$securityHash')";
                    if (!mysql_query($query, $conn)) {
                        throw new RuntimeException(mysql_error($conn));
                    }
                }
            } finally {
                mysql_query("SELECT RELEASE_LOCK('xiyou:register')", $conn);
                mysql_close($conn);
            }
        }
        if ($error === '') {
            header('Location: xxjyzc.php?zh=' . rawurlencode($username));
            exit;
        }
    }
    $zcxx = '<font color=red>' . $error . '</font>';
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head lang="en">
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width,height=device-height,inital-scale=1.0,maximum-scale=1.0,user-scalable=no;">
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="format-detection" content="telephone=no">
    <title>小轩游戏-注册</title>

    <link rel="stylesheet" href="../css/touchScreen/mobile.css"/>
    <link rel="stylesheet" href="../css/touchScreen/ch5game.css"/>
    <link rel="stylesheet" href="../css/touchScreen/ccolorbutton.css"/>
    <link rel="icon" href="../img/favicon.png" type="image/x-icon"/>
    <style type="text/css">
        #search {
            width: 235px;
            height: 32px;
            border-radius: 10px;
            margin-top: 5px;
            margin-bottom: 5px;
            border: 1px solid #ccc;
            background-color: transparent;
            transition: border-color ease-in-out .15s, box-shadow ease-in-out .15s;
        }

        #search1 {
            width: 82px;
            height: 38px;
            background: #0086DB;
            border: 0;
            border-radius: 10px;
            margin-top: 5px;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        input:focus {
            border-color: #66AFE9 !important;
            outline: 0;
            -webkit-box-shadow: inset 0 1px 1px rgba(0, 0, 0, .075), 0 0 8px rgba(102, 175, 233, 0.6);
            -moz-box-shadow: inset 0 1px 1px rgba(0, 0, 0, .075), 0 0 8px rgba(102, 175, 233, 0.6);
            box-shadow: inset 0 1px 1px rgba(0, 0, 0, .075), 0 0 8px rgba(102, 175, 233, 0.6);
        }

        ::-webkit-input-placeholder {
            text-indent: 20px;
            font-size: 16px;
        }

        ::-moz-input-placeholder {
            text-indent: 20px;
            font-size: 16px;
        }

        a {
            color: #0077E0;
        }

        table {
            max-width: 600px;
            min-width: 280px;
        }

        td {
            height: 30px;
        }

        .lbg {
            height: 20px;
            border-bottom: 1px solid #DCDCDC;
        }

        .btable {
            border-top: 1px solid #9DB3C5;
        }

        .circle {
            width: 16px;
            height: 16px;
            line-height: 16px;
            -moz-border-radius: 8px;
            -webkit-border-radius: 8px;
            border-radius: 8px;
            color: #fff;
            text-align: center;
            font-size: 10px;
        }

        .red.circle {
            background: #e62727;
        }

        .orange.circle {
            background: #ff5c00;
        }

        .pink.circle {
            background: #e22092;
        }

        .green.circle {
            background: #56A418;
        }

        .blue.circle {
            background: #2981e4;
        }

        .err {
            color: red;
            font-size: 13px;
        }
    </style>
</head>
<body>





<div class="g-hd f-cb">

    <img src="../images/logo1.jpg" alt="">

    <div align="right">
        <div style="margin-right: 10px;" class="m-icon-list">
            <br/>

        </div>
    </div>
</div>
<div class="g-mn">
    <div class="m-box">
        <div class="m-box-hd" style="margin-left: 3%;">


            <div class="tt">
                <? echo $zcxx; ?><br>
                小轩一站式通行证注册
            </div>
        </div>
        <div class="m-box-mn" style="padding: 5px 10px 0px 10px;">


            <form action="<? echo "regist.php"; ?>" method="post">
                昵----称：&nbsp&nbsp&nbsp&nbsp<input type="text" name="zc6" placeholder="昵称" id='search'><font color=red>（4个字符以下）</font><br>
                账----号：&nbsp&nbsp&nbsp&nbsp<input type="text" name="zc1" placeholder="账号" id='search'><font color=red>（6-12位的字母或数字）</font><br>
                密----码：&nbsp&nbsp&nbsp&nbsp<input type="password" name="zc2" placeholder="密码" id='search'><font color=red>（6-12位的字母或数字）</font><br>
                确认密码：&nbsp&nbsp<input type="password" name="zc3" placeholder="确认密码" id='search'><font color=red>（6-12位的字母或数字）</font><br>
                安 全 码：&nbsp&nbsp<input type="password" name="zc4" placeholder="安全码" id='search'><font color=red>（6-12位，用于找回密码）</font><br>
                <!--[注册码]：&nbsp&nbsp&nbsp<input  type="text" name="zc5" placeholder="注册码"id='search'><font color=red>（请向加QQ群54665469索要）</font><br>-->
                <input type="submit" name="submit" value="注册" id="search1"/><br>
            </form>


            <br>
            <a href='/xxjy/login.php'><font color=blue>返回登录</font></a>
            <br>
            <br>
            <br>


            <div class="article-content" style="font-size: 15px;margin-top: 10px;">

            </div>
        </div>
    </div>
</div>
<div class="g-ft f-cb">

    <div class="f-fr"><a href="../index.php" class="to-top">返回官网</a><br/></div>
</div>
</body>
</html>




