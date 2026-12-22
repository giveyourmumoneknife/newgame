<?php
require_once __DIR__ . '/../wp/pet_skills.php';
include __DIR__ . '/../sql/mysql.php';
$bookId = (int) $npcc;
$books = xiyou_pet_skill_books();
if (!isset($books[$bookId]) || !xiyou_gem_location($wjid, 70, 0)) {
    echo '请前往开封广场宠物贩子处购买技能书。<br>';
} else {
    $book = $books[$bookId];
    $name = xiyou_pet_skill_book_name($book);
    echo $name . '<br>宠物' . $book['attribute'] . '+5%，售价500万银两。<br>';
    if (isset($_POST['book_buy'])) {
        if ($_POST['book_buy'] !== (string) $bookId) {
            echo '商品信息已变化，请重新选择。<br>';
        } else {
            $bookLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
            if (!$bookLock) {
                echo '背包正在处理中，请稍后重试。<br>';
            } else {
                try {
                    $notice = xiyou_pet_skill_purchase($conn, $wjid, $bookId);
                    echo $notice === null ? '购买成功。请在宠物技能书页面学习。<br>' : $notice . '<br>';
                } catch (Exception $error) {
                    error_log($error->getMessage());
                    echo '购买未能完成，请核对背包。<br>';
                } finally {
                    xiyou_template_unlock($bookLock);
                }
            }
        }
    } else {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 687;
        $npc[] = $bookId;
        $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
        ?>
        <form action="<?php echo $action; ?>" method="post">
            <input type="hidden" name="book_buy" value="<?php echo $bookId; ?>">
            <input type="submit" id="search1" value="确认购买">
        </form>
        <?php
    }
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 7;
    $npc[] = 632;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宠物贩子</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
