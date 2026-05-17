<?php

$path = !empty($_REQUEST['path']) ? $_REQUEST['path'] : '';
if (!$path ||
    !preg_match('#^/[a-zA-Z0-9/_\.=?-]*$#', $path) ||
    preg_match('#(https?|ftp|php|file)://#i', $path)) {
    http_response_code(400);
    exit('Invalid path');
}

define('DATALIFEENGINE', true);
define('ROOT_DIR', dirname(__FILE__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

require_once ENGINE_DIR . '/data/config.php';

require_once ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoRenewer.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoPlugin.php';
require_once ENGINE_DIR . '/inc/veoveo/models/MatchStrategy.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoContentManager.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoTask.php';
require_once ENGINE_DIR . '/inc/veoveo/api.php';
require_once ENGINE_DIR . '/inc/veoveo/functions.php';

$mysqlPath = ENGINE_DIR . '/classes/mysql.php';
$dbConfigPath = ENGINE_DIR . '/data/dbconfig.php';

if ($config['version_id'] >= 13) {
    require_once(ENGINE_DIR . '/classes/plugins.class.php');

    $mysqlPath = DLEPlugins::Check($mysqlPath);
    $dbConfigPath = DLEPlugins::Check($dbConfigPath);
}

require_once($mysqlPath);
require_once($dbConfigPath);

if (version_compare($config['version_id'], '14.2', '>=')) {
    $dlefastcache = false;
    if ($config['cache_type']) {
        if ($config['cache_type'] == "2") {
            include_once(DLEPlugins::Check(ENGINE_DIR . '/classes/redis.class.php'));
        } else {
            include_once(DLEPlugins::Check(ENGINE_DIR . '/classes/memcache.class.php'));
        }

        $dlefastcache = new dle_fastcache($config);
    }
}

$newVeoSettings = getNewVeoSettings();
$newVeoSettings = VeoPlugin::actualize($newVeoSettings);

$configuration = new VeoApiConfiguration();
$configuration->setHost($newVeoSettings['api-domain']);
$configuration->setPlatform("DLE");
$configuration->setPlatformVersion($config['version_id']);

$apiClient = new ApiClient($configuration);

if (!isset($newVeoSettings['api-token']) || !$newVeoSettings['api-token']) {
    header("HTTP/1.1 404 Not Found");
    return;
}

$body = $_SERVER['REQUEST_METHOD'] == 'POST' ? $_POST : [];
$configuration->setAccessToken(trim($newVeoSettings['api-token']));
$apiClient->setDecodeJson(false);
$requestPath = explode('?', $path)[0];
$isXml = (substr($requestPath, -4) === '.xml');
$isAdListJson = (substr($requestPath, -12) === 'ad-list.json');
$contentType = $isXml ? 'application/xml' : 'application/json';

try {
    $response = $apiClient->callApi($_SERVER['REQUEST_METHOD'], $requestPath . "?" . buildCleanQueryString(), [
        'body' => $body,
    ], $contentType);
} catch (Exception $ex) {
    $code = 500;
    if ($ex->getCode() >= 400 && $ex->getCode() < 500) {
        $code = $ex->getCode();
    }
    $message = getHttpCodeMessage($code);

    header("HTTP/1.1 {$code} {$message}");

    veolog("vv-api, status: {$ex->getCode()}, message: {$ex->getMessage()}");
    veolog($ex->getTraceAsString());
    return;
}

http_response_code($response['code']);
header('Content-Type: ' . $contentType);

if (($response['code'] >= 300 && $response['code'] < 400) && isset($response['headers']['Location'])) {
    header('Location: ' . $response['headers']['Location']);
}

$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['REQUEST_SCHEME'] === 'https' || $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$url = $scheme . '://' . $host;

$response['body'] = str_replace($newVeoSettings['api-domain'], $url . '/vv-api.php?path=', $response['body']);

echo $response['body'];