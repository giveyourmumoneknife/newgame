<?php
require_once __DIR__ . '/../wp/pet_skills.php';
include __DIR__ . '/../sql/mysql.php';
$command = is_string($npcc) ? $npcc : '';
$petKey = '';
$selectedBook = 0;
$books = xiyou_pet_skill_books();
if (preg_match('/^([1-9][0-9]{0,3}_[0-9]{1,10})(?:_([0-9]{4}))?$/D', $command, $match)) {
    $petKey = $match[1];
    $selectedBook = isset($match[2]) ? (int) $match[2] : 0;
}
try {
    $pet = $petKey !== '' ? xiyou_pet_skill_pet($conn, $wjid, $petKey) : null;
    if (!$pet || ($selectedBook && !isset($books[$selectedBook]))) {
        echo '请重新选择宠物和技能书。<br>';
    } else {
        echo '宠物技能书<br>每只宠物可以学习四种永久被动技能，每种只需学习一次。<br>';
        if (isset($_POST['pet_learn'])) {
            if (!$selectedBook || $_POST['pet_learn'] !== (string) $selectedBook) {
                echo '技能书信息已变化，请重新选择。<br>';
            } else {
                $petLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
                if (!$petLock) {
                    echo '宠物正在处理中，请稍后重试。<br>';
                } else {
                    try {
                        $notice = xiyou_pet_skill_learn($conn, $wjid, $petKey, $selectedBook);
                        echo $notice === null ? '技能学习成功！<br>' : $notice . '<br>';
                        $pet = xiyou_pet_skill_pet($conn, $wjid, $petKey);
                    } finally {
                        xiyou_template_unlock($petLock);
                    }
                }
            }
        }
        if ($pet) {
            foreach ($books as $bookId => $book) {
                $learned = ((int) $pet['cwskills'] & $book['bit']) !== 0;
                $stock = xiyou_gem_recipe_stock(xiyou_pet_skill_book_stock($conn, $wjid, $bookId));
                echo $book['name'] . '（' . $book['attribute'] . '+5%）';
                if ($learned) {
                    echo ' 已学习<br>';
                } elseif ($stock < 1) {
                    echo ' 缺少技能书<br>';
                } elseif ($selectedBook === $bookId) {
                    echo ' 持有' . $stock . '本<br>';
                    $cmid++;
                    $cdid[] = $cmid;
                    $clj[] = 688;
                    $npc[] = $petKey . '_' . $bookId;
                    $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                    ?>
                    <form action="<?php echo $action; ?>" method="post">
                        <input type="hidden" name="pet_learn" value="<?php echo $bookId; ?>">
                        <input type="submit" id="search1" value="确认学习">
                    </form>
                    <?php
                } else {
                    $cmid++;
                    $cdid[] = $cmid;
                    $clj[] = 688;
                    $npc[] = $petKey . '_' . $bookId;
                    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>学习</a>（持有" . $stock . '本）<br>';
                }
            }
            echo '技能书可在开封广场的宠物贩子处购买。<br>';
        }
    }
} catch (Exception $error) {
    error_log($error->getMessage());
    echo '无法完成技能书操作，请核对宠物和背包。<br>';
}
if ($petKey !== '') {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 365;
    $npc[] = $petKey;
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宠物</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 362;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宠物列表</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
