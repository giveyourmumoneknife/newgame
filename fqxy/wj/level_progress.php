<?php

function xiyou_level_experience($level)
{
    $next = max(0, (int) $level) + 1;
    return $next * $next * $next * ($next + 1) + 200;
}

function xiyou_training_experience($level)
{
    $next = max(0, (int) $level) + 1;
    return $next * $next * $next * $next * ($next + 1) + 100;
}

function xiyou_level_progress($level, $experience, $reward, $cap)
{
    $level = max(0, (int) $level);
    $experience = max(0, (int) $experience);
    $reward = max(0, (int) $reward);
    $cap = max(0, (int) $cap);
    $remaining = $experience + $reward;
    $spent = 0;
    $initialLevel = $level;
    $required = xiyou_level_experience($level);
    while ($level < $cap && $remaining >= $required) {
        $remaining -= $required;
        $spent += $required;
        $level++;
        $required = xiyou_level_experience($level);
    }
    if ($level >= $cap) {
        $remaining = min($remaining, $required);
    }
    return array(
        'level' => $level,
        'experience' => $remaining,
        'levelsGained' => $level - $initialLevel,
        'applied' => max(0, $spent + $remaining - $experience),
        'atCap' => $level >= $cap && $remaining >= $required
    );
}

function xiyou_experience_percent($experience, $required)
{
    if ($experience >= $required) {
        return '100%';
    }
    return min(99.99, round(max(0, $experience) / $required * 100, 2)) . '%';
}
