<?php

require_once('base_functions.php');

if (!function_exists('veo_e')) {
    function veo_e($value)
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        echo htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
function getVeoFilter($filterApi, $filter)
{
    if (function_exists('dle_cache')) {
        try {
            $cache = json_decode(dle_cache('veo', $filter), true);
            if ($cache && json_last_error() === JSON_ERROR_NONE) {
                return $cache;
            }
        } catch (Exception $ex) {
            veolog("Не удалось получить кеш фильтров: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString());
        }
    } else {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['veo_' . $filter])) {
            return $_SESSION['veo_' . $filter];
        }
    }

    $res = "{}";
    try {
        switch ($filter) {
            case "filter_category":
                $apiRes = $filterApi->getContentTypes(false);
                $res = $apiRes['body'];
                break;
            case "filter_year":
                $apiRes = $filterApi->getYears(false);
                $res = $apiRes['body'];
                break;
            case "filter_country":
                $apiRes = $filterApi->getCountries(false);
                $res = $apiRes['body'];
                break;
            case "filter_language":
                $apiRes = $filterApi->getLanguages(false);
                $res = $apiRes['body'];
                break;
            case "filter_genre":
                $apiRes = $filterApi->getGenres(false);
                $res = $apiRes['body'];
                break;
            case "filter_streamQuality":
                $qualityCodes = [
                    "WEB_DL",
                    "BDRIP",
                    "WEB_DLRIP",
                    "DVDRIP",
                    "HDRIP",
                    "WEBRIP",
                    "HDTVRIP",
                    "HDTV",
                    "SATRIP",
                    "DVB",
                    "IPTV",
                    "IPTVRIP",
                    "TS",
                    "CAMRIP"
                ];
                $qualities = [];
                foreach ($qualityCodes as $code) {
                    $qualities[] = ['id' => $code, 'name' => str_replace('_', '-', $code)];
                }
                $res = json_encode($qualities, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            default:
                return "{}";
        }
    } catch (Exception $ex) {
        veolog('getVeoFilter(' . $filter . '): ' . $ex->getMessage(), 'report');
        return "{}";
    }

    if (function_exists('dle_cache')) {
        create_cache("veo", $res, $filter);
    } else {
        $_SESSION['veo_' . $filter] = $res;
    }

    return $res;
}

function veolog($message, $logFile = null)
{
    global $config;
    static $sessionId = null;
    static $sessionInfoLogged = [];

    if (!$logFile) {
        $logFile = 'report';
    }

    if ($sessionId === null) {
        $sessionId = substr(md5(uniqid(mt_rand(), true)), 0, 8);
    }

    $encodings = ['UTF-8', 'CP1251', 'KOI8-R', 'KOI8-U', 'ISO-8859-5'];
    $detected = mb_detect_encoding($message, $encodings, true);

    if ($detected) {
        $message = mb_convert_encoding($message, 'UTF-8', $detected);
    }

    // Совместимость с PHP 5.6+
    if (defined('DEBUG_BACKTRACE_IGNORE_ARGS')) {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
    } else {
        $backtrace = debug_backtrace(false, 2);
    }
    $caller = isset($backtrace[1]) ? $backtrace[1] : $backtrace[0];

    $file = isset($caller['file']) ? basename($caller['file']) : 'unknown';
    $line = isset($caller['line']) ? $caller['line'] : 'unknown';
    $function = isset($caller['function']) ? $caller['function'] : 'unknown';

    $timestamp = date('Y-m-d H:i:s');

    static $runMode = null;
    if ($runMode === null) {
        if (php_sapi_name() === 'cli') {
            $runMode = 'CLI';
        } elseif (!isset($_SERVER['HTTP_HOST']) || empty($_SERVER['HTTP_HOST'])) {
            $runMode = 'CRON';
        } elseif (isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'], 'curl') !== false) {
            $runMode = 'CURL';
        } elseif (isset($_SERVER['REQUEST_METHOD'])) {
            $runMode = 'HTTP';
        } else {
            $runMode = 'UNK';
        }
    }

    $pluginVersion = VeoConfig::$apiVersion;
    $dleVersion = isset($config['version_id']) ? $config['version_id'] : 'unknown';

    // Проверяем, выводилась ли уже системная информация для этого лог-файла в текущей сессии
    $logFilePath = ENGINE_DIR . "/inc/veoveo/reports/{$logFile}.log";
    $logDir = dirname($logFilePath);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // Если это первый лог в сессии для данного файла, выводим полную информацию
    if (!isset($sessionInfoLogged[$logFile])) {
        $sessionInfoLogged[$logFile] = true;
        $fullMessage = "[{$timestamp}] [DLE:{$dleVersion}] [VEO:{$pluginVersion}] [SID:{$sessionId}] [MODE:{$runMode}] [{$file}:{$line}] [{$function}()] SESSION_START: {$message}";
    } else {
        // Для последующих логов используем сокращенный формат
        $fullMessage = "[{$timestamp}] [SID:{$sessionId}] [{$file}:{$line}] [{$function}()] {$message}";
    }

    $currentSize = file_exists($logFilePath) ? getFileSize($logFilePath) : ['mb' => 0];
    $limit = isset($_SESSION['veo-settings']['log-rotation-size']) && $_SESSION['veo-settings']['log-rotation-size']['value']
        ? $_SESSION['veo-settings']['log-rotation-size']['value'] : 50;

    if ($currentSize['mb'] >= $limit) {
        $archivePath = $logFilePath . '.' . date('Y-m-d_H-i-s') . '.old';
        if (file_exists($logFilePath)) {
            rename($logFilePath, $archivePath);
        }
        // При ротации лога сбрасываем флаг, чтобы в новом файле снова вывести системную информацию
        $sessionInfoLogged[$logFile] = false;
        // Для нового файла выводим полную информацию
        $fullMessage = "[{$timestamp}] [DLE:{$dleVersion}] [VEO:{$pluginVersion}] [SID:{$sessionId}] [MODE:{$runMode}] [{$file}:{$line}] [{$function}()] NEW_LOG_FILE: {$message}";
        $sessionInfoLogged[$logFile] = true;
        file_put_contents($logFilePath, $fullMessage . "\r\n", LOCK_EX);
    } else {
        file_put_contents($logFilePath, $fullMessage . "\r\n", FILE_APPEND | LOCK_EX);
    }

    return true;
}

function getVeoSettings($force = false)
{
    global $db;

    if (!$force && function_exists('dle_cache')) {
        try {
            $cache = json_decode(dle_cache('veo', 'settings'), true);
            if ($cache && json_last_error() === JSON_ERROR_NONE) {
                return $cache;
            }
        } catch (Exception $ex) {
            veolog("Не удалось получить кеш настроек: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString());
        }
    } else if (!$force) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['veo-settings'])) {
            return $_SESSION['veo-settings'];
        }
    }

    $veoSettingsFile = ENGINE_DIR . "/data/veosettings.json";

    if (file_exists($veoSettingsFile)) {
        $fromJson = getNewVeoSettings();
        $veoSettings = [];
        if (!empty($fromJson) && is_array($fromJson)) {
            foreach ($fromJson as $slug => $value) {
                $veoSettings[$slug] = [
                    'slug' => $slug,
                    'value' => is_array($value) || is_object($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
                ];
            }
        }
        if (function_exists('dle_cache')) {
            create_cache("veo", json_encode($veoSettings), "settings");
        } else {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['veo-settings'] = $veoSettings;
        }
        return $veoSettings;
    }

    $settingsTable = PREFIX . "_veo_settings";
    $tableExists = $db->super_query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->safesql($settingsTable) . "' LIMIT 1");
    if (empty($tableExists)) {
        return [];
    }

    $veoSettings = [];
    $veoSettingsQuery = $db->query("SELECT slug, value FROM " . PREFIX . "_veo_settings;");

    while ($row = $db->get_row($veoSettingsQuery)) {
        $veoSettings[$row['slug']] = $row;
    }

    if (function_exists('dle_cache')) {
        create_cache("veo", json_encode($veoSettings), "settings");
    } else {
        $_SESSION['veo-settings'] = $veoSettings;
    }

    return $veoSettings;
}

