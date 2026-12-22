<?php

// Existing monster targets and task stages from the original quest scripts.
$rules = array(
    335 => array(
        array('task' => 1, 'category' => 1, 'stage' => 2, 'next' => 3,
              'message' => '螃蟹泛滥（%d/%d）', 'travel' => array(0, 0, 100)),
        array('task' => 1, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（1-20）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    336 => array(
        array('task' => 1, 'category' => 1, 'stage' => 5, 'next' => 6,
              'message' => '任务：潮洞蟹成灾（%d/%d）', 'travel' => array(0, 0, 100)),
    ),
    445 => array(
        array('task' => 1, 'category' => 1, 'stage' => 15, 'next' => 16,
              'message' => '任务：调查洞穴【大螃蟹】（%d/%d）', 'travel' => array(0, 0, 100)),
    ),
    227 => array(
        array('task' => 1, 'category' => 2, 'stage' => 15, 'next' => 16,
              'message' => '任务：159转职任务〖关键〗（%d/%d）'),
    ),
    229 => array(
        array('task' => 1, 'category' => 2, 'stage' => 17, 'next' => 18,
              'message' => '任务：159转职任务〖关键〗烈炽灵狐（分身一）', 'nextTarget' => 1),
    ),
    233 => array(
        array('task' => 1, 'category' => 2, 'stage' => 18, 'next' => 19,
              'message' => '任务：159转职任务〖关键〗烈炽灵狐（分身二）', 'nextTarget' => 1),
    ),
    234 => array(
        array('task' => 1, 'category' => 2, 'stage' => 19, 'next' => 20,
              'message' => '任务：159转职任务〖关键〗烈炽灵狐（分身三）', 'nextTarget' => 1),
    ),
    235 => array(
        array('task' => 1, 'category' => 2, 'stage' => 20, 'next' => 21,
              'message' => '任务：159转职任务〖关键〗烈炽灵狐（真身）', 'nextTarget' => 1),
    ),
    767 => array(
        array('task' => 1, 'category' => 2, 'stage' => 9, 'next' => 10,
              'message' => '任务：159转职任务〖关键〗（%d/%d）'),
    ),
    782 => array(
        array('task' => 1, 'category' => 2, 'stage' => 11, 'next' => 12,
              'message' => '任务：159转职任务〖关键〗（%d/%d）'),
    ),
    1011 => array(
        array('task' => 1, 'category' => 2, 'stage' => 26, 'next' => 27,
              'message' => '任务：199转职任务〖关键〗（%d/%d）', 'travel' => array(10, 3, 10000)),
    ),
    1012 => array(
        array('task' => 1, 'category' => 2, 'stage' => 29, 'next' => 30,
              'message' => '任务：199转职任务〖关键〗（%d/%d）'),
    ),
    1013 => array(
        array('task' => 1, 'category' => 2, 'stage' => 38, 'next' => 39,
              'message' => '任务：199转职任务〖关键〗（%d/%d）'),
    ),
    1015 => array(
        array('task' => 1, 'category' => 2, 'stage' => 42, 'next' => 43,
              'message' => '任务：199转职任务〖关键〗（%d/%d）', 'nextTarget' => 1),
    ),
    1016 => array(
        array('task' => 1, 'category' => 2, 'stage' => 43, 'next' => 44,
              'message' => '任务：199转职任务〖关键〗（%d/%d）'),
    ),
    860 => array(
        array('task' => 1, 'category' => 2, 'stage' => 45, 'next' => 46,
              'message' => '任务：199转职任务〖关键〗（%d/%d）'),
    ),
    920 => array(
        array('task' => 1, 'category' => 2, 'stage' => 48, 'next' => 49,
              'message' => '任务：199转职任务〖关键〗（%d/%d）'),
    ),
    150 => array(
        array('task' => 1, 'category' => 1, 'stage' => 40, 'next' => 41,
              'message' => '【董老板的请求】老鼠（%d/%d）', 'travel' => array(1, 99, 100)),
    ),
    698 => array(
        array('task' => 1, 'category' => 1, 'stage' => 81, 'next' => 82,
              'message' => '【睡房打探】教训黑衣大汉（%d/%d）'),
    ),
    699 => array(
        array('task' => 1, 'category' => 1, 'stage' => 102, 'next' => 103,
              'message' => '【黑衣客人】教训黑衣头领（%d/%d）'),
    ),
    700 => array(
        array('task' => 1, 'category' => 1, 'stage' => 155, 'next' => 156,
              'message' => '【野蛮丫头】教训小流氓（%d/%d）'),
    ),
    701 => array(
        array('task' => 1, 'category' => 1, 'stage' => 139, 'next' => 140,
              'message' => '【野蛮丫头】教训野蛮丫头（%d/%d）'),
    ),
    702 => array(
        array('task' => 1, 'category' => 1, 'stage' => 175, 'next' => 176,
              'message' => '【患难之交】教训众酒客（%d/%d）'),
    ),
    703 => array(
        array('task' => 1, 'category' => 1, 'stage' => 379, 'next' => 380,
              'message' => '【天法长老】打倒项长老（%d/%d）'),
    ),
    706 => array(
        array('task' => 1, 'category' => 1, 'stage' => 402, 'next' => 403,
              'message' => '【追踪飞贼】教训飞贼（%d/%d）'),
        array('task' => 1, 'category' => 1, 'stage' => 413, 'next' => 414,
              'message' => '【追踪飞贼】教训飞贼（%d/%d）'),
    ),
    704 => array(
        array('task' => 1, 'category' => 1, 'stage' => 458, 'next' => 459,
              'message' => '【调查真相】打败凌月（%d/%d）'),
    ),
    705 => array(
        array('task' => 1, 'category' => 1, 'stage' => 450, 'next' => 451,
              'message' => '【调查真相】打败绿衣女子（%d/%d）'),
        array('task' => 1, 'category' => 1, 'stage' => 455, 'next' => 456,
              'message' => '【调查真相】打败绿衣女子（%d/%d）'),
    ),
    707 => array(
        array('task' => 1, 'category' => 1, 'stage' => 203, 'next' => 204,
              'message' => '【比武招亲】打败萧晓月（%d/%d）'),
    ),
    708 => array(
        array('task' => 1, 'category' => 1, 'stage' => 340, 'next' => 341,
              'message' => '【方寸奇遇】教训清风道长（%d/%d）'),
    ),
    709 => array(
        array('task' => 1, 'category' => 1, 'stage' => 257, 'next' => 258,
              'message' => '【大雁塔除妖】杀死狐妖女（%d/%d）'),
    ),
    710 => array(
        array('task' => 1, 'category' => 1, 'stage' => 250, 'next' => 251,
              'message' => '【大雁塔除妖】杀死蛇妖男（%d/%d）'),
    ),
    711 => array(
        array('task' => 1, 'category' => 1, 'stage' => 361, 'next' => 362,
              'message' => '【赤血龙王】杀死喽罗（%d/%d）'),
    ),
    712 => array(
        array('task' => 1, 'category' => 1, 'stage' => 363, 'next' => 364,
              'message' => '【赤血龙王】杀死赤血龙王（%d/%d）'),
    ),
    713 => array(
        array('task' => 1, 'category' => 1, 'stage' => 264, 'next' => 265,
              'message' => '【意外重逢】教训酒鬼（%d/%d）'),
    ),
    714 => array(
        array('task' => 1, 'category' => 1, 'stage' => 376, 'next' => 377,
              'message' => '【天法长老】打倒守门兵俑（%d/%d）'),
    ),
    337 => array(
        array('task' => 2, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（20-40）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    370 => array(
        array('task' => 3, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（40-60）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    387 => array(
        array('task' => 4, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（60-80）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    386 => array(
        array('task' => 5, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（80-100）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    414 => array(
        array('task' => 6, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（100-120）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    413 => array(
        array('task' => 7, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】大唐国师的请求（120-140）（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    356 => array(
        array('task' => 15, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（10-20）【西瓜精】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    368 => array(
        array('task' => 16, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（20-40）【扫帚怪】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    371 => array(
        array('task' => 17, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（40-60）【蜡烛怪】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    359 => array(
        array('task' => 18, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（60-80）【青蛇怪】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    400 => array(
        array('task' => 19, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（80-100）【僵尸怪】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    397 => array(
        array('task' => 20, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（100-120）【骷髅怪】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    408 => array(
        array('task' => 21, 'category' => 5, 'stage' => 2, 'next' => 3,
              'message' => '【每日】宝象国国师的请求（120-140）【野獾精】（%d/%d）', 'travel' => array(1, 10, 100)),
    ),
    1317 => array(
        array('task' => 1, 'category' => 2, 'stage' => 57, 'next' => 58,
              'message' => '仙20转职任务〖关键〗（%d/%d）'),
    ),
    890 => array(
        array('task' => 1, 'category' => 2, 'stage' => 60, 'next' => 61,
              'message' => '仙20转职任务〖关键〗（%d/%d）'),
    ),
    1313 => array(
        array('task' => 1, 'category' => 2, 'stage' => 63, 'next' => 64,
              'message' => '仙20转职任务〖关键〗（%d/%d）'),
    ),
);

$hiddenDefinitions = require __DIR__ . '/hidden_quest_catalog.php';
foreach ($hiddenDefinitions as $hiddenTaskId => $hiddenDefinition) {
    if (isset($hiddenDefinition['kill'])) {
        $rules[$hiddenDefinition['kill']['npc']][] = array('task' => $hiddenTaskId, 'category' => 6, 'stage' => 2, 'next' => 3,
            'message' => '【' . $hiddenDefinition['name'] . '】击杀进度（%d/%d）');
    }
}
return $rules;
