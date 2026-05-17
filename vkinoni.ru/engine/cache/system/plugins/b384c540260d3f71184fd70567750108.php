<?php
if (version_compare('15', $config['version_id'], '<=')) {
    define('DLE15', true);
}

ini_set('display_errors', 1);

if (defined('DLE15')) {
    include_once ENGINE_DIR . '/classes/composer/vendor/autoload.php';
} else {
    include_once ENGINE_DIR . '/classes/thumb.class.php';
}

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/videoseed.func.php');

$config_mod = unserialize(file_get_contents(ENGINE_DIR . '/data/videoseed.config'));
if (!$config_mod) {
    $config_mod = array();
}

$flip_config = array_flip($config_mod['xfields']);
$iframe_xf  = $flip_config['{iframe_url}'];

$api_url = "https://api.videoseed.tv/api.php";
$api_url_v2 = "https://api.videoseed.tv/apiv2.php";

$list_param = isset($_POST['list']) ? $_POST['list'] : 'movie';

function getIframeFromResponse($response) {
    $res = json_decode($response, true);
    if (!$res) return '';
    if (isset($res['iframe']) && !empty($res['iframe'])) {
        return $res['iframe'];
    }
    if (isset($res['data'])) {
        if (is_array($res['data'])) {
            if (array_keys($res['data']) === range(0, count($res['data']) - 1)) {
                $data = $res['data'][0];
            } else {
                $data = $res['data'];
            }
            if (isset($data['iframe']) && !empty($data['iframe'])) {
                return $data['iframe'];
            }
        }
    }
    return '';
}

