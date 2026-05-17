<?php
if(!defined('DATALIFEENGINE')) {
    header("HTTP/1.1 403 Forbidden");
    header('Location: ../../');
    die("Hacking attempt!");
}

ini_set("memory_limit","256M");
ini_set('max_execution_time',200);
ignore_user_abort(true);
set_time_limit(200);
session_write_close();

require_once(ENGINE_DIR . '/classes/plugins.class.php');

if (version_compare('15', $config['version_id'], '<=')) {
    define('DLE15', true);
}

if (defined('DLE15')) {
    include_once ENGINE_DIR . '/classes/composer/vendor/autoload.php';
} else {
    include_once ENGINE_DIR . '/classes/thumb.class.php';
}

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/videoseed.func.php');

$config_mod = unserialize(file_get_contents(ENGINE_DIR . '/data/videoseed.config'));
if (!$config_mod) $config_mod = array();

check_license_videoseed();

if ($member_id['user_group'] > 1) {
    die('{"error": "for admin user only"}');
}

$last_file = ENGINE_DIR . '/data/videoseed.last.file';

if (!empty($_REQUEST['start_new']) && is_scalar($_REQUEST['start_new']) && 1 == $_REQUEST['start_new']) {
    unlink($last_file);
    sleep(1);
}

if (!file_exists($last_file)) {
    $startfrom = $rebuildcount = 0;
    file_put_contents($last_file, "0|0");
} else {
    $data = file_get_contents($last_file);
    $data = explode('|', $data);
    $startfrom = $data[0];
    $rebuildcount = $data[1];
}

file_put_contents('log.txt', "$startfrom===$rebuildcount\n", LOCK_EX | FILE_APPEND);

$count_per_step = 10;
$where = $startfrom ? "WHERE id>'{$startfrom}'" : '';
$result = $db->query("SELECT id, date, xfields, category, alt_name, approve FROM " . PREFIX . "_post $where ORDER BY id LIMIT " . $count_per_step);

$xf_config = array_map(function($el) {
    return str_replace(array('{', '}'), '', $el);
}, $config_mod['xfields']);
$xf_config = array_flip($xf_config);
$kinopoisk_key = !empty($xf_config['kinopoisk_id']) ? $xf_config['kinopoisk_id'] : 'kinopoisk_id';
$imdb_key = !empty($xf_config['imdb_id']) ? $xf_config['imdb_id'] : 'imdb_id';
$tmdb_key = !empty($xf_config['tmdb_id']) ? $xf_config['tmdb_id'] : 'tmdb_id';
$internal_id_key = !empty($xf_config['internal_id']) ? $xf_config['internal_id'] : 'internal_id';

