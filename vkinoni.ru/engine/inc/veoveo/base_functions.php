<?php

function getHttpCodeMessage($code)
{
    $httpStatuses = [
        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Payload Too Large',
        414 => 'URI Too Long',
        415 => 'Unsupported Media Type',
        416 => 'Range Not Satisfiable',
        417 => 'Expectation Failed',
        418 => "I'm a teapot",
        421 => 'Misdirected Request',
        422 => 'Unprocessable Entity',
        425 => 'Too Early',
        426 => 'Upgrade Required',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large',
        451 => 'Unavailable For Legal Reasons',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        506 => 'Variant Also Negotiates',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        510 => 'Not Extended',
        511 => 'Network Authentication Required',
    ];

    return isset($httpStatuses[$code]) ? $httpStatuses[$code] : $httpStatuses[500];
}

function getRealIpAddress()
{
    global $config;

    $ip = null;
    if (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    if (isset($config['own_ip']) && $config['own_ip'] && isset($_SERVER[$config['own_ip']])) {
        $ip = $_SERVER[$config['own_ip']];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    }

    if ($ip && strpos($ip, ',') !== false) {
        $temp_ip = explode(',', $ip);
        $ip = trim($temp_ip[0]);
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
    }

    return 'not detected';
}

function siteURL()
{
    $isHttps =
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $_SERVER['SERVER_PORT'] == 443
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (!empty($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https');

    $protocol = $isHttps ? 'https://' : 'http://';
    $domainName = $_SERVER['HTTP_HOST'];
    return $protocol . $domainName;
}

function proxyPlayer($content, $prePath, $public, $langData = [], $customizationData = [], $urlParams = [], $host = null, $domain = null)
{
    if ($host === null) {
        $host = VeoConfig::$apiHost;
    }
    $scripts = "</title><meta name='robots' content='noindex, nofollow'>";
    $scripts .= "<script>";

    foreach ($urlParams as $key => $value) {
        if ($key == 'hide_title') {
            $scripts .= "const url = new URL(window.location);url.searchParams.set(" . json_encode($key) . ", " . json_encode($value) . ");window.history.replaceState({}, '', url);";
        }
    }

    $scripts .= "window.LANG_ORDER = " . json_encode($langData) . ";";
    $scripts .= "window.ANALYTICS_URL = '" . siteURL() . $prePath . "vv-api.php?path=/users-stats/api/v1/player-metrics';";

    if (!$public) {
        $content = preg_replace(
            [
                '/rstat4\._jsl\((.*?)public\/veo_vp_prod\.js"\);/s',
                '/window\.AD_LIST_URL\s*=\s*.*?;/',
                '/window\.INITIAL_AD_LIST_JSON\s*=\s*.*?;/',
            ],
            ['', '', ''],
            $content
        );
    }
    $scripts .= "</script>";

    $styles = "<style>:root {";

    foreach ($customizationData as $name => $value) {
        $safeValue = preg_replace('/[<>{}\'"]/', '', $value);
        $styles .= "{$name}: {$safeValue};";
    }

    $styles .= "}</style></head>";

    $info = json_encode(getVeoIntegrationInfo(), JSON_UNESCAPED_UNICODE);
    $info = trim($info, '{}');

    // Replace any https://domain/balancer-api/ URLs with vv-player.php proxy
    $content = preg_replace(
        '/https:\/\/[a-zA-Z0-9._-]+\/balancer-api\/proxy\/playlists/',
        "{$prePath}vv-api.php?path=/balancer-api/proxy/playlists",
        $content
    );
    $content = preg_replace(
        '/https:\/\/[a-zA-Z0-9._-]+\/balancer-api\/iframe\//',
        "{$prePath}vv-player.php?path=/balancer-api/iframe/",
        $content
    );

    // Also do literal replacements for known hosts
    $searchHosts = [$host];
    if ($domain && $domain !== $host) {
        $searchHosts[] = $domain;
    }

    $searchItems = [];
    $replaceItems = [];

    foreach ($searchHosts as $h) {
        $searchItems[] = $h . "/balancer-api/proxy/playlists";
        $replaceItems[] = "{$prePath}vv-api.php?path=/balancer-api/proxy/playlists";
        $searchItems[] = $h . "/balancer-api/iframe/";
        $replaceItems[] = "{$prePath}vv-player.php?path=/balancer-api/iframe/";
    }

    $searchItems[] = VeoConfig::$rstatHost;
    $searchItems[] = VeoConfig::$rstatAltHost;
    $searchItems[] = "'DLE-API-TOKEN':";
    $searchItems[] = "rstat4._jsl(\"https://\" + document.location.hostname";
    $searchItems[] = "</title>";
    $searchItems[] = "</head>";

    $replaceItems[] = "{$prePath}vv-stats.php?path=";
    $replaceItems[] = "{$prePath}vv-stats.php?stat2=1&path=";
    $replaceItems[] = "{$info}, 'DLE-API-TOKEN':";
    $replaceItems[] = "rstat4._jsl(\"https://" . $_SERVER['HTTP_HOST'] . "{$prePath}vv-stats.php?path=\"";
    $replaceItems[] = $scripts;
    $replaceItems[] = $styles;

    return str_replace($searchItems, $replaceItems, $content);
}

function proxyResources($content, $prePath, $extraParam = "", $domain = null, $host = null)
{
    if ($host === null) {
        $host = VeoConfig::$apiHost;
    }
    $siteURL = siteURL();
    $prePathCutSlash = mb_substr($prePath, 1);

    $preserved = [];
    $patterns = [
        '/window\.AD_LIST_URL\s*=\s*\'[^\']*\'/',
        '/window\.AD_PAUSE_ROLL_URL\s*=\s*\'[^\']*\'/',
        '/window\.INITIAL_AD_LIST_JSON\s*=\s*\{.*?\}\s*;/s',
    ];

    foreach ($patterns as $i => $pattern) {
        if (preg_match($pattern, $content, $m)) {
            $placeholder = "___VEO_PRESERVE_{$i}___";
            $preserved[$placeholder] = $m[0];
            $content = str_replace($m[0], $placeholder, $content);
        }
    }

    $searchHosts = [$host];
    if ($domain && $domain !== $host) {
        $searchHosts[] = $domain;
    }

    foreach ($searchHosts as $hostToReplace) {
        $content = str_replace(
            $hostToReplace . '/users-stats/',
            "{$siteURL}{$prePath}vv-api.php?path=/users-stats/",
            $content
        );

        $content = str_replace(
            [
                $hostToReplace,
                "\"widget-assets",
                "\"/widget-assets",
                "./index",
                "./vendor",
                "./prod",
                "./vidstack-",
                "./query-",
                "./sentry-",
            ],
            [
                "{$siteURL}{$prePath}vv-player.php?path=",
                "\"{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets",
                "\"{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/index",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/vendor",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/prod",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/vidstack-",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/query-",
                ".{$prePath}vv-player.php?path=/balancer-api/iframe/widget-assets/sentry-",
            ],
            $content
        );
    }

    // Fix Vite's modulepreload helper: VARNAME=function(n){return"/"+n}
    // After our str_replace, paths already start with "/" (e.g. "/vv-player.php?..."),
    // so prepending another "/" produces "//vv-player.php" (protocol-relative = wrong host).
    // The variable name varies per build (e.g. AM, rB), so we match by context after "modulepreload".
    $content = preg_replace(
        '~\bmodulepreload",([a-zA-Z_\$][a-zA-Z0-9_\$]*)=function\(n\)\{return"/"\+n\}~',
        'modulepreload",$1=function(n){return n[0]==="/"?n:"/"+n}',
        $content
    );

    $content = preg_replace(
        '~(vv-player\.php\?path=[^?"\'<>\s]+)\?frontendStand=[^"\'&\s]*~i',
        '$1',
        $content
    );

    

    foreach ($preserved as $placeholder => $original) {
        $content = str_replace($placeholder, $original, $content);
    }

    $content = preg_replace(
        '~' . preg_quote($siteURL, '~') . '/?vv-player\.php\?path=/users-stats/~',
        "{$siteURL}{$prePath}vv-api.php?path=/users-stats/",
        $content
    );
    $content = str_replace('vv-player.php?path=/users-stats/', 'vv-api.php?path=/users-stats/', $content);

    return $content;
}

function proxyStatResources($content, $prePath)
{
    return str_replace([
        "var rstat4_target_base_url = '/an';",
    ], [
        "var rstat4_target_base_url = '{$prePath}vv-stats.php?path=';",
    ], $content);
}

function getRequestHeaders($headersRewrite = [], $asStringHeaders = true)
{
    $headers = [];
    foreach ($_SERVER as $name => $value) {
        if (in_array($name, ['HTTP_X_FORWARDED_PROTO', 'HTTP_HOST', 'HTTP_CONTENT_LENGTH'])) {
            continue;
        }

        if (substr($name, 0, 5) === 'HTTP_') {
            $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
        }
    }

    $newHeaders = $headers;
    if ($asStringHeaders) {
        $newHeaders = [];
        foreach (array_merge($headers, $headersRewrite) as $name => $value) {
            $newHeaders[] = $name . ': ' . $value;
        }
    }

    return $newHeaders;
}

function buildCleanQueryString()
{
    $parsedParams = [];
    parse_str(str_replace('?', '&', $_SERVER['QUERY_STRING']), $parsedParams);
    unset($parsedParams['path']);
    $newQueryString = http_build_query($parsedParams);
    return str_replace('?', '&', $newQueryString);
}

/**
 * Sets appropriate cache headers based on detected content type
 *
 * @param string|null $contentType Content-Type to check and set
 * @param string|null $path Optional file path for auto-detection
 * @return bool True if cacheable media/script/style was detected, false otherwise
 */
function setCacheHeadersForAssets($contentType = null, $path = null)
{
    if (!$contentType && $path) {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $contentTypes = [
            'js' => 'application/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mp3' => 'audio/mpeg',
            'ogg' => 'audio/ogg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon'
        ];

        if (isset($contentTypes[$extension])) {
            $contentType = $contentTypes[$extension];
        }
    }

    $isCacheableAsset = false;

    if ($contentType) {
        header('Content-Type: ' . $contentType);

        $mediaTypes = [
            'image/', 'video/', 'audio/', 'font/',
            'application/javascript', 'text/javascript', 'text/css'
        ];

        foreach ($mediaTypes as $type) {
            if (strpos($contentType, $type) === 0) {
                $isCacheableAsset = true;
                break;
            }
        }
    }

    if ($isCacheableAsset) {
        $maxAge = 31536000;

        header('Cache-Control: max-age=' . $maxAge . ', public');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', time() - 86400) . ' GMT');
        header('Etag: "' . md5($contentType . isset($_REQUEST['path']) ? $_REQUEST['path'] : '') . '"');
        header('Accept-Ranges: bytes');
        header('Vary: Accept-Encoding');

        return true;
    }

    return false;
}

function getVeoPlayerCustomizationType($name)
{
    switch ($name) {
        case "--radius-lg":
        case "--radius-sm":
        case "--radius-md":
        case "--radius-xl":
        case "--radius-xs":
            return "text";
        default:
            return "color";
    }
}

function getVeoPlayerCustomizationNames()
{
    return [
        "--color-surface" => "Заливка для элементов",
        "--color-surface-container" => 'Цветовой эффект на кнопках ("Выбор озвучки", "Начать сначала")',
        "--color-surface-container-high" => 'Эффект наведения на кнопку "Начать сначала"',
        "--color-on-surface-variant" => 'Цветовое оформление кнопок в панели управления плеером',
        "--color-secondary" => 'Цвет прогресс-бара, индикатора громкости и кнопок ("Play", "Продолжить просмотр")',
        "--color-tertiary" => 'Цвет элементов в блоках: выбор озвучки, субтитров, качества и скорости',
        "--radius-lg" => "Радиус скругления всплывающих окон",
        "--radius-sm" => 'Радиус скругления кнопок выбора озвучки',
        "--radius-xs" => 'Радиус скругления полосы воспроизведения',
    ];
}

function veoKinopoiskIdsMatch($apiKpId, $localKpId)
{
    if (empty($apiKpId) || empty($localKpId)) {
        return false;
    }
    return (string)(int)$apiKpId === (string)(int)$localKpId;
}

function veoCheckImdbIdEquals($first, $second)
{
    return veoFormatImdbId($first) == veoFormatImdbId($second);
}

if (!function_exists('veoVeoIdsMatch')) {
    function veoVeoIdsMatch($apiId, $localId)
    {
        if ($apiId === null || $localId === null) {
            return false;
        }

        $apiId = trim($apiId);
        $localId = trim($localId);

        if ($apiId === '' || $localId === '') {
            return false;
        }

        return (string)$apiId === (string)$localId;
    }
}

function veoFormatImdbId($imdbId)
{
    return substr($imdbId, 0, 2) === "tt" ? $imdbId : "tt" . $imdbId;
}

function getClearedImdbId($imdbId)
{
    return str_replace('tt', '', $imdbId);
}

function veoNormalizeApiContentForMatching($item)
{
    if (!is_array($item)) {
        return $item;
    }
    if (empty($item['kinopoiskId']) && !empty($item['kinopoisk_id'])) {
        $item['kinopoiskId'] = $item['kinopoisk_id'];
    }
    if (empty($item['imdbId']) && !empty($item['imdb_id'])) {
        $item['imdbId'] = $item['imdb_id'];
    }
    if (isset($item['kinopoiskId'])) {
        $v = $item['kinopoiskId'];
        if ($v === null || $v === '') {
            unset($item['kinopoiskId']);
        } elseif (is_numeric($v)) {
            $n = (int)(0 + $v);
            if ($n <= 0) {
                unset($item['kinopoiskId']);
            } else {
                $item['kinopoiskId'] = (string)$n;
            }
        } else {
            $t = trim((string)$v);
            if ($t === '' || $t === '0') {
                unset($item['kinopoiskId']);
            } else {
                $item['kinopoiskId'] = $t;
            }
        }
    }
    if (isset($item['imdbId'])) {
        $v = $item['imdbId'];
        if ($v === null || $v === '') {
            unset($item['imdbId']);
        } else {
            $item['imdbId'] = trim((string)$v);
        }
    }
    if (array_key_exists('id', $item) && $item['id'] !== null && $item['id'] !== '') {
        $v = $item['id'];
        if (is_numeric($v)) {
            $item['id'] = (int)(0 + $v);
        } else {
            $item['id'] = trim((string)$v);
        }
    }
    return $item;
}

function getVeoFields()
{
    return [
        "title" => [
            "name" => "Название",
            "value" => "",
        ],
        "originalTitle" => [
            "name" => "Оригинальное название",
            "value" => "",
        ],
        "contentType" => [
            "name" => "Тип контента",
            "value" => "",
        ],
        "description" => [
            "name" => "Описание",
            "value" => "",
        ],
        "posterUrl" => [
            "name" => "Постер",
            "value" => "",
        ],
        "duration" => [
            "name" => "Продолжительность",
            "value" => "",
        ],
        "year" => [
            "name" => "Год",
            "value" => "",
        ],
        "endYear" => [
            "name" => "Год завершения",
            "value" => "",
        ],
        "kinopoiskId" => [
            "name" => "Кинопоиск ID",
            "value" => "",
        ],
        "imdbId" => [
            "name" => "IMDB ID",
            "value" => "",
        ],
        "id" => [
            "name" => "Veo ID",
            "value" => "",
        ],
        "playerLink" => [
            "name" => "Ссылка на плеер",
            "value" => "",
        ],
        "ageRestriction" => [
            "name" => "Возрастной рейтинг",
            "value" => "",
        ],
        "cast" => [
            "name" => "Актерский состав",
            "value" => "",
        ],
        "directors" => [
            "name" => "Режиссеры",
            "value" => "",
        ],
        "screenwriters" => [
            "name" => "Сценаристы",
            "value" => "",
        ],
        "producers" => [
            "name" => "Продюсеры",
            "value" => "",
        ],
        "operators" => [
            "name" => "Операторы",
            "value" => "",
        ],
        "composers" => [
            "name" => "Композиторы",
            "value" => "",
        ],
        "artists" => [
            "name" => "Художники",
            "value" => "",
        ],
        "editors" => [
            "name" => "Редакторы",
            "value" => "",
        ],
        "voiceAuthors" => [
            "name" => "Переводчики",
            "value" => "",
        ],
        "audioTracks" => [
            "name" => "Озвучки",
            "value" => "",
        ],
        "countries" => [
            "name" => "Страны",
            "value" => "",
        ],
        "genres" => [
            "name" => "Жанры",
            "value" => "",
        ],
        "languages" => [
            "name" => "Языки",
            "value" => "",
        ],
        "subtitles" => [
            "name" => "Языки субтитров",
            "value" => "",
        ],
        "kinopoiskRating" => [
            "name" => "Рейтинг кинопоиска",
            "value" => "",
        ],
        "imdbRating" => [
            "name" => "Рейтинг imdb",
            "value" => "",
        ],
        "kinopoiskVotes" => [
            "name" => "Количество голосов кинопоиска",
            "value" => "",
        ],
        "imdbVotes" => [
            "name" => "Количество голосов imdb",
            "value" => "",
        ],
        "premiereAt" => [
            "name" => "Дата премьеры",
            "value" => "",
        ],
        "lastSeasonPremiereAt" => [
            "name" => "Дата премьеры последнего сезона",
            "value" => "",
        ],
        "videoQuality" => [
            "name" => "Качество видео",
            "value" => "",
        ],
        "seasonsCount" => [
            "name" => "Количество сезонов",
            "value" => "",
        ],
        "episodesCount" => [
            "name" => "Количество эпизодов",
            "value" => "",
        ],
    ];
}

function mergeByField($data, $field)
{
    if (!$data) {
        return "";
    }

    return implode(", ", array_column($data, $field));
}

function veoMapAgeRestriction($value)
{
    return str_replace('AGE_', '', $value) . "+";
}

function veoMapField($field, $data)
{
    switch ($field) {
        case "playerLink":
            return "/vv-player.php?path=/&movie_id=" . $data['id'];
        case "content_title":
            return $data['title'];
        case "content_type":
        case "contentType":
            return str_replace('ы', '', $data['contentType']['name']);
        case "content_release_year":
            return $data['year'];
        case "content_director":
            return $data['directors'];
        case "season_number":
            return isset($data['seasonNumber']) ? $data['seasonNumber'] : '';
        case "episode_number":
            return isset($data['episodeNumber']) ? $data['episodeNumber'] : '';
        case "kinopoisk_rating":
        case "kinopoiskRating":
            return isset($data['ratings']['kinopoisk']['rating']) ? $data['ratings']['kinopoisk']['rating'] : "";
        case "kinopoiskVotes":
            return isset($data['ratings']['kinopoisk']['votes']) ? $data['ratings']['kinopoisk']['votes'] : "";
        case "imdb_rating":
        case "imdbRating":
            return isset($data['ratings']['imdb']['rating']) ? $data['ratings']['imdb']['rating'] : "";
        case "imdbVotes":
            return isset($data['ratings']['imdb']['votes']) ? $data['ratings']['imdb']['votes'] : "";
        case "age_restriction":
        case "ageRestriction":
            return veoMapAgeRestriction($data['ageRestriction']);
        case "countries":
            return mergeByField($data['countries'], 'name');
        case "genres":
            return mergeByField($data['genres'], 'name');
        case "languages":
            return mergeByField($data['languages'], 'name');
        case "subtitles":
            return mergeByField($data['subtitles'], 'name');
        case "premiereAt":
        case "lastSeasonPremiereAt":
            if (!$data[$field]) {
                return '';
            }

            $date = DateTime::createFromFormat('d.m.Y H:i:s', $data[$field]);

            return $date ? $date->format('Y-m-d H:i:s') : '';
        default:
            return isset($data[$field]) ? $data[$field] : '';
    }
}