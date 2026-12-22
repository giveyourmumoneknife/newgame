<?php
require_once __DIR__ . '/../wj/house.php';
include __DIR__ . '/../sql/mysql.php';

$house = xiyou_owned_house($conn, $wjid);
if (!$house || !xiyou_inside_own_house($wjid, $house['fzfl'])) {
    echo '<font color="black">请在自己的住宅中与管家交谈后改名。</font><br>';
} else {
    $houseId = (int) $house['fzid'];
    $canRename = (int) $house['fzfl'] === 2 && (int) $house['fzgm'] > 0;
    if (isset($_POST['submit'])) {
        $name = xiyou_house_name(isset($_POST['house_name']) ? $_POST['house_name'] : null);
        $submittedHouse = isset($_POST['house_id']) ? $_POST['house_id'] : null;
        if (!$canRename) {
            echo '<font color="red">当前住宅没有剩余改名次数。</font><br>';
        } elseif ($submittedHouse !== (string) $houseId) {
            echo '<font color="red">住宅信息已变化，请重新操作。</font><br>';
        } elseif ($name === null) {
            echo '<font color="red">住宅名称应为1至7个字母、汉字或数字。</font><br>';
        } elseif ($name === $house['fzmz']) {
            echo '<font color="red">请输入一个新的名称。</font><br>';
        } elseif (xiyou_rename_house($conn, $wjid, $houseId, $name)) {
            echo '<font color="red">住宅改名成功。</font><br>';
            $house = xiyou_owned_house($conn, $wjid);
            $canRename = $house && (int) $house['fzgm'] > 0;
        } else {
            echo '<font color="red">改名失败，请刷新后重试。</font><br>';
        }
    }
    if ($house) {
        echo '当前住宅：' . htmlspecialchars($house['fzmz'], ENT_QUOTES, 'UTF-8') . '<br>';
        if ((int) $house['fzfl'] !== 2) {
            echo '民宅及官宅使用原有名称。<br>';
        } elseif (!$canRename) {
            echo '住宅已用完改名次数。<br>';
        } else {
            echo '剩余改名次数：' . (int) $house['fzgm'] . '<br>';
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 165;
            $npc[] = 0;
            ?>
            <form action="xy.php?uid=<?php echo (int) $wjid; ?>&amp;cmd=<?php echo $cmid; ?>&amp;sid=<?php echo rawurlencode($a1); ?>" method="post">
                <input type="hidden" name="house_id" value="<?php echo $houseId; ?>">
                <input type="text" name="house_name" id="search" maxlength="7" placeholder="输入新住宅名" required><br>
                <input type="submit" name="submit" id="search1" value="确认改名">
            </form>
            <?php
        }
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo '<a href="xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1) . '">返回游戏</a><br>';
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
