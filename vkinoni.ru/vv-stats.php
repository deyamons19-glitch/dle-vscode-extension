<?php

$path = $_GET['path'];

if (!$path ||
    !preg_match('#^/[a-zA-Z0-9/_.-]+$#', $path) ||
    preg_match('#(https?|ftp|php|file)://#i', $path)) {
    http_response_code(400);
    exit('Invalid path');
}

define('DATALIFEENGINE', true);
define('ROOT_DIR', dirname(__FILE__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

require_once ENGINE_DIR . '/data/config.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
require_once ENGINE_DIR . '/inc/veoveo/functions.php';

if (file_exists(ENGINE_DIR . '/modules/functions.php')) {
    require_once ENGINE_DIR . '/modules/functions.php';
}

try {
    $ch = curl_init(VeoConfig::$apiHost . $path);

    $headers = [
        'X-Real-Ip: ' . getRealIpAddress(),
        'X-Forwarded-For: ' . getRealIpAddress(),
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if (strpos($_REQUEST['path'], 't4k.json') !== false) {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, file_get_contents('php://input'));
    }

    $content = curl_exec($ch);
    $content = proxyStatResources($content, "/");
    $mimetype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    http_response_code($httpCode);

    header('Content-Type: ' . $mimetype);
    setCacheHeadersForAssets($mimetype);
    echo $content;
} catch (Exception $ex) {
    veolog("vv-stats, status: " .$ex->getCode() . ", message: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString());

    header("HTTP/1.1 500 Internal Server Error");
}