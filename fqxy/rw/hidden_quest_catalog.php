<?php
// NPC, map, room and location text for discovery and hand-in.
return array(
    1 => array(
        'name' => '潮边失网',
        'start' => array(8, 0, 15, '渔村·沙滩·渔夫海生'),
        'finish' => array(8, 0, 15, '渔村·沙滩·渔夫海生'),
        'hint' => '渔夫海生的渔网被海贼抢走了。',
        'discover' => '问起海生丢失的渔网',
        'objective' => '击败海岸上的海贼5名，回沙滩告诉海生。',
        'kill' => array('npc' => 337, 'quantity' => 5),
        'reward' => array('id' => 1, 'category' => 1, 'quantity' => 3),
        'silver' => '20000',
        'ending' => '海生趁海贼败退找回了渔网，渔村终于又能出海了。'
    ),
    2 => array(
        'name' => '背阴巷的一餐',
        'start' => array(104, 1, 58, '长安城·背阴巷·穷汉'),
        'finish' => array(104, 1, 58, '长安城·背阴巷·穷汉'),
        'hint' => '穷汉已经很久没吃上一顿饱饭了。',
        'discover' => '问问穷汉的近况',
        'objective' => '带3份螃蟹肉给背阴巷的穷汉；渔村沙滩上的螃蟹会掉落。',
        'material' => array('id' => 327, 'category' => 2, 'quantity' => 3),
        'reward' => array('id' => 8, 'category' => 1, 'quantity' => 3),
        'silver' => '30000',
        'ending' => '穷汉向你道谢，把珍藏多年的几张腾云符交给了你。'
    ),
    3 => array(
        'name' => '鼓楼余音',
        'start' => array(102, 1, 57, '长安城·鼓楼·大鼓'),
        'finish' => array(100, 1, 55, '长安城·古董店·古董老板'),
        'mainStage' => 460,
        'hint' => '飞花教之事过后，鼓面边缘留下了一枚看不懂的刻记。',
        'discover' => '查看鼓面边缘的刻记',
        'objective' => '记下鼓面的刻记，前往古董店请古董老板辨认。',
        'reward' => array('id' => 394, 'category' => 4, 'quantity' => 5),
        'silver' => '1000000',
        'ending' => '古董老板认出这是旧时工匠留下的印记，鼓楼的秘密终于有了答案。'
    )
);