function getPlayerUrlParams($veoSettings)
{
    return [
        'hide_title' => isset($veoSettings['hide-player-title']) ? (int) $veoSettings['hide-player-title'] : 0,
    ];
}

function getNewVeoSettings()
{
    $settings = "{}";

    if (file_exists(ENGINE_DIR . "/data/veosettings.json")) {
        $settings = file_get_contents(ENGINE_DIR . "/data/veosettings.json");
    }

    return json_decode($settings, true);
}

function getPlayerStyles($veoSettings)
{
    $values = [
        "--color-primary" => "#1a3320",
        "--color-surface" => "#1a3320",
        "--color-surface-container" => "#2d4d34",
        "--color-surface-container-high" => "#476a4d",
        "--color-on-surface" => "#ffffff",
        "--color-on-surface-variant" => "#bcd4c0",
        "--color-secondary" => "#00aa00",
        "--color-inverse-on-surface-variant" => "#bcd4c0",
        "--color-tertiary" => "#587CF5",
        "--radius-lg" => "2rem",
        "--radius-sm" => "1rem",
        "--radius-xs" => "0.125rem",
    ];

    $custom = null;
    if (!empty($veoSettings['player-customization'])) {
        $raw = $veoSettings['player-customization'];
        if (is_array($raw) && isset($raw['value'])) {
            $custom = is_string($raw['value']) ? json_decode($raw['value'], true) : $raw['value'];
        } elseif (is_string($raw)) {
            $custom = json_decode($raw, true);
        } elseif (is_array($raw)) {
            $custom = $raw;
        }
    }
    if (!empty($custom) && is_array($custom)) {
        $values = array_merge($values, $custom);
    }

    return $values;
}

