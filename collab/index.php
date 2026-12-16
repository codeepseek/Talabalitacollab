<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

try {
    verify_csrf();

    $routes = require ROOT_PATH . '/app/routes.php';

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'HEAD') {
        $method = 'GET';
    }

    $path = current_path();
    $matched = false;

    foreach ($routes as [$verb, $pattern, $handler]) {
        if ($verb !== $method) {
            continue;
        }
        if (preg_match('#^' . $pattern . '$#', $path, $matches)) {
            $matched = true;
            $params = array_slice($matches, 1);
            $handler(...$params);
            break;
        }
    }

    if (!$matched) {
        not_found();
    }
} catch (Throwable $e) {
    log_error($e);
    if (APP_ENV === 'development') {
        http_response_code(500);
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Application error</title>';
        echo '<style>body{font-family:system-ui,sans-serif;max-width:900px;margin:60px auto;padding:0 24px;color:#14231f}pre{background:#f4f0e8;padding:20px;border-radius:12px;overflow:auto}h1{color:#b3402a}</style>';
        echo '</head><body><h1>Something went wrong</h1><p>' . e($e->getMessage()) . '</p>';
        echo '<pre>' . e($e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString()) . '</pre></body></html>';
    } else {
        http_response_code(500);
        require ROOT_PATH . '/views/pages/500.php';
    }
}
