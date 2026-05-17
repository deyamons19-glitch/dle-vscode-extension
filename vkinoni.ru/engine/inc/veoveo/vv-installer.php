<?php

if ($veoPlugin->isVersionWithoutPlugins) {
    $pluginVersion = VeoConfig::$apiVersion;
} else {
    $plugin = $db->super_query("SELECT id, version FROM " . PREFIX . "_plugins where name='Veoveo'");
    $pluginVersion = $plugin['version'];
}

if (empty($veoSettings['version']['value']) || version_compare($pluginVersion, $veoSettings['version']['value'], '>')) {
    try {
        $tableName = PREFIX . "_veo_task_scheduler";

        $row = $db->super_query("
            SELECT COUNT(*) as count
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_NAME = '{$tableName}'
              AND COLUMN_NAME = 'report'
              AND TABLE_SCHEMA = DATABASE()
        ");

        if ($row['count'] == 0) {
            $db->query("ALTER TABLE `{$tableName}` ADD COLUMN `report` TEXT AFTER `query`");
        }

        $row = $db->super_query("
            SELECT COUNT(*) as count
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_NAME = '{$tableName}'
                AND COLUMN_NAME = 'interval'
                AND TABLE_SCHEMA = DATABASE()
        ");

        if ($row['count'] == 0) {
            $db->query("ALTER TABLE `{$tableName}`
                ADD COLUMN `next_repeat` timestamp NOT NULL DEFAULT current_timestamp() AFTER `date`,
                ADD COLUMN `interval` int(3) NULL AFTER `total_page`,
                ADD COLUMN `is_repeatable` tinyint(1) NOT NULL DEFAULT 0 AFTER `interval`,
                ADD COLUMN `retry` int(2) NOT NULL DEFAULT 0 AFTER `report`;");
        }

        $db->query("
            ALTER TABLE `{$tableName}`
            MODIFY COLUMN `type` ENUM('CREATE', 'UPDATE_FULL', 'ONLY_UPDATE_FULL', 'UPDATE_EXISTING', 'ONLY_UPDATE_PLAYER', 'UPDATE_PLAYER', 'UPDATE_EXISTING_PLAYER', 'REWRITE_EXISTING_PLAYER'),
            MODIFY COLUMN `state` ENUM('NEW','IN_PROGRESS','PAUSED','COMPLETED','CANCELED','QUEUED');
        ");

        $veoSettingsFile = ENGINE_DIR . '/data/veosettings.json';
        if (!file_exists($veoSettingsFile)) {
            $settingsTable = PREFIX . "_veo_settings";
            $tableExists = $db->super_query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->safesql($settingsTable) . "' LIMIT 1");
            if (!empty($tableExists)) {
                $result = $db->query("SELECT slug, value FROM `{$settingsTable}`");
                $settings = [];
                while ($row = $db->get_row($result)) {
                    $slug = isset($row['slug']) ? $row['slug'] : $row[0];
                    $value = isset($row['value']) ? $row['value'] : $row[1];
                    $settings[$slug] = $value;
                }
                foreach ($settings as $k => $v) {
                    if (is_string($v) && $v !== '') {
                        $t = trim($v);
                        $first = substr($t, 0, 1);
                        if ($first === '{' || $first === '[') {
                            $decoded = json_decode(stripslashes($v), true);
                            if ($decoded !== null) {
                                $settings[$k] = $decoded;
                            }
                        }
                    }
                }
                if (!empty($settings)) {
                    $keyOrder = ['api-token', 'matching', 'mode', 'season-number', 'episode-number'];
                    for ($i = 1; $i <= 10; $i++) {
                        $keyOrder[] = $i . '-title-builder';
                        $keyOrder[] = $i . '-metatitle';
                        $keyOrder[] = $i . '-metadescription';
                        $keyOrder[] = $i . '-metakeywords';
                    }
                    $keyOrder = array_merge($keyOrder, ['content-author', 'poster-path', 'log-rotation-size', 'auto-publish', 'fill-story', 'load-poster', 'hide-player-title', 'player-customization', 'langs-order']);
                    $ordered = [];
                    foreach ($keyOrder as $k) {
                        if (array_key_exists($k, $settings)) {
                            $ordered[$k] = $settings[$k];
                        }
                    }
                    foreach ($settings as $k => $v) {
                        if (!array_key_exists($k, $ordered)) {
                            $ordered[$k] = $v;
                        }
                    }
                    $dataDir = ENGINE_DIR . '/data';
                    if (!is_dir($dataDir)) {
                        @mkdir($dataDir, 0755, true);
                    }
                    @file_put_contents($veoSettingsFile, json_encode($ordered, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }
            }
        }

        $currentSettings = file_exists($veoSettingsFile) ? json_decode(file_get_contents($veoSettingsFile), true) : [];
        if (!is_array($currentSettings)) {
            $currentSettings = [];
        }
        $currentSettings['version'] = $pluginVersion;
        @file_put_contents($veoSettingsFile, json_encode($currentSettings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $file = ENGINE_DIR . '/data/veocategories.json';
        if (!file_exists($file)) {
            $json = [];
            $query = $db->query("SELECT veo_id, category_id, filter FROM " . PREFIX . "_veo_category_mapping");

            while ($row = $db->get_row($query)) {
                $json[$row['category_id']]['operator'] = 'AND';
                $json[$row['category_id']]['rules'][] = [
                    'value' => $row['veo_id'],
                    'filter' => $row['filter'],
                ];
            }

            if (file_put_contents($file, json_encode($json, JSON_UNESCAPED_UNICODE)) === false) {
                throw new Exception('Unable to write veocategories.json');
            }
        }

    } catch (Exception $e) {
        $veoSettings['installed'] = false;
    }
}