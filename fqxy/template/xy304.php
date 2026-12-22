<?php
require_once __DIR__ . '/../wp/material_gem.php';
include __DIR__ . '/../sql/mysql.php';

$gemRecipe = is_scalar($npcc) ? (string) $npcc : '';
$gemSources = array();
$gemMode = 'upgrade';
$isBatch = preg_match('/^(?:[1-9]|10)$/D', $gemRecipe) === 1;
if ($isBatch && xiyou_gem_location($wjid, 1, 15)) {
    $gemSources = xiyou_material_gem_group((int) $gemRecipe);
} elseif (preg_match('/^(upgrade|decompose)_([0-9]{2})$/D', $gemRecipe, $match)
    && xiyou_gem_location($wjid, 23, 32)) {
    $gemMode = $match[1];
    $gemSource = (int) $match[2];
    if (($gemMode === 'upgrade' && $gemSource >= 22 && $gemSource <= 66)
        || ($gemMode === 'decompose' && $gemSource >= 31 && $gemSource <= 75)) {
        $gemSources = array($gemSource);
    }
}
$gemNotice = '';
$gemResult = null;
$submitted = isset($_POST['gem_confirm']);
if (!$gemSources) {
    $gemNotice = '请选择有效的宝石配方并前往对应的宝石处理地点。';
} elseif ($submitted) {
    $validPost = isset($_POST['gem_recipe']) && $_POST['gem_recipe'] === $gemRecipe && $_POST['gem_confirm'] === '1';
    $quantity = null;
    $signature = null;
    if ($isBatch) {
        $signature = isset($_POST['gem_signature']) && is_string($_POST['gem_signature']) ? $_POST['gem_signature'] : '';
        $validPost = $validPost && preg_match('/^[a-f0-9]{64}$/D', $signature);
    } else {
        $postedQuantity = isset($_POST['gem_quantity']) ? $_POST['gem_quantity'] : null;
        $validPost = $validPost && is_string($postedQuantity) && preg_match('/^[1-9][0-9]{0,9}$/D', $postedQuantity)
            && (float) $postedQuantity <= 2147483647;
        if ($validPost) {
            $quantity = (int) $postedQuantity;
        }
    }
    if (!$validPost) {
        $gemNotice = '宝石操作信息已变化，请重新选择。';
    } else {
        $gemLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
        if (!$gemLock) {
            $gemNotice = '背包正在处理中，请稍后重试。';
        } else {
            try {
                $gemResult = xiyou_material_gem_apply($conn, $wjid, $gemSources, $gemMode, $quantity, $signature);
                if (isset($gemResult['error'])) {
                    $gemNotice = $gemResult['error'];
                } else {
                    echo '宝石' . ($gemMode === 'upgrade' ? '合成' : '分解') . '成功：<br>';
                    foreach ($gemResult['plan'] as $conversion) {
                        echo '消耗' . xiyou_material_gem_name($conversion['source']) . 'x' . $conversion['spent'] . '，获得';
                        echo xiyou_material_gem_name($conversion['target']) . 'x' . $conversion['received'] . '<br>';
                    }
                }
            } catch (Exception $error) {
                error_log($error->getMessage());
                $gemNotice = '宝石操作未能完成，请刷新后核对物品。';
            } finally {
                xiyou_template_unlock($gemLock);
            }
        }
    }
}
if ($gemNotice !== '') {
    echo htmlspecialchars($gemNotice, ENT_QUOTES, 'UTF-8') . '<br>';
}
if ($gemSources && (!$gemResult || isset($gemResult['error']))) {
    try {
        $stock = xiyou_material_gem_quantities(xiyou_material_gem_rows($conn, $wjid));
        $plan = xiyou_material_gem_plan($stock, $gemSources, $gemMode);
        if (!$plan) {
            echo '背包中没有满足条件的宝石。<br>';
        } else {
            $cmid++;
            $cdid[] = $cmid;
            $clj[] = 304;
            $npc[] = $gemRecipe;
            $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
            if ($isBatch) {
                echo '本次一键合成：<br>';
                foreach ($plan as $conversion) {
                    echo xiyou_material_gem_name($conversion['source']) . 'x' . $conversion['spent'] . ' → ';
                    echo xiyou_material_gem_name($conversion['target']) . 'x' . $conversion['received'] . '<br>';
                }
            } else {
                $conversion = $plan[0];
                $unitCost = $gemMode === 'upgrade' ? 5 : 1;
                $unitGain = $gemMode === 'upgrade' ? 1 : 4;
                $maximum = (int) ($conversion['spent'] / $unitCost);
                echo '每份：' . xiyou_material_gem_name($conversion['source']) . 'x' . $unitCost . ' → ';
                echo xiyou_material_gem_name($conversion['target']) . 'x' . $unitGain . '<br>';
                echo '最多可处理' . $maximum . '份。<br>';
            }
            ?>
            <form action="<?php echo $action; ?>" method="post">
                <input type="hidden" name="gem_confirm" value="1">
                <input type="hidden" name="gem_recipe" value="<?php echo htmlspecialchars($gemRecipe, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($isBatch) { ?>
                    <input type="hidden" name="gem_signature" value="<?php echo xiyou_material_gem_plan_signature($plan); ?>">
                <?php } else { ?>
                    份数：<input type="number" name="gem_quantity" value="1" min="1" max="<?php echo $maximum; ?>" id="search" required><br>
                <?php } ?>
                <input type="submit" id="search1" value="<?php echo $gemMode === 'upgrade' ? '确认合成' : '确认分解'; ?>">
            </form>
            <?php
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '暂时无法读取宝石配方。<br>';
    }
}
if ($gemSources) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $isBatch ? 303 : 7;
    $npc[] = $isBatch ? 0 : ($gemMode === 'upgrade' ? 284 : 285);
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回宝石处理</a><br>";
}
$cmid++;
$cdid[] = $cmid;
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
echo '----------------------<br>';
include __DIR__ . '/fhgame.php';
