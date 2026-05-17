<?php

if (!defined('DATALIFEENGINE') || !defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

if (!empty($subaction)) {
    if (!isset($_REQUEST['user_hash']) || !$_REQUEST['user_hash'] || $_REQUEST['user_hash'] != $dle_login_hash) {
        die('Hacking attempt! User not found');
    }

    if ($subaction === 'check_update') {
        $data = $turbo->modules('dle')->get();

        if (!empty($data['version']) && !empty($data['url']) && version_compare($data['version'], $tplugin['version'], '>')) {
            echo json_encode(['id' => $tplugin['id'], 'version' => htmlspecialchars($data['version'], ENT_QUOTES, 'UTF-8'), 'url' => htmlspecialchars($data['url'], ENT_QUOTES, 'UTF-8')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit();
        }

        echo json_encode(['text' => $lang['plugins_upgr_e1']]);
    }

    elseif ($subaction === 'update') {
        $_SERVER['HTTP_REFERER'] = $config['http_home_url'] . $config['admin_path'] . '?mod=plugins';
        $_POST['action'] = 'updatefromurl';
        require_once(ENGINE_DIR . '/ajax/plugins.php');
        clear_cache_all();
    }

    elseif ($subaction === 'clear_cache') {
        clear_cache_all();
        echo json_encode(['text' => $lang['clear_cache']]);
    }

    elseif ($subaction === 'start_autolinks') {
        event_stream_open();

        if (empty($tconfig['api_token']) || empty($tconfig['site_id'])) {
            event_stream_response(['error' => $lang['notice_api_text']]);
            event_stream_close();
        } elseif (empty($tconfig['xf_embed_url']) || !in_array($tconfig['xf_embed_url'], array_column(xfieldsload(), 0)) || empty($tconfig['xf_imdb_id']) && empty($tconfig['xf_kinopoisk_id']) && empty($tconfig['xf_worldart_id'])) {
            event_stream_response(['error' => $lang['notice_autolinks_text']]);
            event_stream_close();
        }

        event_stream_response(['status' => $lang['autolinks_status_1'], 'progress' => 0]);
        event_stream_response(['status' => $lang['autolinks_status_2'], 'progress' => 0]);

        event_stream_response(['status' => $lang['autolinks_status_3'], 'progress' => 1]);
        $contents = $db->query("SELECT id, xfields FROM " . PREFIX . "_post WHERE xfields NOT LIKE '%{$tconfig['xf_embed_url']}|https://%' AND (" . implode(' OR ', array_filter(array_map(fn ($name) => $tconfig['xf_' . $name] ? "xfields LIKE '%{$tconfig['xf_' . $name]}|%'" : null, get_content_id_names()))) . ")");
        $totalContents = $db->num_rows($contents);
        $processedContents = 0;
        $rowIds = [];
        $wheres = [];
        while ($row = $db->get_array($contents)) {
            $processedContents++;
            if ($totalContents > 50 && $processedContents % 50 === 0) {
                event_stream_response(['status' => $lang['autolinks_status_3'] . ' (' . $processedContents . ' / ' . $totalContents . ')', 'progress' => round(map($processedContents, 1, $totalContents, 3, 90), 2)]);
            }
            $xfieldsdata = xfieldsdata_transform(xfieldsdataload($row['xfields']));
            $rowIds[$row['id']] = array_filter(array_intersect_key($xfieldsdata, array_flip(array_map(fn ($name) => $tconfig['xf_' . $name], get_content_id_names()))));
            foreach (get_content_id_names() as $name) {
                if (!empty($xfieldsdata[$tconfig['xf_' . $name]])) {
                    $wheres[$name . 's'][] = $xfieldsdata[$tconfig['xf_' . $name]];
                }
            }
            if (!empty($wheres) && ($totalContents === $processedContents || strlen(http_build_query(array_map(fn ($ids) => implode(',', $ids), $wheres))) + 100 >= 2048)) {
                $turbo->titles();
                foreach ($wheres as $name => $ids) {
                    $turbo->whereIn($name, $ids);
                }
                $titles = $turbo->all();
                foreach ($titles as $title) {
                    $titleIds = array_filter(array_intersect_key($title, array_flip(get_content_id_names())));
                    $contentIds = array_filter(array_combine(array_map(fn ($name) => $tconfig['xf_' . $name], array_keys($titleIds)), $titleIds), fn ($key) => !empty($key), ARRAY_FILTER_USE_KEY);
                    $matchedIds = array_keys(array_filter($rowIds, fn ($item) => array_intersect_assoc($item, (array)$contentIds)));
                    foreach ($matchedIds as $id) {
                        $db->query("UPDATE " . PREFIX . "_post SET xfields = CONCAT(xfields, '||{$tconfig['xf_embed_url']}|{$title['embed_url']}') WHERE id = " . $id);
                        clear_cache(['news_' . $mod, 'full_' . $id]);
                    }
                }
                $rowIds = [];
                $wheres = [];
            }
        }

        event_stream_response(['status' => $lang['autolinks_status_4'], 'progress' => 90]);
        $site = $turbo->sites()->find($tconfig['site_id']);
        $embedUrl = $site['embed_url'] ?? null;
        $helperUrl = $site['helper_url'] ?? null;
        if ($embedUrl) {
            if (substr($embedUrl, -1) !== '/') {
                $embedUrl .= '/';
            }
            $contents = $db->query("SELECT id, xfields FROM " . PREFIX . "_post WHERE xfields LIKE '%{$tconfig['xf_embed_url']}|https://%' AND xfields NOT LIKE '%{$tconfig['xf_embed_url']}|{$embedUrl}%'");
            $totalContents = $db->num_rows($contents);
            $processedContents = 0;
            while ($row = $db->get_array($contents)) {
                $processedContents++;
                if ($totalContents > 50 && $processedContents % 50 === 0) {
                    event_stream_response(['status' => $lang['autolinks_status_4'] . ' (' . $processedContents . ' / ' . $totalContents . ')', 'progress' => round(map($processedContents, 1, $totalContents, 90, 98), 2)]);
                }
                if (preg_match('/' . $tconfig['xf_embed_url'] . '\|https?:\/\/[^\/]+\/embed\/[^\/]+\//', $row['xfields'], $matches)) {
                    $oldField = $matches[0];
                    $newField = $tconfig['xf_embed_url'] . '|' . $embedUrl;
                    $db->query("UPDATE " . PREFIX . "_post SET xfields = REPLACE(xfields, '" . $oldField . "', '" . $newField . "') WHERE id = " . $row['id']);
                    clear_cache(['full_' . $row['id']]);
                }
            }
        }
        if ($helperUrl && $helperUrl !== $tconfig['helper_url']) {
            save_config(['helper_url' => $helperUrl]);
        }

        event_stream_response(['status' => $lang['autolinks_status_5'], 'progress' => 100]);
        clear_cache(['news_' . $mod]);

        event_stream_close();
    }

    elseif ($subaction === 'search') {
        $xfieldsdata = xfieldsdata_transform($_REQUEST['xfield']);

        $wheres = [];
        foreach (get_content_id_names() as $name) {
            if (!empty($xfieldsdata[$tconfig['xf_' . $name]])) {
                $wheres[$name] = $xfieldsdata[$tconfig['xf_' . $name]];
            }
        }

        $response = [];
        if ($wheres) {
            $turbo->titles();
            foreach ($wheres as $name => $id) {
                $turbo->where($name, $id);
            }
            $title = $turbo->first();

            if ($title) {
                $response = ['embed_url' => $title['embed_url']];
            } else {
                $response = ['text' => $lang['notice_not_found_text']];
            }
        } else {
            $response = ['text' => $lang['notice_xf_required_text']];
        }

        echo json_encode($response);
    }
}