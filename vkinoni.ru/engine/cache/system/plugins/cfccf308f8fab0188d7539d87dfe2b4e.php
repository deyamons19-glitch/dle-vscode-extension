<?php

if(!defined('DATALIFEENGINE')) {
    header( "HTTP/1.1 403 Forbidden" );
    header ( 'Location: ../../' );
    die( "Hacking attempt!" );
} 
 

ini_set("memory_limit","1024M");
ini_set('max_execution_time',300);
ignore_user_abort(true);
set_time_limit(300);
session_write_close();

if (version_compare('15', $config['version_id'], '<=')) {
    define('DLE15', true);
}


if (defined('DLE15')) {
    include_once ENGINE_DIR . '/classes/composer/vendor/autoload.php';
}

else {
    include_once ENGINE_DIR . '/classes/thumb.class.php';
}

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/videoseed.func.php');

$config_mod = unserialize( file_get_contents( ENGINE_DIR . '/data/' . $mod . '.config' ) );
if ( !$config_mod ) $config_mod = array(); 


$_TIME = time();

$secret_key = $config_mod['secret_key'];


if (!$secret_key) {
    die('secret key is required');
}

if ($_GET['secret_key'] != $secret_key) {
    die('bad secret key');
}

check_license_videoseed();

if ( isset($_GET['type']) ) {

    $url = '';
    $ex_time = time()-2*24*3600;
    $db->query( "UPDATE " . PREFIX . "_videoseed SET status=1, err_time='0' WHERE (err_time>'0' AND err_time<'$ex_time')" );

    $order = ''; 

    if(($config_mod['add_movie'] or $config_mod['add_multfilm']) && $_GET['type']=='movie'){
        $url = 'https://videoseed.tv/apiv2.php?token='.$config_mod['api_token'].'&list=movie';
    } 
    elseif(($config_mod['add_serial'] or $config_mod['add_multserial']) && $_GET['type']=='serial'){
        $url = 'https://videoseed.tv/apiv2.php?token='.$config_mod['api_token'].'&list=serial';
    }
  
      if(!$url) die('Выберите допустимый тип контента: movie или serial');

    if ($_GET['type'] != 'trailer') {
        if ($_GET['type'] == 'movie') {
            if (!empty($config_mod['film_sort_by'])) {
                $url .= '&sort_by=' . $config_mod['film_sort_by'];
            }
        } elseif ($_GET['type'] == 'serial') {
            if (!empty($config_mod['serial_sort_by'])) {
                $url .= '&sort_by=' . $config_mod['serial_sort_by'];
            }
        }

if (!empty($config_mod['min_date'])) {
    $url .= '&release_year_from=' . urlencode($config_mod['min_date']);
}
if (!empty($config_mod['max_date'])) {
    $url .= '&release_year_to=' . urlencode($config_mod['max_date']);
}

  
  }


    include DLEPlugins::Check(ENGINE_DIR . '/classes/videoseed.php');
    $videoseed = new Videoseed($_GET['type'], $db);
    if($_GET['type']!='trailer'){
      $videoseed->start($url.$order);
    }
  else
  {
       $videoseed->start($url, true);
  }

    die('Insert and update data');
}

if (isset($_GET['last'])) {

    $updatedPosts = [];

    $xf_config = array_map(function($el) {
        return str_replace(['{', '}'], '', $el);
    }, $config_mod['xfields']);
    $xf_config = array_flip($xf_config);

    $kinopoisk_key = !empty($xf_config['kinopoisk_id']) ? $xf_config['kinopoisk_id'] : 'kinopoisk_id';
    $imdb_key = !empty($xf_config['imdb_id']) ? $xf_config['imdb_id'] : 'imdb_id';
    $tmdb_key = !empty($xf_config['tmdb_id']) ? $xf_config['tmdb_id'] : 'tmdb_id';
    $internal_id_key = !empty($xf_config['internal_id']) ? $xf_config['internal_id'] : 'internal_id';

    $last_season_field = !empty($xf_config['last_season']) ? $xf_config['last_season'] : 'last_season';
    $video_type_field = !empty($xf_config['video_type']) ? $xf_config['video_type'] : 'video_type';

    $is_season_output_enabled = !empty($config_mod['season_output_enabled']);

    $sql = "SELECT id, autor, title, category, xfields FROM " . PREFIX . "_post WHERE
            xfields LIKE '%{$kinopoisk_key}|%' OR
            xfields LIKE '%{$imdb_key}|%' OR
            xfields LIKE '%{$tmdb_key}|%' OR
            xfields LIKE '%{$internal_id_key}|%'
            ORDER BY date DESC LIMIT 100";

    $result_db = $db->query($sql);
    $posts_to_check = [];

    while ($row = $db->get_row($result_db)) {
        $xfields = xfieldsdataload($row['xfields']);

        $content_type = 'movie'; 

        if (!empty($xfields[$video_type_field])) {
            $video_type = mb_strtolower($xfields[$video_type_field]);
            if (strpos($video_type, 'сериал') !== false ||
                $video_type == 'serial' ||
                $video_type == 'tv-show' ||
                $video_type == 'anime-serial') {
                $content_type = 'serial';
            }
        } else {
            $cat_arr = explode(',', $row['category']);
            foreach ($cat_arr as $cat_id) {
                $cat_id = trim($cat_id);
                if ($cat_id == '2' || $cat_id == '5') { 
                    $content_type = 'serial';
                    break;
                }
            }

            if (!empty($xfields[$last_season_field])) {
                $content_type = 'serial';
            }
        }

        $id_found = false;
        $api_params = '';

        if (!empty($xfields[$kinopoisk_key])) {
            $api_params = 'kp=' . intval($xfields[$kinopoisk_key]);
            $id_found = true;
        } elseif (!empty($xfields[$imdb_key])) {
            $api_params = 'imdb=' . urlencode($xfields[$imdb_key]);
            $id_found = true;
        } elseif (!empty($xfields[$tmdb_key])) {
            $api_params = 'tmdb=' . intval($xfields[$tmdb_key]);
            $id_found = true;
        } elseif (!empty($xfields[$internal_id_key])) {
            $api_params = 'id=' . urlencode($xfields[$internal_id_key]);
            $id_found = true;
        }

        if ($id_found) {
            $current_season = 0;
            if ($is_season_output_enabled && !empty($xfields[$last_season_field])) {
                $current_season = intval($xfields[$last_season_field]);
            }

            $posts_to_check[] = [
                'row' => $row,
                'xfields' => $xfields,
                'content_type' => $content_type,
                'api_params' => $api_params,
                'current_season' => $current_season
            ];
        }
    }
    foreach ($posts_to_check as $post_data) {
        $row = $post_data['row'];
        $xfields = $post_data['xfields'];
        $content_type = $post_data['content_type'];
        $api_params = $post_data['api_params'];
        $current_season = $post_data['current_season'];

        if (in_array($row['id'], $updatedPosts)) {
            echo "{$row['title']} --- ";
            if (!empty($xfields[$kinopoisk_key])) {
                echo "kp_id " . intval($xfields[$kinopoisk_key]) . " ";
            }
            echo "{$content_type} --- <span style='color:red;'>skip already updated</span><br>\n";
            continue;
        }

        $result = null;
        $types_to_check = [$content_type, ($content_type == 'movie') ? 'serial' : 'movie'];

        foreach ($types_to_check as $type_to_check) {
            $api_url = "https://api.videoseed.tv/apiv2.php?item={$type_to_check}&token={$config_mod['api_token']}&{$api_params}";
            $response_raw = request($api_url);
            $response = json_decode($response_raw, true);

            if ($response && !empty($response['data'])) {
                $result = $response['data'];
                if (isset($result[0]) && is_array($result[0])) {
                    $result = $result[0];
                }

                if (is_array($result)) {
                    $content_type = $type_to_check;
                    break;
                }
            }
        }

        if (!$result || !is_array($result)) {
            echo "{$row['title']} --- ";
            if (!empty($xfields[$kinopoisk_key])) {
                echo "kp_id " . intval($xfields[$kinopoisk_key]) . " ";
            }
            echo "{$content_type} --- <span style='color:red;'>no data from API</span><br>\n";
            continue;
        }

        process_api_result($result, $row, $content_type, $config_mod, $xf_config, $db, $_TIME, $all_translate);
        $updatedPosts[] = $row['id'];
    }

    exit();
}

