<?php

declare(strict_types=1);

/*
 * Router for the PHP built-in web server of the frontend tests:
 *
 *   php -S 127.0.0.1:8765 tests/Frontend/router.php
 *
 * /public/…   assets of the bundle (public/)
 * /backend/…  back end fixtures (tests/Frontend/fixtures/backend/)
 * /legacy/…   legacy list fixtures (tests/Frontend/fixtures/legacy/)
 * /jquery.js  jQuery (npm dev dependency, provided by Contao in a real installation)
 * /…          rendered pages (tests/Frontend/build/)
 */

$root = dirname(__DIR__, 2);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if (str_contains($path, '..')) {
    http_response_code(400);

    return true;
}

$file = match (true) {
    str_starts_with($path, '/public/') => $root.$path,
    str_starts_with($path, '/backend/') => $root.'/tests/Frontend/fixtures'.$path,
    str_starts_with($path, '/legacy/') => $root.'/tests/Frontend/fixtures'.$path,
    '/jquery.js' === $path => $root.'/node_modules/jquery/dist/jquery.min.js',
    default => $root.'/tests/Frontend/build'.('/' === $path ? '/list.html' : $path),
};

if (!is_file($file)) {
    http_response_code(404);
    echo 'Not found: '.htmlspecialchars($path);

    return true;
}

$types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'json' => 'application/json'];

header('Content-Type: '.($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
header('Cache-Control: no-store');
readfile($file);

return true;
