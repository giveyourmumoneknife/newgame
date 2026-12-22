<?php
require_once __DIR__ . '/../wp/npc_exchange.php';
$availableRecipes = xiyou_npc_exchange_recipes();
foreach ($exchangeChoices as $exchangeId) {
    $recipe = $availableRecipes[$exchangeId];
    $reward = xiyou_npc_exchange_item_info($recipe['reward']);
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = 689;
    $npc[] = $exchangeId;
    echo xiyou_equipment_craft_description($recipe) . '兑换';
    echo "<a href='xy.php?uid=$wjid&&cmd=$cmid&&sid=$a1'>" . $reward['name'] . 'x' . $recipe['reward']['quantity'] . '</a><br>';
}
