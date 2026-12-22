<?php
require_once __DIR__ . '/../wj/house_shop.php';
include __DIR__ . '/../sql/mysql.php';

$shopChoice = (int) $npcc;
$shopPage = $houseShopMode === 'purchase' ? 151 : 152;
$shopMessage = '';
$shopPrompt = '';
$shopHouseId = 0;
$shopLocation = xiyou_house_shop_location($wjid);
if (!$shopLocation) {
    $shopMessage = '请前往开封广场的房屋管理所办理。';
} elseif ($houseShopMode === 'purchase') {
    $shopProducts = xiyou_house_shop_products();
    if (!isset($shopProducts[$shopChoice])) {
        $shopMessage = '请选择有效的住宅类型。';
    } elseif (xiyou_owned_house($conn, $wjid)) {
        $shopMessage = '每个角色限购一套住宅。';
    } else {
        $shopProduct = $shopProducts[$shopChoice];
        $shopPrompt = '购买' . $shopProduct['name'] . '需要' . $shopProduct['price'] . '。';
    }
} else {
    $shopHouse = xiyou_owned_house($conn, $wjid);
    if (!$shopHouse || !in_array($shopChoice, array(1, 2), true) || (int) $shopHouse['fzfl'] !== $shopChoice) {
        $shopMessage = '你没有这类住宅可以出售。';
    } else {
        $shopHouseId = (int) $shopHouse['fzid'];
        $shopPrompt = '出售' . $shopHouse['fzmz'] . '将获得' . ($shopChoice === 1 ? '100万银两' : '50金豆') . '，并清空该住宅的全部家具。';
    }
}
if (isset($_POST['house_confirm']) && $shopPrompt !== '') {
    if ($_POST['house_confirm'] !== $houseShopMode || !isset($_POST['house_choice'], $_POST['house_id'])
        || $_POST['house_choice'] !== (string) $shopChoice || $_POST['house_id'] !== (string) $shopHouseId) {
        $shopMessage = '住宅信息已变化，请返回房屋管理员重新操作。';
    } else {
        $shopLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
        if (!$shopLock) {
            $shopMessage = '住宅正在处理中，请稍后重试。';
        } else {
            try {
                if ($houseShopMode === 'purchase') {
                    $shopMessage = include __DIR__ . '/../wj/gmfz.php';
                } else {
                    $shopMessage = include __DIR__ . '/../wj/csfz.php';
                }
            } catch (Exception $error) {
                error_log($error->getMessage());
                $shopMessage = '住宅操作未能完成，请刷新后核对住宅和余额。';
            } finally {
                xiyou_template_unlock($shopLock);
            }
        }
    }
    $shopPrompt = '';
}
if ($shopMessage !== '') {
    echo '<font color="black">' . htmlspecialchars($shopMessage, ENT_QUOTES, 'UTF-8') . '</font><br>';
}
if ($shopPrompt !== '') {
    echo htmlspecialchars($shopPrompt, ENT_QUOTES, 'UTF-8') . '<br>';
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $shopPage;
    $npc[] = $shopChoice;
    ?>
    <form method="post" action="xy.php?uid=<?php echo (int) $wjid; ?>&amp;cmd=<?php echo $cmid; ?>&amp;sid=<?php echo rawurlencode($a1); ?>">
        <input type="hidden" name="house_confirm" value="<?php echo $houseShopMode; ?>">
        <input type="hidden" name="house_choice" value="<?php echo $shopChoice; ?>">
        <input type="hidden" name="house_id" value="<?php echo $shopHouseId; ?>">
        <input type="submit" id="search1" value="<?php echo $houseShopMode === 'purchase' ? '确认购买' : '确认出售'; ?>">
    </form>
    <?php
}
if ($shopLocation) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 7;
    $npc[] = 635;
    echo '<a href="xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1) . '">返回房屋管理员</a><br>';
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo '<a href="xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1) . '">返回游戏</a><br>';
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
