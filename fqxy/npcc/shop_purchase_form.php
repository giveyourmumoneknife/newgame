<?php
// Each displayed form gets a fresh command mapped to this item detail page.
$dqwp = 0;
$purchaseItemId = (int) $wpid;
if (isset($_POST['submit'])) {
    $sl = isset($_POST['sl']) && is_string($_POST['sl']) ? $_POST['sl'] : '';
    $sll = preg_match('/^\d+$/D', $sl);
    include $purchaseHandler;
    if ($dqwp === 1) {
        return;
    }
}

$cmid++;
$cdid[] = $cmid;
$clj[] = $purchasePage;
$npc[] = $purchaseItemId;
$purchaseAction = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
echo '<font color=black>请输入你要购买多少' . $wpmz . '呢？</font><br>';
?>
<form action="<?php echo $purchaseAction; ?>" method="post">
    <input type="tel" name="sl" placeholder="请输入" id="search" onkeyup="this.value=this.value.replace(/\D/g,'')" onafterpaste="this.value=this.value.replace(/\D/g,'')">
    <br>
    <input type="submit" name="submit" value="购买" id="search1">
    <br>
</form>
<br><br>
