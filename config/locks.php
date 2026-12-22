<?php

function xiyou_lock($path, $timeout = 5)
{
    $handle = @fopen($path, 'c+b');
    if (!$handle) {
        return false;
    }
    $deadline = microtime(true) + $timeout;
    do {
        if (flock($handle, LOCK_EX | LOCK_NB)) {
            return $handle;
        }
        usleep(50000);
    } while (microtime(true) < $deadline);
    fclose($handle);
    return false;
}

function xiyou_unlock($handle)
{
    if (is_resource($handle)) {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

// Legacy templates include one another while holding the same player's lock.
function xiyou_template_lock($path)
{
    $absolute = realpath(dirname($path)) . DIRECTORY_SEPARATOR . basename($path);
    if (isset($GLOBALS['xiyouTemplateLocks'][$absolute])) {
        $GLOBALS['xiyouTemplateLocks'][$absolute]['depth']++;
        return $GLOBALS['xiyouTemplateLocks'][$absolute]['handle'];
    }
    $handle = xiyou_lock($path);
    if ($handle) {
        $GLOBALS['xiyouTemplateLocks'][$absolute] = array('handle' => $handle, 'depth' => 1);
    }
    return $handle;
}

function xiyou_template_unlock($handle)
{
    if (!is_resource($handle)) {
        return;
    }
    if (isset($GLOBALS['xiyouTemplateLocks'])) {
        foreach ($GLOBALS['xiyouTemplateLocks'] as $path => &$entry) {
            if ($entry['handle'] === $handle) {
                if (--$entry['depth'] === 0) {
                    xiyou_unlock($handle);
                    unset($GLOBALS['xiyouTemplateLocks'][$path]);
                }
                return;
            }
        }
    }
    xiyou_unlock($handle);
}
