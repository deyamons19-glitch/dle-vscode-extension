<?php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$siteOrigin = $protocol . '://' . $_SERVER['HTTP_HOST'];
header("Access-Control-Allow-Origin: {$siteOrigin}");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

foreach ($_GET as $key => $param) {
    if (in_array($key, ['domain', 'frontendStand'])) {
        continue;
    }
    if (preg_match('#(https?|ftp|php|file)://#i', $param)) {
        http_response_code(400);
        exit('Invalid path');
    }
}

$path = !empty($_GET['path']) ? $_GET['path'] : '';
if (
    !$path ||
    !preg_match('#^/[a-zA-Z0-9/_\.\-?=&@+~,;%!$()]*$#', $path)
) {
    http_response_code(400);
    exit('Invalid path');
}

define('DATALIFEENGINE', true);
define('ROOT_DIR', dirname(__FILE__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

require_once ENGINE_DIR . '/data/config.php';

$mysqlPath = ENGINE_DIR . '/classes/mysql.php';
$dbConfigPath = ENGINE_DIR . '/data/dbconfig.php';
$functionsPath = ENGINE_DIR . '/modules/functions.php';

if ($config['version_id'] >= 13) {
    require_once(ENGINE_DIR . '/classes/plugins.class.php');

    $mysqlPath = DLEPlugins::Check($mysqlPath);
    $dbConfigPath = DLEPlugins::Check($dbConfigPath);
    $functionsPath = DLEPlugins::Check($functionsPath);
}

require_once($mysqlPath);
require_once($dbConfigPath);
require_once($functionsPath);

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

require_once ENGINE_DIR . '/inc/veoveo/api.php';
require_once ENGINE_DIR . '/inc/veoveo/functions.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoRenewer.php';
require_once ENGINE_DIR . '/inc/veoveo/models/VeoPlugin.php';
require_once ENGINE_DIR . '/inc/veoveo/models/MatcherQueryBuilder.php';
require_once ENGINE_DIR . '/inc/veoveo/models/MatchStrategy.php';

$publicPlayer = true;
if (isset($_GET['admin'])) {
    $publicPlayer = false;
}

try {

    $isPlayer = $path === '/';
    $isApiEndpoint = strpos($path, '/users-stats/') === 0;

    // Normalize widget-assets paths to include /balancer-api/iframe/ prefix
    if (!$isPlayer && strpos($path, '/widget-assets/') === 0) {
        $path = '/balancer-api/iframe' . $path;
    }

    $path = $isPlayer ? '/balancer-api/iframe' : $path;

    $params = [];
    foreach ($_GET as $param => $value) {
        if (in_array($param, ['path', 'admin', 'domain'])) {
            continue;
        }

        $params[$param] = $value;
    }

    $veoNewSettings = getNewVeoSettings();
    $veoNewSettings = VeoPlugin::actualize($veoNewSettings);

    $audioLangs = ['RUS', 'UKR', 'ENG'];
    $customizationData = [];

    $headers = [
        'X-Real-Ip' => getRealIpAddress(),
        'X-Forwarded-For' => getRealIpAddress(),
    ];

    if ($isPlayer) {
        $params['token'] = !empty($veoNewSettings['api-token']) ? $veoNewSettings['api-token'] : '';
    }

    $extra = [];

    $assetHost = $veoNewSettings['api-domain'];

    $resExtraParam = '';
    $domain = null;

    

    $requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

    if ($isApiEndpoint && $requestMethod === 'POST') {
        $ch = curl_init($assetHost . $path);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, file_get_contents('php://input'));
        if (!empty($_SERVER['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
        }
    } else {
        $ch = curl_init($assetHost . $path . "?" . http_build_query($params));
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    }

    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    curl_setopt($ch, CURLOPT_HTTPHEADER, getRequestHeaders($headers));

    $content = curl_exec($ch);

    if ($isPlayer) {
        $audioLangs = isset($veoNewSettings['langs-order']) ? json_decode($veoNewSettings['langs-order']) : $audioLangs;
        $customizationData = getPlayerStyles($veoNewSettings);
        $urlParams = array_merge(getPlayerUrlParams($veoNewSettings), $extra);

        $content = proxyPlayer($content, "/", $publicPlayer, $audioLangs, $customizationData, $urlParams, $assetHost, $domain);
    } elseif (!$isApiEndpoint) {
        $content = proxyResources($content, "/", $resExtraParam, $domain, $assetHost);
    }

    // Also proxy assets for player content (iframe contains widget-assets links)
    if ($isPlayer) {
        $content = proxyResources($content, "/", "", $domain, $assetHost);
    }

    $mimetype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

    header('Content-Type: ' . $mimetype);
    setCacheHeadersForAssets($mimetype);

    echo $content;

} catch (Exception $ex) {
    veolog("vv-player, status: " . $ex->getCode() . ", message: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString(), 'report');

    header("HTTP/1.1 500 Internal Server Error");
}