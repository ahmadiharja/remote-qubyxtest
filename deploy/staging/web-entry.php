<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$root = dirname(__DIR__, 3).'/remote_qbx_staging/deploy-managed';
$target = readlink($root.'/current');
if (!is_string($target) || !preg_match('~\Areleases/(legacy|[0-9a-f]{40})\z~', $target, $match)) {
    http_response_code(503);
    exit;
}

$release = $match[1];
$basePath = realpath($root.'/'.$target);
if ($basePath === false) {
    http_response_code(503);
    exit;
}

header('X-RemoteQA-Release: '.$release);
if (file_exists($maintenance = $basePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
require $basePath.'/vendor/autoload.php';
$app = require $basePath.'/bootstrap/app.php';
$app->usePublicPath($release === 'legacy' ? __DIR__ : $basePath.'/public');
if ($release !== 'legacy') {
    $app->booted(fn () => $app->make(Vite::class)->useBuildDirectory('build/releases/'.$release));
}

$kernel = $app->make(Kernel::class);
$response = $kernel->handle($request = Request::capture())->send();
$kernel->terminate($request, $response);
