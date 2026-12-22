<?php
$dqwp = 0;
$wpjd = $wpwng;
if ($wpjd < 1) {
    echo '<font color=black>对不起' . $wpmz . '价格有误，联系GM解决</font><br>';
    return;
}
$purchasePage = 423;
$purchaseHandler = __DIR__ . '/mdx06.php';
include __DIR__ . '/shop_purchase_form.php';
