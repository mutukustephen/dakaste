<?php
// Customer portal router — blocks admin path, serves everything else normally
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Block /admin/ on the customer port
if (preg_match('#^/admin(/|$)#', $uri)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1></body></html>';
    exit;
}

// Let PHP built-in server serve static files (HTML, CSS, JS, images) directly
$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}

// For directory requests, serve index.html if present
if (is_dir($file)) {
    $index = rtrim($file, '/') . '/index.html';
    if (is_file($index)) {
        require $index;
        exit;
    }
}

// For PHP files, include them
if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    require $file;
    exit;
}

// Default: let the built-in server handle it
return false;