function process_api_result($result, $post_row, $type, $config_mod, $xf_config, $db, $_TIME, $all_translate) {
    $name = isset($result['name']) ? $result['name'] : 'Неизвестно';
    $original_name = isset($result['original_name']) ? $result['original_name'] : '';
    $kinopoisk_id = isset($result['id_kp']) ? intval($result['id_kp']) : 'нет kp';

    echo "{$name} --- {$original_name} --- ";
    if (!empty($result['id_kp'])) {
        echo "kp_id " . intval($result['id_kp']) . " ";
    }
    echo "{$type}";

    $cat_arr = explode(',', $post_row['category']);
    $category_upd = '';
    if (isset($config_mod['trailer_cat']) && $config_mod['trailer_cat'] && in_array($config_mod['trailer_cat'], $cat_arr)) {
        $cat_filtered = array_diff($cat_arr, [$config_mod['trailer_cat']]);
        $category_upd = 'category="' . implode(',', $cat_filtered) . '",';
        $db->query("DELETE FROM " . PREFIX . "_post_extras_cats WHERE news_id='{$post_row['id']}' AND cat_id='{$config_mod['trailer_cat']}'");
    }

    if (isset($config_mod['exclude_news']) && $config_mod['exclude_news']) {
        $exclude_news = explode("\n", $config_mod['exclude_news']);
        if (in_array($post_row['id'], $exclude_news)) {
            return;
        }
    }

    $news_id = $post_row['id'];
    $xfields = xfieldsdataload($post_row['xfields']);

    $update_news = false;
    $new_date = false;
    $rewrite_meta_resone = false; // Флаг обновления серий/сезонов - НЕ УСТАНАВЛИВАТЬ в true кроме случаев обновления серий/сезонов
    $update_iframe_only = false;  // Флаг обновления только плеера
    $es_result = [];
    $updated_fields = [];

    $last_season = isset($xfields[$xf_config['last_season']]) ? $xfields[$xf_config['last_season']] : '';
    $last_episode = isset($xfields[$xf_config['last_episode']]) ? $xfields[$xf_config['last_episode']] : '';

    $is_season_output_enabled = !empty($config_mod['season_output_enabled']);

    $current_season = 0;
    if ($is_season_output_enabled && !empty($last_season)) {
        $current_season = intval($last_season);
    }

    $shouldUpdate = function($field, $current, $new) use ($config_mod) {
        if (isset($config_mod['mass_update_fields']) && is_array($config_mod['mass_update_fields']) && in_array($field, $config_mod['mass_update_fields'])) {
            return !empty($new); 
        }
        if (isset($config_mod['conditional_mass_update_fields']) && is_array($config_mod['conditional_mass_update_fields']) && in_array($field, $config_mod['conditional_mass_update_fields'])) {
            return empty($current) && !empty($new);
        }
        return false;
    };

    if (isset($result['id_kp']) && !empty($result['id_kp']) && $shouldUpdate('kinopoisk_id', $xfields[$xf_config['kinopoisk_id']] ?? '', $result['id_kp'])) {
        $update_news = true;
        $xfields[$xf_config['kinopoisk_id']] = $result['id_kp'];
        $updated_fields[] = 'kinopoisk_id';
    }

    if (isset($result['id']) && !empty($result['id']) && $shouldUpdate('internal_id', $xfields[$xf_config['internal_id']] ?? '', $result['id'])) {
        $update_news = true;
        $xfields[$xf_config['internal_id']] = $result['id'];
        $updated_fields[] = 'internal_id';
    }

    if (isset($result['poster']) && !empty($result['poster']) && $shouldUpdate('poster', $xfields[$xf_config['poster']] ?? '', $result['poster'])) {
        $update_news = true;

        $final_poster_url = $result['poster'];

        if ($is_season_output_enabled && $current_season > 0 &&
            isset($result['seasons']) && isset($result['seasons'][$current_season]) &&
            !empty($result['seasons'][$current_season]['poster'])) {
            $final_poster_url = $result['seasons'][$current_season]['poster'];
        }

        if (!empty($config_mod['upload_poster'])) {
            $safeName = function_exists('totranslit')
                ? totranslit($result['name'], true, false)
                : preg_replace('/[^A-Za-z0-9_\-]/', '_', $result['name']);

            if ($is_season_output_enabled && $current_season > 0) {
                $time = time();
                $poster_file = $time . '_' . $safeName . '_s' . $current_season;
            } else {
                $poster_file = time() . '_' . $safeName;
            }

            $save_path = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file;
            $downloaded_file = request($final_poster_url, $save_path);

            if ($downloaded_file) {
                if (!empty($config_mod['poster_size'])) {
                    $t_seite = intval($config['t_seite']);
                    $t_size  = $config_mod['poster_size'];
                    $thumb = new thumbnail($downloaded_file);
                    $thumbnail = $thumb->size_auto($t_size, $t_seite);
                    if ($thumbnail) {
                        if (defined('DLE15')) {
                            $newFile = $thumb->save(str_replace(ROOT_DIR . "/uploads/", '', $downloaded_file));
                            $downloaded_file = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                        } else {
                            $thumb->save($downloaded_file);
                        }
                        @chmod($downloaded_file, 0666);
                    }
                }
                $final_poster_url = rtrim($config['http_home_url'], '/') . '/' . ltrim(str_replace(ROOT_DIR, '', $downloaded_file), '/');
            }
        }

        $xfields[$xf_config['poster']] = $final_poster_url;
        $updated_fields[] = 'poster';
    }

    $current_iframe = $xfields[$xf_config['iframe_url']] ?? '';
    $current_season_count = $xfields[$xf_config['season_count']] ?? '';
    $current_episode_count = $xfields[$xf_config['episode_count']] ?? '';
    $current_translator = $xfields[$xf_config['translator']] ?? '';
    $current_time = $xfields[$xf_config['time']] ?? '';

    if ($is_season_output_enabled && $current_season > 0) {
        if (isset($result['seasons']) && isset($result['seasons'][$current_season]) &&
            !empty($result['seasons'][$current_season]['iframe'])) {

            $season_iframe = $result['seasons'][$current_season]['iframe'];


            if ($season_iframe !== $current_iframe || strpos($current_iframe, 'embed_serial') !== false) {
                $update_news = true;
                $update_iframe_only = true;
                $xfields[$xf_config['iframe_url']] = $season_iframe;
                $updated_fields[] = 'iframe_season';
            }
        }
    } else {
        if (isset($result['iframe']) && !empty($result['iframe'])) {

            $general_iframe = $result['iframe'];

            if ($general_iframe !== $current_iframe &&
                (isset($config_mod['mass_update_fields']) && is_array($config_mod['mass_update_fields']) &&
                in_array('iframe_url', $config_mod['mass_update_fields']) ||
                empty($current_iframe))) {
                $update_news = true;
                $update_iframe_only = true;
                $xfields[$xf_config['iframe_url']] = $general_iframe;
                $updated_fields[] = 'iframe';
            }
        }
    }

    if ($is_season_output_enabled && $current_season > 0) {
        if (isset($result['seasons']) && isset($result['seasons'][$current_season]) &&
            !empty($result['seasons'][$current_season]['time'])) {

            $season_time = $result['seasons'][$current_season]['time'];

            if ($season_time !== $current_time &&
                $shouldUpdate('time', $current_time, $season_time)) {
                $update_news = true;
                $xfields[$xf_config['time']] = $season_time;
                $updated_fields[] = 'time_season';
            }
        }
    } else {
        if (isset($result['time']) && !empty($result['time'])) {
            $general_time = $result['time'];

            if ($general_time !== $current_time &&
                $shouldUpdate('time', $current_time, $general_time)) {
                $update_news = true;
                $xfields[$xf_config['time']] = $general_time;
                $updated_fields[] = 'time';
            }
        }
    }

    if (isset($result['name']) && !empty($result['name']) && $shouldUpdate('title_ru', $xfields[$xf_config['title_ru']] ?? '', $result['name'])) {
        $update_news = true;
        $xfields[$xf_config['title_ru']] = $result['name'];
        $updated_fields[] = 'title_ru';
    }

    if (isset($result['original_name']) && !empty($result['original_name']) && $shouldUpdate('title_en', $xfields[$xf_config['title_en']] ?? '', $result['original_name'])) {
        $update_news = true;
        $xfields[$xf_config['title_en']] = $result['original_name'];
        $updated_fields[] = 'title_en';
    }

    if (isset($result['year']) && !empty($result['year']) && $shouldUpdate('year', $xfields[$xf_config['year']] ?? '', $result['year'])) {
        $update_news = true;
        $xfields[$xf_config['year']] = $result['year'];
        $updated_fields[] = 'year';
    }

    if (isset($result['description']) && !empty($result['description']) && $shouldUpdate('description', $xfields[$xf_config['description']] ?? '', $result['description'])) {
        $update_news = true;
        $xfields[$xf_config['description']] = $result['description'];
        $updated_fields[] = 'description';
    }

    if (isset($result['iframe_trailer']) && !empty($result['iframe_trailer']) && $shouldUpdate('trailer', $xfields[$xf_config['trailer']] ?? '', $result['iframe_trailer'])) {
        $update_news = true;
        $xfields[$xf_config['trailer']] = $result['iframe_trailer'];
        $updated_fields[] = 'trailer';
    }

    if (isset($result['quality']) && !empty($result['quality']) && $shouldUpdate('quality', $xfields[$xf_config['quality']] ?? '', $result['quality'])) {
        $update_news = true;
        $xfields[$xf_config['quality']] = $result['quality'];
        $updated_fields[] = 'quality';

        if (isset($config_mod['update_if_quality']) && $config_mod['update_if_quality']) {
            $new_date = true;
        }
    }

    if (isset($result['country']) && !empty($result['country']) && $shouldUpdate('countries', $xfields[$xf_config['countries']] ?? '', $result['country'])) {
        $update_news = true;
        $xfields[$xf_config['countries']] = $result['country'];
        $updated_fields[] = 'countries';
    }

    if (isset($result['genre']) && !empty($result['genre']) && $shouldUpdate('genres', $xfields[$xf_config['genres']] ?? '', $result['genre'])) {
        $update_news = true;
        $xfields[$xf_config['genres']] = $result['genre'];
        $updated_fields[] = 'genres';
    }

    if (isset($result['actor']) && !empty($result['actor']) && $shouldUpdate('actors', $xfields[$xf_config['actors']] ?? '', $result['actor'])) {
        $update_news = true;
        $xfields[$xf_config['actors']] = $result['actor'];
        $updated_fields[] = 'actors';
    }

    if (isset($result['director']) && !empty($result['director']) && $shouldUpdate('directors', $xfields[$xf_config['directors']] ?? '', $result['director'])) {
        $update_news = true;
        $xfields[$xf_config['directors']] = $result['director'];
        $updated_fields[] = 'directors';
    }

    if (isset($result['id_imdb']) && !empty($result['id_imdb']) && $shouldUpdate('imdb_id', $xfields[$xf_config['imdb_id']] ?? '', $result['id_imdb'])) {
        $update_news = true;
        $xfields[$xf_config['imdb_id']] = $result['id_imdb'];
        $updated_fields[] = 'imdb_id';
    }

    if (isset($result['id_tmdb']) && !empty($result['id_tmdb']) && $shouldUpdate('tmdb_id', $xfields[$xf_config['tmdb_id']] ?? '', $result['id_tmdb'])) {
        $update_news = true;
        $xfields[$xf_config['tmdb_id']] = $result['id_tmdb'];
        $updated_fields[] = 'tmdb_id';
    }

    if ($shouldUpdate('video_type', $xfields[$xf_config['video_type']] ?? '', $type === 'serial' ? 'сериал' : 'фильм')) {
        $update_news = true;
        $xfields[$xf_config['video_type']] = $type === 'serial' ? 'сериал' : 'фильм';
        $updated_fields[] = 'video_type';
    }

    $translation_iframe_names = [];
    $subs_values = [];

    if ($is_season_output_enabled && $current_season > 0 &&
        isset($result['seasons']) && isset($result['seasons'][$current_season])) {

        if (isset($result['seasons'][$current_season]['videos']) && is_array($result['seasons'][$current_season]['videos'])) {
            foreach ($result['seasons'][$current_season]['videos'] as $episode) {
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
    } else {
        if (isset($result['seasons']) && is_array($result['seasons'])) {
            foreach ($result['seasons'] as $season) {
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

    if (!empty($subs_values) && isset($xf_config['subs']) && $shouldUpdate('subs', $xfields[$xf_config['subs']] ?? '', implode(', ', $subs_values))) {
        $update_news = true;
        $xfields[$xf_config['subs']] = implode(', ', $subs_values);
        $updated_fields[] = 'subs';
    }

    if (!empty($translation_iframe_names)) {
        $new_translator_value = implode(', ', $translation_iframe_names);

        if ($new_translator_value !== $current_translator &&
            $shouldUpdate('translator', $current_translator, $new_translator_value)) {
            $update_news = true;
            $xfields[$xf_config['translator']] = $new_translator_value;
            $updated_fields[] = 'translator';
        }
    }

    if ($type === 'serial' && isset($result['seasons']) && is_array($result['seasons'])) {
        $seasons_count = count($result['seasons']);
        if ($seasons_count != $current_season_count && $shouldUpdate('season_count', $xfields[$xf_config['season_count']] ?? '', $seasons_count)) {
            $update_news = true;
            $xfields[$xf_config['season_count']] = $seasons_count;
            $updated_fields[] = 'season_count';
        }

        $total_episodes = 0;
        foreach ($result['seasons'] as $season) {
            if (isset($season['total_videos'])) {
                $total_episodes += intval($season['total_videos']);
            } elseif (isset($season['videos']) && is_array($season['videos'])) {
                $total_episodes += count($season['videos']);
            }
        }

        if ($total_episodes > 0 && $total_episodes != $current_episode_count &&
            $shouldUpdate('episode_count', $xfields[$xf_config['episode_count']] ?? '', $total_episodes)) {
            $update_news = true;
            $xfields[$xf_config['episode_count']] = $total_episodes;
            $updated_fields[] = 'episode_count';
        }

        $latest_season = 0;
        $latest_episode = 0;

        $season_numbers = array_keys($result['seasons']);
        if (!empty($season_numbers)) {
            $latest_season = max($season_numbers);

            if (isset($result['seasons'][$latest_season]['videos']) && is_array($result['seasons'][$latest_season]['videos'])) {
                $episode_numbers = array_keys($result['seasons'][$latest_season]['videos']);
                if (!empty($episode_numbers)) {
                    $latest_episode = max($episode_numbers);
                }
            }
        }

        if ($is_season_output_enabled && $current_season > 0) {
            $current_episode = 0;

            if (isset($result['seasons'][$current_season]['videos']) && is_array($result['seasons'][$current_season]['videos'])) {
                $episode_numbers = array_keys($result['seasons'][$current_season]['videos']);
                if (!empty($episode_numbers)) {
                    $current_episode = max($episode_numbers);
                }
            }

            if ($current_episode > 0 && $current_episode > intval($last_episode)) {
                $update_news = true;
                $rewrite_meta_resone = true;  

                $xfields[$xf_config['last_episode']] = $current_episode;
                $updated_fields[] = 'last_episode';

                $xfields[$xf_config['episode_plus']] = $current_episode + 1;
                $xfields[$xf_config['seasone_plus']] = $current_season + 1;
                $updated_fields[] = 'episode_plus';
                $updated_fields[] = 'seasone_plus';

                if (isset($config_mod['update_if_seasone']) && $config_mod['update_if_seasone']) {
                    $new_date = true;
                }
            }
        } else {
            if (($latest_episode > 0 && $latest_episode > intval($last_episode) && $latest_season == intval($last_season)) ||
                ($latest_season > 0 && $latest_season > intval($last_season))) {
                $update_news = true;
                $rewrite_meta_resone = true; 

                $xfields[$xf_config['last_season']] = $latest_season;
                $xfields[$xf_config['last_episode']] = $latest_episode;
                $updated_fields[] = 'last_season';
                $updated_fields[] = 'last_episode';

                $xfields[$xf_config['episode_plus']] = $latest_episode + 1;
                $xfields[$xf_config['seasone_plus']] = $latest_season + 1;
                $updated_fields[] = 'episode_plus';
                $updated_fields[] = 'seasone_plus';

                if (isset($config_mod['update_if_seasone']) && $config_mod['update_if_seasone']) {
                    $new_date = true;
                }
            }
        }

        if (function_exists('formatize_videoseed')) {
            $episode_format = $is_season_output_enabled && $current_season > 0 ?
                              max(1, intval($xfields[$xf_config['last_episode']])) :
                              max(1, intval($latest_episode));

            $season_format = $is_season_output_enabled && $current_season > 0 ?
                             max(1, intval($current_season)) :
                             max(1, intval($latest_season));

            $xfields[$xf_config['episode_type_1']] = $es_result['episode_type_1'] = formatize_videoseed($episode_format, 4);
            $xfields[$xf_config['episode_type_2']] = $es_result['episode_type_2'] = formatize_videoseed($episode_format, 5);
            $xfields[$xf_config['episode_type_3']] = $es_result['episode_type_3'] = formatize_videoseed($episode_format, 6);
            $xfields[$xf_config['episode_type_4']] = $es_result['episode_type_4'] = formatize_videoseed($episode_format, 7);
            $xfields[$xf_config['episode_type_5']] = $es_result['episode_type_5'] = formatize_videoseed($episode_format, 8);

            $xfields[$xf_config['season_type_1']] = $es_result['season_type_1'] = formatize_videoseed($season_format, 1);
            $xfields[$xf_config['season_type_2']] = $es_result['season_type_2'] = formatize_videoseed($season_format, 2);
            $xfields[$xf_config['season_type_3']] = $es_result['season_type_3'] = formatize_videoseed($season_format, 3);
            $xfields[$xf_config['season_type_4']] = $es_result['season_type_4'] = formatize_videoseed($season_format, 9, 1);
            $xfields[$xf_config['season_type_5']] = $es_result['season_type_5'] = formatize_videoseed($season_format, 10, 1);
        }
    }

    if ($update_news) {
        $xfields = array_filter($xfields, function($value) {
            return $value !== '';
        });

        $date = '';
        if ($rewrite_meta_resone && $new_date) {
            $date_str = date('Y-m-d H:i:s', $_TIME);
            $date = "date='$date_str',";
        } else {
            $date = '';
        }

        $metatitle = '';
        if (!empty($config_mod['metatitle'])) {
            $compile = [];
            $compile_data = [
                'last_season'    => $xfields[$xf_config['last_season']] ?? '',
                'last_episode'   => $xfields[$xf_config['last_episode']] ?? '',
                'title_ru'       => $result['name'] ?? '',
                'title_en'       => $result['original_name'] ?? '',
                'year'           => $result['year'] ?? '',
                'video_type'     => $type,
                'episode_plus'   => $es_result['episode_plus'] ?? '',
                'seasone_plus'   => $es_result['seasone_plus'] ?? '',
                'episode_type_1' => $es_result['episode_type_1'] ?? '',
                'episode_type_2' => $es_result['episode_type_2'] ?? '',
                'episode_type_3' => $es_result['episode_type_3'] ?? '',
                'episode_type_4' => $es_result['episode_type_4'] ?? '',
                'episode_type_5' => $es_result['episode_type_5'] ?? '',
                'season_type_1'  => $es_result['season_type_1'] ?? '',
                'season_type_2'  => $es_result['season_type_2'] ?? '',
                'season_type_3'  => $es_result['season_type_3'] ?? '',
                'season_type_4'  => $es_result['season_type_4'] ?? '',
                'season_type_5'  => $es_result['season_type_5'] ?? '',
            ];

            $compile = template($config_mod, $compile_data);

            if (isset($compile['metatitle'])) {
                $compile['metatitle'] = preg_replace('/\s{2,}/', ' ', $compile['metatitle']);
                $metatitle = ", metatitle='" . $db->safesql($compile['metatitle']) . "'";
            }
        }

        $xfields_str = $db->safesql(xfieldsdatasave($xfields));
        $db->query("UPDATE " . PREFIX . "_post SET $category_upd $date xfields='$xfields_str' $metatitle WHERE id='{$post_row['id']}'");

        $reason = "";
        if ($rewrite_meta_resone && isset($result['seasons']) && is_array($result['seasons'])) {
            $season_num = $is_season_output_enabled && $current_season > 0 ? $current_season :
                         (isset($result['season']) ? $result['season'] : (isset($xfields[$xf_config['last_season']]) ? $xfields[$xf_config['last_season']] : ''));

            $episode_num = isset($xfields[$xf_config['last_episode']]) ? $xfields[$xf_config['last_episode']] :
                          (isset($result['episode']) ? $result['episode'] : '');

            if ($season_num && $episode_num) {
                $reason = "{$season_num} сезон {$episode_num} серия - " . date('d.m.Y');
            } else {
                $reason = "Обновлены серии - " . date('d.m.Y');
            }
        } elseif (isset($result['quality']) && !empty($result['quality'])) {
            $reason = $result['quality'];
        } else {
            $reason = "Обновлено " . date('d.m.Y');
        }

        $db->query("UPDATE " . PREFIX . "_post_extras SET editdate = '$_TIME', reason='$reason' WHERE news_id = '{$post_row['id']}'");

        $updated_fields_unique = array_unique($updated_fields);
        $update_type = "";
        if ($rewrite_meta_resone) {
            $update_type = " (обновлены серии/сезоны)";
        } else if ($update_iframe_only) {
            $update_type = " (только плеер)";
        }
        echo ' --- <span style="color:green;">updated (' . implode(', ', $updated_fields_unique) . ')</span>' . $update_type . '<br>' . "\n";
    } else {
        echo ' --- <span style="color:red;">no updated</span><br>' . "\n";
    }
}


if (isset($_GET['dup'])) {
    $sql = "SELECT p.id, p.title, p.date, p.approve, p.xfields, e.news_read, p.comm_num 
            FROM " . PREFIX . "_post p
            LEFT JOIN " . PREFIX . "_post_extras e ON p.id = e.news_id
            ORDER BY p.date ASC";  

    $result_db = $db->query($sql);

    $posts_by_key = [];
    while ($row = $db->get_row($result_db)) {
        $xfields = xfieldsdataload($row['xfields']);
        $key = '';
        if (!empty($xfields['kinopoisk_id'])) {
            $key = 'kp_' . intval($xfields['kinopoisk_id']);
        } elseif (!empty($xfields['internal_id '])) {
            $key = 'tm_' . $xfields['internal_id '];
        }
        if ($key !== '') {
            $posts_by_key[$key][] = $row;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
        $deleteIds = $_POST['delete_id'];

        foreach ($deleteIds as $deleteId) {
            $deleteId = intval($deleteId);
            $db->query("DELETE FROM " . PREFIX . "_post WHERE id = '$deleteId'");
            $db->query("DELETE FROM " . PREFIX . "_post_extras WHERE news_id = '$deleteId'");
            $db->query("DELETE FROM " . PREFIX . "_comments WHERE post_id = '$deleteId'");
            $db->query("DELETE FROM " . PREFIX . "_logs WHERE news_id = '$deleteId'");
            $db->query("DELETE FROM " . PREFIX . "_tags WHERE news_id = '$deleteId'");
        }

        echo "<p>Выбранные новости успешно удалены.</p>";
    }

    echo "<h1>Проверка дубликатов (по kinopoisk_id / ID Videoseed )</h1>";
    echo "<form id='delete-form' method='POST'>";

    echo "<input type='checkbox' id='select-duplicates' onclick='selectDuplicates()'> Выделить дубликаты<br>";

    foreach ($posts_by_key as $key => $posts) {
        if (count($posts) > 1) {
            echo "<h2>Ключ: " . htmlspecialchars($key) . " (" . count($posts) . " постов)</h2>";
            echo "<input type='checkbox' id='select-all-{$key}' onclick='selectAll(this, \"{$key}\")'> Выбрать все<br>";
            echo "<ul>";

            $first = true;
            foreach ($posts as $post) {
                $newsId = intval($post['id']);
                $newsTitle = htmlspecialchars($post['title']);
                $newsDate = date("Y-m-d", strtotime($post['date']));
                $newsUrl = $config['http_home_url'] . "index.php?newsid=" . $newsId;

                $approveStatus = $post['approve'] == 1
                    ? "<span style='color: green;'>Опубликовано</span>"
                    : "<span style='color: red;'>На модерации</span>";

                echo "<li>
                    <strong>{$newsDate}</strong> – ID: {$newsId} – 
                    <a href='{$newsUrl}' target='_blank'>{$newsTitle}</a> 
                    (Просмотров: " . intval($post['news_read']) . ", Комментариев: " . intval($post['comm_num']) . ") 
                    {$approveStatus}
                    <input type='checkbox' name='delete_id[]' value='{$newsId}' class='checkbox-{$key} duplicate-checkbox' data-key='{$key}' " . ($first ? "" : "data-duplicate='true'") . ">
                </li>";

                $first = false;
            }
            echo "</ul>";
        }
    }

    echo "<button type='submit' onclick='return confirm(\"Вы уверены, что хотите удалить выбранные новости?\")'>Удалить отмеченные</button>";
    echo "</form>";

    echo "<script>
        function selectAll(source, key) {
            const checkboxes = document.querySelectorAll('.checkbox-' + key);
            checkboxes.forEach(checkbox => {
                checkbox.checked = source.checked;
            });
        }

        function selectDuplicates() {
            const checkboxes = document.querySelectorAll('.duplicate-checkbox');
            checkboxes.forEach(checkbox => {
                if (checkbox.hasAttribute('data-duplicate')) {
                    checkbox.checked = document.getElementById('select-duplicates').checked;
                }
            });
        }
    </script>";

    exit();
}

$and = [];
if($config_mod['add_movie'] or $config_mod['add_multfilm'])
    $and[] = "'movie'";
if($config_mod['add_serial'] or $config_mod['add_multserial'])
    $and[] = "'serial'";

if(count($and)) $and = "AND type IN(".implode(", ", $and).")";

if($config_mod['first_new']){
    $videoseed = $db->super_query( "SELECT * FROM " . PREFIX . "_videoseed WHERE status>0 $and ORDER BY `status` ASC, `year` DESC" );
}
else {
    $videoseed = $db->super_query( "SELECT * FROM " . PREFIX . "_videoseed WHERE status>0 $and ORDER BY `status` ASC" );
}

$mass_ids = isset($config_mod['mass_ids']) ? trim($config_mod['mass_ids']) : '';
if (!empty($mass_ids)) {
    $ids_array = array_map('trim', explode(',', $mass_ids));
    $current_kp_id = array_shift($ids_array);
    if (!empty($current_kp_id)) {
        $videoseed['kp_id'] = $current_kp_id;
    }
    $config_mod['mass_ids'] = !empty($ids_array) ? implode(',', $ids_array) : '';
    file_put_contents(ENGINE_DIR . '/data/' . $mod . '.config', serialize($config_mod));
} else {
    $current_kp_id = $videoseed['kp_id'];
}

$conditions = array();

$post_row = false; 
if (!empty($videoseed['kp_id'])) {
    $post_row = $db->super_query("SELECT id, title, xfields FROM " . PREFIX . "_post WHERE xfields REGEXP 'kinopoisk_id[|]{$videoseed['kp_id']}([|]|$)'");
}

if ($post_row) {
    $db->query("UPDATE " . PREFIX . "_videoseed SET status=0, news_id='{$post_row['id']}' WHERE kp_id='{$videoseed['kp_id']}'");
    die("news exists --- {$post_row['id']} --- {$post_row['title']}");
} else {
    $videoseed['news_id'] = 0;
}

if($config_mod['blacklist']){
    $blacklist = explode("\n", $config_mod['blacklist']);
    if(in_array($videoseed['kp_id'], $blacklist)) {
        $db->query( "UPDATE " . PREFIX . "_videoseed SET status=0, err_time='$_TIME' WHERE kp_id='{$videoseed['kp_id']}'" );
        die("in blacklist --- kinopoisk_id --- {$videoseed['kp_id']}");
    }
}

$res = request('https://api.videoseed.tv/apiv2.php?item=' . $videoseed['type'] . '&token=' . $config_mod['api_token'] . '&kp='.$current_kp_id);
echo 'https://api.videoseed.tv/apiv2.php?item=' . $videoseed['type'] . '&token=' . $config_mod['api_token'] . '&kp='.$current_kp_id;

$res = json_decode($res, true);
print_r($res);

if (empty($res['data'][0])) {
    $db->query( "UPDATE " . PREFIX . "_videoseed SET status=0, err_time='$_TIME' WHERE kp_id='{$videoseed['kp_id']}'" );
    die("No data from API");
}

$res = $result = $res['data'][0];

if (isset($res['status']) && $res['status']=='error') {
    $db->query( "UPDATE " . PREFIX . "_videoseed SET status=0, err_time='$_TIME' WHERE kp_id='{$videoseed['kp_id']}'" );
    die($res['error_info']);
}

if ($videoseed['news_id'] === 0) {
    $additional_conditions = array();

    if (!empty($res['id_imdb'])) {
        $additional_conditions[] = "xfields REGEXP 'imdb_id[|]{$res['id_imdb']}([|]|$)'";
    }

    if (!empty($res['id_tmdb'])) {
        $additional_conditions[] = "xfields REGEXP 'tmdb_id[|]{$res['id_tmdb']}([|]|$)'";
    }

    if (!empty($res['id'])) {
        $additional_conditions[] = "xfields REGEXP 'internal_id[|]{$res['id']}([|]|$)'";
    }

    if (count($additional_conditions) > 0) {
        $where_condition = implode(" OR ", $additional_conditions);
        $post_row = $db->super_query("SELECT id, title, xfields FROM " . PREFIX . "_post WHERE $where_condition");

        if ($post_row) {
            $db->query("UPDATE " . PREFIX . "_videoseed SET status=0, news_id='{$post_row['id']}' WHERE kp_id='{$videoseed['kp_id']}'");
            die("news exists (alternative ID) --- {$post_row['id']} --- {$post_row['title']}");
        }
    }
}

$res['country'] = str_replace(', ', ',', $res['country']);
$res['genre'] = str_replace(', ', ',', $res['genre']);

$request = [];

$is_serial = false;

if(isset($res['seasons']) && is_array($res['seasons']) && count($res['seasons']) > 0) {
    $is_serial = true;

    $seasons_count = count($res['seasons']);
    $request['last_season'] = $seasons_count;

    $last_season_num = max(array_keys($res['seasons']));
    $last_episode = 0;

    if(isset($res['seasons'][$last_season_num]['videos']) && is_array($res['seasons'][$last_season_num]['videos'])) {
        $last_episode = max(array_keys($res['seasons'][$last_season_num]['videos']));
    }

    $request['last_episode'] = $last_episode;

    $first_season = reset($res['seasons']);
    $episodes = isset($first_season['videos']) ? count($first_season['videos']) : 0;
    $request['episode_count'] = $episodes;

    $all_trans = [];
    foreach($res['seasons'] as $season) {
        if(isset($season['videos']) && is_array($season['videos'])) {
            foreach($season['videos'] as $video) {
                if(isset($video['translation_iframe']) && is_array($video['translation_iframe'])) {
                    foreach($video['translation_iframe'] as $trans) {
                        if(isset($trans['name']) && trim($trans['name']) != '') {
                            $all_trans[] = trim($trans['name']);
                        }
                    }
                }
            }
        }
    }
    $request['translator'] = implode(', ', array_unique($all_trans));
} elseif(isset($res['seasons_count']) && $res['seasons_count'] > 0) {
    $is_serial = true;
    $request['last_season'] = $res['seasons_count'];
    $request['last_episode'] = isset($res['last_episode']) ? $res['last_episode'] : 0;

    $episodes = @array_shift($res['seasons']);
    $episodes = isset($episodes['episodes']) ? count($episodes['episodes']) : 0;
    $request['episode_count'] = $episodes;

    $all_trans = [];
    if(isset($res['seasons']) && is_array($res['seasons'])) {
        foreach($res['seasons'] as $season) {
            if(isset($season['episodes']) && is_array($season['episodes'])) {
                foreach($season['episodes'] as $episode) {
                    if(isset($episode['translation_iframe']) && is_array($episode['translation_iframe'])) {
                        foreach($episode['translation_iframe'] as $trans) {
                            if(isset($trans['name']) && trim($trans['name']) != '') {
                                $all_trans[] = trim($trans['name']);
                            }
                        }
                    }
                }
            }
        }
    }
    $request['translator'] = implode(', ', array_unique($all_trans));
} 

$all_subs = [];
if(isset($res['seasons']) && is_array($res['seasons'])) {
    foreach($res['seasons'] as $season) {
        if(isset($season['videos']) && is_array($season['videos'])) {
            foreach($season['videos'] as $video) {
                if(isset($video['subs']) && is_array($video['subs'])) {
                    foreach($video['subs'] as $sub) {
                        if(trim($sub) != '') {
                            $all_subs[] = trim($sub);
                        }
                    }
                }
            }
        }
    }
} else {
    if(isset($res['subs']) && is_array($res['subs'])) {
        foreach($res['subs'] as $sub) {
            if(trim($sub) != '') {
                $all_subs[] = trim($sub);
            }
        }
    }
}
$request['subs'] = implode(', ', array_unique($all_subs));

if ($is_serial || mb_stripos($res['genre'], 'сериал') !== false) {
    $list_param = 'serial';
} else {
    $list_param = 'movie';
}
$ex_genres = array();
if ($list_param == 'serial') {
    if (mb_stripos($res['genre'], 'мультсериал') !== false) {
        $ex_genres[] = "мультсериал";
    } else {
        $ex_genres[] = "сериал";
    }
} else {
    if (mb_stripos($res['genre'], 'мультфильм') !== false) {
        $ex_genres[] = "мультфильм";
        if (!$config_mod['add_multfilm'] && !$config_mod['add_anime']) {
            $db->query("UPDATE " . PREFIX . "_videoseed SET status=0 WHERE kp_id='".$res['id_kp']."'");
            die('not allowed. multfilm');
        }
    } else {
        $ex_genres[] = "фильм";
    }
}

if (mb_stripos($res['country'], 'россия') === false && mb_stripos($res['country'], 'ссср') === false) {
    $ex_genres[] = "зарубежный";
}

$genres = fixGenres(explode(',', $res['genre']));
$inter = array_merge($ex_genres, $genres, explode(',', $res['country']), array($res['year'], $videoseed['type']));

if (in_array("мультсериал", $ex_genres)) {
    $inter = array_diff($inter, array("мультфильм"));
}

$cats = array();
foreach ($config_mod['category'] as $cat_id => $values) {
    $f = true;
    foreach ($values as $value) {
        if (!in_array($value, $inter)) {
            $f = false;
            break;
        }
    }
    if ($f) {
        $cats[] = $cat_id;
    }
}

$config_mod['category'] = implode(",", $cats);

if (!$config_mod['category']) {
    $db->query("UPDATE " . PREFIX . "_videoseed SET status=0, err_time='".time()."' WHERE kp_id='".$res['id_kp']."'");
    die('not allowed category');
}
if ($config_mod['max_actors']) {
    $res['actor'] = explode(',', $res['actor']);
    $res['actor'] = array_slice($res['actor'], 0, intval($config_mod['max_actors']));
    $res['actor'] = implode(',', $res['actor']);
}

if ($config_mod['max_directors']) {
    $res['director'] = explode(',', $res['director']);
    $res['director'] = array_slice($res['director'], 0, intval($config_mod['max_directors']));
    $res['director'] = implode(',', $res['director']);
}

$res['genre'] = preg_replace_callback('/,([^,]|\s+)/u', function($m){
    return ','.(strpos(' ', $m[1]) ? ' ' : ' '.$m[1]);
}, $res['genre']);

$res['country'] = preg_replace_callback('/,([^,]|\s+)/u', function($m){
    return ','.(strpos(' ', $m[1]) ? ' ' : ' '.$m[1]);
}, $res['country']);

$request['title_ru']      = $res['name'];
$request['title_en']      = $res['original_name'];
$request['year']          = $res['year'];
$request['description']   = html_entity_decode($res['description'], ENT_HTML5);
$request['countries']     = $res['country'];
$request['genres']        = $res['genre'];
$request['actors']        = $res['actor'];
$request['iframe_url']    = $res['iframe'];
$request['directors']     = $res['director'];

$request['kinopoisk_id']  = $res['id_kp'];
$request['imdb_id']       = $res['id_imdb'];
$request['tmdb_id']       = $res['id_tmdb'];
$request['internal_id']   = $res['id']; 

if ($is_serial) {
    if(in_array("мультсериал", $ex_genres)) {
        $request['video_type'] = 'мультсериал';
    } else {
        $request['video_type'] = 'сериал';
    }
} else {
    if(in_array("мультфильм", $ex_genres)) {
        $request['video_type'] = 'мультфильм';
    } else {
        $request['video_type'] = 'фильм';
    }
}
$request['time']          = $res['time'];

if($is_serial) {
    $last_ep = isset($request['last_episode']) ? intval($request['last_episode']) : 0;
    $last_seas = isset($request['last_season']) ? intval($request['last_season']) : 0;

    $request['season_count'] = $last_seas;

    $request['episode_plus'] = $last_ep + 1;
    $request['seasone_plus'] = $last_seas + 1;

    $request['episode_type_1'] = formatize_videoseed($last_ep, 4);
    $request['episode_type_2'] = formatize_videoseed($last_ep, 5);
    $request['episode_type_3'] = formatize_videoseed($last_ep, 6);
    $request['episode_type_4'] = formatize_videoseed($last_ep, 7);
    $request['episode_type_5'] = formatize_videoseed($last_ep, 8);

    $request['season_type_1'] = formatize_videoseed($last_seas, 1);
    $request['season_type_2'] = formatize_videoseed($last_seas, 2);
    $request['season_type_3'] = formatize_videoseed($last_seas, 3);
    $request['season_type_4'] = formatize_videoseed($last_seas, 9, 1);
    $request['season_type_5'] = formatize_videoseed($last_seas, 10, 1);
} else {
    $es_type = ['episode_plus', 'seasone_plus', 'episode_type_1', 'episode_type_2', 'episode_type_3',
                'episode_type_4', 'episode_type_5', 'season_type_1', 'season_type_2', 'season_type_3',
                'season_type_4', 'season_type_5'];

    foreach ($es_type as $value) {
        $request[$value] = '';
    }
}
if(!$videoseed['news_id']){
    if ($config_mod['upload_poster']) {
        $safeName = function_exists('totranslit')
            ? totranslit($res['name'], true, false)
            : preg_replace('/[^A-Za-z0-9_\-]/', '_', $res['name']);

        $poster_file = $res['id_kp'] . '_' . $safeName;

        $poster = request($res['poster'], ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);
        if($poster){
            if ($config_mod['poster_size']) {
                $t_seite = intval($config['t_seite']);
                $t_size  = $config_mod['poster_size'];
                $thumb = new thumbnail($poster);
                if ($thumb->size_auto($t_size, $t_seite)) {
                    if (defined('DLE15')) {
                        $newFile = $thumb->save(str_replace(ROOT_DIR . "/uploads/", '', $poster));
                        $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                    } else {
                        $thumb->jpeg_quality($config['jpeg_quality']);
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
            $relativePoster = '/' . ltrim(str_replace(ROOT_DIR, '', $poster), '/');
            $request['poster'] = $relativePoster;
            $poster = str_replace(ROOT_DIR . "/uploads/posts/", '', $poster);
        }
    } else {
        $request['poster'] = $res['poster'];
    }
} else {
    foreach ($request as $key => $value) {
        if (!isset($xfdata[$key]) || empty($xfdata[$key])) {
            $xfdata[$key] = $request[$key];
        }
    }

    if($is_serial) {
        $xfdata['last_season'] = $request['last_season'];
        $xfdata['last_episode'] = $request['last_episode'];
        $xfdata['episode_plus'] = $request['episode_plus'];
        $xfdata['seasone_plus'] = $request['seasone_plus'];
        $xfdata['episode_type_1'] = $request['episode_type_1'];
        $xfdata['episode_type_2'] = $request['episode_type_2'];
        $xfdata['episode_type_3'] = $request['episode_type_3'];
        $xfdata['episode_type_4'] = $request['episode_type_4'];
        $xfdata['episode_type_5'] = $request['episode_type_5'];
        $xfdata['season_type_1'] = $request['season_type_1'];
        $xfdata['season_type_2'] = $request['season_type_2'];
        $xfdata['season_type_3'] = $request['season_type_3'];
        $xfdata['season_type_4'] = $request['season_type_4'];
        $xfdata['season_type_5'] = $request['season_type_5'];
    }

    $xfdata['kinopoisk_id'] = $request['kinopoisk_id'];
    $xfdata['imdb_id'] = $request['imdb_id'];
    $xfdata['tmdb_id'] = $request['tmdb_id'];
    $xfdata['directors'] = $request['directors'];
    $xfdata['actors'] = $request['actors'];

    if (empty($xfdata['poster'])) {
        if ($config_mod['upload_poster']) {
            $safeName = function_exists('totranslit')
                ? totranslit($res['name'], true, false)
                : preg_replace('/[^A-Za-z0-9_\-]/', '_', $res['name']);

            $poster_file = $res['id_kp'] . '_' . $safeName;

            $poster = request($res['poster'], ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);
            if($poster){
                $t_seite = intval($config['t_seite']);
                $t_size  = $config_mod['poster_size'];
                $thumb = new thumbnail($poster);
                if ($thumb->size_auto($t_size, $t_seite)) {
                    if (defined('DLE15')) {
                        $newFile = $thumb->save(str_replace(ROOT_DIR . "/uploads/", '', $poster));
                        $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                    } else {
                        $thumb->jpeg_quality($config['jpeg_quality']);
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
                $xfdata['poster'] = '/' . ltrim(str_replace(ROOT_DIR, '', $poster), '/');
                $poster = str_replace(ROOT_DIR . "/uploads/posts/", '', $poster);
            }
        } else {
            $xfdata['poster'] = $res['poster'];
        }
    }
    $request = $xfdata;
}
$compile = template($config_mod, $request);

$compile['metatitle'] = check_if_videoseed($compile['metatitle'], $request);
$compile['metatitle'] = preg_replace('/\s{2,}/', ' ',  $compile['metatitle']);

if($compile['category']=='') $compile['category']=0;
if(!$compile['tags']) $compile['tags'] = '';

$compile['xfields'] = !$videoseed['news_id'] ? xfcompile($compile['xfields']) : xfcompile($xfdata);
$compile['alt_name'] = totranslit( stripslashes( $compile['alt_name'] ), true, false );
$compile['date'] = date('Y-m-d H:i:s');

if (empty($compile['short_story'])) {
    $compile['short_story'] = '';
}

if (empty($compile['full_story'])) {
    $compile['full_story'] = '';
}

if (empty($compile['keywords'])) {
    $compile['keywords'] = '';
}

if (empty($compile['descr'])) {
    $compile['descr'] = '';
}

$approve = (!empty($config_mod['go_moder']) && (bool)$config_mod['go_moder'] === true) ? 0 : 1;

if (!empty($config_mod['go_moder_empty_descr'])
    && (bool)$config_mod['go_moder_empty_descr'] === true
    && empty(trim($request['description']))
) {
    $approve = 0;
}

if (!empty($config_mod['go_moder_empty_poster'])
    && (bool)$config_mod['go_moder_empty_poster'] === true
    && !$poster
) {
    $approve = 0;
}

$disable_index = 0;
if (!empty($config_mod['disable_index'])
    && (bool)$config_mod['disable_index'] === true
) {
    $disable_index = 1;
}

$updateNewsDate = false;
if (!empty($config_mod['update_news_date'])
    && (bool)$config_mod['update_news_date'] === true
) {
    $updateNewsDate = true;
}

$last_season = $request['last_season'];
$last_episode = $request['last_episode'];

$user_row = $db->super_query(" SELECT user_id, name FROM " . PREFIX . "_users WHERE name='{$config_mod['author']}' ");

if(!$videoseed['news_id']){
    $db->query(db_query("INSERT INTO `" . PREFIX . "_post` (`autor`, `date`, `short_story`, `full_story`, `xfields`, `title`, `descr`, `keywords`, `category`, `alt_name`, `comm_num`, `allow_comm`, `allow_main`, `approve`, `fixed`, `allow_br`, `symbol`, `tags`, `metatitle`) VALUES ('{$user_row['name']}', :date, :short_story, :full_story, :xfields, :title, :descr, :keywords, :category, :alt_name, 0, 1, 1, $approve, 0, 0, '', :tags, :metatitle);", $compile));

    $news_id = $db->insert_id();
    $db->query( "INSERT INTO " . PREFIX . "_post_extras (news_id,user_id,disable_index) VALUES('$news_id','{$user_row['user_id']}', '$disable_index')" );

    if(isset($poster) && $poster){
        $db->query( "INSERT INTO " . PREFIX . "_images (images,news_id,author,date) VALUES('{$poster}','$news_id','{$user_row['name']}','{$_TIME}')" );
    }

    $quality = $db->safesql($res['quality'] ?? '');
    $db->query("UPDATE " . PREFIX . "_videoseed SET status = '0', news_id = '$news_id' WHERE kp_id = '{$videoseed['kp_id']}'");

    if($is_serial) {
        videoseed_mass_series($news_id, $result);
    }

    echo "insert news --- $news_id --- {$res['name']}";
}
else {
    $news_id = $videoseed['news_id'];
    $db->query( "DELETE FROM " . PREFIX . "_xfsearch WHERE news_id='{$videoseed['news_id']}' "  );

    $xfields = $db->safesql($compile['xfields']);
    $title = $db->safesql($compile['title']);
    $category = $db->safesql($compile['category']);

    $upd_title = $is_serial ? "title = '$title'," : "";

    if ($is_serial) {
        if (isset($xfdata['episode_count']) && isset($episodes) && $xfdata['episode_count'] != $episodes) {
            $updateNewsDate = true;
        }
        $upd_title = "title = '$title',";
    } else {
        $upd_title = '';
    }

    if($updateNewsDate){
        $date = date( "Y-m-d H:i:s", time() );
        $db->query("UPDATE " . PREFIX . "_post SET category='$category', $upd_title xfields = '$xfields', date='$date' WHERE id = '{$videoseed['news_id']}'");
        $db->query("UPDATE " . PREFIX . "_post_extras SET disable_index = '$disable_index', editdate = '$_TIME', editor='{$user_row['name']}', reason='Парсер обновил данный материал' WHERE news_id = '{$videoseed['news_id']}'");
    }
    else {
        $db->query("UPDATE " . PREFIX . "_post SET $upd_title category='$category', xfields = '$xfields' WHERE id = '{$videoseed['news_id']}'");
    }

    if($is_serial) {
        videoseed_mass_series($videoseed['news_id'], $result);
    }

    if(isset($poster) && $poster){
        $images = $poster;
        $row = $db->super_query(" SELECT * FROM " . PREFIX . "_images WHERE news_id='{$post_row['id']}' ");

        if(isset($row['id']) && $row['id']) {
            if ($row['images']) {
                $db->query(" UPDATE " . PREFIX . "_images SET images=CONCAT(images, '|||', '".$images."') WHERE news_id='{$post_row['id']}'");
            } else {
                $db->query(" UPDATE " . PREFIX . "_images SET images='{$images}' WHERE news_id='{$post_row['id']}'");
            }

        } else {
            $db->query(" INSERT INTO " . PREFIX . "_images (images, news_id, author, date) VALUES ('{$images}', '{$post_row['id']}', '{$user_row['name']}', '".time()."') ");
        }
    }

    $quality = $db->safesql($res['quality'] ?? '');
    $last_episode = intval($request['last_episode']);
    $db->query("UPDATE " . PREFIX . "_videoseed SET status = '0', news_id='{$videoseed['news_id']}', episode='{$last_episode}' WHERE kp_id = '{$videoseed['kp_id']}'");

    echo "update news --- {$post_row['id']} --- {$post_row['title']}";
}
if(version_compare('13.2', $config['version_id'], '<=') && !$videoseed['news_id']){
    $ex_cats = explode(',', $compile['category']);
    foreach ($ex_cats as $ex_cat) {
        $ex_cat = intval($ex_cat);
        if($ex_cat > 0) {
            $db->query( "INSERT INTO " . PREFIX . "_post_extras_cats (news_id, cat_id) VALUES ('{$news_id}', '{$ex_cat}')" );
        }
    }
}

$xfields = xfieldsload();
$news_xf = xfieldsdataload($compile['xfields']);
$xf_words = $xf_search_words = $newnews_xf = array ();

foreach ($xfields as $name => $value) {
    if($value[6] == 1 && !empty($news_xf[$value[0]])){
        $news_xf[$value[0]] = html_entity_decode($news_xf[$value[0]], ENT_QUOTES, $config['charset']);
        $newnews_xf[$value[0]] = trim( htmlspecialchars(strip_tags( stripslashes($news_xf[$value[0]]) ), ENT_QUOTES, $config['charset'] ));
        $temp_array = explode( ",", $newnews_xf[$value[0]] );

        foreach ($temp_array as $value2) {
            $value2 = trim($value2);
            if($value2) $xf_search_words[] = array( $db->safesql($value[0]), $db->safesql($value2) );
        }
    }
}

if (count($xf_search_words)) {
    $temp_array = array();
    foreach ( $xf_search_words as $value ) {
        $temp_array[] = "('" . $news_id . "', '" . $value[0] . "', '" . $value[1] . "')";
    }
    $xf_search_words = implode( ", ", $temp_array );
    $db->query( "INSERT INTO " . PREFIX . "_xfsearch (news_id, tagname, tagvalue) VALUES " . $xf_search_words );
}

if(!$videoseed['news_id'] && $approve && function_exists('updateSocialPosting')) updateSocialPosting($news_id);

?>