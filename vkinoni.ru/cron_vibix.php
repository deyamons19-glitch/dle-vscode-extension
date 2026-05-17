<?php
error_reporting(0);
ini_set('display_errors', 0);

if (defined('CRON_VIBIX_RUNNING')) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['task_id' => 0, 'error' => 'Recursive call detected']);
    exit();
}
define('CRON_VIBIX_RUNNING', true);

define('DATALIFEENGINE', true);
define('ROOT_DIR', dirname(__FILE__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

require_once ENGINE_DIR . '/data/config.php';

if ($config['version_id'] >= 13) {
    require_once(ENGINE_DIR . '/classes/plugins.class.php');
    require_once(DLEPlugins::Check(ENGINE_DIR . '/classes/mysql.php'));
    require_once(DLEPlugins::Check(ENGINE_DIR . '/data/dbconfig.php'));
    if (file_exists(ROOT_DIR . '/language/' . $config['langs'] . '/website.lng'))
        require_once ROOT_DIR . '/language/' . $config['langs'] . '/website.lng';
    require_once(DLEPlugins::Check(ENGINE_DIR . '/modules/functions.php'));
} else {
    require_once ENGINE_DIR . '/classes/mysql.php';
    require_once ENGINE_DIR . '/data/dbconfig.php';
    if (file_exists(ROOT_DIR . '/language/' . $config['langs'] . '/website.lng'))
        require_once ROOT_DIR . '/language/' . $config['langs'] . '/website.lng';
    require_once ENGINE_DIR . '/modules/functions.php';
}

require_once ENGINE_DIR . '/data/vibix.config.php';
require_once ENGINE_DIR . '/data/vibix.settings_config.php';
require_once ENGINE_DIR . '/data/vibix.xfields_config.php';
require_once ENGINE_DIR . '/data/vibix.category_config.php';

require_once ENGINE_DIR . '/inc/vibix/functions.php';

header('Content-Type: application/json; charset=UTF-8');

$cron_limit = isset($vibix_settings_config['cron_limit']) ? (int)$vibix_settings_config['cron_limit'] : 100;
$cron_usleep = isset($vibix_settings_config['cron_usleep']) ? (int)$vibix_settings_config['cron_usleep'] : 50000;
$progress_update_freq = isset($vibix_settings_config['progress_update_freq']) ? (int)$vibix_settings_config['progress_update_freq'] : 10;

// авто-создание

if (!empty($vibix_settings_config['auto_create_enabled'])) {
    
    $active_tasks = $db->super_query("SELECT COUNT(*) as cnt FROM " . USERPREFIX . "_vibix_tasks WHERE state IN ('PROCESS', 'PAUSE')");
    
    if ($active_tasks['cnt'] == 0) {
        
        $auto_create_time = $vibix_settings_config['auto_create_time'] ?? '03:00';
        $current_time = date('H:i');
        
        $target_timestamp = strtotime($auto_create_time);
        $current_timestamp = strtotime($current_time);
        $time_diff = abs($current_timestamp - $target_timestamp);
        
        $last_create_file = ROOT_DIR . '/engine/cache/vibix_last_auto_create.lock';
        $last_create_time = file_exists($last_create_file) ? filemtime($last_create_file) : 0;
        $today_created = (date('Y-m-d', $last_create_time) == date('Y-m-d'));
        
        if ($time_diff <= 300 && !$today_created) {
            
            $saved_filters = $vibix_settings_config['saved_filters'] ?? [];
            $auto_create_type = $vibix_settings_config['auto_create_type'] ?? 'CREATE_UPDATE';
            
            if (!empty($saved_filters)) {
                
                $filter_json = $db->safesql(json_encode($saved_filters));
                
                $res = getApi('/publisher/catalog/data', [
                    'draw'    => 1,
                    'start'   => 0,
                    'length'  => 50,
                    'columns' => [['data' => '', 'name' => '', 'searchable' => true, 'orderable' => true,]],
                    'order'   => [['column' => 0, 'dir' => 'desc']],
                    'filter'  => $saved_filters
                ]);
                
                if (!empty($res['recordsTotal'])) {
                    $total = (int)$res['recordsTotal'];
                    $db->query("INSERT INTO " . USERPREFIX . "_vibix_tasks 
                                (user_id, type, total, state, filter, date, processed, progress) 
                                VALUES (1, '{$auto_create_type}', '{$total}', 'PROCESS', '{$filter_json}', NOW(), 0, 0)");
                    
                    file_put_contents($last_create_file, time());
                    echo json_encode(['task_id' => 0, 'auto_created' => true, 'total' => $total]);
                    exit();
                }
            }
        }
    }
}

// основное задание

$lockFile = ROOT_DIR . '/engine/cache/vibix_cron.lock';

$task = $db->super_query("SELECT * FROM " . USERPREFIX . "_vibix_tasks WHERE progress<100 and total>0 and state = 'PROCESS' ORDER BY date DESC LIMIT 1");

if (empty($task['id'])) {
    echo json_encode(['task_id' => 0]);
    exit();
}

$limit = $cron_limit;
$processed = $task['processed'];
$filter = json_decode($task['filter'], true);
$res = getApi('/publisher/catalog/data', [
    'draw'    => 1,
    'start'   => $processed,
    'length'  => $limit,
    'columns' => [['data' => '', 'name' => '', 'searchable' => true, 'orderable' => true,]],
    'order'   => [['column' => 0, 'dir' => 'desc']],
    'filter'  => $filter
]);

if (!empty($res['recordsTotal'])) {
    $xfield_vibix_to_dle = [];
    foreach ($vibix_xfields_config as $dle_field => $vibix_field) {
        $xfield_vibix_to_dle[$vibix_field] = $dle_field;
    }

    $post_by_kpid = [];
    $kp_ids_to_check = [];
    
    foreach ($res['data'] as $vibix_catalog_row) {
        if (!empty($vibix_catalog_row['kp_id'])) {
            $kp_ids_to_check[] = $vibix_catalog_row['kp_id'];
        }
    }
    
    if (!empty($kp_ids_to_check)) {
        $kp_field_name = $db->safesql($xfield_vibix_to_dle['kp_id'] ?? 'kp_id');
        
        $escaped_ids = array_map(function($id) use ($db) {
            return $db->safesql($id);
        }, $kp_ids_to_check);
        
        $ids_pattern = implode('|', $escaped_ids);
        $query = "SELECT id, xfields FROM " . USERPREFIX . "_post 
                WHERE xfields REGEXP '" . $kp_field_name . "\\|(" . $ids_pattern . ")\\|'";
        
        $posts_result = $db->query($query);
        
        while ($post = $db->get_row($posts_result)) {
            $xfieldsdata = xfieldsdataload($post['xfields']);
            if (!empty($xfieldsdata[$xfield_vibix_to_dle['kp_id']])) {
                $post_by_kpid[$xfieldsdata[$xfield_vibix_to_dle['kp_id']]] = $post;
            }
        }
        $db->free($posts_result);
    }

    $processedCount = 0;
    
    foreach ($res['data'] as $vibix_catalog_row) {
        if (empty($vibix_catalog_row['kp_id'])) {
            $processedCount++;
            continue;
        }

        switch ($task['type']) {
            case 'ONLY_LINK_UPDATE':
                if (!empty($post_by_kpid[$vibix_catalog_row['kp_id']])) {
                    updatePost($vibix_catalog_row, $post_by_kpid[$vibix_catalog_row['kp_id']], ['embed_code'], false);
                }
                break;
                
            case 'CREATE':
                if (empty($post_by_kpid[$vibix_catalog_row['kp_id']])) {
                    addPost($vibix_catalog_row);
                }
                break;
                
            case 'CREATE_UPDATE':
                if (empty($post_by_kpid[$vibix_catalog_row['kp_id']])) {
                    addPost($vibix_catalog_row);
                } else {
                    updatePost($vibix_catalog_row, $post_by_kpid[$vibix_catalog_row['kp_id']], [], false);
                }
                break;
        }
        
        $processedCount++;
        
        usleep($cron_usleep);
        
        if ($processedCount % $progress_update_freq == 0) {
            $currentProcessed = $processed + $processedCount;
            $currentProgress = round($currentProcessed * 100 / $task['total']);
            $db->query("UPDATE " . USERPREFIX . "_vibix_tasks 
                        SET processed = '{$currentProcessed}', progress='{$currentProgress}' 
                        WHERE id = '{$task['id']}'");
        }
    }
    
    $finalProcessed = $processed + $processedCount;
    $finalProgress = ($finalProcessed >= $task['total']) ? 100 : round($finalProcessed * 100 / $task['total'], 1);
    $complete = ($finalProcessed >= $task['total']) ? ", state='COMPLETE'" : "";
    
    $db->query("UPDATE " . USERPREFIX . "_vibix_tasks 
                SET processed = '{$finalProcessed}', progress='{$finalProgress}' {$complete} 
                WHERE id = '{$task['id']}'");
    
    echo json_encode(['task_id' => $task['id'], 'progress' => $finalProgress]);
    exit();
} else {
    $db->query("UPDATE " . USERPREFIX . "_vibix_tasks 
                SET state='COMPLETE', progress=100 
                WHERE id = '{$task['id']}'");
    
    echo json_encode(['task_id' => $task['id'], 'progress' => 100]);
    exit();
}
?>