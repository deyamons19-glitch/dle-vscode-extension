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

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/alloha.func.php');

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

check_license_alloha();

if ( isset($_GET['type']) ) {

    $url = '';
    $ex_time = time()-2*24*3600;
    $db->query( "UPDATE " . PREFIX . "_alloha SET status=1, err_time='0' WHERE (err_time>'0' AND err_time<'$ex_time')" );

    $order = $config_mod['first_new'] ? '&order=year' : ''; 

    !empty($config_mod['only_uhd']) && $order .= '&uhd=1';

    !empty($config_mod['not_add_if_no_poster']) && $order .= '&poster=1';
    
    !empty($config_mod['not_add_if_no_descr']) && $order .= '&description=1';

    if(($config_mod['add_film'] or $config_mod['add_multfilm']) && $_GET['type']=='film'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list=movie';
    } 
    elseif(($config_mod['add_serial'] or $config_mod['add_multserial']) && $_GET['type']=='serial'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list=serial';
    }
    elseif($config_mod['add_anime'] && $_GET['type']=='anime'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list=anime';
    }
    elseif($config_mod['add_animeserial'] && $_GET['type']=='animeserial'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list=anime-serial';
    }
    elseif($config_mod['add_tvshow'] && $_GET['type']=='tvshow'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list=tv-show';
    }     
  elseif($config_mod['add_trailer'] && $_GET['type']=='trailer'){
        $url = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&list&trailer';
    } 
  
      if(!$url) die('choise video type. film serial mult or anime');

  if($_GET['type']!='trailer'){
    
    if ($config_mod['rating_kp']) {
        $url .= '&rating_kp='.$config_mod['rating_kp'];
    }

    if ($config_mod['rating_imdb']) {
        $url .= '&rating_imdb='.$config_mod['rating_imdb'];
    }

    if ($config_mod['film_sort_by']) {
        $url .= '&order='.$config_mod['film_sort_by'];
    }
    
    if ($config_mod['allow_translation']) {
    $url .= '&translation_id=' . implode(',', $config_mod['allow_translation']);
    }


    if ($config_mod['allow_genre']) {
        $url .= '&genre='.urlencode(implode(',', $config_mod['allow_genre']));
    }

    if ($config_mod['allow_country']) {
        $url .= '&country='.urlencode(implode(',', $config_mod['allow_country']));
    }

    if ($config_mod['disallow_country']) {
        $url .= '&not_country='.urlencode(implode(',', $config_mod['disallow_country']));
    }

    if ($config_mod['allow_year']) {
        $url .= '&year='.implode(',', $config_mod['allow_year']);
    }

    if ($config_mod['disallow_year']) {
        $url .= '&not_year='.implode(',', $config_mod['disallow_year']);
    }
  } else {
	if ($config_mod['allow_genre']) {
        $url .= '&genre='.urlencode(implode(',', $config_mod['allow_genre']));
    }

	if ($config_mod['allow_country']) {
        $url .= '&country='.urlencode(implode(',', $config_mod['allow_country']));
    }

    if ($config_mod['disallow_country']) {
        $url .= '&not_country='.urlencode(implode(',', $config_mod['disallow_country']));
    }

    if ($config_mod['allow_year']) {
        $url .= '&year='.implode(',', $config_mod['allow_year']);
    }

    if ($config_mod['disallow_year']) {
        $url .= '&not_year='.implode(',', $config_mod['disallow_year']);
        }

    if ($config_mod['film_sort_by']) {
        $url .= '&order='.$config_mod['film_sort_by'];
    }
        
if ($config_mod['allow_translation']) {
    $url .= '&translation_id=' . implode(',', $config_mod['allow_translation']);
}
  }


    include DLEPlugins::Check(ENGINE_DIR . '/classes/alloha.php');
    $alloha = new Alloha($_GET['type'], $db);
    if($_GET['type']!='trailer'){
      $alloha->start($url.$order);
    }
  else
  {
       $alloha->start($url, true);
  }

    die('Insert and update data');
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
        } elseif (!empty($xfields['token_movie'])) {
            $key = 'tm_' . $xfields['token_movie'];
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

    echo "<h1>Проверка дубликатов (по kinopoisk_id / token_movie)</h1>";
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

if (isset($_GET['last'])) {

    $updatedPosts = [];

    $types = ['serial', 'movie', 'anime', 'anime-serial', 'tv-show', 'trailer'];

    $xf_config = array_map(function($el) {
        return str_replace(['{', '}'], '', $el);
    }, $config_mod['xfields']);
    $xf_config = array_flip($xf_config);

    foreach ($types as $type) {
        for ($page = 1; $page < 2; $page++) {

            usleep(300000);
            $api_url = "https://api.apbugall.org/?token={$config_mod['api_token']}&last=$type&order=date&page=$page";
            $response_raw = request($api_url);
            $response = json_decode($response_raw, true);
            if (!$response) {
                continue;
            }

            $api_data = $response['data'];

            $grouped_results = [];
            foreach ($api_data as $result) {
                if (!empty($result['id_kp'])) {
                    $key = 'kp_' . intval($result['id_kp']);
                } else {
                    $key = 'tm_' . $result['token_movie'];
                }
                if (!isset($grouped_results[$key])) {
                    $grouped_results[$key] = $result;
                } else {
                    if ($result['season'] > $grouped_results[$key]['season'] ||
                        ($result['season'] == $grouped_results[$key]['season'] && $result['episode'] > $grouped_results[$key]['episode'])) {
                        $grouped_results[$key] = $result;
                    }
                }
            }

            $results_with_kp = [];
            $results_without_kp = [];
            foreach ($grouped_results as $result) {
                if (!empty($result['id_kp'])) {
                    $results_with_kp[] = $result;
                } else {
                    $results_without_kp[] = $result;
                }
            }

            $batch_kp_ids = [];
            foreach ($results_with_kp as $result) {
                $batch_kp_ids[] = intval($result['id_kp']);
            }
            $batch_kp_ids = array_unique($batch_kp_ids);

            $posts_by_kp = [];
            if (!empty($batch_kp_ids)) {
                $regex = 'kinopoisk_id[|](' . implode('|', $batch_kp_ids) . ')([|]|$)';
                $sql = "SELECT id, autor, title, category, xfields FROM " . PREFIX . "_post WHERE xfields REGEXP '{$regex}'";
                $result_db = $db->query($sql);
                while ($row = $db->get_row($result_db)) {
                    if (preg_match("/kinopoisk_id[|](\\d+)([|]|$)/", $row['xfields'], $matches)) {
                        $kp = intval($matches[1]);
                        if (!isset($posts_by_kp[$kp])) {
                            $posts_by_kp[$kp] = $row;
                        }
                    }
                }
            }

            foreach ($results_with_kp as $result) {
                $kinopoisk_id = intval($result['id_kp']);
                if (isset($posts_by_kp[$kinopoisk_id])) {
                    $post_row = $posts_by_kp[$kinopoisk_id];
                } else {
                    $token_movie = $result['token_movie'];
                    $post_row = $db->super_query("SELECT id, autor, title, category, xfields FROM " . PREFIX . "_post WHERE xfields LIKE '%{$token_movie}%'");
                }
                if ($post_row && in_array($post_row['id'], $updatedPosts)) {
                    echo "{$result['name']} --- {$result['original_name']} --- ";
                    if (!empty($result['id_kp'])) {
                        echo "kp_id " . intval($result['id_kp']) . " ";
                    }
                    echo "$type --- <span style='color:red;'>skip already updated</span><br>\n";
                    continue;
                }
                process_api_result($result, $post_row, $type, $config_mod, $xf_config, $db, $_TIME, $all_translate);
                if ($post_row) {
                    $updatedPosts[] = $post_row['id'];
                }
            }

            foreach ($results_without_kp as $result) {
                $token_movie = $result['token_movie'];
                $post_row = $db->super_query("SELECT id, autor, title, category, xfields FROM " . PREFIX . "_post WHERE xfields LIKE '%{$token_movie}%'");
                if ($post_row && in_array($post_row['id'], $updatedPosts)) {
                    echo "{$result['name']} --- {$result['original_name']} --- ";
                    if (!empty($result['id_kp'])) {
                        echo "kp_id " . intval($result['id_kp']) . " ";
                    }
                    echo "$type --- <span style='color:red;'>skip already updated</span><br>\n";
                    continue;
                }
                process_api_result($result, $post_row, $type, $config_mod, $xf_config, $db, $_TIME, $all_translate);
                if ($post_row) {
                    $updatedPosts[] = $post_row['id'];
                }
            }
        }
    }

    exit();
}

function process_api_result($result, $post_row, $type, $config_mod, $xf_config, $db, $_TIME, $all_translate) {
    if (!$post_row) {
        $kinopoisk_id = !empty($result['id_kp']) ? intval($result['id_kp']) : 'нет kp';
        echo "{$result['name']} --- {$result['original_name']} --- kp_id {$kinopoisk_id} --- <span style='color:red;'>not found</span><br>\n";
        
        if (!empty($config_mod['send_not_found_to_mass_ids']) && !empty($result['id_kp'])) {
            global $mod;
            $config_file = ENGINE_DIR . '/data/' . $mod . '.config';
            if (file_exists($config_file)) {
                $current_config = unserialize(file_get_contents($config_file));
            } else {
                $current_config = $config_mod;
            }
            $current_queue = isset($current_config['mass_ids']) ? trim($current_config['mass_ids']) : '';
            if ($current_queue === '') {
                $new_queue = intval($result['id_kp']);
            } else {
                $queue_items = explode(',', $current_queue);
                if (!in_array(intval($result['id_kp']), $queue_items)) {
                    $queue_items[] = intval($result['id_kp']);
                }
                $new_queue = implode(',', $queue_items);
            }
            $current_config['mass_ids'] = $new_queue;
            file_put_contents($config_file, serialize($current_config));
        }
        
        return;
    }

    $cat_arr = explode(',', $post_row['category']);
    if ($config_mod['trailer_cat'] && in_array($config_mod['trailer_cat'], $cat_arr)) {
        $category_upd = array_diff($cat_arr, [$config_mod['trailer_cat']]);
        $category_upd = 'category="' . implode(',', $category_upd) . '",';
        $db->query("DELETE FROM " . PREFIX . "_post_extras_cats WHERE news_id='{$post_row['id']}' AND cat_id='{$config_mod['trailer_cat']}'");
    } else {
        $category_upd = '';
    }
    
    if ($config_mod['exclude_news']) {
        $exclude_news = explode("\n", $config_mod['exclude_news']);
        if (in_array($post_row['id'], $exclude_news)) {
            return;
        }
    }

    echo "{$result['name']} --- {$result['original_name']} --- ";
    if (!empty($result['id_kp'])) {
        echo "kp_id " . intval($result['id_kp']) . " ";
    }
    echo "$type";
    
    $news_id = $post_row['id'];
    $xfields = xfieldsdataload($post_row['xfields']);

    $extraFieldsList = [
        'name', 'original_name', 'alternative_name', 'year', 'id_kp', 'id_imdb', 'id_tmdb', 'id_world_art',
        'token_movie', 'country', 'genre', 'countries', 'genres', 'actors', 'directors', 'producers', 'premiere_ru', 'premiere',
        'age_restrictions', 'rating_mpaa', 'rating_kp', 'rating_imdb', 'time', 'tagline', 'poster',
        'description', 'seasons_count', 'last_episode', 'quality', 'translator', 'translation', 'uhd', 'lgbt'
    ];

    if ((!empty($config_mod['mass_update_fields']) || !empty($config_mod['conditional_mass_update_fields']))
         && !empty($result['id_kp'])) {
        $api_url_extra = "https://api.apbugall.org/?token={$config_mod['api_token']}&kp=" . intval($result['id_kp']);
        $response_extra_raw = request($api_url_extra);
        $response_extra = json_decode($response_extra_raw, true);
        if (!empty($response_extra) && isset($response_extra['data'])) {
            $data_extra = $response_extra['data'];
            foreach ($extraFieldsList as $field) {
                $field_key = isset($xf_config[$field]) ? $xf_config[$field] : $field;
                if (empty($result[$field_key]) && !empty($data_extra[$field])) {
                    $result[$field_key] = $data_extra[$field];
                }
            }
        }
    }

    if (!empty($result['id_kp']) && !empty($config_mod['mass_update_fields'])) {
        $forcedFields = $config_mod['mass_update_fields'];
        $needSecondary = false;
        foreach ($forcedFields as $field) {
            $field_key = isset($xf_config[$field]) ? $xf_config[$field] : $field;
            if (empty($result[$field_key])) {
                $needSecondary = true;
                break;
            }
        }
        if ($needSecondary) {
            $api_url2 = "https://api.apbugall.org/?token={$config_mod['api_token']}&kp=" . intval($result['id_kp']);
            $response2_raw = request($api_url2);
            $response2 = json_decode($response2_raw, true);
            if (!empty($response2) && isset($response2['data'])) {
                $data2 = $response2['data'];
                foreach ($forcedFields as $field) {
                    $field_key = isset($xf_config[$field]) ? $xf_config[$field] : $field;
                    if (empty($result[$field_key]) && !empty($data2[$field])) {
                        $result[$field_key] = $data2[$field];
                    }
                }
                if (empty($result[$xf_config['translator']] ?? '') && !empty($data2['seasons']) && is_array($data2['seasons'])) {
                    $translations = [];
                    foreach ($data2['seasons'] as $season) {
                        if (!empty($season['episodes']) && is_array($season['episodes'])) {
                            foreach ($season['episodes'] as $episode) {
                                if (!empty($episode['translation']) && is_array($episode['translation'])) {
                                    foreach ($episode['translation'] as $tr) {
                                        if (!in_array($tr['translation'], $translations)) {
                                            $translations[] = $tr['translation'];
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $result[$xf_config['translator']] = implode(', ', $translations);
                }
            }
        }
    }
    
    $field_names = [
        $xf_config['poster']       => 'Постер',
        $xf_config['title_ru']     => 'Название',
        $xf_config['title_en']     => 'Оригинальное название',
        $xf_config['title_alt']    => 'Альтернативное название',
        $xf_config['token_movie']  => 'Token movie',
        $xf_config['year']         => 'Год выхода',
        $xf_config['description']  => 'Описание',
        $xf_config['countries']    => 'Страны',
        $xf_config['genres']       => 'Жанры',
        $xf_config['actors']       => 'Актеры',
        $xf_config['directors']    => 'Режиссеры',
        $xf_config['producer']     => 'Продюсеры',
        $xf_config['iframe_url']   => 'Плеер',
        $xf_config['trailer']      => 'Трейлер',
        $xf_config['kinopoisk_id'] => 'ID Kinopoisk',
        $xf_config['imdb_id']      => 'ID IMDB',
        $xf_config['tmdb_id']      => 'TMDB рейтинг',
        $xf_config['world_art_id'] => 'ID WORLD ART',
        $xf_config['translator']   => 'Перевод',
        $xf_config['quality']      => 'Качество видео',
        $xf_config['last_episode'] => 'Последний эпизод',
        $xf_config['last_season']  => 'Последний сезон',
        $xf_config['last_episode']     => 'Последний эпизод',
        $xf_config['episode_count']    => 'Кол-во эпизодов',
        $xf_config['last_translate']   => 'Последняя озвучка',
        $xf_config['rating_kp']        => 'Kinopoisk рейтинг',
        $xf_config['rating_imdb']      => 'IMDB рейтинг',
        $xf_config['rating_tmdb']      => 'TMDB рейтинг',
        $xf_config['rating_world_art'] => 'WORLD ART рейтинг',
        $xf_config['rate_mpaa']        => 'Рейтинг MPAA',
        $xf_config['premiere_ru']       => 'Премьера в россии',
        $xf_config['premiere_world']    => 'Мировая премьера',
        $xf_config['video_type']        => 'Тип видео',
        $xf_config['time']              => 'Продолжительность',
        $xf_config['age']               => 'Возрастное ограничение',
        $xf_config['slogan']            => 'Слоган',
        $xf_config['episode_plus']      => 'Последняя серия + 1',
        $xf_config['seasone_plus']      => 'Последний сезон + 1',
        $xf_config['episode_type_1']    => 'Формат серия 1',
        $xf_config['episode_type_2']    => 'Формат серия 2',
        $xf_config['episode_type_3']    => 'Формат серия 3',
        $xf_config['episode_type_4']    => 'Формат серия 4',
        $xf_config['episode_type_5']    => 'Формат серия 5',
        $xf_config['season_type_1']     => 'Формат сезон 1',
        $xf_config['season_type_2']     => 'Формат сезон 2',
        $xf_config['season_type_3']     => 'Формат сезон 3',
        $xf_config['season_type_4']     => 'Формат сезон 4',
        $xf_config['season_type_5']     => 'Формат сезон 5',
        $xf_config['uhd']               => 'UHD',
        $xf_config['adv']      => 'Наличие рекламы',
        $xf_config['lgbt']     => 'Наличие LGBT'

    ];
    
    $update_news = false;
    $new_date = false;
    $rewrite_meta_resone = false;
    $es_result = [];
    
    $last_season = isset($xfields[$xf_config['last_season']]) ? $xfields[$xf_config['last_season']] : '';
    $last_episode = isset($xfields[$xf_config['last_episode']]) ? $xfields[$xf_config['last_episode']] : '';
    
    $shouldUpdate = function($field, $current, $new) use ($config_mod) {
        if (isset($config_mod['mass_update_fields']) && is_array($config_mod['mass_update_fields']) && in_array($field, $config_mod['mass_update_fields'])) {
            return $current != $new;
        }
        if (isset($config_mod['conditional_mass_update_fields']) && is_array($config_mod['conditional_mass_update_fields']) && in_array($field, $config_mod['conditional_mass_update_fields'])) {
            return empty($current) && ($current != $new);
        }
        return false;
    };

    if ($shouldUpdate('quality', $xfields[$xf_config['quality']] ?? '', $result[$xf_config['quality']] ?? $result['quality'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['quality']] = $result[$xf_config['quality']] ?? $result['quality'] ?? '';
        $updated_fields[] = $field_names[$xf_config['quality']];
        if ($config_mod['update_if_quality']) {
            $new_date = true;
        }
    }
    
    if ($shouldUpdate('trailer', $xfields[$xf_config['trailer']] ?? '', $result[$xf_config['trailer']] ?? $result['iframe_trailer'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['trailer']] = $result[$xf_config['trailer']] ?? $result['iframe_trailer'] ?? '';
        $updated_fields[] = $field_names[$xf_config['trailer']];
    }
    
    if ($shouldUpdate('adv', $xfields[$xf_config['adv']] ?? '', $result[$xf_config['adv']] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['adv']] = $result[$xf_config['adv']] ?? '';
        $updated_fields[] = $field_names[$xf_config['adv']];
    }

    if ($shouldUpdate('lgbt', $xfields[$xf_config['lgbt']] ?? '', $result[$xf_config['lgbt']] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['lgbt']] = $result[$xf_config['lgbt']] ?? '';
        $updated_fields[] = $field_names[$xf_config['lgbt']];
    }
    
    if ($shouldUpdate('uhd', $xfields[$xf_config['uhd']] ?? '', $result[$xf_config['uhd']] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['uhd']] = $result[$xf_config['uhd']] ?? '';
        $updated_fields[] = $field_names[$xf_config['uhd']];
    }
    
    if (in_array($type, ['serial', 'anime-serial', 'tv-show'])) {
        $updateEpisode = (($result['episode'] > $last_episode && $result['season'] == $last_season) || $result['season'] > $last_season)
            ? true
            : false;

        if ($updateEpisode === true) {
            $xfields[$xf_config['episode_plus']] = $result['episode'] + intval($config_mod['plus']);
            $xfields[$xf_config['seasone_plus']] = $result['season'] + intval($config_mod['plus']);
            $updated_fields[] = $field_names[$xf_config['episode_plus']] ?? 'episode_plus';
            $updated_fields[] = $field_names[$xf_config['seasone_plus']] ?? 'seasone_plus';
        }
        
        $xfields[$xf_config['episode_type_1']] = $es_result['episode_type_1'] = formatize_alloha($result['episode'], 4);
        $xfields[$xf_config['episode_type_2']] = $es_result['episode_type_2'] = formatize_alloha($result['episode'], 5);
        $xfields[$xf_config['episode_type_3']] = $es_result['episode_type_3'] = formatize_alloha($result['episode'], 6);
        $xfields[$xf_config['episode_type_4']] = $es_result['episode_type_4'] = formatize_alloha($result['episode'], 7);
        $xfields[$xf_config['episode_type_5']] = $es_result['episode_type_5'] = formatize_alloha($result['episode'], 8);
        $updated_fields[] = $field_names[$xf_config['episode_type_1']] ?? 'episode_type_1';
        $updated_fields[] = $field_names[$xf_config['episode_type_2']] ?? 'episode_type_2';
        $updated_fields[] = $field_names[$xf_config['episode_type_3']] ?? 'episode_type_3';
        $updated_fields[] = $field_names[$xf_config['episode_type_4']] ?? 'episode_type_4';
        $updated_fields[] = $field_names[$xf_config['episode_type_5']] ?? 'episode_type_5';

        $xfields[$xf_config['season_type_1']] = $es_result['season_type_1'] = formatize_alloha($result['season'], 1);
        $xfields[$xf_config['season_type_2']] = $es_result['season_type_2'] = formatize_alloha($result['season'], 2);
        $xfields[$xf_config['season_type_3']] = $es_result['season_type_3'] = formatize_alloha($result['season'], 3);
        $xfields[$xf_config['season_type_4']] = $es_result['season_type_4'] = formatize_alloha($result['season'], 9, intval($config_mod['plus']));
        $xfields[$xf_config['season_type_5']] = $es_result['season_type_5'] = formatize_alloha($result['season'], 10, intval($config_mod['plus']));
        $updated_fields[] = $field_names[$xf_config['season_type_1']] ?? 'season_type_1';
        $updated_fields[] = $field_names[$xf_config['season_type_2']] ?? 'season_type_2';
        $updated_fields[] = $field_names[$xf_config['season_type_3']] ?? 'season_type_3';
        $updated_fields[] = $field_names[$xf_config['season_type_4']] ?? 'season_type_4';
        $updated_fields[] = $field_names[$xf_config['season_type_5']] ?? 'season_type_5';

        if ($updateEpisode === true) {
            $update_news = $rewrite_meta_resone = true;
            $xfields['last_episode'] = $result['episode'];
            $xfields['last_season']  = $result['season'];
            $updated_fields[] = $field_names[$xf_config['last_episode']] ?? 'last_episode';
            $updated_fields[] = $field_names[$xf_config['last_season']] ?? 'last_season';
            if ($config_mod['update_if_seasone'] || $config_mod['update_if_quality']) {
                $new_date = true;
            }
        }

        if ($shouldUpdate('last_translate', $xfields[$xf_config['last_translate']] ?? '', $result[$xf_config['last_translate']] ?? $all_translate[$result['translation']] ?? '')) {
            $update_news = true;
            $xfields[$xf_config['last_translate']] = $result[$xf_config['last_translate']] ?? $all_translate[$result['translation']] ?? '';
            $updated_fields[] = $field_names[$xf_config['last_translate']] ?? 'last_translate';
            if ($config_mod['update_if_change_translate']) {
                $new_date = true;
            }
        }

        if ($shouldUpdate('episode_count', $xfields[$xf_config['episode_count']] ?? '', $result[$xf_config['episode_count']] ?? $result['episode'] ?? '')) {
            if (($result[$xf_config['episode_count']] ?? $result['episode'] ?? 0) > ($xfields[$xf_config['episode_count']] ?? 0)) {
                $update_news = true;
                $xfields[$xf_config['episode_count']] = $result[$xf_config['episode_count']] ?? $result['episode'] ?? '';
                $updated_fields[] = $field_names[$xf_config['episode_count']] ?? 'episode_count';
            }
        }
    }
      
if ($shouldUpdate('poster', $xfields[$xf_config['poster']] ?? '', $result[$xf_config['poster']] ?? $result['poster'] ?? '')) {
    $update_news = true;

    $final_poster_url = $result[$xf_config['poster']] ?? $result['poster'] ?? '';

    if (!empty($config_mod['upload_poster'])) {

        $poster_file = (!empty($xfields['kinopoisk_id']) ? $xfields['kinopoisk_id'] : 'unknown') . '_' . time();
        $poster_path = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file;

        if (!empty($config_mod['alt_kp_poster']) && $config_mod['alt_kp_poster'] == "1" && !empty($xfields['kinopoisk_id'])) {
            $poster_source_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_' . $xfields['kinopoisk_id'] . '.jpg';
            $headers = @get_headers($poster_source_url, 1);
            $final_url = is_array($headers['Location'] ?? '') ? end($headers['Location']) : ($headers['Location'] ?? '');
            if (!$final_url) $final_url = $poster_source_url;
            if (strpos($final_url, 'no-poster.gif') !== false) {
                $final_poster_url = '';
                $xfields[$xf_config['poster']] = '';
                return;
            }

        } else {
            $poster_source_url = $result[$xf_config['poster']] ?? $result['poster'] ?? '';
        }

        $poster = request($poster_source_url, $poster_path);

        if ($poster) {
            if (!empty($config_mod['poster_size'])) {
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
                        $oldFile = $thumb->getFile();
                        if (file_exists($poster) && is_file($oldFile) && file_exists($oldFile)) {
                            @unlink($oldFile);
                        }
                    }

                    @chmod($poster, 0666);
                }
            }

            $final_poster_url = rtrim($config['http_home_url'], '/') . '/' . ltrim(str_replace(ROOT_DIR, '', $poster), '/');
        }
} else {
    if (!empty($config_mod['alt_kp_poster']) && $config_mod['alt_kp_poster'] == "1" && !empty($xfields['kinopoisk_id'])) {
        $poster_source_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_' . $xfields['kinopoisk_id'] . '.jpg';
        $headers = @get_headers($poster_source_url, 1);
        $final_url = is_array($headers['Location'] ?? '') ? end($headers['Location']) : ($headers['Location'] ?? '');
        if (!$final_url) $final_url = $poster_source_url;
        if (strpos($final_url, 'no-poster.gif') !== false) {
            $final_poster_url = '';
            $xfields[$xf_config['poster']] = '';
            return;
        } else {
            $final_poster_url = $poster_source_url;
        }
    } else {
        $final_poster_url = $result[$xf_config['poster']] ?? $result['poster'] ?? '';
    }
}


    $xfields[$xf_config['poster']] = $final_poster_url;
    $updated_fields[] = $field_names[$xf_config['poster']];
}


    if ($shouldUpdate('title_ru', $xfields[$xf_config['title_ru']] ?? '', $result[$xf_config['title_ru']] ?? $result['name'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['title_ru']] = $result[$xf_config['title_ru']] ?? $result['name'] ?? '';
        $updated_fields[] = $field_names[$xf_config['title_ru']];
    }
    if ($shouldUpdate('title_en', $xfields[$xf_config['title_en']] ?? '', $result[$xf_config['title_en']] ?? $result['original_name'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['title_en']] = $result[$xf_config['title_en']] ?? $result['original_name'] ?? '';
        $updated_fields[] = $field_names[$xf_config['title_en']];
    }
    if ($shouldUpdate('title_alt', $xfields[$xf_config['title_alt']] ?? '', $result[$xf_config['title_alt']] ?? $result['title_alt'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['title_alt']] = $result[$xf_config['title_alt']] ?? $result['title_alt'] ?? '';
        $updated_fields[] = $field_names[$xf_config['title_alt']];
    }
    if ($shouldUpdate('token_movie', $xfields[$xf_config['token_movie']] ?? '', $result[$xf_config['token_movie']] ?? $result['token_movie'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['token_movie']] = $result[$xf_config['token_movie']] ?? $result['token_movie'] ?? '';
        $updated_fields[] = $field_names[$xf_config['token_movie']];
    }
    if ($shouldUpdate('year', $xfields[$xf_config['year']] ?? '', $result[$xf_config['year']] ?? $result['year'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['year']] = $result[$xf_config['year']] ?? $result['year'] ?? '';
        $updated_fields[] = $field_names[$xf_config['year']];
    }
    if ($shouldUpdate('description', $xfields[$xf_config['description']] ?? '', $result[$xf_config['description']] ?? $result['description'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['description']] = $result[$xf_config['description']] ?? $result['description'] ?? '';
        $updated_fields[] = $field_names[$xf_config['description']];
    }
    if ($shouldUpdate($xf_config['countries'], $xfields[$xf_config['countries']] ?? '', $result['country'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['countries']] = $result['country'] ?? '';
        $updated_fields[] = $field_names[$xf_config['countries']];
    }
    if ($shouldUpdate($xf_config['genres'], $xfields[$xf_config['genres']] ?? '', $result['genre'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['genres']] = $result['genre'] ?? '';
        $updated_fields[] = $field_names[$xf_config['genres']];
    }
    if ($shouldUpdate('actors', $xfields[$xf_config['actors']] ?? '', $result[$xf_config['actors']] ?? $result['actors'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['actors']] = $result[$xf_config['actors']] ?? $result['actors'] ?? '';
        $updated_fields[] = $field_names[$xf_config['actors']];
    }
    if ($shouldUpdate('directors', $xfields[$xf_config['directors']] ?? '', $result[$xf_config['directors']] ?? $result['directors'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['directors']] = $result[$xf_config['directors']] ?? $result['directors'] ?? '';
        $updated_fields[] = $field_names[$xf_config['directors']];
    }
    if ($shouldUpdate('producer', $xfields[$xf_config['producer']] ?? '', $result[$xf_config['producer']] ?? $result['producer'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['producer']] = $result[$xf_config['producer']] ?? $result['producer'] ?? '';
        $updated_fields[] = $field_names[$xf_config['producer']];
    }
    if ($shouldUpdate('kinopoisk_id', $xfields[$xf_config['kinopoisk_id']] ?? '', $result[$xf_config['kinopoisk_id']] ?? $result['id_kp'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['kinopoisk_id']] = $result[$xf_config['kinopoisk_id']] ?? $result['id_kp'] ?? '';
        $updated_fields[] = $field_names[$xf_config['kinopoisk_id']];
    }
    if ($shouldUpdate('imdb_id', $xfields[$xf_config['imdb_id']] ?? '', $result[$xf_config['imdb_id']] ?? $result['imdb_id'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['imdb_id']] = $result[$xf_config['imdb_id']] ?? $result['imdb_id'] ?? '';
        $updated_fields[] = $field_names[$xf_config['imdb_id']];
    }
    if ($shouldUpdate('tmdb_id', $xfields[$xf_config['tmdb_id']] ?? '', $result[$xf_config['tmdb_id']] ?? $result['tmdb_id'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['tmdb_id']] = $result[$xf_config['tmdb_id']] ?? $result['tmdb_id'] ?? '';
        $updated_fields[] = $field_names[$xf_config['tmdb_id']];
    }
    if ($shouldUpdate('world_art_id', $xfields[$xf_config['world_art_id']] ?? '', $result[$xf_config['world_art_id']] ?? $result['world_art_id'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['world_art_id']] = $result[$xf_config['world_art_id']] ?? $result['world_art_id'] ?? '';
        $updated_fields[] = $field_names[$xf_config['world_art_id']];
    }
    if ($shouldUpdate('translator', $xfields[$xf_config['translator']] ?? '', $result[$xf_config['translator']] ?? $result['translator'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['translator']] = $result[$xf_config['translator']] ?? $result['translator'] ?? '';
        $updated_fields[] = $field_names[$xf_config['translator']];
    }
    if ($shouldUpdate('rating_kp', $xfields[$xf_config['rating_kp']] ?? '', $result[$xf_config['rating_kp']] ?? $result['rating_kp'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['rating_kp']] = $result[$xf_config['rating_kp']] ?? $result['rating_kp'] ?? '';
        $updated_fields[] = $field_names[$xf_config['rating_kp']];
    }
    if ($shouldUpdate('rating_imdb', $xfields[$xf_config['rating_imdb']] ?? '', $result[$xf_config['rating_imdb']] ?? $result['rating_imdb'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['rating_imdb']] = $result[$xf_config['rating_imdb']] ?? $result['rating_imdb'] ?? '';
        $updated_fields[] = $field_names[$xf_config['rating_imdb']];
    }
    if ($shouldUpdate('rating_tmdb', $xfields[$xf_config['rating_tmdb']] ?? '', $result[$xf_config['rating_tmdb']] ?? $result['rating_tmdb'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['rating_tmdb']] = $result[$xf_config['rating_tmdb']] ?? $result['rating_tmdb'] ?? '';
        $updated_fields[] = $field_names[$xf_config['rating_tmdb']];
    }
    if ($shouldUpdate('rating_world_art', $xfields[$xf_config['rating_world_art']] ?? '', $result[$xf_config['rating_world_art']] ?? $result['rating_world_art'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['rating_world_art']] = $result[$xf_config['rating_world_art']] ?? $result['rating_world_art'] ?? '';
        $updated_fields[] = $field_names[$xf_config['rating_world_art']];
    }
    if ($shouldUpdate('rate_mpaa', $xfields[$xf_config['rate_mpaa']] ?? '', $result[$xf_config['rate_mpaa']] ?? $result['rate_mpaa'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['rate_mpaa']] = $result[$xf_config['rate_mpaa']] ?? $result['rate_mpaa'] ?? '';
        $updated_fields[] = $field_names[$xf_config['rate_mpaa']];
    }
    if ($shouldUpdate('premiere_ru', $xfields[$xf_config['premiere_ru']] ?? '', $result[$xf_config['premiere_ru']] ?? $result['premiere_ru'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['premiere_ru']] = $result[$xf_config['premiere_ru']] ?? $result['premiere_ru'] ?? '';
        $updated_fields[] = $field_names[$xf_config['premiere_ru']];
    }
    if ($shouldUpdate('premiere_world', $xfields[$xf_config['premiere_world']] ?? '', $result[$xf_config['premiere_world']] ?? $result['premiere_world'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['premiere_world']] = $result[$xf_config['premiere_world']] ?? $result['premiere_world'] ?? '';
        $updated_fields[] = $field_names[$xf_config['premiere_world']];
    }
    if ($shouldUpdate('video_type', $xfields[$xf_config['video_type']] ?? '', $result[$xf_config['video_type']] ?? $result['video_type'] ?? mb_strtolower($result['category'] ?? '', 'utf-8'))) {
        $update_news = true;
        $xfields[$xf_config['video_type']] = $result[$xf_config['video_type']] ?? $result['video_type'] ?? mb_strtolower($result['category'] ?? '', 'utf-8');
        $updated_fields[] = $field_names[$xf_config['video_type']];
    }
    if ($shouldUpdate('time', $xfields[$xf_config['time']] ?? '', $result[$xf_config['time']] ?? $result['time'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['time']] = $result[$xf_config['time']] ?? $result['time'] ?? '';
        $updated_fields[] = $field_names[$xf_config['time']];
    }
    if ($shouldUpdate('age', $xfields[$xf_config['age']] ?? '', $result[$xf_config['age']] ?? $result['age_restrictions'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['age']] = $result[$xf_config['age']] ?? $result['age_restrictions'] ?? '';
        $updated_fields[] = $field_names[$xf_config['age']];
    }
    if ($shouldUpdate('slogan', $xfields[$xf_config['slogan']] ?? '', $result[$xf_config['slogan']] ?? $result['slogan'] ?? '')) {
        $update_news = true;
        $xfields[$xf_config['slogan']] = $result[$xf_config['slogan']] ?? $result['slogan'] ?? '';
        $updated_fields[] = $field_names[$xf_config['slogan']];
    }
    
    if ($update_news) {
        $xfields[$xf_config['iframe_url']] = $result['iframe'];
        $xfields = array_diff($xfields, ['']);
        $date = '';
        if ($new_date) {
            $date_str = date('Y-m-d H:i:s', $_TIME);
            $date = "date='$date_str',";
        }
    
        $compile = template($config_mod, [
            'last_season'    => $xfields[$xf_config['last_season']],
            'last_episode'   => $xfields[$xf_config['last_episode']],
            'title_ru'       => $result[$xf_config['title_ru']] ?? $result['name'],
            'title_en'       => $result[$xf_config['title_en']] ?? $result['original_name'],
            'year'           => $result[$xf_config['year']] ?? $result['year'],
            'video_type'     => mb_strtolower($result['category'], 'utf-8'),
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
        ]);
    
        $es_types = [
            'episode_plus', 'seasone_plus', 'episode_type_1', 'episode_type_2',
            'episode_type_3', 'episode_type_4', 'episode_type_5',
            'season_type_1', 'season_type_2', 'season_type_3', 'season_type_4', 'season_type_5'
        ];
    
        foreach ($es_types as $value) {
            if (!isset($xf_config[$value])) {
                unset($xfields[$xf_config[$value]]);
            }
            if (!in_array($type, ['serial', 'anime-serial', 'tv-show'])) {
                $es_result[$value] = '';
            }
        }
    
        if (!empty($config_mod['metatitle'])) {
            $compile['metatitle'] = preg_replace('/\\s{2,}/', ' ', $compile['metatitle']);
            $metatitle = ", metatitle='" . $db->safesql($compile['metatitle']) . "'";
        } else {
            $metatitle = '';
        }
    
        if ($news_id && $result['season']) {
            alloha_mass_series($news_id, $result, true);
        }
    
        $xfields_str = $db->safesql(xfieldsdatasave($xfields));
        $db->query("UPDATE " . PREFIX . "_post SET $category_upd $date xfields='$xfields_str' $metatitle WHERE id='{$post_row['id']}'");
    
        $reason = ($result['episode'] && $rewrite_meta_resone)
            ? "{$result['season']} сезон {$result['episode']} серия - " . date('d.m.Y')
            : $result['quality'];
    
        $db->query("UPDATE " . PREFIX . "_post_extras SET editdate = '$_TIME', reason='$reason' WHERE news_id = '{$post_row['id']}'");
    
        echo ' --- <span style="color:green;">updated (' . implode(', ', $updated_fields) . ')</span><br>' . "\n";
    } else {
        echo ' --- <span style="color:red;">no updated</span><br>' . "\n";
    }
}


$and = [];
if($config_mod['add_film'] or $config_mod['add_multfilm']) 
    $and[] = "'film'";
if($config_mod['add_serial'] or $config_mod['add_multserial'])       
    $and[] = "'serial'";
if($config_mod['add_anime'])        
    $and[] = "'anime'";
if($config_mod['add_animeserial'])  
    $and[] = "'animeserial'";
if($config_mod['add_tvshow'])       
    $and[] = "'tvshow'";
if($config_mod['add_trailer'])       
    $and[] = "'trailer'";

if(count($and)) $and = "AND type IN(".implode(", ", $and).")";

if($config_mod['first_new']){
    $alloha = $db->super_query( "SELECT * FROM " . PREFIX . "_alloha WHERE status>0 $and ORDER BY `status` ASC, `year` DESC" );
}
else {
    $alloha = $db->super_query( "SELECT * FROM " . PREFIX . "_alloha WHERE status>0 $and ORDER BY `status` ASC" );
}

$mass_ids = isset($config_mod['mass_ids']) ? trim($config_mod['mass_ids']) : '';
if (!empty($mass_ids)) {
    $ids_array = array_map('trim', explode(',', $mass_ids));
    $current_kp_id = array_shift($ids_array);
    if (!empty($current_kp_id)) {
        $alloha['kp_id'] = $current_kp_id;
    }
    $config_mod['mass_ids'] = !empty($ids_array) ? implode(',', $ids_array) : '';
    file_put_contents(ENGINE_DIR . '/data/' . $mod . '.config', serialize($config_mod));
} else {
    $current_kp_id = $alloha['kp_id'];
}

// ============================================

$post_row = $db->super_query( "SELECT id, title, xfields FROM " . PREFIX . "_post WHERE xfields REGEXP 'kinopoisk_id[|]{$alloha['kp_id']}([|]|$)'" );


if ($post_row) {

    $db->query( "UPDATE " . PREFIX . "_alloha SET status=0, news_id='{$post_row['id']}' WHERE kp_id='{$alloha['kp_id']}'" );
    die("news exists --- {$post_row['id']} --- {$post_row['title']}");

    
} else {
    $alloha['news_id'] = 0;
}


if($config_mod['blacklist']){
    $blacklist = explode("\n", $config_mod['blacklist']);
    if(in_array($alloha['kp_id'], $blacklist)) {
        $db->query( "UPDATE " . PREFIX . "_alloha SET status=0, err_time='$_TIME' WHERE kp_id='{$alloha['kp_id']}'" );
        die("in blacklist --- kinopoisk_id --- {$alloha['kp_id']}");    
    }
}



if (!$alloha['kp_id']) {
    $db->query( "UPDATE " . PREFIX . "_alloha SET status=0, err_time='$_TIME' WHERE kp_id='{$alloha['kp_id']}'" );
    die('no kp_id');
}
 

$res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.$current_kp_id);
//$res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp=437410');
echo 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.$current_kp_id;


$res = json_decode($res, true);
print_r($res);

$res = $result = $res['data'];

if ($res['status']=='error') {
    $db->query( "UPDATE " . PREFIX . "_alloha SET status=0, err_time='$_TIME' WHERE kp_id='{$alloha['kp_id']}'" );
    die($res['error_info']);
}


if ($config_mod['not_add_if_no_poster'] AND empty($result['poster'])) {
    $db->query( "UPDATE " . PREFIX . "_alloha SET status='0' WHERE id='{$alloha['id']}'" );
    die("the news has no poster");
}


if ($config_mod['not_add_if_no_descr'] AND empty($result['description'])) {
    $db->query( "UPDATE " . PREFIX . "_alloha SET status='0' WHERE id='{$alloha['id']}'" );
    die("the news has no description");
}

$has_adv = false;
$has_lgbt = false;

if (!empty($result['translation_iframe']) && is_array($result['translation_iframe'])) {
    foreach ($result['translation_iframe'] as $translation) {
        if ($config_mod['not_add_if_no_ads'] && isset($translation['adv']) && $translation['adv'] === true) {
            $has_adv = true;
        }

        if ($config_mod['not_add_if_no_lgbt'] && isset($translation['lgbt']) && $translation['lgbt'] === true) {
            $has_lgbt = true;
        }

        if ($has_adv || $has_lgbt) {
            break;
        }
    }
}

if ($has_adv) {
    $db->query("UPDATE " . PREFIX . "_alloha SET status='0' WHERE id='{$alloha['id']}'");
    die("the news contains ads");
}

if ($has_lgbt) {
    $db->query("UPDATE " . PREFIX . "_alloha SET status='0' WHERE id='{$alloha['id']}'");
    die("the news contains LGBT");
}


$res['country'] = str_replace(', ', ',', $res['country']);  
$res['genre'] = str_replace(', ', ',', $res['genre']);  


if( ($premiere = strtotime($res['premiere']))!==false && $res['premiere'] ){
    $res['premiere'] = date('j', $premiere).' '.$langdate[date('F', $premiere)].' '.date('Y', $premiere);
}
if( ($premiere_ru = strtotime($res['premiere_ru']))!==false && $res['premiere_ru'] ){
    $res['premiere_ru'] = date('j', $premiere_ru).' '.$langdate[date('F', $premiere_ru)].' '.date('Y', $premiere_ru);
}

$request = [];

$is_serial = false;

if($res['seasons_count']){

    $request['last_season'] = $res['seasons_count'];
    $request['last_episode'] = $res['last_episode'];

    $episodes = @array_shift($res['seasons']);
    $episodes = count($episodes['episodes']);
    $request['episode_count'] = $episodes;

    $request['last_translate'] = trim( @array_shift(explode(',', $res['translation'])) );

    $is_serial = true;
}

$ex_genres = array();

if ($res['category']=='2' && mb_stripos($res['genre'], 'мультфильм')===false) {
    $ex_genres[] = "сериал"; $request['video_type'] = 'сериал';
    if (!$config_mod['add_serial']) {
        $db->query( "UPDATE " . PREFIX . "_alloha SET status=0 WHERE kp_id='{$alloha['kp_id']}'" );
        die('not allowed. serial');
    }
}

if($alloha['type']=="trailer")
  $ex_genres[] = "трейлер";

if ($res['category']=='1' && mb_stripos($res['genre'], 'мультфильм')===false) {
    $ex_genres[] = "фильм"; $request['video_type'] = 'фильм';
    if (!$config_mod['add_film']) {
        $db->query( "UPDATE " . PREFIX . "_alloha SET status=0 WHERE kp_id='{$alloha['kp_id']}'" );
        die('not allowed. film');
    }
}

if ($res['category']=='5') {
    $ex_genres[] = "тв шоу"; $request['video_type'] = 'тв шоу';
}

if (mb_stripos($res['genre'], 'мультфильм')!==false) {
    if ($is_serial) {
        $request['video_type'] = "мультсериал";
        $ex_genres[] = "мультсериал";

        if (!$config_mod['add_multserial'] && !$config_mod['add_animeserial']) {
            $db->query( "UPDATE " . PREFIX . "_alloha SET status=0 WHERE kp_id='{$alloha['kp_id']}'" );
            die('not allowed. multserial');
        }

    } else {
        $request['video_type'] = 'мультфильм';
        $ex_genres[] = "мультфильм";

        if (!$config_mod['add_multfilm'] && !$config_mod['add_anime']) {
            $db->query( "UPDATE " . PREFIX . "_alloha SET status=0 WHERE kp_id='{$alloha['kp_id']}'" );
            die('not allowed. multfilm');
        }

    }
}

if (mb_stripos($res['country'], 'россия')===false && mb_stripos($res['country'], 'ссср')===false) {
    $ex_genres[] = "зарубежный";
}

if ($res['uhd'] === true) {
    $ex_genres[] = '4K';
}

if ($res['category']=='4') {
    $ex_genres[] = "аниме сериал"; $request['video_type'] = 'аниме сериал';
}

if ($alloha['type']=='anime') {
    $ex_genres[] = "аниме"; $request['video_type'] = 'аниме';
}


$cats = array();
$genres = fixGenres(explode(',', $res['genre']));


$inter = array_merge($ex_genres, $genres, explode(',', $res['country']), array($res['year']));

if ($request['video_type'] == 'мультсериал') {
    $inter = array_diff($inter, ['мультфильм']);
}

if ($res['category']=='3') {
    $inter = array_diff($inter, ['зарубежный', 'мультфильм']);
}

if ($res['category']=='4') {
    $inter = array_diff($inter, ['зарубежный', 'мультсериал', 'мультфильм', 'аниме']);
}


foreach ($config_mod['category'] as $cat_id => $values) {
    $f = true;

    foreach ($values as $value) {
        if ( !in_array($value, $inter) ) {
            $f = false;
            break;
        }
    }

    if ( $f ) $cats[] = $cat_id;
}

$config_mod['category'] = implode(",", $cats);


if(!$config_mod['category']) {
    $db->query( "UPDATE " . PREFIX . "_alloha SET status=0, err_time='$_TIME' WHERE kp_id='{$alloha['kp_id']}'" );
    die('not allowed category');
}



if ($config_mod['max_actors']) {
    $res['actors'] = explode(',', $res['actors']);
    $res['actors'] = array_slice($res['actors'], 0, intval($config_mod['max_actors']));
    $res['actors'] = implode(',', $res['actors']);
}

if ($config_mod['max_directors']) {
    $res['directors'] = explode(',', $res['directors']);
    $res['directors'] = array_slice($res['directors'], 0, intval($config_mod['max_directors']));
    $res['directors'] = implode(',', $res['directors']);
}

if ($config_mod['max_quality']) {
    $res['quality'] = explode(',', $res['quality']);
    $res['quality'] = array_slice($res['quality'], 0, intval($config_mod['max_quality']));
    $res['quality'] = implode(',', $res['quality']);
}

$res['genre'] = preg_replace_callback('/,([^,]|\s+)/u', function($m){
    return ','.(strpos(' ', $m[1]) ? ' ' : ' '.$m[1]);
}, $res['genre']);

$res['country'] = preg_replace_callback('/,([^,]|\s+)/u', function($m){
    return ','.(strpos(' ', $m[1]) ? ' ' : ' '.$m[1]);
}, $res['country']);

$request['title_ru']      = $res['name'];
$request['title_en']      = $res['original_name'];
$request['title_alt']     = $res['alternative_name'];
$request['token_movie']  = $res['token_movie'];
$request['year']          = $res['year'];
$request['description']   = html_entity_decode($res['description'], ENT_HTML5);
$request['countries']     = $res['country'];
$request['genres']        = $res['genre'];
$request['actors']        = $res['actors'];
$request['iframe_url']    = $res['iframe'];
$request['quality']       = $res['quality'];
$request['slogan']        = $res['tagline'];
$request['directors']     = $res['directors'];
$request['producer']      = $res['producers'];
$request['translator']    = $res['translation'];
$request['trailer']       = $res['iframe_trailer'];

$request['premiere_ru']    = $res['premiere_ru'];
$request['premiere_world'] = $res['premiere'];

$request['rating_kp']        = $res['rating_kp'];
$request['rating_imdb']      = $res['rating_imdb'];
$request['rating_world_art'] = $res['world_art'];
$request['rate_mpaa']        = $res['rating_mpaa'];

$request['kinopoisk_id']     = $res['id_kp'];
$request['imdb_id']          = $res['id_imdb'];
$request['tmdb_id']          = $res['id_tmdb'];
$request['world_art_id']     = $res['id_world_art'];

$request['age']          = $res['age_restrictions'];
$request['time']         = $res['time'];

$request['adv'] = '';
if (!empty($res['translation_iframe']) && is_array($res['translation_iframe'])) {
    foreach ($res['translation_iframe'] as $item) {
        if (!empty($item['adv'])) {
            $request['adv'] = 1;
            break;
        }
    }
}

$request['lgbt'] = '';
if (!empty($res['translation_iframe']) && is_array($res['translation_iframe'])) {
    foreach ($res['translation_iframe'] as $item) {
        if (!empty($item['lgbt'])) {
            $request['lgbt'] = 1;
            break;
        }
    }
}


$request['uhd'] = !empty($res['uhd']) ? 1 : '';

if($request['title_en']==$request['title_ru']) $request['title_en']='';


if (!$alloha['news_id']) {
    if ($config_mod['upload_poster']) {
        $poster_file = $alloha['kp_id'].'_'.time();

        if ($config_mod['alt_kp_poster'] == "1") {
            $poster_url = 'http://st.kp.yandex.net/images/film_iphone/iphone360_'.$alloha['kp_id'].'.jpg';
            $headers = get_headers($poster_url, 1);
            $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
            if (!$final_url) $final_url = $poster_url;

            if (strpos($final_url, 'no-poster.gif') !== false) {
                $poster_url = ''; // не скачиваем заглушку
            }
        } else {
            $poster_url = $res['poster'];
        }

        if (!empty($poster_url)) {
            $poster = request($poster_url, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);

            if ($poster) {
                if ($config_mod['poster_size']) {
                    $t_seite = intval($config['t_seite']);
                    $t_size = $config_mod['poster_size'];

                    $thumb = new thumbnail($poster);

                    if ($thumb->size_auto($t_size, $t_seite)) {
                        if (defined('DLE15')) {
                            $newFile = $thumb->save(str_replace(ROOT_DIR."/uploads/", '', $poster));
                            $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                        } else {
                            $thumb->jpeg_quality($config['jpeg_quality']);
                            $thumb->save($poster);
                        }

                        if ('webp' == $thumb->format) {
                            $oldFile = $thumb->getFile();
                            if (file_exists($poster) && is_file($oldFile) && file_exists($oldFile)) {
                                @unlink($oldFile);
                            }
                        }

                        @chmod($poster, 0666);
                    }
                }

                $request['poster'] = str_replace(ROOT_DIR.'/', $config['http_home_url'], $poster);
                $poster = str_replace(ROOT_DIR."/uploads/posts/", '', $poster);
            }
        }
    } else {
        if ($config_mod['alt_kp_poster'] == "1") {
            $poster_url = 'http://st.kp.yandex.net/images/film_iphone/iphone360_'.$alloha['kp_id'].'.jpg';
            $headers = get_headers($poster_url, 1);
            $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
            if (!$final_url) $final_url = $poster_url;

            if (strpos($final_url, 'no-poster.gif') === false) {
                $request['poster'] = $poster_url;
            }
        } else {
            $request['poster'] = $res['poster'];
        }
    }
} else {
    foreach ($request as $key => $value) {
        if (!$xfdata[$key]) $xfdata[$key] = $request[$key];
    }

    $xfdata['last_season']  = $res['seasons_count'];
    $xfdata['last_episode'] = $res['last_episode'];

    if (empty($xfdata['poster'])) {
        if ($config_mod['upload_poster']) {
            $poster_file = $alloha['kp_id'].'_'.time();

            if ($config_mod['alt_kp_poster'] == "1") {
                $poster_url = 'http://st.kp.yandex.net/images/film_iphone/iphone360_'.$alloha['kp_id'].'.jpg';
                $headers = get_headers($poster_url, 1);
                $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
                if (!$final_url) $final_url = $poster_url;

                if (strpos($final_url, 'no-poster.gif') !== false) {
                    $poster_url = ''; // не качаем заглушку
                }
            } else {
                $poster_url = $res['poster'];
            }

            if (!empty($poster_url)) {
                $poster = request($poster_url, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);

                if ($poster) {
                    $t_seite = intval($config['t_seite']);
                    $t_size = $config_mod['poster_size'];

                    $thumb = new thumbnail($poster);

                    if ($thumb->size_auto($t_size, $t_seite)) {
                        if (defined('DLE15')) {
                            $newFile = $thumb->save(str_replace(ROOT_DIR."/uploads/", '', $poster));
                            $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                        } else {
                            $thumb->jpeg_quality($config['jpeg_quality']);
                            $thumb->save($poster);
                        }

                        if ('webp' == $thumb->format) {
                            $oldFile = $thumb->getFile();
                            if (file_exists($poster) && is_file($oldFile) && file_exists($oldFile)) {
                                @unlink($oldFile);
                            }
                        }

                        @chmod($poster, 0666);
                    }

                    $xfdata['poster'] = str_replace(ROOT_DIR.'/', $config['http_home_url'], $poster);
                    $poster = str_replace(ROOT_DIR."/uploads/posts/", '', $poster);
                }
            }
        } else {
            if ($config_mod['alt_kp_poster'] == "1") {
                $poster_url = 'http://st.kp.yandex.net/images/film_iphone/iphone360_'.$alloha['kp_id'].'.jpg';
                $headers = get_headers($poster_url, 1);
                $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
                if (!$final_url) $final_url = $poster_url;

                if (strpos($final_url, 'no-poster.gif') === false) {
                    $xfdata['poster'] = $poster_url;
                }
            } else {
                $xfdata['poster'] = $res['poster'];
            }
        }
    }

    $request = $xfdata;
}



$request['episode_plus'] = $res['last_episode']+intval($config_mod['plus']);
$request['seasone_plus'] = $res['seasons_count']+intval($config_mod['plus']);

$request['episode_type_1'] = formatize_alloha($res['last_episode'], 4);
$request['episode_type_2'] = formatize_alloha($res['last_episode'], 5);
$request['episode_type_3'] = formatize_alloha($res['last_episode'], 6);
$request['episode_type_4'] = formatize_alloha($res['last_episode'], 7);
$request['episode_type_5'] = formatize_alloha($res['last_episode'], 8);

$request['season_type_1'] = formatize_alloha($res['seasons_count'], 1);
$request['season_type_2'] = formatize_alloha($res['seasons_count'], 2);
$request['season_type_3'] = formatize_alloha($res['seasons_count'], 3);
$xfields[$xf_config['season_type_4']] = $es_result['season_type_4'] = formatize_alloha($result['season'], 9, intval($config_mod['plus']));
$xfields[$xf_config['season_type_5']] = $es_result['season_type_5'] = formatize_alloha($result['season'], 10, intval($config_mod['plus']));

$es_type = ['episode_plus', 'seasone_plus', 'episode_type_1', 'episode_type_2', 'episode_type_3', 'episode_type_4', 'episode_type_5', 'season_type_1', 'season_type_2', 'season_type_3', 'season_type_4', 'season_type_5'];



foreach ($es_type as $key => $value) {
    if (!$is_serial){
        $request[$value] = '';
    }
}

$compile = template($config_mod, $request);

$compile['metatitle'] = check_if_alloha($compile['metatitle'], $request);
$compile['metatitle'] = preg_replace('/\s{2,}/', ' ',  $compile['metatitle']);


if($compile['category']=='') $compile['category']=0;
if(!$compile['tags']) $compile['tags'] = '';


$compile['xfields'] = !$alloha['news_id'] ? xfcompile($compile['xfields']) : xfcompile($xfdata);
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


if(!$alloha['news_id']){
    $db->query(db_query("INSERT INTO `" . PREFIX . "_post` (`autor`, `date`, `short_story`, `full_story`, `xfields`, `title`, `descr`, `keywords`, `category`, `alt_name`, `comm_num`, `allow_comm`, `allow_main`, `approve`, `fixed`, `allow_br`, `symbol`, `tags`, `metatitle`) VALUES ('{$user_row['name']}', :date, :short_story, :full_story, :xfields, :title, :descr, :keywords, :category, :alt_name, 0, 1, 1, $approve, 0, 0, '', :tags, :metatitle);", $compile));

  
    $news_id = $db->insert_id();
    $db->query( "INSERT INTO " . PREFIX . "_post_extras (news_id,user_id,disable_index) VALUES('$news_id','{$user_row['user_id']}', '$disable_index')" );

    if($poster){
        $db->query( "INSERT INTO " . PREFIX . "_images (images,news_id,author,date) VALUES('{$poster}','$news_id','{$user_row['name']}','{$_TIME}')" );
    }


    $quality = $db->safesql($res['quality']);
    $db->query("UPDATE " . PREFIX . "_alloha SET status = '0', news_id = '$news_id', quality='$quality' WHERE kp_id = '{$alloha['kp_id']}'");

    alloha_mass_series($news_id, $result);
  
    echo "insert news --- $news_id --- {$res['name']}";
}

else {
    $news_id = $alloha['news_id'];
    $db->query( "DELETE FROM " . PREFIX . "_xfsearch WHERE news_id='{$alloha['news_id']}' "  );

    $xfields = $db->safesql($compile['xfields']);
    $title = $db->safesql($compile['title']);
    $category = $db->safesql($compile['category']);

    $upd_title = $is_serial ? "title = '$title'," : "";

    if ($is_serial) {
        if ($xfdata['episode_count']!=$episodes) {
            $updateNewsDate = true;
        }
        $upd_title = "title = '$title',";
    } else {
        $upd_title = '';
    }
    

    if($updateNewsDate){
        $date = date( "Y-m-d H:i:s", time() );
        $db->query("UPDATE " . PREFIX . "_post SET category='$category', $upd_title xfields = '$xfields', date='$date' WHERE id = '{$alloha['news_id']}'");
        $db->query("UPDATE " . PREFIX . "_post_extras SET disable_index = '$disable_index', editdate = '$_TIME', editor='{$user_row['name']}', reason='Парсер обновил данный материал' WHERE news_id = '{$alloha['news_id']}'");
    }
    else {
        $db->query("UPDATE " . PREFIX . "_post SET $upd_title category='$category', xfields = '$xfields' WHERE id = '{$alloha['news_id']}'");
    }

    alloha_mass_series($alloha['news_id'], $result);


    if($poster){

        $images = $poster;

        $row = $db->super_query(" SELECT * FROM " . PREFIX . "_images WHERE news_id='{$post_row['id']}' ");
        
        if( $row['id'] ) {
            if ($row['images']) {
                $db->query(" UPDATE " . PREFIX . "_images SET images=CONCAT(images, '|||', '".$images."') WHERE news_id='{$post_row['id']}'");
            } else {
                $db->query(" UPDATE " . PREFIX . "_images SET images='{$images}' WHERE news_id='{$post_row['id']}'");
            }
            
        } else {
            $db->query(" INSERT INTO " . PREFIX . "_images (images, news_id, author, date) VALUES ('{$images}', '{$post_row['id']}', '{$user_row['name']}', '".time()."') ");
        }
    }

    $quality = $db->safesql($res['quality']);
    $last_episode = intval($request['last_episode']);
    $db->query("UPDATE " . PREFIX . "_alloha SET status = '0', news_id='{$alloha['news_id']}', quality = '{$quality}', episode='{$last_episode}' WHERE kp_id = '{$alloha['kp_id']}'");

    echo "update news --- {$post_row['id']} --- {$post_row['title']}";
}


if(version_compare('13.2', $config['version_id'], '<=') && !$alloha['news_id']){
    $ex_cats = explode(',', $compile['category']);
    foreach ($ex_cats as $ex_cat) {
        $ex_cat = intval($ex_cat);
        $db->query( "INSERT INTO " . PREFIX . "_post_extras_cats (news_id, cat_id) VALUES ('{$news_id}', '{$ex_cat}')" );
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

if(!$alloha['news_id'] && $approve && function_exists('updateSocialPosting')) updateSocialPosting($news_id);

?>