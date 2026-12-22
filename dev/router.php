<?php
// The development server must not serve data files or internal PHP includes.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$path = str_replace('\\', '/', $path);
$segments = explode('/', trim($path, '/'));
$lowerSegments = array_map('strtolower', $segments);
$blocked = array('.git', 'ache', 'acher', 'ini', 'config', 'class', 'dev', 'xxsql', 'template', 'ppp', 'shuoming');
if (in_array('..', $segments, true) || preg_match('/\.(ini|zip|txt|log|sql|conf|frm|myd|myi|ibd|opt)(?:$|\/)/i', $path)
    || count(array_intersect($blocked, $lowerSegments)) > 0
    || (isset($lowerSegments[1]) && $lowerSegments[0] === 'fqxy' && $lowerSegments[1] === 'admin')) {
    http_response_code(404);
    return true;
}
return false;
