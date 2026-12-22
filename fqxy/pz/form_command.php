<?php
// The game templates register navigation in the same arrays saved by pz01.php.
// Use the verified request identity and target because nested templates can change their local values.
function xiyou_game_form_action($page = null, $target = null)
{
    global $requestPlayerId, $requestSid, $requestPage, $requestTarget, $cmid, $cdid, $clj, $npc;
    if ($page === null) {
        $page = $requestPage;
    }
    if ($target === null) {
        $target = $requestTarget;
    }
    $cmid++;
    $cdid[] = $cmid;
    $clj[] = (int) $page;
    $npc[] = $target;
    return 'xy.php?uid=' . (int) $requestPlayerId . '&amp;cmd=' . $cmid . '&amp;sid=' . rawurlencode($requestSid);
}
