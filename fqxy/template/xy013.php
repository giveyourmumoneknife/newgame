<?php
require_once __DIR__ . '/../wp/character_skills.php';
include __DIR__ . '/../sql/mysql.php';

$skillId = is_scalar($npcc) ? (int) $npcc : 0;
$skillLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
if (!$skillLock) {
    echo '技能正在处理中，请稍后重试。<br>';
} else {
    try {
        $info = xiyou_character_skill_info($skillId);
        if (isset($_POST['skill_confirm'])) {
            $signature = isset($_POST['skill_signature']) && is_string($_POST['skill_signature']) ? $_POST['skill_signature'] : '';
            if ($_POST['skill_confirm'] !== '1' || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
                echo '技能升级信息有误，请重新确认。<br>';
            } else {
                $notice = xiyou_character_skill_upgrade($conn, $wjid, $skillId, $signature, $a1);
                echo $notice === null ? '技能升级成功！<br>' : $notice . '<br>';
            }
        }
        $snapshot = xiyou_character_skill_snapshot($conn, $wjid, $skillId);
        if (!$snapshot || $info['name'] === '') {
            echo '你尚未学会该技能。<br>';
        } else {
            $skill = $snapshot['skill'];
            $level = max(1, (int) $skill['jndj']);
            echo '<font color=red>' . $info['name'] . '</font><br>';
            echo $info['description'] . '<br>';
            if (xiyou_character_skill_can_upgrade($skillId)) {
                $effect = xiyou_character_skill_effect($skillId, $level);
                echo '技能等级：' . $level . '级<br>';
                echo '伤害倍率：' . $effect['damage'] . '倍（相对1级）<br>';
                echo '每次消耗内力：' . $effect['mp'] . '<br>';
                $recipe = $snapshot['recipe'];
                if (!$recipe) {
                    echo '技能已达最高等级。<br>';
                } else {
                    $nextEffect = xiyou_character_skill_effect($skillId, $recipe['next']);
                    echo '升级到' . $recipe['next'] . '级<br>';
                    echo '伤害倍率：' . $nextEffect['damage'] . '倍，内力消耗：' . $nextEffect['mp'] . '<br>';
                    echo '要求人物' . $recipe['characterLevel'] . '级（当前' . $snapshot['characterLevel'] . '级）<br>';
                    echo '消耗银两：' . $recipe['silver'] . '（当前' . $snapshot['payment']['silver'] . '）<br>';
                    if ($snapshot['characterLevel'] < $recipe['characterLevel']) {
                        echo '人物等级不足。<br>';
                    } elseif ($snapshot['payment']['missing']) {
                        echo '银两不足。<br>';
                    } else {
                        $cmid++;
                        $cdid[] = $cmid;
                        $clj[] = 13;
                        $npc[] = $skillId;
                        $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                        $signature = xiyou_character_skill_signature($wjid, $skill, $a1);
                        ?>
                        <form action="<?php echo $action; ?>" method="post">
                            <input type="hidden" name="skill_confirm" value="1">
                            <input type="hidden" name="skill_signature" value="<?php echo $signature; ?>">
                            <input id="search1" type="submit" value="确认升级">
                        </form>
                        <?php
                    }
                }
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '暂时无法处理技能信息，请重新进入技能页面核对。<br>';
    } finally {
        xiyou_template_unlock($skillLock);
    }
}

$cmid++;
$cdid[] = $cmid;
$clj[] = 12;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>我的技能</a><br>";
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
