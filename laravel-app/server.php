<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestPath = rawurldecode($requestPath);
$publicRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'public');
$candidate = realpath(
    $publicRoot
    . DIRECTORY_SEPARATOR
    . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR)
);

if (
    $candidate !== false
    && is_file($candidate)
    && str_starts_with(
        strtolower($candidate),
        strtolower($publicRoot . DIRECTORY_SEPARATOR)
    )
    && strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'php'
) {
    return false;
}

require $publicRoot . DIRECTORY_SEPARATOR . 'index.php';
