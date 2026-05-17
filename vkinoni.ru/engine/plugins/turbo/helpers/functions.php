<?php

function get_content_id_names()
{
    return [
        'imdb_id',
        'kinopoisk_id',
        'worldart_id',
    ];
}

function get_config($key = null)
{
    $filePath = DLEPlugins::Check(PLUGIN_DIR . '/data/config.php');

    $config = file_exists($filePath) ? require($filePath) : [];

    $config += [
        'helper' => 1,
        'cron_autolinks' => 1,
        'cron_schedule' => 1,
    ];

    if ($key) {
        return array_key_exists($key, $config) ? $config[$key] : null;
    }

    return $config;
}

function save_config($config)
{
    $config = $config + get_config();

    $filePath = PLUGIN_DIR . '/data/config.php';
    $dirPath = dirname($filePath);

    if (!is_dir($dirPath)) {
        mkdir($dirPath, 0777, true);
    }

    $handler = fopen($filePath, 'w');

    if ($handler) {
        fwrite($handler, "<?PHP\n\nreturn [\n");

        $sanitize = function ($input) {
            $input = preg_replace(["'\r'", "'\n'"], '', $input);
            $input = str_replace(["$", "{", "}", chr(0), chr(92)], '', $input);
            return str_ireplace("decode", "dec&#111;de", $input);
        };

        foreach ($config as $name => $value) {
            $name = $sanitize($name);
            $value = $sanitize($value);
            fwrite($handler, "    '{$name}' => '{$value}',\n");
        }

        fwrite($handler, '];');
        fclose($handler);

        return $config;
    }

    return null;
}

function get_cache($prefix, $cacheId = false, $memberPrefix = false, $customCacheDate = false)
{
    global $config, $is_logged, $member_id, $_TIME;

    if (!$config['allow_cache']) {
        return false;
    }

    $config['clear_cache'] = (intval($config['clear_cache']) > 1) ? intval($config['clear_cache']) : 0;
    $endFile = $is_logged ? $member_id['user_group'] : 0;

    if (!$cacheId) {
        $key = $prefix;
    } else {
        $cacheId = md5($cacheId);
        $key = $prefix . '_' . $cacheId . ($memberPrefix ? '_' . $endFile : '');
    }

    $filePath = ENGINE_DIR . '/cache/' . $key . '.tmp';

    if (file_exists($filePath)) {
        if ($config['clear_cache'] || $customCacheDate) {
            $fileDate = @filemtime($filePath);

            if ($customCacheDate) {
                $amount = intval($customCacheDate);
                $timeUnit = substr($customCacheDate, -1);

                if ($amount && in_array($timeUnit, ['d', 'h', 'm'])) {
                    if ($timeUnit === 'd') {
                        $fileDate += $amount * 24 * 60 * 60;
                    } elseif ($timeUnit === 'h') {
                        $fileDate += $amount * 60 * 60;
                    } elseif ($timeUnit === 'm') {
                        $fileDate += $amount * 60;
                    }

                    if ($_TIME > $fileDate) {
                        @unlink($filePath);
                        return false;
                    }
                }
            } elseif (($_TIME - $fileDate) > ($config['clear_cache'] * 60)) {
                @unlink($filePath);
                return false;
            }
        }

        return file_get_contents($filePath);
    }

    return false;
}

function save_cache($prefix, $cacheText, $cacheId = false, $memberPrefix = false)
{
    global $config, $is_logged, $member_id;

    if (!$config['allow_cache']) {
        return false;
    }

    $endFile = $is_logged ? $member_id['user_group'] : 0;

    if (!$cacheId) {
        $key = $prefix;
    } else {
        $cacheId = md5($cacheId);
        $key = $prefix . '_' . $cacheId . ($memberPrefix ? '_' . $endFile : '');
    }

    $filePath = ENGINE_DIR . '/cache/' . $key . '.tmp';

    file_put_contents($filePath, $cacheText ?? '', LOCK_EX);
    @chmod($filePath, 0666);

    return true;

}

function get_cache_size($directory = ENGINE_DIR . '/cache')
{
    global $tmodule;

    if (!is_dir($directory)) {
        return -1;
    }

    $size = 0;

    if ($DIR = opendir($directory)) {
        while (($dirfile = readdir($DIR)) !== false) {
            if (@is_link($directory . '/' . $dirfile) || $dirfile == '.' || $dirfile == '..') {
                continue;
            }

            if (@is_file($directory . '/' . $dirfile)) {
                if (stristr($dirfile, $tmodule['name'])) {
                    $size += filesize($directory . '/' . $dirfile);
                }
            } elseif (@is_dir($directory . '/' . $dirfile)) {
                $dirSize = get_cache_size($directory . '/' . $dirfile);

                if ($dirSize >= 0) {
                    $size += $dirSize;
                } else {
                    return -1;
                }
            }
        }

        closedir($DIR);
    }

    return $size;
}

