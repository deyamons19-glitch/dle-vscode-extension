<?php
/**
 * Модуль CDN Video Hub
 *
 * Файл отвечает за обновление данных на сайте
 *
 * @link https://lazydev.pro/
 * @author LazyDev <email@lazydev.pro>
 **/

use LazyDev\CDNVideoHub\CDNVideoHub;
use LazyDev\CDNVideoHub\Base;
use LazyDev\CDNVideoHub\Cache;

include_once ENGINE_DIR . '/cdnvideohub/loader.php';

if (!$_GET['key'] || $_GET['key'] !== $CDNVideoHubModule[Base::$modName]['config']['grab']['key']) {
    die();   
}

$_POST['fromPages'] = $_GET['page'] ?? 1;
$_POST['added'] = $_POST['notAdded'] = $_POST['pageStep'] = 0;
$postData = $CDNVideoHubModule[Base::$modName]['config']['grab'];
$member_id['name'] = $CDNVideoHubModule[Base::$modName]['config']['grab']['grabAuthor'];
$name = $db->safesql($member_id['name']);
$member_id['user_id'] = $db->super_query("SELECT user_id FROM " . USERPREFIX . "_users WHERE name='{$name}'")['user_id'];
$filelog = 'cron';

include_once ENGINE_DIR . '/cdnvideohub/lib/grab.php';
