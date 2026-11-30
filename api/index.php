<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Tampilkan error PHP mentah — runtime serverless tidak punya halaman debug
// untuk fatal error sebelum Laravel bootstrap.
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Serverless (Vercel) hanya mengizinkan penulisan ke /tmp.
// Arahkan semua path writable Laravel ke /tmp:
// - bootstrap/cache (packages.php, services.php, config cache)
// - storage (logs, sessions, views, cache)
$cacheFiles = [
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
];
foreach ($cacheFiles as $key => $path) {
    putenv("{$key}={$path}");
    $_ENV[$key] = $path;
    $_SERVER[$key] = $path;
}

$storagePath = '/tmp/storage';
$writableDirs = [
    $storagePath.'/logs',
    $storagePath.'/framework/cache/data',
    $storagePath.'/framework/sessions',
    $storagePath.'/framework/views',
    $storagePath.'/app/public',
];
foreach ($writableDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Arahkan compiled Blade views ke /tmp.
$compiledPath = $storagePath.'/framework/views';
putenv("VIEW_COMPILED_PATH={$compiledPath}");
$_ENV['VIEW_COMPILED_PATH'] = $compiledPath;
$_SERVER['VIEW_COMPILED_PATH'] = $compiledPath;

define('LARAVEL_START', microtime(true));

try {
    // Register the Composer autoloader...
    $autoloadPath = __DIR__.'/../vendor/autoload.php';
    if (! file_exists($autoloadPath)) {
        throw new RuntimeException('vendor/autoload.php tidak ditemukan — composer dependencies gagal ter-install saat build.');
    }
    require $autoloadPath;

    // Bootstrap Laravel and handle the request...
    /** @var Application $app */
    $app = require_once __DIR__.'/../bootstrap/app.php';

    // Pindahkan storage_path ke /tmp (storage/ asli read-only di serverless).
    $app->useStoragePath($storagePath);

    $app->handleRequest(Request::capture());
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo get_class($e).': '.$e->getMessage()."\n\n".$e->getTraceAsString();
}