function clear_cache_all()
{
    global $tmodule;
    clear_cache([$tmodule['name'] . '_', 'news_' . $tmodule['name'] . '_']);
}

function get_stats($field = null)
{
    global $db, $tconfig, $tmodule;

    $stats = get_cache('news_' . $tmodule['name'] . '_stats');

    if ($stats) {
        $stats = json_decode($stats, true);
    } else {
        $stats = [
            'all' => $db->super_query("SELECT COUNT(*) as count FROM " . PREFIX . "_post")['count'],
            'player' => !empty($tconfig['xf_embed_url'])
                ? $db->super_query("SELECT COUNT(*) as count FROM " . PREFIX . "_post WHERE xfields LIKE '%{$tconfig['xf_embed_url']}|https://%'")['count']
                : 0,
            'no_player' => !empty($tconfig['xf_embed_url'])
                ? $db->super_query(str_replace(' AND ()', '', "SELECT COUNT(*) as count FROM " . PREFIX . "_post WHERE xfields NOT LIKE '%{$tconfig['xf_embed_url']}|https://%' AND (" . implode(' OR ', array_filter(array_map(fn ($name) => !empty($tconfig['xf_' . $name]) ? "xfields LIKE '%{$tconfig['xf_' . $name]}|%'" : null, get_content_id_names()))) . ")"))['count']
                : $db->super_query("SELECT COUNT(*) as count FROM " . PREFIX . "_post")['count'],
        ];

        save_cache('news_' . $tmodule['name'] . '_stats', json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    return $field ? $stats[$field] : $stats;
}

function map($value, $from_low, $from_high, $to_low, $to_high)
{
    $from_range = $from_high - $from_low;
    $to_range = $to_high - $to_low;
    $scale_factor = $to_range / $from_range;

    $tmp_value = $value - $from_low;
    $tmp_value *= $scale_factor;

    return $tmp_value + $to_low;
}

function event_stream_open()
{
    set_time_limit(0);

    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');
}

function event_stream_close()
{
    exit();
}

function event_stream_response($data)
{
    echo 'data: ' . json_encode($data) . "\n\n";
    @ob_flush();
    @flush();
}

function xfieldsdata_transform($data)
{
    global $tconfig;

    foreach (array_filter(get_content_id_names(), fn ($name) => $name !== 'imdb_id') as $name) {
        if (empty($tconfig['xf_imdb_id']) || $tconfig['xf_imdb_id'] == $tconfig['xf_' . $name]) {
            $tconfig['xf_imdb_id'] = 'imdb_id';
        }

        if (empty($data[$tconfig['xf_imdb_id']]) && !empty($data[$tconfig['xf_' . $name]]) && stristr($data[$tconfig['xf_' . $name]], 'tt')) {
            $data[$tconfig['xf_imdb_id']] = $data[$tconfig['xf_' . $name]];
            unset($data[$tconfig['xf_' . $name]]);
        }
    }

    if (!empty($data[$tconfig['xf_imdb_id']]) && !stristr($data[$tconfig['xf_imdb_id']], 'tt')) {
        $data[$tconfig['xf_imdb_id']] = 'tt' . trim($data[$tconfig['xf_imdb_id']]);
    }

    foreach (get_content_id_names() as $name) {
        if (isset($data[$tconfig['xf_' . $name]]) && empty($data[$tconfig['xf_' . $name]])) {
            unset($data[$tconfig['xf_' . $name]]);
        } elseif (!empty($data[$tconfig['xf_' . $name]])) {
            $data[$tconfig['xf_' . $name]] = trim($data[$tconfig['xf_' . $name]]);

            if (
                stristr($data[$tconfig['xf_' . $name]], 'tt') && !preg_match('/^tt\d+$/', $data[$tconfig['xf_' . $name]])
                || !stristr($data[$tconfig['xf_' . $name]], 'tt') && !is_numeric($data[$tconfig['xf_' . $name]])
            ) {
                unset($data[$tconfig['xf_' . $name]]);
            }
        }
    }

    return $data;
}