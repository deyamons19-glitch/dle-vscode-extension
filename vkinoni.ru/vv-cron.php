<?php

define('DATALIFEENGINE', true);
define('ROOT_DIR', dirname(__FILE__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

// Гарантированная инициализация переменной для логирования
$logFile = 'task_report';

require_once ENGINE_DIR . '/data/config.php';

try {
    require_once ENGINE_DIR . '/inc/veoveo/api.php';
    require_once ENGINE_DIR . '/inc/veoveo/functions.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoRenewer.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoPlugin.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/MatchStrategy.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/MatcherQueryBuilder.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/IContentHandler.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoCommonContentHandler.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoCommonEpisodeHandler.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoSeriesEpisodeHandler.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoContentManager.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoTask.php';
    require_once ENGINE_DIR . '/inc/veoveo/models/VeoTaskManager.php';

    $retryLimit = 2;
    $pageSize = 20;
    $mysqlPath = ENGINE_DIR . '/classes/mysql.php';
    $dbConfigPath = ENGINE_DIR . '/data/dbconfig.php';
    $functionsPath = ENGINE_DIR . '/modules/functions.php';
    $langPath = ROOT_DIR . '/language/' . $config['langs'] . '/website.lng';
    $uploadsPath = ENGINE_DIR . '/classes/uploads/upload.class.php';

    if (version_compare($config['version_id'], '13.0', '>=')) {
        require_once(ENGINE_DIR . '/classes/plugins.class.php');

        $mysqlPath = DLEPlugins::Check($mysqlPath);
        $dbConfigPath = DLEPlugins::Check($dbConfigPath);
        $functionsPath = DLEPlugins::Check($functionsPath);
        $langPath = DLEPlugins::Check($langPath);
        $uploadsPath = DLEPlugins::Check($uploadsPath);
    }

    require_once($mysqlPath);
    require_once($dbConfigPath);
    require_once($langPath);
    require_once($functionsPath);
    require_once($uploadsPath);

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

    $member_id['user_group'] = 1;
    $user_group[$member_id['user_group']]['allow_image_upload'] = true;

    $_SERVER['HTTP_HOST'] = 'none';
    $_SERVER['REMOTE_ADDR'] = 'not detected';

    $response = [];

    $veoSettings = getVeoSettings();
    $newVeoSettings = getNewVeoSettings();
    $fieldMapping = getVeoFieldMapping();
    $isHandExecution = isset($_REQUEST['id']);

    $veoPlugin = new VeoPlugin($config, $newVeoSettings, $fieldMapping);

    $newVeoSettings = getNewVeoSettings();

    // Переменная уже инициализирована в начале скрипта
    if ($isHandExecution) {
        $logFile = 'report';
    }

    if (!$veoPlugin->isValid) {
        exit(json_encode(['status' => 'error', 'text' => $veoPlugin->arrayErrors()]));
    }

    if (lockExecution() === false) {
        exit(json_encode(['status' => 'error', 'text' => "Не удалось начать выполнение задания, идет выполнение в фоновом режиме"]));
    }

    set_error_handler(function ($errno, $errstr, $errfile, $errline) use ($logFile) {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        veolog("Выпало исключение: [$errno] $errstr on line $errline in file $errfile", $logFile);

        return true;
    });

    $matchStrategy = $veoPlugin->resolveStrategy();
    $veoTask = new VeoTask($logFile);
    $veoContentManager = new VeoContentManager(
        $veoPlugin->resolveApiClient(),
        $newVeoSettings,
        $fieldMapping,
        getVeoCategoryMapping(),
        $matchStrategy,
        $logFile
    );

    $veoContentHandler = new VeoCommonContentHandler($newVeoSettings, $veoContentManager, $matchStrategy, $logFile);
    if ($veoPlugin->isSerialMode && !$veoPlugin->isUseSeriesIntegration) {
        $veoContentHandler = new VeoCommonEpisodeHandler($newVeoSettings, $veoContentManager, $matchStrategy, $logFile);
    } elseif ($veoPlugin->isSerialMode && $veoPlugin->isUseSeriesIntegration) {
        $veoContentHandler = new VeoSeriesEpisodeHandler($newVeoSettings, $veoContentManager, $matchStrategy, $logFile);
    }

    $veoTaskManager = new VeoTaskManager($veoTask, $veoContentHandler, $veoContentManager, $retryLimit, $pageSize, $logFile);
    echo $veoTaskManager->executeTasks($isHandExecution);

} catch (Exception $ex) {
    veolog("Ошибка при выполнении задания: code {$ex->getCode()} message: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString(), $logFile);

    exit(json_encode(['status' => 'error', 'text' => 'Произошла ошибка при инициализации планировщика']));
}