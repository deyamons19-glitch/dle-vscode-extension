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
}
else {
    include_once ENGINE_DIR . '/classes/thumb.class.php';
}

require_once DLEPlugins::Check(ENGINE_DIR . '/modules/videoseed.func.php');

$config_mod = unserialize(file_get_contents(ENGINE_DIR . '/data/' . $mod . '.config'));
if (!$config_mod) $config_mod = array();

$qual_list = [
	'TS 720p'         => 0,
	'TS '             => 1,	
	'CAMRip'          => 2,
	'Workprint-AVC'   => 3,
	'WEB-DLRip 720p'  => 4,
	'WEB-DLRip 1080p' => 5,
	'WEB-DLRip 1080p' => 6,
	'WEB-DLRip'       => 7,
	'WEBRip'          => 7,
	'VHSRip'          => 8,
	'TVRip 720p'      => 9,
	'TVRip'           => 10,
	'SuperTS'         => 11,
	'SATRip'          => 12,
	'Laserdisc-RIP'   => 13,
	'IPTVRip'         => 14,
	'DVDSrc'          => 15,
	'DVDRip'          => 16,
	'DVBRip 720p'     => 17,
	'DVBRip'          => 18,
	'DVB'             => 18,
	'HDDVDRip 720p'   => 19,
	'HDDVDRip 1080p'  => 20,
	'HDDVDRip'        => 21,
	'HDTVRip 720p'    => 22,
	'HDTVRip 1080p'   => 23,
	'HDTVRip'         => 24,
	'HDRip 720p'      => 25,
	'HDRip 1080p'     => 26,
	'HDRip'           => 27,
	'D-VHS'           => 28,
	'BDRip 720p'      => 29,
	'BDRip 1080p'     => 30,
	'BDRip'           => 31
];

class Videoseed {

    function __construct($type, $db) {
        $this->log  = $this->getLog();
        $this->next = empty($this->log[$type]['next']) ? '' : $this->log[$type]['next'];
        
        $this->db   = $db;
        $this->type = $type;
    }

    public function start($url, $iframe_movie_check = false) {
      
        $request_url = $url;

        for ($i = 0; $i < 5; $i++) { 
            echo $request_url."<br>";
            $result = request($request_url);
            $res = json_decode($result, true);
          
            if(!empty($res['data']) && true === $iframe_movie_check) {
                foreach($res['data'] as $resKey => $resData) {
                    if(!empty($resData['iframe_movie'])) {
                        unset($res['data'][$resKey]); 
                    }
                }
            }
     
            if(!$res) {
                die($result);
            }

            if ($res['status'] == 'error') {
                die($res['error_info']);
            }

            if(empty($res['data'])) {
                $this->setLog($this->type, 'next', '');
                die('empty results');
            }

            $this->render($res['data']);

            if($i == 0 && $this->next) {
                $request_url = $url . '&from=' . $this->next;
            } else {
                $request_url = $res['next_page'] ? $url . '&from=' . $res['next_page'] : '';
            }

            $this->setLog($this->type, 'next', $res['next_page'] ? $res['next_page'] : '');
            if(!$request_url) break;
        }
    }

    private function render($data) {
        foreach ($data as $k => $value) {
            if($this->type != "trailer") {
                $kp_id = intval($value['id_kp']);
                $year  = intval($value['year']);
	            $type  = $this->type;
                if($kp_id < 10) continue;
              
                 global $qual_list;

                
	            $row = $this->db->super_query( "SELECT * FROM " . PREFIX . "_videoseed WHERE kp_id='$kp_id'" );
              
                if ($row) {
	                $this->db->query( "UPDATE " . PREFIX . "_videoseed SET status='1' WHERE kp_id='$kp_id'" );
                } else {
                    $this->db->query( "INSERT INTO " . PREFIX . "_videoseed (kp_id, year, type) VALUES('{$kp_id}', '{$year}', '" . $this->db->safesql($this->type) . "')" );
                }
            }
        }
    }
    
    function getLog() {
        $log = unserialize(file_get_contents(ENGINE_DIR . '/data/videoseed.log'));
        if (!$log) $log = array();
        return $log;
    }

    function setLog($type, $name, $val) {
        $this->log[$type][$name] = $val;
        file_put_contents(ENGINE_DIR . '/data/videoseed.log', serialize($this->log));
    }
}

?>
