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

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/alloha.func.php');

$config_mod = unserialize( file_get_contents( ENGINE_DIR . '/data/alloha.config' ) );
if ( !$config_mod ) $config_mod = array(); 

$flip_config = array_flip($config_mod['xfields']);

$iframe_xf  = $flip_config['{iframe_url}'];
$trailer_xf = $flip_config['{trailer}'];
$adv_xf     = $flip_config['{adv}'];
$lgbt_xf    = $flip_config['{lgbt}'];
$uhd_xf     = $flip_config['{uhd}'];
$poster_xf  = $flip_config['{poster}'];

function is_image_field($field_name) {
    global $xfields;
    
    if (!$field_name) return false;
    
    if (!isset($xfields)) {
        $xfields = xfieldsload();
    }
    
    foreach ($xfields as $xfield) {
        if ($xfield[0] == $field_name && ($xfield[3] == 'image' || $xfield[3] == 'imagegalery')) {
            return true;
        }
    }
    
    return false;
}

if (isset($_POST['q_search']) ) {

    check_license_alloha();

    if ($member_id['user_group']>1) {
        die('{"error": "for admin user only"}');
    }

    $q_search = trim($_POST['q_search']);
    
    $in_trailer = 0;
    if(trim($_POST['trailer'])==1) $in_trailer = 1;
    
    if (preg_match('/[^0-9]/', $q_search)) {
        $search_type = 'by_name';
        if($in_trailer){
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&list&trailer&name='.urlencode($q_search));
        } else {
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&list&name='.urlencode($q_search));
        }
    } else {
        $search_type = 'by_kpid';
        if($in_trailer){
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&trailer&kp='.intval($q_search));
        } else {
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.intval($q_search));
        }
    }

    $res = json_decode($res, true);

    if(empty($res['data'])) die('{"error": "нет результатов"}');

    if($res['status']=='error') die('{"error": "'.$res['error_info'].'"}');

    if ($search_type=='by_kpid') {
        $res['data'] = [$res['data']];
    }

    foreach ($res['data'] as $value) {
        if ($config_mod['alt_kp_poster'] == "1") {
            $src = 'https://st.kp.yandex.net/images/film_iphone/iphone360_' . $value['id_kp'] . '.jpg';
        } else {
            $src = $value['poster'] ? $value['poster'] : 'data:image/gif;base64,R0lGODlhAQABAIAAAAUEBAAAACwAAAAAAQABAAACAkQBADs=';
        }
        $uhd = ! empty($value['uhd']) ? 'Да' : 'Нет';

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

$kpValue   = intval($value['id_kp']);
$safeToken = $db->safesql($value['token_movie']);
$check = $db->super_query("SELECT COUNT(*) as cnt, id FROM " . PREFIX . "_post 
    WHERE xfields LIKE '%kinopoisk_id|{$kpValue}%' 
       OR xfields LIKE '%token_movie|{$safeToken}%'");

$newsId = $check['cnt'] > 0 ? $check['id'] : null;
$exists = $newsId ? '<span style="color:red;">(уже есть: <a href="' . $config['http_home_url'] . 'index.php?newsid=' . $newsId . '" target="_blank">' . $newsId . '</a>)</span>' : '';


$data[] = 
    '<div class="alloha_item" data-id="' . $value['id_kp'] . '" data-trailer="' . $in_trailer . '">
        <div class="aone"><img src="' . $src . '"></div>
        <div class="atwo">
            <div class="kp-id" title="kinopoisk id">
                <b>КП: </b>' . $value['id_kp'] . ' ' . $exists . '
            </div>' .
            ($newsId ? '<div class="news-link"><a href="' . $config['http_home_url'] . 'index.php?newsid=' . $newsId . '" target="_blank">Ссылка на новость</a></div>' : '') . 
        '<div class="title" title="Жми чтобы спарсить">' . $value['name'] . '</div>
            <div class="title_origin">' . $value['original_name'] . '</div>
            <div class="video_info">
                <b>Тип:</b> ' . $type . '<br>
                <b>Год:</b> ' . $value['year'] . '<br>
                <b>Страна:</b> ' . $value['country'] . '<br>
                <b>Жанр:</b> ' . $value['genre'] . '
            </div>
            <div class="is_uhd"><b>UHD:</b> ' . $uhd . '</div>
        </div>
    </div>';

    }

    echo json_encode(["ok" => true, "result" => implode("\n", $data)]);

    exit();

}

