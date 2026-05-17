<?php

if (!defined('DATALIFEENGINE') || !defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

include(DLEPlugins::Check(ENGINE_DIR . '/plugins/turbo/admin.php'));