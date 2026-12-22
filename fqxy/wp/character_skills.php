<?php
require_once __DIR__ . '/character_skill_rules.php';
require_once __DIR__ . '/socket_gem.php';

function xiyou_character_skill_row($connection, $playerId, $skillId)
{
    $table = 'jnn' . (int) $playerId;
    $skillId = (int) $skillId;
    $rows = xiyou_gem_recipe_rows($connection, $table, "jnid=$skillId", 'id,jnid,jndj');
    return count($rows) === 1 ? $rows[0] : null;
}

function xiyou_character_skill_signature($playerId, array $skill, $sid)
{
    return hash_hmac('sha256', $playerId . ':' . $skill['id'] . ':' . $skill['jnid'] . ':' . $skill['jndj'], $sid);
}

function xiyou_character_skill_snapshot($connection, $playerId, $skillId)
{
    $playerId = (int) $playerId;
    $skill = xiyou_character_skill_row($connection, $playerId, $skillId);
    if (!$skill) {
        return null;
    }
    $recipe = xiyou_character_skill_upgrade_recipe($skillId, $skill['jndj']);
    $snapshot = array('skill' => $skill, 'recipe' => $recipe);
    if ($recipe) {
        $character = mysql_fetch_assoc(xiyou_gem_query($connection, "SELECT dj FROM all_zt WHERE wjid=$playerId"));
        if (!$character) {
            throw new RuntimeException('角色记录不存在');
        }
        $snapshot['characterLevel'] = (int) $character['dj'];
        $snapshot['payment'] = xiyou_craft_payment_snapshot($connection, $playerId, $recipe);
    }
    return $snapshot;
}

function xiyou_character_skill_upgrade($connection, $playerId, $skillId, $signature, $sid)
{
    $playerId = (int) $playerId;
    $table = 'jnn' . $playerId;
    $skillId = (int) $skillId;
    xiyou_gem_query($connection, "LOCK TABLES $table WRITE,all_yl WRITE,all_zt READ");
    try {
        $snapshot = xiyou_character_skill_snapshot($connection, $playerId, $skillId);
        if (!$snapshot || !$snapshot['recipe']) {
            return '该技能无法继续升级。';
        }
        $skill = $snapshot['skill'];
        if (!hash_equals(xiyou_character_skill_signature($playerId, $skill, $sid), $signature)) {
            return '技能等级已变化，请重新确认。';
        }
        $recipe = $snapshot['recipe'];
        if ($snapshot['characterLevel'] < $recipe['characterLevel']) {
            return '人物等级不足。';
        }
        if ($snapshot['payment']['missing']) {
            return '银两不足。';
        }
        $rowId = (int) $skill['id'];
        $oldLevel = (int) $skill['jndj'];
        $nextLevel = $recipe['next'];
        xiyou_craft_commit($connection, $playerId, $snapshot['payment'], $recipe['silver'], array('jn.ini', 'yl.ini'),
            function () use ($connection, $table, $rowId, $skillId, $oldLevel, $nextLevel) {
                xiyou_gem_query($connection, "UPDATE $table SET jndj=$nextLevel WHERE id=$rowId AND jnid=$skillId AND jndj=$oldLevel");
                if (mysql_affected_rows($connection) !== 1) {
                    throw new RuntimeException('技能记录已变化');
                }
            });
    } finally {
        mysql_query('UNLOCK TABLES', $connection);
    }
    return null;
}
