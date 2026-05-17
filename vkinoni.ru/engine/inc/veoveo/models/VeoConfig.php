<?php

class VeoConfig {
    public static $apiVersion = '2.3.72';
    public static $apiHost = 'https://cms.temptcdn.com';
    public static $upgradeHost = 'https://cms.temptcdn.com/balancer-api/plugin';
    public static $actualizerHost = 'https://getradar.to';
    public static $actualizePeriod = 3600;
    public static $rstatHost = 'https://x011bt.com';
    public static $rstatAltHost = 'https://x2.x011bt.com';
    public static $customizationMovieId = '83244';
    public static $customizationSerialId = '2179';
    public static $contentTypeWithEpisodes = "2,5,7,8,11";

    public static function resolveContentTypesWithEpisodes()
    {
        if (is_array(self::$contentTypeWithEpisodes)) {
            return self::$contentTypeWithEpisodes;
        }

        self::$contentTypeWithEpisodes = explode(',', self::$contentTypeWithEpisodes);

        return self::$contentTypeWithEpisodes;
    }
}