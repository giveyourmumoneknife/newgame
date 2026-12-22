<?php
require_once __DIR__ . '/../fb/dungeon_state.php';
include __DIR__ . '/../sql/mysql.php';

$dungeonCatalog = require __DIR__ . '/../fb/catalog.php';
if (!isset($dungeonCatalog[$fb])) {
    throw new RuntimeException('无效的副本类型');
}
$familyIds = $dungeonCatalog[$fb]['ids'];
list($fbid1, $fbid2, $fbid3, $fbid4) = $familyIds;
$inina = $fb . '_fb.ini';
$path = 'ache/' . $wjid;
$file = $path . '/' . $inina;
foreach ($familyIds as $dungeonCacheId) {
    $dungeonRun = xiyou_dungeon_initial_run($conn, $wjid, $dungeonCacheId);
    $iniFile = xiyou_dungeon_write_cache($wjid, xiyou_dungeon_definition($dungeonCacheId), $dungeonRun);
}
