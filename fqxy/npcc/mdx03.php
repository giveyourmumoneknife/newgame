<?php
$dqwp = 0;
if ($wpjd < 1) {
    echo '<font color=black>对不起' . $wpmz . '价格有误，联系GM解决</font><br>';
    return;
}
$purchasePage = 55;
$purchaseHandler = __DIR__ . '/mdx04.php';
include __DIR__ . '/shop_purchase_form.php';
