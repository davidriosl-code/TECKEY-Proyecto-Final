<?php
// Router para php -S (servidor built-in de desarrollo)
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $uri;

// Servir archivos estáticos directamente (css, js, imágenes, etc.)
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    return false;
}

// Todo lo demás → index.php con ?url=...
$url = ltrim($uri, '/');
$_GET['url'] = $url ?: '';
require __DIR__ . '/index.php';