if ($_POST['action']=='update') {

    check_license_alloha();
    
    $reqUrl = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.intval($_POST['id_kp']);
    
    $type = $_POST['type'];
    
    if($type=='trailer') {
        $reqUrl = 'https://api.apbugall.org/?token='.$config_mod['api_token'].'&trailer&kp='.intval($_POST['id_kp']);
    }
    
    $res = request($reqUrl);
    $res = json_decode($res, true);
    
    if(!count($res['data'])) die('{"error": "нет результатов"}');

    if ($type=='iframe' and $res['data']['iframe']) {
        die('{"ok": "'.$res['data']['iframe'].'"}'); 
    } elseif ($type=='trailer' and $res['data']['iframe']) {
        die('{"ok": "'.$res['data']['iframe'].'"}');    
    } else {
        die('{"error": "нет iframe"}');
    }
}

if ($_POST['action']=='parse') {

    check_license_alloha();
    
    $in_trailer = 0;
    if($_POST['trailer']==1) $in_trailer = 1;
    if (!empty($_POST['id_kp'])) {
        
        if($in_trailer){ 
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&trailer&kp='.intval($_POST['id_kp']));
        }
        else{
            $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&kp='.intval($_POST['id_kp']));
        }       
    } else {
        $res = request('https://api.apbugall.org/?token='.$config_mod['api_token'].'&name='.urlencode($_POST['name']));
    }

    $res = json_decode($res, true);
   
    if(!count($res['data'])) die('{"error": "нет результатов2 - '.$kl.' трейлер - '.$_POST['id_kp'].'"}');

    if($res['status']=='error') die('{"error": "'.$res['error_info'].'"}');

    $res = $res['data'];

    $res['country'] = str_replace(', ', ',', $res['country']);  
    $res['genre']   = str_replace(', ', ',', $res['genre']);  

    if( ($premiere = strtotime($res['premiere']))!==false && $res['premiere'] ){
        $res['premiere'] = date('j', $premiere).' '.$langdate[date('F', $premiere)].' '.date('Y', $premiere);
    }
    if( ($premiere_ru = strtotime($res['premiere_ru']))!==false && $res['premiere_ru'] ){
        $res['premiere_ru'] = date('j', $premiere_ru).' '.$langdate[date('F', $premiere_ru)].' '.date('Y', $premiere_ru);
    }

    $request = [];

    $is_serial = false;

    $news_id = intval($_POST['news_id']);
    $author  = isset($_POST['author']) ? $_POST['author'] : $member_id['name'];
    $author  = $db->safesql($author);

    $old_poster = !empty($_POST['poster']) ? $_POST['poster'] : '';

    $news_id && alloha_mass_series($news_id, $res);

    if($res['seasons_count']){
        $request['last_season']    = $res['seasons_count'];
        $request['last_episode']   = $res['last_episode'];

        $episodes = (!empty($res['seasons']) && is_array($res['seasons'])) ? array_shift($res['seasons']) : [];
        $episodes = (!empty($episodes['episodes']) && is_array($episodes['episodes'])) ? count($episodes['episodes']) : 0;
        $request['episode_count']  = $episodes;
        $request['last_translate'] = trim( @array_shift(explode(',', $res['translation'])) );
        $is_serial = true;
    }

    $ex_genres = array();

    if ($res['category']=='2' && mb_stripos($res['genre'], 'мультфильм')===false) {
        $ex_genres[] = "сериал"; 
        $request['video_type'] = 'сериал';
        if (!$config_mod['add_serial']) {
            die('{"error": "not allowed serial"}');
        }
    }

    if ($res['category']=='1' && mb_stripos($res['genre'], 'мультфильм')===false) {
        $ex_genres[] = "фильм"; 
        $request['video_type'] = 'фильм';
        if (!$config_mod['add_film']) {
            die('{"error": "not allowed film"}');
        }
    }

    if ($res['category']=='5') {
        $ex_genres[] = "тв шоу"; 
        $request['video_type'] = 'тв шоу';
    }

    if (mb_stripos($res['genre'], 'мультфильм')!==false) {
        if ($is_serial) {
            $request['video_type'] = "мультсериал";
            $ex_genres[] = "мультсериал";

            if (!$config_mod['add_multserial'] && !$config_mod['add_animeserial']) {
                die('{"error": "not allowed multserial"}');
            }
        } else {
            $request['video_type'] = 'мультфильм';
            $ex_genres[] = "мультфильм";

            if (!$config_mod['add_multfilm'] && !$config_mod['add_anime']) {
                die('{"error": "not allowed multfilm"}');
            }
        }
    }

    $country_lower = mb_strtolower($res['country'], 'UTF-8');
    if (mb_stripos($country_lower, 'россия')===false && mb_stripos($country_lower, 'ссср')===false && mb_stripos($country_lower, 'россия,')===false && mb_stripos($country_lower, ',россия')===false) {
        $ex_genres[] = "зарубежный";
    }

    if ($res['uhd'] === true) {
        $ex_genres[] = '4K';
    }

    if ($res['category']=='4') {
        $ex_genres[] = "аниме сериал"; 
        $request['video_type'] = 'аниме сериал';
    }

    if ($res['category']=='3') {
        $ex_genres[] = "аниме"; 
        $request['video_type'] = 'аниме';
    }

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

    $cats = array();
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

    $config_mod['category'] = implode(",", $cats);

    $request['title_ru']      = $res['name'];
    $request['title_en']      = $res['original_name'];
    $request['title_alt']     = $res['alternative_name'];
    $request['token_movie']   = $res['token_movie'];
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
    $request['adv']  = !empty($res['adv'])  ? 1 : '';
    $request['lgbt'] = !empty($res['lgbt']) ? 1 : '';

    if($request['title_en']==$request['title_ru']) $request['title_en']='';

if ($config_mod['upload_poster']) {
    $poster_file = $res['id_kp'].'_'.time();
    
    if ($config_mod['alt_kp_poster'] == "1") {
        $kp_poster_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_'.$res['id_kp'].'.jpg';
        $headers = get_headers($kp_poster_url, 1);
        $final_url = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
        if (!$final_url) $final_url = $kp_poster_url;
        if (strpos($final_url, 'no-poster.gif') === false) {
            $poster = request($kp_poster_url, ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX.'/' .$poster_file);
            $request['poster'] = $kp_poster_url;
        }
    } else {
        $poster = request($res['poster'], ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX.'/' .$poster_file);
    }
    
    if($poster) {
        if ($config_mod['poster_size']) {
            $t_seite = intval($config['t_seite']);
            $t_size = $config_mod['poster_size'];
            
            $thumb = new thumbnail($poster);
            
            if($thumb->size_auto($t_size, $t_seite)) {
                if (defined('DLE15')) {
                    $newFile = $thumb->save(str_replace(ROOT_DIR."/uploads/" , '', $poster));
                    $poster = ROOT_DIR . "/uploads/posts/" . FOLDER_PREFIX . '/' . $newFile;
                } else {
                    $thumb->jpeg_quality($config['jpeg_quality']);
                    $thumb->save($poster);
                }
                
                if('webp' == $thumb->format) {
                    $oldFile = $thumb->getFile();
                    if(file_exists($poster) && is_file($oldFile) && file_exists($oldFile)) {
                        @unlink($oldFile);
                    }
                }
                
                @chmod($poster, 0666);
            }
        }
        
        $request['poster'] = str_replace(ROOT_DIR.'/' , $config['http_home_url'], $poster);
        $poster = str_replace(ROOT_DIR."/uploads/posts/" , '', $poster);
    }
} else {
    if ($config_mod['alt_kp_poster'] == "1") {
        $kp_poster_url = 'https://st.kp.yandex.net/images/film_iphone/iphone360_'.$res['id_kp'].'.jpg';
        $headers = @get_headers($kp_poster_url, 1);
        $final_url = is_array($headers['Location'] ?? '') ? end($headers['Location']) : ($headers['Location'] ?? '');
        if (!$final_url) $final_url = $kp_poster_url;
        if (strpos($final_url, 'no-poster.gif') === false) {
            $request['poster'] = $kp_poster_url;
        } else {
            $request['poster'] = '';
        }
    } else {
        $request['poster'] = $res['poster'];
    }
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
    $request['season_type_4'] = formatize_alloha($res['seasons_count'], 9, $plus);
    $request['season_type_5'] = formatize_alloha($res['seasons_count'], 10, $plus);

    $request['uhd'] = !empty($res['uhd']) ? 1 : '';
  
    $es_type = [
        'episode_plus','seasone_plus','episode_type_1','episode_type_2','episode_type_3',
        'episode_type_4','episode_type_5','season_type_1','season_type_2','season_type_3',
        'season_type_4','season_type_5'
    ];

    foreach ($es_type as $value) {
        if (!$is_serial){
            $request[$value] = '';
        }
    }

    $images_row = $db->super_query("SELECT * FROM " . PREFIX . "_images WHERE news_id='$news_id' AND author='$author'");
    
    if (isset($poster_path) && $poster_path) {
        if ($old_poster && preg_match('#/uploads/posts/(\d{4}-\d{2}/[^/]+)#i', $old_poster, $find)) {
            if ($images_row) {
                @unlink(ROOT_DIR.'/uploads/posts/'.$find[1]);
                $new_images = preg_replace('#((^|\|\|\|)?'.$find[1].'($|\|\|\|))#', '', $images_row['images']);
                $new_images = $poster_path ? ($new_images ? $new_images.'|||'.$poster_path : $poster_path) : $new_images;
                $db->query("UPDATE " . PREFIX . "_images SET images='$new_images' WHERE id='{$images_row['id']}'");
            }
        } elseif (!$images_row) {
            $db->query("INSERT INTO " . PREFIX . "_images (images,news_id,author,date) VALUES('{$poster_path}','{$news_id}','{$author}','{$_TIME}')");
        } elseif ($images_row && !empty($poster_path)) {
            $new_images = $images_row['images'] ? $images_row['images'].'|||'.$poster_path : $poster_path;
            $db->query("UPDATE " . PREFIX . "_images SET images='$new_images' WHERE id='{$images_row['id']}'");
        }
    }

    if ($is_image_poster_field && isset($poster_path) && !empty($poster_path)) {
        $file_info = pathinfo($poster_path);
        $info = $file_info['basename'];
        $md5 = md5($poster_path);
        $md5field = md5($poster_xf);
        
        $request['xfields'][$poster_xf.'_xf'] = <<<HTML
<div id="xf_{$md5}" data-id="{$poster_path}" data-alt="" class="uploadedfile"><div class="info">{$info}</div><div class="uploadimage"><img style="width:auto;height:auto;max-width:100px;max-height:90px;" src="/uploads/posts/{$poster_path}"></div><div class="info"><a href="#" onclick="xfaddalt('{$md5}', '{$poster_xf}');return false;">Описание</a><br><a href="#" onclick="xfimagedelete('{$poster_xf}','{$poster_path}', '{$md5}');return false;">Удалить</a></div></div>
HTML;
    }

    $compile = template($config_mod, $request);

    if (!empty($config_mod['metatitle'])) {
        $compile['meta_title'] = preg_replace('/\s{2,}/', ' ',  $compile['metatitle']);
    }
  
    unset($compile['api_token'], $compile['allow_year']);
    unset($compile['metatitle'], $compile['lickey'],$compile['api_token']);

    echo json_encode(['ok' => true, 'result' => $compile]);

    exit();
}

?>
<script type="text/javascript">
$(function(){
    var regexp = /id=(\d+)/;
    var href = window.location.href;
    var news_id = regexp.test(href) ? href.match(regexp)[1] : 0;
    var author = $("input[name='old_author']").val();
    var adv_xf = '<?php echo $adv_xf; ?>';
    var lgbt_xf = '<?php echo $lgbt_xf; ?>';
    var uhd_xf = '<?php echo $uhd_xf; ?>';
    var iframe_xf = '<?php echo $iframe_xf; ?>';
    var trailer_xf = '<?php echo $trailer_xf; ?>';
    var poster_xf = '<?php echo $poster_xf; ?>';
    var trailer_humb = 0;
    $('#related_news').before('<div id="parser_btns"></div>');
    $('#parser_btns').append('<button id="parse_start" class="btn btn-green btn-sm btn-raised legitRipple bg-info-800">Искать в базе alloha</button>&nbsp;');
    $('#parser_btns').append('<button id="parse_trailer" class="btn btn-green btn-sm btn-raised legitRipple bg-info-800">Искать трейлеры</button>&nbsp;');
    $('#xf_'+iframe_xf).after('<br><button data-type="iframe" type="button" class="upd-iframe btn bg-slate-600 btn-sm btn-raised position-left legitRipple">Обновить плеер alloha</button>');
    $('#xf_'+trailer_xf).after('<br><button data-type="trailer" type="button" class="upd-iframe btn bg-slate-600 btn-sm btn-raised position-left legitRipple">Обновить трейлер alloha</button>');
   
   //Humbert
   $(document).on("click", "#parse_trailer", function(){
        trailer_humb = 1;
        var btn = $(this);
        btn.attr("disabled", "disabled").text('Ждем...');
        var q_search = $('#title').val();
        $.post("?mod=alloha", {trailer:1, q_search:q_search, news_id:news_id, author:author}, function(data){
            if(data.error) {
                Growl.info({
                    title: 'Информация по трейлерам',
                    text: data.error
                });
            }
            if(data.ok){
                $("#alloha_results").remove();
                $("body").append("<div id='alloha_results' title='Результаты поиска по трейлерам' style='display:none'>"+data.result+"</div>");
                var b = {};
                b["Закрыть"] = function() {
                    $(this).dialog("close")
                };
                $("#alloha_results").dialog({
                    autoOpen: 1,
                    width: 600,
                    height: 400,
                    resizable: false,
                    buttons: b
                });                
            }
            btn.removeAttr("disabled").text('Искать трейлеры');
        },"json");
        return false;
    });
    
    $(document).on("click", "#parse_start", function(){
        var btn = $(this);
        trailer_humb = 0;
        btn.attr("disabled", "disabled").text('Ждем...');
        var q_search = $('#title').val();
        $.post("?mod=alloha", {q_search:q_search, news_id:news_id, author:author}, function(data){
            if(data.error) {
                Growl.info({
                    title: 'Информация',
                    text: data.error
                });
            }
            if(data.ok){
                $("#alloha_results").remove();
                $("body").append("<div id='alloha_results' title='Результаты поиска' style='display:none'>"+data.result+"</div>");
                var b = {};
                b["Закрыть"] = function() {
                    $(this).dialog("close")
                };
                $("#alloha_results").dialog({
                    autoOpen: 1,
                    width: 600,
                    height: 400,
                    resizable: false,
                    buttons: b
                });                
            }
            btn.removeAttr("disabled").text('Искать в базе alloha');
        },"json");
        return false;
    })
    .on("click", ".alloha_item", function(){
        $("#alloha_results").remove();
        var t = $(this), id_kp = t.data('id'), name = t.find('.title').text(), poster = $('xf_poster').val() || $('[name="xfield[poster]"]').val();
        $.post("?mod=alloha", {trailer: trailer_humb, action: 'parse', id_kp: id_kp, name: name, news_id:news_id, author:author, poster:poster}, function(data){
            if(data.error) {
                Growl.info({
                    title: 'Информация',
                    text: data.error
                });
            }
            if(data.result){
                
                $.each(data.result, function(key, val) {
                    $('[name="'+key+'"]').val(val);
                    
                    if($.inArray(key, ['tags', 'keywords']) > -1) {
                        $('[name="'+key+'"]').tokenfield('setTokens', val);
                    }
                    if($('#'+key).attr('data-rel')=='links'){
                        $('#'+key).tokenfield('setTokens', val);
                    }
                    if ( key == "short_story" || key == "full_story" ) {
                        var updated = false;
                        if (typeof tinymce !== 'undefined' && tinymce.get(key)) {
                            tinymce.get(key).setContent(val);
                            updated = true;
                        }
                        if (typeof $.fn.froalaEditor != 'undefined' && $('#' + key).data('froala.editor')) {
                            $('#' + key).froalaEditor('html.set', val);
                            updated = true;
                        }
                        if (!updated) {
                            $('#' + key).val(val);
                        }
                    }
                });
                
                // Обработка дополнительных полей
                $.each(data.result['xfields'], function(key, val) {
                    if (key.endsWith('_xf')) {
                        // Обработка HTML для полей изображений
                        var fieldName = key.replace('_xf', '');
                        $('#uploadedfile_' + fieldName).html(val);
                    } else if($('#xf_'+key).attr('data-rel')=='links'){
                        $('#xf_'+key).tokenfield('setTokens', val);
                    } else {
                        $('#xf_'+key).val(val);
                    }
                });
                
                var cats = data.result['category'].split(',');
                var opt = $('#category option');
                opt.each(function(indx, element){
                    $(this).removeAttr('selected');
                });
                for (var i = 0; i < cats.length; i++) {
                    opt.each(function(indx, element){
                        var o = $(this).val();
                        if ($.trim(o) == $.trim(cats[i])) { 
                            $(this).prop("selected", true); 
                        }
                    });
                }
                $('#category').trigger("chosen:updated");
                if (!adv_xf) return;
                var adv = $('[name="xfield['+adv_xf+']"]'), is_adv = adv.prop('checked');  
                if (data.result['xfields'][adv_xf] == '1') {
                    if (!is_adv) adv.trigger('click');
                } else {
                    if (is_adv) adv.trigger('click');
                }

                if (!lgbt_xf) return;
                var lgbt = $('[name="xfield['+lgbt_xf+']"]'), is_lgbt = lgbt.prop('checked');  
                if (data.result['xfields'][lgbt_xf] == '1') {
                    if (!is_lgbt)lgbt.trigger('click');
                } else {
                    if (is_lgbt) lgbt.trigger('click');
                }

                if (!uhd_xf) return;
                var uhd = $('[name="xfield['+uhd_xf+']"]'), is_uhd = uhd.prop('checked');  
                if (data.result['xfields'][uhd_xf] == '1') {
                    if (!is_uhd) uhd.trigger('click');
                } else {
                    if (is_uhd) uhd.trigger('click');
                }
            }
        },"json");
        return false;
    })
    .on("click", ".upd-iframe", function(){
        var id_kp = $('#xf_kinopoisk_id').val();

        if (!id_kp) {
            Growl.error({
                title: 'Error',
                text: 'Нужен kinopoisk id'
            });
            return;
        }
        var t = $(this); 
        t.attr("disabled", "disabled").text('Ждем...');

        var type = t.data('type');

        $.post('?mod=alloha', {action:'update', type:type, id_kp:id_kp}, function(d){
            if (d.ok) {
                t.parent().find('input').val(d.ok)
            } else {
                Growl.error({
                    title: 'Error',
                    text: d.error
                });
            }
            t.removeAttr("disabled").text(type=='iframe' ? 'Обновить плеер' : 'Обновить трейлер');
        }, 'json');
    });
});
</script>


<style>
.atwo {
    padding-left: 10px;
    flex-grow: 1;
    position: relative;
}
.title_origin {
    font-size: 13px;
    color: #7c7f8a;
}
.alloha_item .kp-id {
    font-size: 13px;
    margin-bottom: 3px;
    display: block;
}
#alloha_results {
    counter-reset: li;
}
.alloha_item {
    display: flex;
    cursor: pointer;
    font-size: 15px;
    margin-bottom: 4px;
    text-overflow: ellipsis;
    overflow: hidden;
    white-space: nowrap;
    background: #f7f7f7;
    padding: 6px 6px;
    border-radius: 5px;
}
.alloha_item:hover {
    color: yellowgreen;
}
.alloha_item img {
    width: 90px;
    height: 130px;
    object-fit: cover;
}
.alloha_item:before {
    content: counter(li);
    display: inline-block;
    height: 28px;
    width: 28px;
    border: 3px solid yellowgreen;
    margin-right: 8px;
    counter-increment: li;
    text-align: center;
    border-radius: 20px;
    line-height: 1.7;
    font-size: 12px;
}
.video_info {
    margin-top: 5px;
    font-size: 13px;
    color: #777;
    line-height: 1.4;
}
.is_uhd {
    margin-top: 5px;
    font-size: 13px;
}
</style>