while ($row = $db->get_row($result)) {
    $config_mod = unserialize(file_get_contents(ENGINE_DIR . '/data/videoseed.config'));
    if (!$config_mod) $config_mod = array();

    $rebuildcount++;

    $xfields = xfieldsdataload(stripslashes($row['xfields']));

    $kp_id = isset($xfields[$kinopoisk_key]) ? intval($xfields[$kinopoisk_key]) : 0;
    $imdb_id = isset($xfields[$imdb_key]) ? trim($xfields[$imdb_key]) : '';
    $tmdb_id = isset($xfields[$tmdb_key]) ? intval($xfields[$tmdb_key]) : 0;
    $internal_id = isset($xfields[$internal_id_key]) ? trim($xfields[$internal_id_key]) : '';

    if (0 == $kp_id && empty($imdb_id) && 0 == $tmdb_id && empty($internal_id)) {
        $startfrom = $row['id'];
        file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX);
        continue;
    }

    $is_season_output_enabled = !empty($config_mod['season_output_enabled']);

    $current_season = 0;
    if ($is_season_output_enabled) {
        $last_season_field = !empty($xf_config['last_season']) ? $xf_config['last_season'] : 'last_season';
        $current_season = isset($xfields[$last_season_field]) ? intval($xfields[$last_season_field]) : 0;
    }

    $api_params = '';

    if ($kp_id > 0) {
        $api_params = 'kp=' . $kp_id;
    } elseif (!empty($imdb_id)) {
        $api_params = 'imdb=' . urlencode($imdb_id);
    } elseif ($tmdb_id > 0) {
        $api_params = 'tmdb=' . $tmdb_id;
    } elseif (!empty($internal_id)) {
        $api_params = 'id=' . urlencode($internal_id);
    }

    $api_url_movie = 'https://videoseed.tv/apiv2.php?item=movie&token=' . $config_mod['api_token'] . '&' . $api_params;
    $res = request($api_url_movie);
    $res = json_decode($res, true);

    if (!is_array($res['data']) || !count($res['data'])) {
        $api_url_serial = 'https://videoseed.tv/apiv2.php?item=serial&token=' . $config_mod['api_token'] . '&' . $api_params;
        $res = request($api_url_serial);
        $res = json_decode($res, true);
    }

    if (!is_array($res['data']) || !count($res['data'])) {
        $startfrom = $row['id'];
        file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX);
        continue;
    }
    if ($res['status'] == 'error') {
        die('{"error": "' . $res['error_info'] . '"}');
    }

    $res = $res['data'];
    if (isset($res[0])) {
        $res = $res[0];
    }

    $res['country'] = str_replace(', ', ',', $res['country']);
    $res['genre'] = str_replace(', ', ',', $res['genre']);

    $video_type = 'фильм';
    $is_serial = false;

    if (stripos($res['genre'], 'сериал') !== false || stripos($res['genre'], 'Сериалы') !== false) {
        $video_type = 'сериал';
        $is_serial = true;
    } elseif (stripos($res['genre'], 'мультфильм') !== false) {
        $video_type = 'мультфильм';
    } elseif (stripos($res['genre'], 'мультсериал') !== false) {
        $video_type = 'мультсериал';
        $is_serial = true;
    }

    $seasons_count = 0;
    $episode_count = 0;
    $total_last_season = 0;
    $total_last_episode = 0;

    $season_iframe = '';
    $season_poster = '';
    $season_last_episode = 0;
    $season_time = '';

    $translation_iframe_names = [];  
    $subs_values = [];           

    $has_target_season = ($is_season_output_enabled && $current_season > 0 &&
                         isset($res['seasons']) && isset($res['seasons'][$current_season]));

    if ($is_serial && isset($res['seasons']) && is_array($res['seasons'])) {
        $season_numbers = array_keys($res['seasons']);
        if (!empty($season_numbers)) {
            $total_last_season = max($season_numbers);
            $seasons_count = count($season_numbers);
        }

        foreach ($res['seasons'] as $season_num => $season_info) {
            if (isset($season_info['total_videos'])) {
                $episode_count += intval($season_info['total_videos']);
            }

            if ($season_num == $total_last_season && isset($season_info['videos']) && is_array($season_info['videos'])) {
                $episode_numbers = array_keys($season_info['videos']);
                if (!empty($episode_numbers)) {
                    $total_last_episode = max($episode_numbers);
                }
            }
        }

        if ($has_target_season) {
            $season_info = $res['seasons'][$current_season];

            if (!empty($season_info['iframe'])) {
                $season_iframe = $season_info['iframe'];
            }

            if (!empty($season_info['poster'])) {
                $season_poster = $season_info['poster'];
            }

            if (isset($season_info['time'])) {
                $season_time = $season_info['time'];
            }

            if (isset($season_info['videos']) && is_array($season_info['videos'])) {
                $season_episode_numbers = array_keys($season_info['videos']);
                if (!empty($season_episode_numbers)) {
                    $season_last_episode = max($season_episode_numbers);
                }
            }
        }
    }

    if ($is_serial) {
        if ($has_target_season && isset($res['seasons'][$current_season]['videos'])) {
            foreach ($res['seasons'][$current_season]['videos'] as $episode) {
                if (isset($episode['subs']) && is_array($episode['subs'])) {
                    foreach ($episode['subs'] as $sub) {
                        if (!in_array($sub, $subs_values)) {
                            $subs_values[] = $sub;
                        }
                    }
                }

                if (isset($episode['translation_iframe']) && is_array($episode['translation_iframe'])) {
                    foreach ($episode['translation_iframe'] as $tr) {
                        if (isset($tr['name']) && !empty($tr['name']) && !in_array($tr['name'], $translation_iframe_names)) {
                            $translation_iframe_names[] = $tr['name'];
                        }
                    }
                }
            }
        }
        else if (!$is_season_output_enabled && isset($res['seasons'])) {
            foreach ($res['seasons'] as $season) {
                if (isset($season['videos']) && is_array($season['videos'])) {
                    foreach ($season['videos'] as $episode) {
                        if (isset($episode['subs']) && is_array($episode['subs'])) {
                            foreach ($episode['subs'] as $sub) {
                                if (!in_array($sub, $subs_values)) {
                                    $subs_values[] = $sub;
                                }
                            }
                        }

                        if (isset($episode['translation_iframe']) && is_array($episode['translation_iframe'])) {
                            foreach ($episode['translation_iframe'] as $tr) {
                                if (isset($tr['name']) && !empty($tr['name']) && !in_array($tr['name'], $translation_iframe_names)) {
                                    $translation_iframe_names[] = $tr['name'];
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $request = array();
    $request['title_ru'] = $res['name'];
    $request['title_en'] = $res['original_name'];
    $request['title_alt'] = '';

    $request['year'] = $res['year'];
    $request['description'] = html_entity_decode($res['description'], ENT_HTML5);
    $request['countries'] = $res['country'];
    $request['genres'] = $res['genre'];
    $request['actors'] = $res['actor'];

    if ($has_target_season && !empty($season_iframe)) {
        $request['iframe_url'] = $season_iframe;
    } else {
        $request['iframe_url'] = $res['iframe'];
    }

    if (!empty($translation_iframe_names)) {
        $request['translator'] = implode(', ', $translation_iframe_names);
    } else {
        $request['translator'] = $res['translation'];
    }

    if (!empty($subs_values)) {
        $subs_field = !empty($xf_config['subs']) ? $xf_config['subs'] : 'subs';
        $request[$subs_field] = implode(', ', $subs_values);
    }

    $request['directors'] = $res['director'];
    $request['kinopoisk_id'] = $res['id_kp'];
    $request['imdb_id'] = $res['id_imdb'];
    $request['tmdb_id'] = $res['id_tmdb'];

    if ($has_target_season && !empty($season_time)) {
        $request['time'] = $season_time;
    } else {
        $request['time'] = $res['time'];
    }

    $request['internal_id'] = $res['id'];
    $request['video_type'] = $video_type;

    if ($is_serial) {
        $request['season_count'] = $seasons_count;
        $request['episode_count'] = $episode_count;

        if (!$is_season_output_enabled) {
            $request['last_season'] = $total_last_season;
        }

        if ($is_season_output_enabled && $current_season > 0) {
            if ($season_last_episode > 0) {
                $request['last_episode'] = $season_last_episode;
            } else {
                $request['last_episode'] = 0;
            }
        } else {
            $request['last_episode'] = $total_last_episode;
        }
    }

    if ($is_serial) {
        $episode_for_calculations = 0;
        if ($is_season_output_enabled && $current_season > 0) {
            $episode_for_calculations = $season_last_episode > 0 ? $season_last_episode : 0;
        } else {
            $episode_for_calculations = $total_last_episode;
        }

        $request['episode_plus'] = $episode_for_calculations + 1;

        $season_for_calculations = $is_season_output_enabled && $current_season > 0 ? $current_season : $total_last_season;

        $request['seasone_plus'] = $season_for_calculations + 1;

        $request['episode_type_1'] = formatize_videoseed($episode_for_calculations, 4);
        $request['episode_type_2'] = formatize_videoseed($episode_for_calculations, 5);
        $request['episode_type_3'] = formatize_videoseed($episode_for_calculations, 6);
        $request['episode_type_4'] = formatize_videoseed($episode_for_calculations, 7);
        $request['episode_type_5'] = formatize_videoseed($episode_for_calculations, 8);

        $request['season_type_1'] = formatize_videoseed($season_for_calculations, 1);
        $request['season_type_2'] = formatize_videoseed($season_for_calculations, 2);
        $request['season_type_3'] = formatize_videoseed($season_for_calculations, 3);
        $request['season_type_4'] = formatize_videoseed($season_for_calculations, 9, $config_mod['plus']);
        $request['season_type_5'] = formatize_videoseed($season_for_calculations, 10, $config_mod['plus']);
    }

    $request['category'] = $row['category'];

    $poster_source = '';
    if ($has_target_season && !empty($season_poster)) {
        $poster_source = $season_poster;
    } else {
        $poster_source = $res['poster'];
    }

    if ($config_mod['upload_poster']) {
        $safeName = function_exists('totranslit')
            ? totranslit($res['name'], true, false)
            : preg_replace('/[^A-Za-z0-9_\-]/', '_', $res['name']);

        if ($is_season_output_enabled && $current_season > 0) {
            $safe_time = str_replace(':', '', $season_time);
            if (empty($safe_time)) {
                $safe_time = time();
            }
            $poster_file = $safe_time . '_' . $safeName . '_s' . $current_season;
        } else {
            $poster_file = $res['id_kp'] . '_' . $safeName;
        }

        $poster = request($poster_source, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);

        if ($poster) {
            if ($config_mod['poster_size']) {
                $t_seite = intval($config['t_seite']);
                $t_size = $config_mod['poster_size'];
                $thumb = new thumbnail($poster);

                if ($thumb->size_auto($t_size, $t_seite)) {
                    if (defined('DLE15')) {
                        $newFile = $thumb->save(str_replace(ROOT_DIR . "/uploads/", '', $poster));
                        $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                    } else {
                        $thumb->save($poster);
                    }

                    if ('webp' == $thumb->format) {
                        $oldFile = $thumb->getThumbnailFile();
                        if (file_exists($poster) && is_file($oldFile) && file_exists($oldFile)) {
                            @unlink($oldFile);
                        }
                    }

                    @chmod($poster, 0666);
                }
            }

            $request['poster'] = str_replace(ROOT_DIR, '', $poster);
        }
    } else {
        $request['poster'] = $poster_source;
    }

    $compile = template($config_mod, $request);
    $compile['metatitle'] = check_if_videoseed($compile['metatitle'], $request);

    if (!empty($config_mod['metatitle'])) {
        $compile['metatitle'] = preg_replace('/\s{2,}/', ' ', $compile['metatitle']);
    }

    $update_fields = !empty($config_mod['update_fields']) ? (array)$config_mod['update_fields'] : array();
    $conditional_update_fields = !empty($config_mod['conditional_update_fields']) ? (array)$config_mod['conditional_update_fields'] : array();
    $update_only_empty = !empty($config_mod['update_only_empty']);

    $update_parts = array();
    $new_xfields = $xfields;

    if (!empty($request['internal_id'])) {
        $internal_id_field = !empty($xf_config['internal_id']) ? $xf_config['internal_id'] : 'internal_id';
        $new_xfields[$internal_id_field] = $request['internal_id'];
    }

    if (!empty($request['video_type'])) {
        $video_type_field = !empty($xf_config['video_type']) ? $xf_config['video_type'] : 'video_type';
        $new_xfields[$video_type_field] = $request['video_type'];
    }

    if ($is_serial) {
        if (isset($request['season_count'])) {
            $season_count_field = !empty($xf_config['season_count']) ? $xf_config['season_count'] : 'season_count';
            $new_xfields[$season_count_field] = $request['season_count'];
        }

        if (isset($request['episode_count'])) {
            $episode_count_field = !empty($xf_config['episode_count']) ? $xf_config['episode_count'] : 'episode_count';
            $new_xfields[$episode_count_field] = $request['episode_count'];
        }

        $last_season_field = !empty($xf_config['last_season']) ? $xf_config['last_season'] : 'last_season';
        if (!$is_season_output_enabled && isset($request['last_season'])) {
            $new_xfields[$last_season_field] = $request['last_season'];
        }

        if ($is_season_output_enabled && in_array($last_season_field, $update_fields)) {
            $key = array_search($last_season_field, $update_fields);
            if ($key !== false) {
                unset($update_fields[$key]);
            }
        }

        if (isset($request['last_episode'])) {
            $last_episode_field = !empty($xf_config['last_episode']) ? $xf_config['last_episode'] : 'last_episode';
            $new_xfields[$last_episode_field] = $request['last_episode'];
        }
    }

    foreach ($update_fields as $ufield) {
        if (isset($compile['xfields'][$ufield])) {
            if ($is_season_output_enabled && $ufield == (!empty($xf_config['last_season']) ? $xf_config['last_season'] : 'last_season')) {
                continue;
            }
            $new_xfields[$ufield] = $compile['xfields'][$ufield];
        }
    }

    foreach ($conditional_update_fields as $cfield) {
        if ($is_season_output_enabled && $cfield == (!empty($xf_config['last_season']) ? $xf_config['last_season'] : 'last_season')) {
            continue;
        }

        if ($update_only_empty) {
            if (empty($xfields[$cfield]) && isset($compile['xfields'][$cfield])) {
                $new_xfields[$cfield] = $compile['xfields'][$cfield];
            }
        } else {
            if (isset($compile['xfields'][$cfield])) {
                $new_xfields[$cfield] = $compile['xfields'][$cfield];
            }
        }
    }

    if ($new_xfields != $xfields) {
        $update_parts[] = "xfields='" . $db->safesql(xfieldsdatasave($new_xfields)) . "'";
    }

    if (count($update_parts) > 0) {
        $update_query = "UPDATE " . PREFIX . "_post SET " . implode(", ", $update_parts) . " WHERE id='" . $row['id'] . "'";
        $db->query($update_query);
    }

    $startfrom = $row['id'];
    file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX);
}

clear_cache();

$result = array(
    'status'       => 'ok',
    'startfrom'    => $startfrom,
    'rebuildcount' => $rebuildcount,
);

echo json_encode($result);
?>
