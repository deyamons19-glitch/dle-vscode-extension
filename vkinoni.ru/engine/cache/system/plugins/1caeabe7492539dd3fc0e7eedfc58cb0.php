<?php
if (version_compare('15', $config['version_id'], '<=')) {
    define('DLE15', true);
}

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/alloha.func.php');

$config_mod = unserialize( file_get_contents( ENGINE_DIR . '/data/alloha.config' ) );
if ( !$config_mod ) $config_mod = array(); 

check_license_alloha();

if ($member_id['user_group']>1) {
    die('{"error": "for admin user only"}');
}

$last_file = ENGINE_DIR.'/data/alloha.last.file';

if(!empty($_REQUEST['start_new']) && is_scalar($_REQUEST['start_new']) && 1 == $_REQUEST['start_new'])
{
  unlink($last_file);
  sleep(1);
}

if (!file_exists($last_file)) {
    $startfrom = $rebuildcount = 0;
    file_put_contents($last_file, "0|0");
}
else {
    $data = file_get_contents($last_file);
    $data = explode('|', $data);
    $startfrom = $data[0];
    $rebuildcount = $data[1];
}

file_put_contents('log.txt', "$startfrom===$rebuildcount\n" , LOCK_EX|FILE_APPEND); 

$count_per_step = 10;

$where = $startfrom ? "WHERE id>'{$startfrom}'" : '';

if (!empty($config_mod['update_only_empty']) && !empty($config_mod['conditional_update_fields']) && is_array($config_mod['conditional_update_fields'])) {
    $emptyConditions = array();
    foreach ($config_mod['conditional_update_fields'] as $field) {
        $field = str_replace(['{', '}'], '', $field);
        $pattern = '(^|\\|\\|)' . preg_quote($field, '/') . '\\|($|\\|\\|)';
        $emptyConditions[] = "(xfields NOT LIKE '%{$field}|%' OR xfields REGEXP '{$pattern}')";
    }
    if (!empty($emptyConditions)) {
         $emptySql = implode(' OR ', $emptyConditions);
         if ($where) {
             $where .= " AND ({$emptySql})";
         } else {
             $where = "WHERE ({$emptySql})";
         }
    }
}

$result = $db->query("SELECT id, date, xfields, category, alt_name, approve FROM " . PREFIX . "_post $where ORDER BY id LIMIT ".$count_per_step);

$xf_config = array_map(function($el) {
  return str_replace(['{', '}'], '', $el);
}, $config_mod['xfields']);

$xf_config = array_flip($xf_config);

$kinopoisk_key = !empty($xf_config['kinopoisk_id']) ? $xf_config['kinopoisk_id'] : 'kinopoisk_id';

while($row = $db->get_row($result)) {

    $config_mod = unserialize( file_get_contents( ENGINE_DIR . '/data/alloha.config' ) );
    if ( !$config_mod ) $config_mod = array(); 

    $rebuildcount = $rebuildcount + 1;

    $xfields = xfieldsdataload(stripslashes($row['xfields']));
  
    if(0 == intval($xfields[$kinopoisk_key])){
      $startfrom = $row['id'];
      file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX); 
      continue;
    }
  
    $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.intval($xfields[$kinopoisk_key]));
    $res = json_decode($res, true);
  
    if(!is_array($res['data']) || !count($res['data'])) {
        $startfrom = $row['id'];
        file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX); 
        continue;
    } 

    if($res['status']=='error') die('{"error": "'.$res['error_info'].'"}');

    $res = $res['data'];

    $request = [];
    $request['last_translate'] = trim(@array_shift(explode(',', $res['translation'])));
    $request['iframe_url'] = $res['iframe'];

    $episodes = (!empty($res['seasons']) && is_array($res['seasons'])) ? array_shift($res['seasons']) : [];
    $episodes = (!empty($episodes['episodes']) && is_array($episodes['episodes'])) ? count($episodes['episodes']) : 0;
    $request['episode_count'] = $episodes;

$request['adv'] = '';
if (!empty($res['translation_iframe']) && is_array($res['translation_iframe'])) {
    foreach ($res['translation_iframe'] as $tr) {
        if (!empty($tr['adv'])) {
            $request['adv'] = 1;
            break;
        }
    }
}