function lockExecution()
{
    $lock = ENGINE_DIR . "/inc/veoveo/cron.lock";
    $aborted = file_exists($lock) ? filemtime($lock) : null;
    $fp = fopen($lock, 'w');

    if (!flock($fp, LOCK_EX | LOCK_NB)) {
        return false;
    }

    if ($aborted) {
        veolog(sprintf("Запуск задания был завершен аварийно: %s", date('c', $aborted)));
    }

    register_shutdown_function(function () use ($fp, $lock) {
        flock($fp, LOCK_UN);
        fclose($fp);

        if (file_exists($lock)) {
            unlink($lock);
        }
    });

    return true;
}

function getFileSize($file)
{
    $fileSize = filesize($file);
    $fileSizeKB = $fileSize / 1024;

    return [
        'b' => $fileSize,
        'kb' => round($fileSizeKB),
        'mb' => round($fileSizeKB / 1024, 3),
    ];
}

function getVeoFieldMapping($force = false)
{
    global $db;

    if (!$force && function_exists('dle_cache')) {
        try {
            $cache = json_decode(dle_cache('veo', 'field-mapping'), true);
            if ($cache && json_last_error() === JSON_ERROR_NONE) {
                return $cache;
            }
        } catch (Exception $ex) {
            veolog("Не удалось получить кеш маппинга полей: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString());
        }
    } else if (!$force) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['veo-field-mapping'])) {
            return $_SESSION['veo-field-mapping'];
        }
    }

    $query = $db->query("SELECT veo_field, field FROM " . PREFIX . "_veo_field_mapping;");

    $fieldMapping = [];
    while ($row = $db->get_row($query)) {
        $fieldMapping[$row['veo_field']] = $row['field'];
    }

    if (function_exists('dle_cache')) {
        create_cache("veo", json_encode($fieldMapping), "field-mapping");
    } else {
        $_SESSION['veo-field-mapping'] = $fieldMapping;
    }

    return $fieldMapping;
}

function getVeoCategoryMapping()
{
    $file = ENGINE_DIR . '/data/veocategories.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true);
    }

    return [];
}

function getVeoIntegrationInfo()
{
    global $config;

    return [
        'INT-LANG' => 'PHP',
        'INT-LANG-VERSION' => phpversion(),
        'INT-TYPE' => 'DLE',
        'INT-VERSION' => $config['version_id'],
        'INT-MODULE-VERSION' => VeoConfig::$apiVersion,
    ];
}

global $config;
$dleVersion = isset($config['version_id']) ? (float)$config['version_id'] : 0;

if ($dleVersion >= 19.0) {
    if (!function_exists('xfieldsload')) {
        function xfieldsload($profile = false)
        {
            if (!class_exists('DLEXFields')) {
                return [];
            }

            DLEXFields::Init();
            $fields = isset(DLEXFields::$fields['fields']) ? DLEXFields::$fields['fields'] : [];

            $result = [];
            foreach ($fields as $name => $field) {
                $result[$name] = [
                    0 => $name,
                    1 => isset($field['description']) ? $field['description'] : '',
                    3 => isset($field['type']) ? $field['type'] : '',
                ];
            }

            return $result;
        }
    }

    if (!function_exists('xfieldsdataload')) {
        function xfieldsdataload($id)
        {
            if (!class_exists('DLEXFields')) {
                return [];
            }

            return DLEXFields::xfieldsdataload($id);
        }
    }
}