if ($_POST['action'] == 'update') {
    check_license_videoseed();

    $id_kp = isset($_POST['id_kp']) ? intval($_POST['id_kp']) : null;
    $internal_id = isset($_POST['internal_id']) ? intval($_POST['internal_id']) : 0;
    $iframe = '';

    if ($id_kp === 0 && $internal_id > 0) {
        if ($list_param == 'serial') {
            $reqUrl = $api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&id=' . $internal_id;
        } else {
            $reqUrl = $api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&id=' . $internal_id;
        }
        $response = request($reqUrl);
        $iframe = getIframeFromResponse($response);
    } else {
        $reqUrl = $api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&kp=' . $id_kp;
        $response = request($reqUrl);
        $iframe = getIframeFromResponse($response);
        if (empty($iframe)) {
            $reqUrl = $api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&kp=' . $id_kp;
            $response = request($reqUrl);
            $iframe = getIframeFromResponse($response);
        }
    }

    if (!empty($iframe)) {
        die(json_encode(["ok" => $iframe]));
    } else {
        die(json_encode(["error" => "нет iframe"]));
    }
}
if ($_POST['action'] == 'parse') {
    check_license_videoseed();

    $id_kp = isset($_POST['id_kp']) ? intval($_POST['id_kp']) : null;
    $internal_id = isset($_POST['internal_id']) ? intval($_POST['internal_id']) : 0;
    $season_num = isset($_POST['season']) ? intval($_POST['season']) : 0;
    $episode_num = isset($_POST['episode']) ? intval($_POST['episode']) : 0;
    $season_poster = isset($_POST['season_poster']) ? $_POST['season_poster'] : '';
    $episode_iframe = isset($_POST['episode_iframe']) ? $_POST['episode_iframe'] : '';
    $episode_translation = isset($_POST['episode_translation']) ? $_POST['episode_translation'] : '';
    $episode_time = isset($_POST['episode_time']) ? $_POST['episode_time'] : '';

    if ($id_kp !== null) {
        if ($id_kp === 0 && $internal_id > 0) {
            if ($list_param == 'serial') {
                $response = request($api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&id=' . $internal_id);
            } else {
                $response = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&id=' . $internal_id);
            }
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
        } else {
            $response = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&kp=' . $id_kp);
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
            if (empty($res['data']) && $list_param == 'serial') {
                $response = request($api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&kp=' . $id_kp);
                $res = json_decode($response, true);
                if (isset($res['data']) && !is_array($res['data'])) {
                    $res['data'] = json_decode($res['data'], true);
                }
            }
        }
    } else {
        if ($list_param == 'serial') {
            $response_serial = request($api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&q=' . urlencode($_POST['name']));
            $response_movie  = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&q=' . urlencode($_POST['name']));
            $res_serial = json_decode($response_serial, true);
            if (isset($res_serial['data']) && !is_array($res_serial['data'])) {
                $res_serial['data'] = json_decode($res_serial['data'], true);
            }
            $res_movie  = json_decode($response_movie, true);
            if (isset($res_movie['data']) && !is_array($res_movie['data'])) {
                $res_movie['data'] = json_decode($res_movie['data'], true);
            }
            $combined = [];
            if (!empty($res_serial['data'])) {
                if (is_array($res_serial['data']) && isset($res_serial['data'][0])) {
                    $combined = array_merge($combined, $res_serial['data']);
                } else {
                    $combined[] = $res_serial['data'];
                }
            }
            if (!empty($res_movie['data'])) {
                if (is_array($res_movie['data']) && isset($res_movie['data'][0])) {
                    $combined = array_merge($combined, $res_movie['data']);
                } else {
                    $combined[] = $res_movie['data'];
                }
            }
            $res = ['status' => 'success', 'data' => $combined];
        } else {
            $response = request($api_url_v2 . '?item=' . $list_param . '&token=' . $config_mod['api_token'] . '&q=' . urlencode($_POST['name']));
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
        }
    }

    if (!count($res['data'])) {
        die('{"error": "нет результатов"}');
    }
    if ($res['status'] == 'error') {
        die('{"error": "'.$res['error_info'].'"}');
    }

    $dataArr = $res['data'];
    if (!is_array($dataArr) || !isset($dataArr[0])) {
        $dataArr = [$dataArr];
    }

    $res = $dataArr[0];

    $res['country'] = str_replace(', ', ',', $res['country']);
    $res['genre']   = str_replace(', ', ',', $res['genre']);

    $is_serial = false;
    $news_id = intval($_POST['news_id']);
    $author  = isset($_POST['author']) ? $_POST['author'] : $member_id['name'];
    $author  = $db->safesql($author);
    $old_poster = !empty($_POST['poster']) ? $_POST['poster'] : '';

    if ($news_id && function_exists('videoseed_mass_series')) {
        videoseed_mass_series($news_id, $res);
    }

    if (!isset($request) || !is_array($request)) {
        $request = array();
    }

    if (empty($request['internal_id'])) {
        $request['internal_id'] = $res['id'];
    }
if ($season_num > 0 && isset($res['seasons'][$season_num])) {
        $seasonData = $res['seasons'][$season_num];

        if ($episode_num === 0) {
            $request['last_season'] = intval($season_num);
            if (isset($seasonData['total_videos'])) {
                $request['last_episode'] = intval($seasonData['total_videos']);
                $request['episode_count'] = $request['last_episode'];
            }

            if (!empty($season_poster)) {
                $request['poster'] = $season_poster;
                $res['poster'] = $season_poster;
            } else if (!empty($seasonData['poster'])) {
                $request['poster'] = $seasonData['poster'];
                $res['poster'] = $seasonData['poster'];
            }

            if (!empty($seasonData['iframe'])) {
                $request['iframe_url'] = $seasonData['iframe'];
            }

            if (!empty($seasonData['translation'])) {
                $request['translator'] = $seasonData['translation'];
            }

            if (isset($seasonData['videos']) && !empty($seasonData['videos'])) {
                $firstEpisodeNum = min(array_keys($seasonData['videos']));
                $firstEpisodeData = $seasonData['videos'][$firstEpisodeNum];

                if (!empty($firstEpisodeData['translation_iframe'])) {
                    $translators = array();
                    foreach ($firstEpisodeData['translation_iframe'] as $trans) {
                        if (!empty($trans['name'])) {
                            $translators[] = $trans['name'];
                        }
                    }
                    if (!empty($translators)) {
                        $request['translator'] = implode(', ', $translators);
                    }
                }

                if (!empty($firstEpisodeData['subs']) && is_array($firstEpisodeData['subs'])) {
                    $request['subs'] = implode(', ', $firstEpisodeData['subs']);
                }
            }

            if (isset($seasonData['is_hd'])) {
                $request['hd'] = !empty($seasonData['is_hd']) ? "1" : "";
            }

            $plus = intval($config_mod['plus']);

            if (empty($request['episode_plus'])) { $request['episode_plus'] = $request['last_episode'] + $plus; }
            if (empty($request['seasone_plus'])) { $request['seasone_plus'] = $request['last_season'] + $plus; }

            if (empty($request['episode_type_1'])) { $request['episode_type_1'] = formatize_videoseed($request['last_episode'], 4); }
            if (empty($request['episode_type_2'])) { $request['episode_type_2'] = formatize_videoseed($request['last_episode'], 5); }
            if (empty($request['episode_type_3'])) { $request['episode_type_3'] = formatize_videoseed($request['last_episode'], 6); }
            if (empty($request['episode_type_4'])) { $request['episode_type_4'] = formatize_videoseed($request['last_episode'], 7); }
            if (empty($request['episode_type_5'])) { $request['episode_type_5'] = formatize_videoseed($request['last_episode'], 8); }

            if (empty($request['season_type_1'])) { $request['season_type_1'] = formatize_videoseed($request['last_season'], 1); }
            if (empty($request['season_type_2'])) { $request['season_type_2'] = formatize_videoseed($request['last_season'], 2); }
            if (empty($request['season_type_3'])) { $request['season_type_3'] = formatize_videoseed($request['last_season'], 3); }
            if (empty($request['season_type_4'])) { $request['season_type_4'] = formatize_videoseed($request['last_season'], 9, $plus); }
            if (empty($request['season_type_5'])) { $request['season_type_5'] = formatize_videoseed($request['last_season'], 10, $plus); }
        }
else if ($episode_num > 0 && isset($seasonData['videos'][$episode_num])) {
            $episodeData = $seasonData['videos'][$episode_num];

            $request['last_season'] = intval($season_num);
            $request['last_episode'] = intval($episode_num);
            $request['episode_count'] = $request['last_episode'];

            if (!empty($season_poster)) {
                $request['poster'] = $season_poster;
                $res['poster'] = $season_poster;
            } else if (!empty($seasonData['poster'])) {
                $request['poster'] = $seasonData['poster'];
                $res['poster'] = $seasonData['poster'];
            }

            if (!empty($episodeData['iframe'])) {
                $request['iframe_url'] = $episodeData['iframe'];
            } else if (!empty($episode_iframe)) {
                $request['iframe_url'] = $episode_iframe;
            }

            if (!empty($episodeData['translation'])) {
                $request['translator'] = $episodeData['translation'];
            } else if (!empty($episode_translation)) {
                $request['translator'] = $episode_translation;
            }

            if (!empty($episodeData['translation_iframe'])) {
                $translators = array();
                foreach ($episodeData['translation_iframe'] as $trans) {
                    if (!empty($trans['name'])) {
                        $translators[] = $trans['name'];
                    }
                }
                if (!empty($translators)) {
                    $request['translator'] = implode(', ', $translators);
                }
            }

            if (!empty($episodeData['subs']) && is_array($episodeData['subs'])) {
                $request['subs'] = implode(', ', $episodeData['subs']);
            }

            if (!empty($episodeData['time'])) {
                $request['time'] = $episodeData['time'];
            } else if (!empty($episode_time)) {
                $request['time'] = $episode_time;
            }

            if (isset($episodeData['is_hd'])) {
                $request['hd'] = !empty($episodeData['is_hd']) ? "1" : "";
            }

            $plus = intval($config_mod['plus']);

            if (empty($request['episode_plus'])) { $request['episode_plus'] = $request['last_episode'] + $plus; }
            if (empty($request['seasone_plus'])) { $request['seasone_plus'] = $request['last_season'] + $plus; }

            if (empty($request['episode_type_1'])) { $request['episode_type_1'] = formatize_videoseed($request['last_episode'], 4); }
            if (empty($request['episode_type_2'])) { $request['episode_type_2'] = formatize_videoseed($request['last_episode'], 5); }
            if (empty($request['episode_type_3'])) { $request['episode_type_3'] = formatize_videoseed($request['last_episode'], 6); }
            if (empty($request['episode_type_4'])) { $request['episode_type_4'] = formatize_videoseed($request['last_episode'], 7); }
            if (empty($request['episode_type_5'])) { $request['episode_type_5'] = formatize_videoseed($request['last_episode'], 8); }

            if (empty($request['season_type_1'])) { $request['season_type_1'] = formatize_videoseed($request['last_season'], 1); }
            if (empty($request['season_type_2'])) { $request['season_type_2'] = formatize_videoseed($request['last_season'], 2); }
            if (empty($request['season_type_3'])) { $request['season_type_3'] = formatize_videoseed($request['last_season'], 3); }
            if (empty($request['season_type_4'])) { $request['season_type_4'] = formatize_videoseed($request['last_season'], 9, $plus); }
            if (empty($request['season_type_5'])) { $request['season_type_5'] = formatize_videoseed($request['last_season'], 10, $plus); }
        }
    }
else if (!empty($res['seasons']) && is_array($res['seasons'])) {
        $seasonKeys = array_keys($res['seasons']);
        $lastSeasonKey = max($seasonKeys);
        $lastSeasonData = $res['seasons'][$lastSeasonKey];
        if (empty($request['last_season'])) {
            $request['last_season'] = intval($lastSeasonKey);
        }
        if (empty($request['last_episode'])) {
            $request['last_episode'] = isset($lastSeasonData['total_videos']) ? intval($lastSeasonData['total_videos']) : 0;
        }
        if (empty($request['episode_count'])) {
            $request['episode_count'] = $request['last_episode'];
        }
        if (empty($request['last_translate'])) {
            $request['last_translate'] = trim(@array_shift(explode(',', $res['translation'])));
        }
        $is_serial = true;

        if (isset($lastSeasonData['videos']) && !empty($lastSeasonData['videos'])) {
            $lastEpisodeNum = max(array_keys($lastSeasonData['videos']));
            $lastEpisodeData = $lastSeasonData['videos'][$lastEpisodeNum];

            if (!empty($lastEpisodeData['translation_iframe'])) {
                $translators = array();
                foreach ($lastEpisodeData['translation_iframe'] as $trans) {
                    if (!empty($trans['name'])) {
                        $translators[] = $trans['name'];
                    }
                }
                if (!empty($translators)) {
                    $request['translator'] = implode(', ', $translators);
                }
            }

            if (!empty($lastEpisodeData['subs']) && is_array($lastEpisodeData['subs'])) {
                $request['subs'] = implode(', ', $lastEpisodeData['subs']);
            }
        }

        $episodesCount = 0;
        foreach ($res['seasons'] as $season) {
            if (!empty($season['videos']) && is_array($season['videos'])) {
                $episodesCount += count($season['videos']);
            } else {
                $episodesCount += intval($season['total_videos']);
            }
        }
        if (empty($request['episodes_count'])) {
            $request['episodes_count'] = $episodesCount;
        }

        if (empty($request['season_count'])) {
            $request['season_count'] = intval($lastSeasonKey);
        }
    }
$request['title_ru'] = $res['name'];
    $request['title_en'] = $res['original_name'];

    if (empty($request['year'])) { $request['year'] = $res['year']; }
    if (empty($request['description'])) { $request['description'] = html_entity_decode($res['description'], ENT_HTML5); }
    if (empty($request['countries'])) { $request['countries'] = $res['country']; }
    if (empty($request['genres'])) { $request['genres'] = $res['genre']; }
    if (empty($request['actors'])) {
        $request['actors'] = isset($res['actor']) ? $res['actor'] : (isset($res['actors']) ? $res['actors'] : '');
    }
    if (empty($request['iframe_url'])) { $request['iframe_url'] = $res['iframe']; }
    if (empty($request['directors'])) {
        $request['directors'] = isset($res['director']) ? $res['director'] : (isset($res['directors']) ? $res['directors'] : '');
    }
    if (empty($request['translator'])) { $request['translator'] = $res['translation']; }

    if (empty($request['translator']) && !empty($res['translation_iframe'])) {
        $translators = array();
        foreach ($res['translation_iframe'] as $trans) {
            if (!empty($trans['name'])) {
                $translators[] = $trans['name'];
            }
        }
        if (!empty($translators)) {
            $request['translator'] = implode(', ', $translators);
        }
    }

    if (empty($request['subs']) && !empty($res['subs']) && is_array($res['subs'])) {
        $request['subs'] = implode(', ', $res['subs']);
    }

    if (empty($request['kinopoisk_id'])) { $request['kinopoisk_id'] = $res['id_kp']; }
    if (empty($request['imdb_id'])) { $request['imdb_id'] = $res['id_imdb']; }
    if (empty($request['tmdb_id'])) { $request['tmdb_id'] = $res['id_tmdb']; }
    if (empty($request['time'])) { $request['time'] = $res['time']; }
    if (empty($request['poster'])) { $request['poster'] = ''; }

    if (isset($res['is_hd'])) {
        $request['hd'] = ($res['is_hd'] === "1" || $res['is_hd'] === true) ? 1 : '';
    }
if (empty($request['meta_title'])) { $request['meta_title'] = $res['name']; }
    if (empty($request['meta_keywords'])) { $request['meta_keywords'] = $res['name'].', '.$res['genre']; }

    $genre_lower = mb_strtolower($res['genre'], 'UTF-8');
    if (mb_stripos($genre_lower, 'сериал') !== false) {
        if (mb_stripos($genre_lower, 'мульт') !== false) {
            $video_type = 'мультсериал';
        } elseif (mb_stripos($genre_lower, 'аниме') !== false) {
            $video_type = 'аниме-сериал';
        } else {
            $video_type = 'сериал';
        }
    } else {
        if (mb_stripos($genre_lower, 'мульт') !== false) {
            $video_type = 'мультфильм';
        } elseif (mb_stripos($genre_lower, 'аниме') !== false) {
            $video_type = 'аниме';
        } elseif (mb_stripos($genre_lower, 'тв шоу') !== false) {
            $video_type = 'тв-шоу';
        } else {
            $video_type = 'фильм';
        }
    }
    if (empty($request['video_type'])) { $request['video_type'] = $video_type; }

    if (isset($request['poster']) && !empty($request['poster'])) {
        $res['poster'] = $request['poster'];
    }

    if ($config_mod['upload_poster']) {
        $safeName = function_exists('totranslit')
            ? totranslit($res['name'], true, false)
            : preg_replace('/[^A-Za-z0-9_\-]/', '_', $res['name']);

        $poster_suffix = '';
        if ($season_num > 0) {
            $poster_suffix = '_s' . $season_num;
            if ($episode_num > 0) {
                $poster_suffix .= 'e' . $episode_num;
            }
        }

        $current_time = time();
        $poster_file = $current_time . '_' . $safeName . $poster_suffix;
        $poster = request($res['poster'], ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $poster_file);
        if ($poster) {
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
            $relativePath = str_replace(ROOT_DIR . "/", "", $poster);
            $request['poster'] = '/' . $relativePath;
            $poster = str_replace(ROOT_DIR . "/uploads/posts/", '', $poster);
        }
    } else {
        if (empty($request['poster'])) { $request['poster'] = $res['poster']; }
    }

    if ($request['title_en'] == $request['title_ru']) {
        $request['title_en'] = '';
    }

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
        } else {
            $ex_genres[] = "фильм";
        }
    }
    if (mb_stripos($res['country'], 'россия') === false && mb_stripos($res['country'], 'ссср') === false) {
        $ex_genres[] = "зарубежный";
    }
    $genres = fixGenres(explode(',', $res['genre']));
    $inter = array_merge($ex_genres, $genres, explode(',', $res['country']), array($res['year']));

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
    if (empty($request['category'])) { $request['category'] = $config_mod['category']; }

    if ($is_serial) {
        $plus = intval($config_mod['plus']);
        if (empty($request['episode_plus'])) { $request['episode_plus'] = $request['last_episode'] + $plus; }
        if (empty($request['seasone_plus'])) { $request['seasone_plus'] = $request['last_season'] + $plus; }

        if (empty($request['episode_type_1'])) { $request['episode_type_1'] = formatize_videoseed($request['last_episode'], 4); }
        if (empty($request['episode_type_2'])) { $request['episode_type_2'] = formatize_videoseed($request['last_episode'], 5); }
        if (empty($request['episode_type_3'])) { $request['episode_type_3'] = formatize_videoseed($request['last_episode'], 6); }
        if (empty($request['episode_type_4'])) { $request['episode_type_4'] = formatize_videoseed($request['last_episode'], 7); }
        if (empty($request['episode_type_5'])) { $request['episode_type_5'] = formatize_videoseed($request['last_episode'], 8); }

        if (empty($request['season_type_1'])) { $request['season_type_1'] = formatize_videoseed($request['last_season'], 1); }
        if (empty($request['season_type_2'])) { $request['season_type_2'] = formatize_videoseed($request['last_season'], 2); }
        if (empty($request['season_type_3'])) { $request['season_type_3'] = formatize_videoseed($request['last_season'], 3); }
        if (empty($request['season_type_4'])) { $request['season_type_4'] = formatize_videoseed($request['last_season'], 9, $plus); }
        if (empty($request['season_type_5'])) { $request['season_type_5'] = formatize_videoseed($request['last_season'], 10, $plus); }

        $es_type = [
            'episode_plus','seasone_plus','episode_type_1','episode_type_2','episode_type_3',
            'episode_type_4','episode_type_5','season_type_1','season_type_2','season_type_3',
            'season_type_4','season_type_5'
        ];
    }

    $images_row = $db->super_query("SELECT * FROM " . PREFIX . "_images WHERE news_id='$news_id' AND author='$author'");
    if ($old_poster && preg_match('#/uploads/posts/(\d{4}-\d{2}/[^/]+)#i', $old_poster, $find)) {
        if ($images_row) {
            @unlink(ROOT_DIR.'/uploads/posts/'.$find[1]);
            $new_images = preg_replace('#((^|\|\|\|)?'.$find[1].'($|\|\|\|))#', '', $images_row['images']);
            $new_images = $poster ? ($new_images ? $new_images.'|||'.$poster : $poster) : $new_images;
            $db->query("UPDATE " . PREFIX . "_images SET images='$new_images' WHERE id='{$images_row['id']}'");
        }
    }

    if ($poster && !$images_row) {
        $db->query("INSERT INTO " . PREFIX . "_images (images,news_id,author,date) VALUES('{$poster}', '$news_id', '".$author."', '".time()."')");
    }

    $compile = template($config_mod, $request);

    if (!empty($config_mod['metatitle'])) {
        $compile['meta_title'] = preg_replace('/\s{2,}/', ' ',  $compile['metatitle']);
    }

    unset($compile['api_token'], $compile['allow_year']);
    unset($compile['metatitle'], $compile['lickey'], $compile['api_token']);

    echo json_encode(['ok' => true, 'result' => $compile]);
    exit();
}
if (isset($_POST['q_search'])) {
    check_license_videoseed();

    if ($member_id['user_group'] > 1) {
        die('{"error": "for admin user only"}');
    }

    $q_search = trim($_POST['q_search']);

    if (preg_match('/[^0-9]/', $q_search)) {
        $search_type = 'by_name';
        if ($list_param == 'serial') {
            $response_serial = request($api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&q=' . urlencode($q_search));
            $response_movie  = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&q=' . urlencode($q_search));
            $res_serial = json_decode($response_serial, true);
            if (isset($res_serial['data']) && !is_array($res_serial['data'])) {
                $res_serial['data'] = json_decode($res_serial['data'], true);
            }
            $res_movie  = json_decode($response_movie, true);
            if (isset($res_movie['data']) && !is_array($res_movie['data'])) {
                $res_movie['data'] = json_decode($res_movie['data'], true);
            }
            $combined = [];
            if (!empty($res_serial['data'])) {
                if (is_array($res_serial['data']) && isset($res_serial['data'][0])) {
                    $combined = array_merge($combined, $res_serial['data']);
                } else {
                    $combined[] = $res_serial['data'];
                }
            }
            if (!empty($res_movie['data'])) {
                if (is_array($res_movie['data']) && isset($res_movie['data'][0])) {
                    $combined = array_merge($combined, $res_movie['data']);
                } else {
                    $combined[] = $res_movie['data'];
                }
            }
            $res = ['status' => 'success', 'data' => $combined];
        } else {
            $response = request($api_url_v2 . '?item=' . $list_param . '&token=' . $config_mod['api_token'] . '&q=' . urlencode($q_search));
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
        }
    } else {
        $search_type = 'by_kpid';
        if ($list_param == 'serial') {
            $response = request($api_url_v2 . '?item=serial&token=' . $config_mod['api_token'] . '&kp=' . intval($q_search));
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
            if (empty($res['data'])) {
                $response = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&kp=' . intval($q_search));
                $res = json_decode($response, true);
                if (isset($res['data']) && !is_array($res['data'])) {
                    $res['data'] = json_decode($res['data'], true);
                }
            }
        } else {
            $response = request($api_url_v2 . '?item=movie&token=' . $config_mod['api_token'] . '&kp=' . intval($q_search));
            $res = json_decode($response, true);
            if (isset($res['data']) && !is_array($res['data'])) {
                $res['data'] = json_decode($res['data'], true);
            }
        }
    }
if (empty($res['data'])) {
        die('{"error": "нет результатов"}');
    }
    if ($res['status'] == 'error') {
        die('{"error": "'.$res['error_info'].'"}');
    }

    $dataArr = $res['data'];
    if (!is_array($dataArr) || !isset($dataArr[0])) {
        $dataArr = [$dataArr];
    }

    $data = [];
    foreach ($dataArr as $value) {

        $genre_lower = mb_strtolower($value['genre'], 'UTF-8');
        if (mb_stripos($genre_lower, 'сериал') !== false) {
            if (mb_stripos($genre_lower, 'мульт') !== false) {
                $type = 'мультсериал';
            } elseif (mb_stripos($genre_lower, 'аниме') !== false) {
                $type = 'аниме-сериал';
            } else {
                $type = 'сериал';
            }
        } else {
            if (mb_stripos($genre_lower, 'мульт') !== false) {
                $type = 'мультфильм';
            } elseif (mb_stripos($genre_lower, 'аниме') !== false) {
                $type = 'аниме';
            } elseif (mb_stripos($genre_lower, 'тв шоу') !== false) {
                $type = 'тв-шоу';
            } else {
                $type = 'фильм';
            }
        }

        $last_content_date = !empty($value['last_content_date']) ? $value['last_content_date'] : '';

        $kpValue   = intval($value['id_kp']);
        $safeToken = $db->safesql($value['id']);
        $check = $db->super_query("SELECT COUNT(*) as cnt, id FROM " . PREFIX . "_post
            WHERE xfields LIKE '%kinopoisk_id|{$kpValue}%'
               OR xfields LIKE '%internal_id|{$safeToken}%'");
        $newsId = ($check['cnt'] > 0) ? $check['id'] : null;
        $exists = $newsId ? '<span style="color:red;">(уже есть: <a href="'.$config['http_home_url'].'index.php?newsid='.$newsId.'" target="_blank">'.$newsId.'</a>)</span>' : '';

        $src = $value['poster'] ? $value['poster'] : 'data:image/gif;base64,R0lGODlhAQABAIAAAAUEBAAAACwAAAAAAQABAAACAkQBADs=';

        $video_info_line = '<b>Тип:</b> '.$type.' | <b>Год:</b> '.$value['year'].' | <b>Страна:</b> '.$value['country'].' | <b>Жанр:</b> '.$value['genre'].' | <b>ID:</b> '.$value['id'];

        $item_html = '<div class="videoseed_item" data-id="'.$value['id_kp'].'" data-internal="'.$value['id'].'" data-video_type="'.$type.'">
                <div class="aone">
                    <img src="'.$src.'">
                </div>
                <div class="atwo">
                    <div class="kp-id"><b>КП:</b> '.$value['id_kp'].' '.$exists.'</div>'.
                    ($newsId ? '<div class="news-link"><a href="'.$config['http_home_url'].'index.php?newsid='.$newsId.'" target="_blank">Ссылка на новость</a></div>' : '').
                    '<div class="title">'.$value['name'].'</div>
                    <div class="title_origin">'.$value['original_name'].'</div>
                    <div class="video_info_line">'.$video_info_line.'</div>'.
                    ($last_content_date ? '<div class="last_content_date"><b>Дата обновления в базе:</b> '.$last_content_date.'</div>' : '');

        if (isset($value['seasons']) && !empty($value['seasons']) && ($type == 'сериал' || $type == 'мультсериал' || $type == 'аниме-сериал')) {
            $item_html .= '<div class="seasons-spoiler">
                        <div class="seasons-spoiler-header">Показать все сезоны</div>
                        <div class="seasons-spoiler-content" style="display:none;">';

            foreach ($value['seasons'] as $season_num => $season) {
                $season_time = isset($season['time']) ? $season['time'] : '';
                $season_last_content_date = isset($season['last_content_date']) ? $season['last_content_date'] : '';

                $item_html .= '<div class="season-item" data-id="'.$value['id_kp'].'" data-internal="'.$value['id'].'" data-season="'.$season_num.'" data-poster="'.$season['poster'].'" data-iframe="'.$season['iframe'].'" data-time="'.$season_time.'">
                            <div class="season-header">
                                <div class="season-header-info">
                                    <span class="season-title">Сезон '.$season_num.'</span>
                                    <span class="season-episodes">('.$season['total_videos'].' серий)</span>
                                </div>
                                <button class="parse-season-btn">Парсить сезон</button>
                            </div>
                            <div class="season-content">
                                <div class="season-poster">
                                    <img src="'.$season['poster'].'" alt="Постер сезона '.$season_num.'" />
                                </div>
                                <div class="season-info">
                                    <div class="season-meta">';

                if (!empty($season_time)) {
                    $item_html .= '<div class="season-time"><b>Продолжительность:</b> '.$season_time.'</div>';
                }
                if (!empty($season_last_content_date)) {
                    $item_html .= '<div class="season-last-content-date"><b>Обновлено:</b> '.$season_last_content_date.'</div>';
                }

                $item_html .= '</div></div>
                            </div>';
if (isset($season['videos']) && !empty($season['videos'])) {
                    $item_html .= '<div class="episodes-list">';
                    foreach ($season['videos'] as $episode_num => $episode) {
                        $episode_time = isset($episode['time']) ? $episode['time'] : '';
                        $episode_added_date = isset($episode['added_date']) ? $episode['added_date'] : '';
                        $episode_translation = isset($episode['translation']) ? $episode['translation'] : '';
                        $episode_is_hd = isset($episode['is_hd']) ? $episode['is_hd'] : '';
                        $episode_dimensions = isset($episode['dimensions']) ? $episode['dimensions'] : '';
                        $episode_subs = isset($episode['subs']) ? $episode['subs'] : array();
                        $episode_translation_iframe = isset($episode['translation_iframe']) ? $episode['translation_iframe'] : array();

                        $hd_badge = '<span class="hd-badge ' . (($episode_is_hd === "1" || $episode_is_hd === 1 || $episode_is_hd === true) ? 'yes' : 'no') . '">' . (($episode_is_hd === "1" || $episode_is_hd === 1 || $episode_is_hd === true) ? 'HD' : 'HD') . '</span>';

                        $item_html .= '<div class="episode-item" data-id="'.$value['id_kp'].'" data-internal="'.$value['id'].'" data-season="'.$season_num.'" data-episode="'.$episode_num.'" data-poster="'.$season['poster'].'" data-iframe="'.$episode['iframe'].'" data-translation="'.$episode['translation'].'" data-time="'.$episode['time'].'">
                                    <div class="episode-header">
                                        <span class="episode-title">'.$episode['name'].'</span>
                                        <button class="parse-episode-btn">Парсить серию</button>
                                    </div>
                                    <div class="episode-meta">
                                        <div class="episode-details">';

                        $item_html .= '<div>'.$hd_badge.'</div>';

                        if (!empty($episode_time)) {
                            $item_html .= '<div><b>Время:</b> '.$episode_time.'</div>';
                        }
                        if (!empty($episode_added_date)) {
                            $item_html .= '<div><b>Добавлено:</b> '.$episode_added_date.'</div>';
                        }
                        if (!empty($episode_translation)) {
                            $item_html .= '<div><b>Перевод:</b> '.$episode_translation.'</div>';
                        }
                        if (!empty($episode_dimensions)) {
                            $item_html .= '<div><b>Разрешение:</b> '.$episode_dimensions.'</div>';
                        }

                        if (!empty($episode_subs)) {
                            $item_html .= '<div><b>Субтитры:</b> '.implode(', ', $episode_subs).'</div>';
                        }

                        if (!empty($episode_translation_iframe)) {
                            $item_html .= '<div class="translation-iframes"><b>Дополнительные озвучки:</b>';
                            foreach ($episode_translation_iframe as $trans_id => $trans) {
                                $item_html .= '<div class="translation-item">'.$trans['name'].'</div>';
                            }
                            $item_html .= '</div>';
                        }

                        $item_html .= '</div></div>
                                  </div>';
                    }
                    $item_html .= '</div>';
                }

                $item_html .= '</div>';
            }

            $item_html .= '</div></div>';
        }

        $item_html .= '</div></div>';

        $data[] = $item_html;
    }

    echo json_encode(["ok" => true, "result" => implode("\n", $data)]);
    exit();
}
?>
<script type="text/javascript">
$(function(){
    var currentList = 'movie';
    var regexp = /id=(\d+)/;
    var href = window.location.href;
    var news_id = regexp.test(href) ? href.match(regexp)[1] : 0;
    var author = $("input[name='old_author']").val();
    var iframe_xf = '<?php echo $iframe_xf; ?>';

    $('#related_news').before('<div id="parser_btns_videoseed"></div>');
    $('#parser_btns_videoseed').append('<button id="parse_serial_videoseed" class="btn btn-green btn-sm btn-raised legitRipple bg-info-800">Поиск по базе Videoseed</button>&nbsp;');

    $('#xf_' + iframe_xf).after('<br><button id="upd_player" type="button" class="upd-iframe-videoseed btn bg-slate-600 btn-sm btn-raised position-left legitRipple">Обновить плеер</button>');

    $(document).on("click", "#parse_serial_videoseed", function(){
        currentList = 'serial';
        var btn = $(this);
        btn.attr("disabled", "disabled").text('Ждем...');
        var q_search = $('#title').val();
        $.post("?mod=videoseed", {q_search: q_search, list: 'serial', news_id: news_id, author: author}, function(data){
            if(data.error) {
                Growl.info({ title: 'Информация', text: data.error });
            }
            if(data.ok){
                $("#videoseed_results").remove();
                $("body").append("<div id='videoseed_results' title='Результаты поиска' style='display:none'>"+data.result+"</div>");
                $("#videoseed_results").dialog({
                    autoOpen: 1,
                    width: 900,
                    height: 700,
                    resizable: true,
                    buttons: { "Закрыть": function() { $(this).dialog("close"); } }
                });

                $(".seasons-spoiler-header").off("click").on("click", function(){
                    $(this).next('.seasons-spoiler-content').slideToggle();
                });
            }
            btn.removeAttr("disabled").text('Поиск по базе Videoseed');
        },"json");
        return false;
    });

    $(document).on("click", ".videoseed_item", function(e){
        if($(e.target).is('button') || $(e.target).closest('.seasons-spoiler').length || $(e.target).closest('.episode-meta').length || $(e.target).hasClass('episode-title')) {
            return;
        }

        $("#videoseed_results").remove();
        var t = $(this),
            id_kp = t.data('id'),
            internal_id = t.data('internal') || 0,
            name = t.find('.title').text(),
            poster = $('[name="xfield[poster]"]').val() || '';

        parseItem(id_kp, internal_id, name, poster);
    });

    function parseItem(id_kp, internal_id, name, poster, season, episode, season_poster, episode_iframe, episode_translation, episode_time) {
        $.post("?mod=videoseed", {
            action: 'parse',
            id_kp: id_kp,
            internal_id: internal_id,
            name: name,
            news_id: news_id,
            author: author,
            poster: poster,
            list: currentList,
            season: season || 0,
            episode: episode || 0,
            season_poster: season_poster || '',
            episode_iframe: episode_iframe || '',
            episode_translation: episode_translation || '',
            episode_time: episode_time || ''
        }, function(data){
            if(data.error) {
                Growl.info({ title: 'Информация', text: data.error });
            }
            if(data.result){
                $.each(data.result, function(key, val) {
                    var $field = $('[name="'+key+'"]');
                    if(key === "title") {
                        $field.val(val);
                    } else if(!$field.val()){
                        $field.val(val);
                    }
                    if($.inArray(key, ['tags', 'keywords']) > -1){
                        $field.tokenfield('setTokens', val);
                    }
                    if($('#'+key).attr('data-rel')=='links'){
                        $('#'+key).tokenfield('setTokens', val);
                    }
                    if (key == "short_story" || key == "full_story") {
                        var updated = false;
                        if (typeof tinymce !== 'undefined' && tinymce.get(key)) {
                            if(!tinymce.get(key).getContent()){
                                tinymce.get(key).setContent(val);
                                updated = true;
                            }
                        }
                        if (typeof $.fn.froalaEditor != 'undefined') {
                            if(!$('#'+key).froalaEditor('html.get')){
                                $('#'+key).froalaEditor('html.set', val);
                                updated = true;
                            }
                        }
                        if (!updated && !$field.val()) {
                            $field.val(val);
                        }
                    }
                });
                $.each(data.result['xfields'], function(key, val) {
                    var $xf = $('#xf_'+key);
                    if($xf.attr('data-rel')=='links'){
                        if(!$xf.val()){
                            $xf.tokenfield('setTokens', val);
                        }
                    } else {
                        if(!$xf.val()){
                            $xf.val(val);
                        }
                    }
                });

                if($('#category').val() == null || $('#category').val().length === 0){
                    var cats = data.result['category'].split(',');
                    var opt = $('#category option');
                    opt.each(function(){ $(this).removeAttr('selected'); });
                    for (var i = 0; i < cats.length; i++) {
                        opt.each(function(){
                            var o = $(this).val();
                            if ($.trim(o) == $.trim(cats[i])) {
                                $(this).prop("selected", true);
                            }
                        });
                    }
                    $('#category').trigger("chosen:updated");
                }
                if($('[name="meta_title"]').length){
                    $('[name="meta_title"]').val(data.result['meta_title']);
                }
                if($('[name="meta_keywords"]').length && !$('[name="meta_keywords"]').val()){
                    $('[name="meta_keywords"]').val(data.result['meta_keywords']);
                }

                if (season > 0) {
                    if (episode > 0) {
                        Growl.success({ title: 'Успешно', text: 'Серия ' + season + 'x' + episode + ' добавлена!' });
                    } else {
                        Growl.success({ title: 'Успешно', text: 'Сезон ' + season + ' добавлен!' });
                    }
                } else {
                    Growl.success({ title: 'Успешно', text: 'Контент добавлен!' });
                }
            }
        },"json");
    }

    $(document).on("click", ".parse-season-btn", function(e){
        e.stopPropagation();
        var seasonItem = $(this).closest('.season-item');
        var id_kp = seasonItem.data('id');
        var internal_id = seasonItem.data('internal');
        var season = seasonItem.data('season');
        var poster = seasonItem.data('poster');
        var iframe = seasonItem.data('iframe') || '';
        var time = seasonItem.data('time') || '';
        var name = seasonItem.closest('.videoseed_item').find('.title').text();
        var old_poster = $('[name="xfield[poster]"]').val() || '';

        parseItem(id_kp, internal_id, name, old_poster, season, 0, poster, iframe, '', time);
        $("#videoseed_results").remove();
    });

    $(document).on("click", ".parse-episode-btn", function(e){
        e.stopPropagation();
        var episodeItem = $(this).closest('.episode-item');
        var id_kp = episodeItem.data('id');
        var internal_id = episodeItem.data('internal');
        var season = episodeItem.data('season');
        var episode = episodeItem.data('episode');
        var poster = episodeItem.data('poster');
        var iframe = episodeItem.data('iframe');
        var translation = episodeItem.data('translation');
        var time = episodeItem.data('time');
        var name = episodeItem.closest('.videoseed_item').find('.title').text();
        var old_poster = $('[name="xfield[poster]"]').val() || '';

        parseItem(id_kp, internal_id, name, old_poster, season, episode, poster, iframe, translation, time);
        $("#videoseed_results").remove();
    });

    $(document).on("click", "#upd_player", function(){
        var id_kp = $('#xf_kinopoisk_id').val();
        var internal_id = $('#xf_internal_id').length ? $('#xf_internal_id').val() : 0;
        if (!id_kp) {
            Growl.error({ title: 'Error', text: 'Нужен kinopoisk id' });
            return;
        }
        var btn = $(this);
        btn.attr("disabled", "disabled").text('Ждем...');
        $.post('?mod=videoseed', {action:'update', type: 'iframe', id_kp: id_kp, internal_id: internal_id, list: currentList}, function(d){
            if (d.ok) {
                btn.parent().find('input').val(d.ok);
                Growl.success({ title: 'Успешно', text: 'Плеер обновлен!' });
            } else {
                Growl.error({ title: 'Error', text: d.error });
            }
            btn.removeAttr("disabled").text('Обновить плеер');
        }, 'json');
    });
});
</script>

<style>
.atwo {
    padding-left: 15px;
    flex-grow: 1;
    position: relative;
}
.title_origin {
    font-size: 14px;
    color: #7c7f8a;
    margin-bottom: 5px;
}
.videoseed_item .kp-id {
    font-size: 13px;
    margin-bottom: 5px;
    display: block;
    color: cadetblue;
}
#videoseed_results {
    counter-reset: li;
}
.videoseed_item {
    display: flex;
    cursor: pointer;
    font-size: 15px;
    margin-bottom: 10px;
    text-overflow: ellipsis;
    overflow: hidden;
    white-space: nowrap;
    background: #f7f7f7;
    padding: 12px 10px;
    border-radius: 5px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.videoseed_item:hover {
    background: #f0f0f0;
}
.videoseed_item img {
    width: 100px;
    height: 150px;
    object-fit: cover;
    border-radius: 3px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}
.videoseed_item:before {
    content: counter(li);
    display: inline-block;
    height: 28px;
    width: 28px;
    border: 3px solid #4CAF50;
    margin-right: 8px;
    counter-increment: li;
    text-align: center;
    border-radius: 20px;
    line-height: 1.7;
    font-size: 12px;
}
.video_info {
    margin-top: 8px;
    font-size: 14px;
    color: #555;
    white-space: normal;
    line-height: 1.4;
}
.video_info_line {
    border-radius: 3px;
    margin-bottom: 6px;
    white-space: normal;
    width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
}
.news-link {
    margin-top: 5px;
    font-size: 12px;
}
.news-link a {
    color: #ff0000;
    text-decoration: none;
}
.news-link a:hover {
    text-decoration: underline;
}
.last_content_date {
    margin-top: 5px;
    font-size: 12px;
    color: #999;
}

.seasons-spoiler {
    margin-top: 15px;
    border-top: 1px dashed #ccc;
    padding-top: 8px;
}
.seasons-spoiler-header {
    cursor: pointer;
    padding: 8px;
    background: #e7f7e7;
    border-radius: 3px;
    font-weight: bold;
    text-align: center;
    color: #2a6a2a;
    font-size: 14px;
}
.seasons-spoiler-header:hover {
    background: #d0f0d0;
}
.seasons-spoiler-content {
    padding: 15px 0;
    max-height: 400px;
    overflow-y: auto;
}
.season-item {
    border: 1px solid #e0e0e0;
    margin-bottom: 15px;
    border-radius: 5px;
    background: #f9f9f9;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    overflow: hidden;
}
.season-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background: #e0e9f5;
    border-radius: 5px 5px 0 0;
}
.season-header-info {
    display: flex;
    flex-direction: column;
}
.season-title {
    font-weight: bold;
    font-size: 16px;
}
.season-episodes {
    margin-top: 3px;
    color: #666;
    font-size: 13px;
}
.season-content {
    display: flex;
    padding: 15px;
}
.season-poster {
    flex: 0 0 120px;
    margin-right: 20px;
}
.season-poster img {
    width: 120px;
    height: 180px;
    object-fit: cover;
    border-radius: 4px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}
.season-info {
    flex: 1;
}
.episodes-list {
    padding: 5px 15px 15px;
    max-height: 400px;
    overflow-y: auto;
    border-top: 1px solid #e5e5e5;
}
.episode-item {
    background: #f3f3f3;
    border-radius: 4px;
    padding: 10px 15px;
    margin-bottom: 10px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.episode-item:hover {
    background: #f0f0f0;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
.episode-item:last-child {
    margin-bottom: 0;
}
.episode-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.episode-title {
    flex-grow: 1;
    color: #333;
    font-weight: 500;
    font-size: 15px;
    margin-right: 10px;
}
.parse-season-btn, .parse-episode-btn {
    background: #4CAF50;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 13px;
    transition: background 0.2s;
}
.parse-season-btn:hover, .parse-episode-btn:hover {
    background: #45a049;
}

.season-meta {
    padding: 10px 15px;
    font-size: 14px;
    color: #555;
    background: #f5f5f5;
    line-height: 1.5;
    margin-bottom: 10px;
    border-radius: 4px;
}
.season-time, .season-last-content-date {
    margin-bottom: 5px;
}
.episode-meta {
    padding: 10px 15px;
    font-size: 13px;
    background: #f9f9f9;
    border-radius: 4px;
    color: #555;
}
.episode-details {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.episode-details > div {
    background: #eaeaea;
    border-radius: 4px;
    padding: 5px 10px;
}
.translation-iframes {
    width: 100%;
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px dashed #ddd;
}
.translation-item {
    display: inline-block;
    padding: 4px 10px;
    margin: 5px 5px 0 0;
    background: #e7f0f7;
    border-radius: 4px;
    font-size: 12px;
}
.hd-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 3px;
    font-weight: bold;
    font-size: 11px;
    text-transform: uppercase;
}
.hd-badge.yes {
    background: #4CAF50;
    color: white;
}
.hd-badge.no {
    background: #f44336;
    color: white;
}
</style>
