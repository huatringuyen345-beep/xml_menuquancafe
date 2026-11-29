<?php
declare(strict_types=1);

$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (preg_match('#^/data(?:/|$)#', $requestPath) === 1) {
    http_response_code(404);
    exit;
}

$requestedFile = realpath(__DIR__ . $requestPath);
if ($requestPath !== '/'
    && $requestedFile !== false
    && str_starts_with($requestedFile, __DIR__ . DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    return false;
}

require __DIR__ . '/index.php';
