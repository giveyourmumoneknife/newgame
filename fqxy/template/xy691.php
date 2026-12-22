<?php
require_once __DIR__ . '/../wp/pet_rebirth.php';
include __DIR__ . '/../sql/mysql.php';
$petKey = is_string($npcc) && preg_match('/^[1-9][0-9]{0,3}_[0-9]{1,10}$/D', $npcc) ? $npcc : '';
echo '宠物转生<br>一转要求159级；二转要求199级且已完成一转。<br>转生后等级回到1级、经验清零，每次永久增加20%基础成长。星级、品质、变异、装备、技能和部位精炼均保留。<br>';
if (!xiyou_gem_location($wjid, 22, 6)) {
    echo '请前往地府轮回司进行转生。<br>';
} else {
    try {
        include __DIR__ . '/../ini/cw_ini.php';
        xiyou_pet_rebirth_ensure_column($conn, $wjid);
        if ($petKey === '') {
            $table = 'cw' . (int) $wjid;
            $pets = xiyou_gem_query($conn, "SELECT id,cwid,cwmz,cwdj,cwrebirth FROM $table ORDER BY id");
            if (mysql_num_rows($pets) === 0) {
                echo '你还没有宠物。<br>';
            }
            while ($pet = mysql_fetch_assoc($pets)) {
                $cmid++;
                $cdid[] = $cmid;
                $clj[] = 691;
                $npc[] = $pet['cwid'] . '_' . $pet['id'];
                $name = htmlspecialchars(xiyou_pet_rebirth_name($pet), ENT_QUOTES, 'UTF-8');
                echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>$name</a>（" . $pet['cwdj'] . '级，' . $pet['cwrebirth'] . '转）<br>';
            }
        } else {
            if (isset($_POST['pet_rebirth_confirm'])) {
                $signature = isset($_POST['pet_rebirth_signature']) && is_string($_POST['pet_rebirth_signature']) ? $_POST['pet_rebirth_signature'] : '';
                if ($_POST['pet_rebirth_confirm'] !== '1' || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
                    echo '转生信息已变化，请重新选择。<br>';
                } else {
                    $rebirthLock = xiyou_template_lock(__DIR__ . '/../ache/' . (int) $wjid . '/' . (int) $wjid . '_lock.txt');
                    if (!$rebirthLock) {
                        echo '宠物正在处理中，请稍后重试。<br>';
                    } else {
                        try {
                            $notice = xiyou_pet_rebirth_apply($conn, $wjid, $petKey, $signature);
                            if ($notice === null) {
                                echo '宠物转生成功！<br>';
                                try {
                                    $zbid = $petKey;
                                    $cwidd = $petKey;
                                    include __DIR__ . '/../wj/cwztt.php';
                                    $petHealth = $cwxx1['血'];
                                    $petMana = $cwxx1['蓝'];
                                    include __DIR__ . '/../ini/cw_ini.php';
                                    $iniFile->iniFileHandle['宠物hp'][$petKey] = $petHealth;
                                    $iniFile->iniFileHandle['宠物mp'][$petKey] = $petMana;
                                    $iniFile->save();
                                } catch (Exception $refreshError) {
                                    error_log($refreshError->getMessage());
                                    echo '宠物属性将在下次查看时刷新。<br>';
                                }
                            } else {
                                echo $notice . '<br>';
                            }
                        } finally {
                            xiyou_template_unlock($rebirthLock);
                        }
                    }
                }
            }
            $pet = xiyou_pet_rebirth_record($conn, $wjid, $petKey);
            if ($pet) {
                echo '宠物：' . htmlspecialchars(xiyou_pet_rebirth_name($pet), ENT_QUOTES, 'UTF-8') . '<br>';
                echo '等级：' . $pet['cwdj'] . '，转生：' . $pet['cwrebirth'] . '/2<br>';
            }
            $snapshot = xiyou_pet_rebirth_snapshot($conn, $wjid, $petKey);
            if (isset($snapshot['error'])) {
                echo $snapshot['error'] . '<br>';
            } else {
                $item = $snapshot['recipe']['materials'][0];
                echo '消耗：' . xiyou_gem_recipe_material_name($item) . 'x1<br>';
                if ($snapshot['missing']) {
                    echo '缺少转生丹，可在轮回司兑换。<br>';
                } elseif ($snapshot['invalidQuantity']) {
                    echo '背包物品数量超出可保存范围。<br>';
                } else {
                    $cmid++;
                    $cdid[] = $cmid;
                    $clj[] = 691;
                    $npc[] = $petKey;
                    $action = "xy.php?uid=$wjid&amp;cmd=$cmid&amp;sid=" . rawurlencode($a1);
                    ?>
                    <form action="<?php echo $action; ?>" method="post">
                        <input type="hidden" name="pet_rebirth_confirm" value="1">
                        <input type="hidden" name="pet_rebirth_signature" value="<?php echo $snapshot['signature']; ?>">
                        <input type="submit" id="search1" value="确认转生">
                    </form>
                    <?php
                }
            }
        }
    } catch (Exception $error) {
        error_log($error->getMessage());
        echo '宠物转生未能完成，请核对宠物及道具。<br>';
    }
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
$clj[] = 2;
$npc[] = 0;
echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>返回游戏</a><br>";
