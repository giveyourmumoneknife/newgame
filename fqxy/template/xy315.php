<?php
require_once __DIR__ . '/../fb/dungeon_state.php';
include __DIR__ . '/../sql/mysql.php';
$dungeonId = (int) $npcc;
$definition = xiyou_dungeon_definition($dungeonId);
if (!$definition || $dungeonId > 30) {
    echo '没有找到对应的副本。<br>';
} else {
    echo '重置' . $definition['name'] . '【' . $definition['difficulty'] . '】<br>消耗：【副本重置令】x1。<br>';
    if (isset($_POST['dungeon_reset'])) {
        if ($_POST['dungeon_reset'] !== (string) $dungeonId) {
            echo '重置信息已变化，请重新选择。<br>';
        } else {
            $lock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
            if (!$lock) {
                echo '副本正在处理中，请稍后再试。<br>';
            } else {
                try {
                    $notice = xiyou_dungeon_begin($conn, $wjid, $dungeonId, true);
                    echo $notice === null ? '副本重置成功，请再次完成击杀任务。<br>' : $notice . '<br>';
                } catch (Exception $error) {
                    error_log($error->getMessage());
                    echo '重置副本时出现异常，请刷新确认状态。<br>';
                } finally {
                    xiyou_template_unlock($lock);
                }
            }
        }
    } else {
        $cmid++;
        $cdid[] = $cmid;
        $clj[] = 315;
        $npc[] = $dungeonId;
        $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
        ?>
        <form action="<?php echo $action; ?>" method="post">
            <input type="hidden" name="dungeon_reset" value="<?php echo $dungeonId; ?>">
            <input type="submit" id="search1" value="确认重置">
        </form>
        <?php
    }
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 316;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回副本重置</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
