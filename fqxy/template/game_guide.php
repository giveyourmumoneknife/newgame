<?php
// Read the same guide that is published in the project repository.
function xiyou_game_guide_sections()
{
    $directory = __DIR__ . '/../..';
    $path = $directory . '/游戏攻略.md';
    $contents = is_readable($path) ? file_get_contents($path) : false;
    if ($contents === false) {
        // PHP 5.6 on Windows may expose non-ASCII filenames in the system code page.
        foreach (glob($directory . '/*.md') ?: array() as $candidate) {
            $text = file_get_contents($candidate);
            if ($text !== false && strpos($text, '# 小轩西游游戏攻略') === 0) {
                $contents = $text;
                break;
            }
        }
    }
    if ($contents === false) {
        return array();
    }
    $contents = str_replace(array("\r\n", "\r"), "\n", $contents);
    $parts = preg_split('/^## /m', $contents);
    array_shift($parts);
    $sections = array();
    foreach ($parts as $part) {
        $section = explode("\n", $part, 2);
        if (count($section) === 2) {
            // Source references at the end of the Markdown guide are for repository readers.
            $body = explode("\n---\n", $section[1], 2);
            $sections[count($sections) + 1] = array('title' => trim($section[0]), 'body' => trim($body[0]));
        }
    }
    return $sections;
}

function xiyou_guide_inline($value)
{
    return preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

function xiyou_guide_render($body)
{
    $table = false;
    foreach (explode("\n", $body) as $line) {
        $line = trim($line);
        $tableRow = strpos($line, '|') === 0 && substr($line, -1) === '|';
        if ($table && !$tableRow) {
            echo '</tbody></table></div>';
            $table = false;
        }
        if ($tableRow) {
            if (preg_match('/^\|(?:\s*:?-+:?\s*\|)+$/D', $line)) {
                continue;
            }
            $tag = $table ? 'td' : 'th';
            if (!$table) {
                echo '<div style="max-width:100%;overflow-x:auto"><table border="1" cellpadding="3" style="border-collapse:collapse"><tbody>';
                $table = true;
            }
            echo '<tr>';
            foreach (explode('|', trim($line, '|')) as $cell) {
                echo '<' . $tag . '>' . xiyou_guide_inline(trim($cell)) . '</' . $tag . '>';
            }
            echo '</tr>';
        } elseif (strpos($line, '### ') === 0) {
            echo '<h4>' . xiyou_guide_inline(substr($line, 4)) . '</h4>';
        } elseif ($line !== '') {
            echo xiyou_guide_inline($line) . '<br>';
        } else {
            echo '<br>';
        }
    }
    if ($table) {
        echo '</tbody></table></div>';
    }
}

$guideSections = xiyou_game_guide_sections();
$guideLink = function ($page, $target, $label) use (&$cmid, &$cdid, &$clj, &$npc, $wjid, $a1) {
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = $page;
    $npc[] = $target;
    echo '<a href="xy.php?uid=' . (int) $wjid . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($a1) . '">'
        . xiyou_guide_inline($label) . '</a><br>';
};

echo '<font color=red>小轩西游攻略</font><br>';
if (!$guideSections) {
    echo '攻略暂时无法读取，请稍后重试。<br>';
} elseif (isset($guideSections[$guideChapter])) {
    echo '<h3>' . xiyou_guide_inline($guideSections[$guideChapter]['title']) . '</h3>';
    xiyou_guide_render($guideSections[$guideChapter]['body']);
    if (isset($guideSections[$guideChapter - 1])) {
        $guideLink(404, $guideChapter - 1, '上一章');
    }
    if (isset($guideSections[$guideChapter + 1])) {
        $guideLink(404, $guideChapter + 1, '下一章');
    }
    $guideLink(404, 0, '返回攻略目录');
} else {
    foreach ($guideSections as $chapter => $section) {
        $guideLink(404, $chapter, $section['title']);
    }
    echo '<br>原版升级、装备、副本攻略由玩家 LoKC（10000032）提供。<br>';
}
$guideLink(2, 0, '返回游戏');
include __DIR__ . '/fhgame.php';
