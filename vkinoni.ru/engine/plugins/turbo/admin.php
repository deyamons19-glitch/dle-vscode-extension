<?php

if (!defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

require_once(dirname(__FILE__) . '/init.php');

session_write_close();

$mod = isset($_REQUEST['mod']) && !empty($_REQUEST['mod']) ? totranslit($_REQUEST['mod'], false, false) : '';
$action = isset($_REQUEST['action']) && !empty($_REQUEST['action']) ? totranslit($_REQUEST['action'], false, false) : 'main';
$subaction = isset($_REQUEST['subaction']) && !empty($_REQUEST['subaction']) ? totranslit($_REQUEST['subaction'], false, false) : '';

if (file_exists(DLEPlugins::Check(PLUGIN_DIR . '/inc/' . $action . '.php'))) {
    include_once(DLEPlugins::Check(PLUGIN_DIR . '/inc/' . $action . '.php'));
} else {
    msg('error', $lang['index_denied'], $lang['mod_not_found']);
}