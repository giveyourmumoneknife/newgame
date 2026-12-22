<?php

function xiyou_pet_rebirth_items()
{
    return array(
        1111 => array('name' => '【勾魂鬼玉】', 'description' => '由勾魂兑换而成，可在地府轮回司兑换宠物转生丹。', 'category' => 2),
        1112 => array('name' => '【引魄鬼玉】', 'description' => '由引魄兑换而成，可在地府轮回司兑换宠物转生丹。', 'category' => 2),
        1113 => array('name' => '〖宠物一转丹〗', 'description' => '159级宠物第一次转生所需材料，在地府轮回司使用。', 'category' => 4),
        1114 => array('name' => '〖宠物二转丹〗', 'description' => '199级一转宠物第二次转生所需材料，在地府轮回司使用。', 'category' => 4)
    );
}

function xiyou_pet_rebirth_rule($stage)
{
    $rules = array(0 => array('level' => 159, 'item' => 1113), 1 => array('level' => 199, 'item' => 1114));
    return isset($rules[$stage]) ? $rules[$stage] : null;
}

function xiyou_pet_rebirth_growth($value, $stage)
{
    return (int) floor(max(0, $value) * max(0, min(2, (int) $stage)) / 5);
}
