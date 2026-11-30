<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Serverless (Vercel) hanya mengizinkan penulisan ke /tmp.
// Pastikan direktori writable ada sebelum framework membutuhkannya.
$writableDirs = ['/tmp/views', '/tmp/cache', '/tmp/sessions', '/tmp/logs'];
foreach ($writableDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Arahkan compiled Blade views ke /tmp (storage/ bersifat read-only di serverless).
$compiledPath = '/tmp/views';
putenv("VIEW_COMPILED_PATH={$compiledPath}");
$_ENV['VIEW_COMPILED_PATH'] = $compiledPath;
$_SERVER['VIEW_COMPILED_PATH'] = $compiledPath;

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
