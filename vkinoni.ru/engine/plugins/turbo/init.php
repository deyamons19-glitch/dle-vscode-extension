<?php

if (!defined('DATALIFEENGINE')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

@define('DATALIFEENGINE', true);
@define('ROOT_DIR', dirname(__FILE__, 4));
@define('ENGINE_DIR', ROOT_DIR . '/engine');
define('PLUGIN_DIR', dirname(__FILE__));

require_once(ENGINE_DIR . '/classes/plugins.class.php');
require_once(DLEPlugins::Check(PLUGIN_DIR . '/helpers/functions.php'));
require_once(DLEPlugins::Check(PLUGIN_DIR . '/hooks/injections.php'));

spl_autoload_register(function ($className) {
    if (file_exists(DLEPlugins::Check(PLUGIN_DIR . '/classes/' . strtolower($className) . '.class.php'))) {
        include_once(DLEPlugins::Check(PLUGIN_DIR . '/classes/' . strtolower($className) . '.class.php'));
    }
});

$tconfig = get_config();
$tmodule = $db->super_query("SELECT id, name, title, descr, icon FROM " . PREFIX . "_admin_sections WHERE name = 'turbo'");
$tplugin = $db->super_query("SELECT id, name, description, icon, version, active FROM " . PREFIX . "_plugins WHERE name = 'turbo' OR mysqlinstall LIKE '%\'turbo\'%'");

$selected_language = $selected_language ?? $config['langs'];
if (file_exists(DLEPlugins::Check(PLUGIN_DIR . '/lang/' . strtolower($selected_language) . '.php'))) {
    $lang = array_merge($lang ?? [], require_once(DLEPlugins::Check(PLUGIN_DIR . '/lang/' . strtolower($selected_language) . '.php')));
}

$turbo = new Turbo($tconfig['api_token'] ?? '', $tconfig['site_id'] ?? null);