<?php
function xiyou_character_skill_info($skillId)
{
    $jnidd = (int) $skillId;
    $jnmz = $jnms = '';
    include __DIR__ . '/jnxx.php';
    return array('name' => $jnmz, 'description' => $jnms);
}

function xiyou_character_skill_can_upgrade($skillId)
{
    return in_array((int) $skillId, array(1, 2, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14), true);
}

function xiyou_character_skill_effect($skillId, $level)
{
    $skillId = (int) $skillId;
    $level = xiyou_character_skill_can_upgrade($skillId) ? max(1, min(11, (int) $level)) : 1;
    // Keep the original damage curve and scale the original combat MP costs.
    $damage = array(1, 1.1, 1.2, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9, 2, 2.1);
    $mpCurve = array(10, 15, 20, 25, 30, 35, 40, 45, 50, 60, 70);
    $baseMp = $skillId === 2 ? 2 : ($skillId >= 3 && $skillId <= 14 ? 5 : 0);
    return array(
        'damage' => $damage[$level - 1],
        'mp' => (int) ceil($baseMp * $mpCurve[$level - 1] / 10)
    );
}

function xiyou_character_skill_upgrade_recipe($skillId, $level)
{
    $level = max(1, (int) $level);
    if (!xiyou_character_skill_can_upgrade($skillId) || $level >= 11) {
        return null;
    }
    return array(
        'next' => $level + 1,
        'characterLevel' => $level * 10,
        'silver' => (string) (10000 * $level * $level),
        'materials' => array()
    );
}
