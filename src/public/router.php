<?php

declare(strict_types=1);

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Serve uploaded public storage files from LARAVEL_STORAGE_PATH/app/public (desktop standalone mode)
if (str_starts_with($uri, '/storage/')) {
    $storageRoot = getenv('LARAVEL_STORAGE_PATH') ?: dirname(__DIR__).'/storage';
    $publicRoot = realpath($storageRoot.'/app/public');
    $relative = ltrim(substr($uri, strlen('/storage/')), '/');

    if ($publicRoot !== false && $relative !== '') {
        $target = realpath($publicRoot.DIRECTORY_SEPARATOR.$relative);
        if ($target !== false && is_file($target) && str_starts_with($target, $publicRoot.DIRECTORY_SEPARATOR)) {
            $mime = function_exists('mime_content_type') ? (mime_content_type($target) ?: 'application/octet-stream') : 'application/octet-stream';
            header('Content-Type: '.$mime);
            header('Content-Length: '.(string) filesize($target));
            header('Cache-Control: public, max-age=3600');
            readfile($target);

            return true;
        }
    }

    http_response_code(404);

    return true;
}

// Let PHP built-in server serve existing static assets in public/ (e.g. /build/assets/*)
if ($uri !== '/' && is_file(__DIR__.$uri)) {
    return false;
}

require __DIR__.'/index.php';

return true;
