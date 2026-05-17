<?php

define('DATALIFEENGINE', true);
define('LOGGED_IN', true);
define('AUTOMODE', true);

require_once(dirname(__FILE__) . '/init.php');
require_once(DLEPlugins::Check(ENGINE_DIR . '/inc/include/functions.inc.php'));

date_default_timezone_set($config['date_adjust']);

$_REQUEST = [];
$_POST = [];
$_GET = [];
$_REQUEST['user_hash'] = 1;
$dle_login_hash = 1;

$maxAgeHours = max($tconfig['cron_schedule'], 1);
$lockFile = PLUGIN_DIR . '/data/cron.lock';
$fileDate = file_exists($lockFile) ? filemtime($lockFile) : 0;
$timeSinceLastRun = time() - $fileDate;
$timeUntilNextRun = 60 * 60 * $maxAgeHours - $timeSinceLastRun;

if ($timeSinceLastRun <= 60 * 60 * $maxAgeHours) {
    $hours = floor($timeUntilNextRun / 3600);
    $minutes = floor(($timeUntilNextRun % 3600) / 60);
    $seconds = $timeUntilNextRun % 60;

    die(sprintf(
        'Info: The task has already been executed. The next execution will be in %dh %dm %ds.' . PHP_EOL,
        $hours, $minutes, $seconds
    ));
}

if (!@touch($lockFile)) {
    die('Error: Could not update lock file' . PHP_EOL);
}

if (!empty($tconfig['cron_autolinks'])) {
    $mod = $tmodule['name'];
    $action = 'ajax';
    $subaction = 'start_autolinks';

    include_once(DLEPlugins::Check(PLUGIN_DIR . '/inc/ajax.php'));
}

echo 'done';