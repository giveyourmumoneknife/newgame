<?php
header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>

    <!-- TemplateBeginEditable name="doctitle" -->
    <title>小轩西游</title>
    <!-- TemplateEndEditable -->
    <!-- TemplateBeginEditable name="head" -->
    <!-- TemplateEndEditable -->
</head>

<body>

<div style='width: device-width;display:block;word-break: break-all;word-wrap: break-word;'>


<?php
require_once __DIR__ . '/sql/game_login.php';
$playerId = isset($_GET['wjid']) ? $_GET['wjid'] : '';
$token = isset($_GET['pass']) ? $_GET['pass'] : '';
$zone = isset($_GET['qy']) ? $_GET['qy'] : '1';
xiyou_render_game_login($playerId, $token, $zone);
?>

</div>

</body>
</html>