$request['lgbt'] = '';
if (!empty($res['translation_iframe']) && is_array($res['translation_iframe'])) {
    foreach ($res['translation_iframe'] as $tr) {
        if (!empty($tr['lgbt'])) {
            $request['lgbt'] = 1;
            break;
        }
    }
}
    $request['uhd'] = ! empty($res['uhd']) ? 1 : '';
    $request['trailer'] = $res['iframe_trailer'];
    $request['translator'] = $res['translation'];

if ($config_mod['upload_poster']) { 
    $poster_file = $xfields[$kinopoisk_key] . '_' . time();

    if ($config_mod['alt_kp_poster'] == "1") {
        $poster_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_' . $xfields[$kinopoisk_key] . '.jpg';
        $headers = get_headers($poster_url, 1);
        $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
        if (!$final_url) $final_url = $poster_url;

        if (strpos($final_url, 'no-poster.gif') === false) {
            $poster = request($poster_url, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);
        } else {
            $poster = false;
        }
    } else {
        $poster_url = $res['poster'];
        $poster = request($poster_url, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);
    }

    if ($poster) {
        if ($config_mod['poster_size']) {
            $t_seite = intval($config['t_seite']);
            $t_size = $config_mod['poster_size'];

            $thumb = new thumbnail($poster);
            $thumbnail = $thumb->size_auto($t_size, $t_seite);

            if ($thumbnail) {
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

        $request['poster'] = str_replace(ROOT_DIR . '/', $config['http_home_url'], $poster);
        $poster = str_replace(ROOT_DIR . "/uploads/posts/", '', $poster);
    }
} else {
    if ($config_mod['alt_kp_poster'] == "1") {
        $poster_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_' . $xfields[$kinopoisk_key] . '.jpg';
        $headers = get_headers($poster_url, 1);
        $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
        if (!$final_url) $final_url = $poster_url;

        if (strpos($final_url, 'no-poster.gif') === false) {
            $request['poster'] = $poster_url;
        } else {
            $request['poster'] = '';
        }
    } else {
        $request['poster'] = $res['poster'];
    }
}




    $request['last_season'] = $res['seasons_count'];
    $request['last_episode'] = $res['last_episode'];
    $request['quality'] = $res['quality'];
    $request['time']         = $res['time'];
    $request['rating_kp']        = $res['rating_kp'];
    $request['rating_imdb']      = $res['rating_imdb'];
    $request['rating_world_art'] = $res['world_art'];
    $request['rate_mpaa']        = $res['rating_mpaa'];

    $request['imdb_id']          = $res['id_imdb'];
    $request['tmdb_id']          = $res['id_tmdb'];
    $request['world_art_id']     = $res['id_world_art'];
    $request['age'] = $res['age_restrictions'];
    $request['premiere_ru']    = $res['premiere_ru'];
    $request['premiere_world'] = $res['premiere'];
    $request['slogan']        = $res['tagline'];
    $request['directors']     = $res['directors'];
    $request['producer']      = $res['producers'];
    $request['title_ru']      = $res['name'];
    $request['title_en']      = $res['original_name'];
    $request['title_alt']     = $res['alternative_name'];
    $request['token_movie']  = $res['token_movie'];
    $request['year']          = $res['year'];
    $request['description']   = html_entity_decode($res['description'], ENT_HTML5);
    $request['countries']     = $res['country'];
    $request['genres']        = $res['genre'];
    $request['actors']        = $res['actors'];
  
$is_serial = false;

if ($res['category'] == '2') {
    $is_serial = true;
}

if ($res['category'] == '4' || $res['category'] == '5') {
    $is_serial = true; 
}

if ($is_serial) {
    $request['episode_plus'] = $res['last_episode'] + intval($config_mod['plus']);
    $request['seasone_plus'] = $res['last_season'] + intval($config_mod['plus']);
    $request['episode_type_1'] = formatize_alloha($res['last_episode'], 4);
    $request['episode_type_2'] = formatize_alloha($res['last_episode'], 5);
    $request['episode_type_3'] = formatize_alloha($res['last_episode'], 6);
    $request['episode_type_4'] = formatize_alloha($res['last_episode'], 7);
    $request['episode_type_5'] = formatize_alloha($res['last_episode'], 8);

    $request['season_type_1'] = formatize_alloha($res['seasons_count'], 1);
    $request['season_type_2'] = formatize_alloha($res['seasons_count'], 2);
    $request['season_type_3'] = formatize_alloha($res['seasons_count'], 3);
    $request['season_type_4'] = formatize_alloha($res['seasons_count'], 9, $plus);
    $request['season_type_5'] = formatize_alloha($res['seasons_count'], 10, $plus);
} 


    if($res['seasons_count']){
        $is_serial = true;
    } else {
        $is_serial = false;
    }

    $ex_genres = [];

    if ($res['category'] == '2' && mb_stripos($res['genre'], 'мультфильм') === false) {
        $ex_genres[] = "сериал"; $request['video_type'] = 'сериал';
    }

    if($alloha['type'] == "trailer")
      $ex_genres[] = "трейлер";

    if ($res['category'] == '1' && mb_stripos($res['genre'], 'мультфильм') === false) {
        $ex_genres[] = "фильм"; $request['video_type'] = 'фильм';
    }

    if ($res['category'] == '5') {
        $ex_genres[] = "тв шоу"; $request['video_type'] = 'тв шоу';
    }

    if (mb_stripos($res['genre'], 'мультфильм') !== false) {
        if ($is_serial) {
            $request['video_type'] = "мультсериал";
            $ex_genres[] = "мультсериал";
        } else {
            $request['video_type'] = 'мультфильм';
            $ex_genres[] = "мультфильм";
        }
    }

    if (mb_stripos($res['country'], 'россия') === false && mb_stripos($res['country'], 'ссср') === false) {
        $ex_genres[] = "зарубежный";
    }

    if ($res['uhd'] === true) {
        $ex_genres[] = '4K';
    }

    if ($res['category'] == '4') {
        $ex_genres[] = "аниме сериал"; $request['video_type'] = 'аниме сериал';
    }

    if ($alloha['type'] == 'anime') {
        $ex_genres[] = "аниме"; $request['video_type'] = 'аниме';
    }

    $cats = array();
    $genres = fixGenres(explode(',', $res['genre']));
    $inter = array_merge($ex_genres, $genres, explode(',', $res['country']), array($res['year']));

    if ($request['video_type'] == 'мультсериал') {
        $inter = array_diff($inter, ['мультфильм']);
    }

    if ($res['category'] == '3') {
        $inter = array_diff($inter, ['зарубежный', 'мультфильм']);
    }

    if ($res['category'] == '4') {
        $inter = array_diff($inter, ['зарубежный', 'мультсериал', 'мультфильм', 'аниме']);
    }

    !empty($inter) && $inter = array_map('trim', $inter);

    foreach ($config_mod['category'] as $cat_id => $values) {
        $f = true;

        foreach ($values as $value) {
            if (!in_array($value, $inter)) {
                $f = false;
                break;
            }
        }

        if ($f) $cats[] = $cat_id;
    }

    $cats = array_unique(array_merge($cats, explode(',', $row['category'])));
    !empty($cats) && $cats = array_filter($cats);

    $config_mod['category'] = implode(",", $cats);

foreach ($request as $key => $value) {
    if (in_array($key, (array) $config_mod['update_fields'])) {
        $xfields[$key] = $value; 
    }

    if (in_array($key, (array) $config_mod['conditional_update_fields'])) {
        if (!empty($config_mod['update_only_empty'])) {
            if (empty($xfields[$key])) {
                $xfields[$key] = $value;
            }
        } else {
            if (!empty($xfields[$key])) {
                $xfields[$key] = $value;
            }
        }
    }
}


    $xfields = $db->safesql(xfieldsdatasave($xfields));

    $category = implode(",", $cats); 

    $db->query("UPDATE " . PREFIX . "_post SET xfields='$xfields', category='$category' WHERE id='{$row['id']}'");

    if ($category) {
        $db->query("DELETE FROM " . PREFIX . "_post_extras_cats WHERE news_id='{$row['id']}'");
        foreach (explode(',', $category) as $cat_id) {
            $db->query("INSERT INTO " . PREFIX . "_post_extras_cats (news_id, cat_id) VALUES ('{$row['id']}', '{$cat_id}')");
        }
    }

    $startfrom = $row['id'];
    file_put_contents($last_file, "{$startfrom}|{$rebuildcount}", LOCK_EX); 
}

clear_cache();

$result = [
    'status' => 'ok',
    'startfrom' => $startfrom,
    'rebuildcount' => $rebuildcount,
];

echo json_encode($result);
?>
