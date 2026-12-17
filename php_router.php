<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($requestPath)) {
    http_response_code(400);
    exit;
}

$requestPath = rawurldecode(str_replace('\\', '/', $requestPath));
$segments = preg_split('#/+#', $requestPath, -1, PREG_SPLIT_NO_EMPTY);
foreach ($segments as $segment) {
    if (strtolower($segment) === 'data') {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not Found';
        exit;
    }
}

if ($requestPath === '/') {
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . DIRECTORY_SEPARATOR . 'breakout.html';
    exit;
}

return false;
