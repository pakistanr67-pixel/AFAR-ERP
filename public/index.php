<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Config/bootstrap.php';

$router = require BASE_PATH . 'app/Config/routes.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$basePath = app_base_path();
if ($basePath !== '' && str_starts_with($uri, $basePath)) {
    $uri = substr($uri, strlen($basePath)) ?: '/';
}

$router->dispatch($method, $uri);
