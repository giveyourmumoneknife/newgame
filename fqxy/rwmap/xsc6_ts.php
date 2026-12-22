<?php
if ($m >= 1) {
    $progress = isset($rw2[$xrwidd . '_' . $xrwfl]) ? $rw2[$xrwidd . '_' . $xrwfl] : 0;
    $marker = in_array((int) $progress, array(18, 20), true) ? '？' : '！';
    echo '<font color="black">' . $marker . '</font>';
}
