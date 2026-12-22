<?php

function xiyou_pet_skill_books()
{
    return array(
        1107 => array('name' => '强身', 'attribute' => '生命上限', 'bit' => 1),
        1108 => array('name' => '强攻', 'attribute' => '攻击', 'bit' => 2),
        1109 => array('name' => '灵法', 'attribute' => '魔攻', 'bit' => 4),
        1110 => array('name' => '坚韧', 'attribute' => '防御', 'bit' => 8)
    );
}

function xiyou_pet_skill_book_name(array $book)
{
    return '〖宠物技能书·' . $book['name'] . '〗';
}

function xiyou_pet_skill_bonus($value, $mask, $bit)
{
    return ($mask & $bit) ? (int) floor(max(0, $value) / 20) : 0;
}
