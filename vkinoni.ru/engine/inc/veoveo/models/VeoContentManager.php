<?php

class VeoContentManager
{
    private $fieldMapping;

    private $categoryMapping;

    private $settings;

    private $newSettings;

    private $veoPlayerField;

    private $kinopoiskIdField;

    private $imdbIdField;

    private $seasonNumberField;

    private $episodeNumberField;

    private $logFile;

    private $apiClient;

    private $matcherStrategy;

    private $posterFieldAsImage;

    private $isSerialMode;

    private $isEpisodesMode;

    public function __construct($apiClient, $settings, $fieldMapping, $categoryMapping, $matcherStrategy, $logFile)
    {
        global $veoPlugin;

        $this->logFile = $logFile;
        $this->settings = $settings;
        $this->newSettings = getNewVeoSettings();
        $this->apiClient = $apiClient;
        $this->fieldMapping = $fieldMapping;
        $this->categoryMapping = $categoryMapping;
        $this->matcherStrategy = $matcherStrategy;
        $this->veoPlayerField = isset($fieldMapping['playerLink']) ? $fieldMapping['playerLink'] : '';
        $this->kinopoiskIdField = isset($fieldMapping['kinopoiskId']) ? $fieldMapping['kinopoiskId'] : '';
        $this->imdbIdField = isset($fieldMapping['imdbId']) ? $fieldMapping['imdbId'] : '';

        foreach (xfieldsload() as $xfield) {
            if (isset($fieldMapping['posterUrl']) && $xfield[0] == $fieldMapping['posterUrl'] && in_array($xfield[3], ['image'])) {
                $this->posterFieldAsImage = true;
            }
        }


        foreach(['season-number', 'episode-number'] as $field) {
            if (isset($this->newSettings[$field])) {
                $this->fieldMapping[$field] = $this->newSettings[$field];
            }
        }

        $this->seasonNumberField = isset($this->newSettings['season-number']) ? $this->newSettings['season-number'] : '';
        $this->episodeNumberField = isset($this->newSettings['episode-number']) ? $this->newSettings['episode-number'] : '';
        $this->isSerialMode = $veoPlugin->isSerialMode;
        $this->isEpisodesMode = !$veoPlugin->isUseSeriesIntegration;
    }

    public static function composePlayerUrl($settings, $movieId, $season = null, $episode = null)
    {
        if (!empty($settings['disable-proxy'])) {
            $apiDomain = !empty($settings['api-domain']) ? $settings['api-domain'] : VeoConfig::$apiHost;
            $apiToken = !empty($settings['api-token']) ? $settings['api-token'] : '';
            $url = $apiDomain . '/balancer-api/iframe?token=' . urlencode($apiToken) . '&movie_id=' . $movieId;
        } else {
            $url = '/vv-player.php?path=/&movie_id=' . $movieId;
        }

        if ($season !== null && $episode !== null) {
            $url .= '&hide_episodes=1&season=' . (int)$season . '&episode=' . (int)$episode;
        }

        return $url;
    }

    private function buildPlayerLink($movieId, $isEpisode = false, $season = null, $episode = null)
    {
        $effectiveSeason = ($isEpisode && $season !== null && $episode !== null) ? $season : null;
        $effectiveEpisode = ($isEpisode && $season !== null && $episode !== null) ? $episode : null;
        return self::composePlayerUrl($this->newSettings, $movieId, $effectiveSeason, $effectiveEpisode);
    }

    public function mapFields($data)
    {
        $mappedData = [];
        foreach ($this->fieldMapping as $key => $value) {
            if (!$value) {
                continue;
            }

            if ($key === 'playerLink') {
                $isEpisode = $this->isSerialMode && $this->isEpisodesMode
                    && isset($data['seasonNumber']) && isset($data['episodeNumber']);
                $mapped = $this->buildPlayerLink(
                    $data['id'],
                    $isEpisode,
                    $isEpisode ? $data['seasonNumber'] : null,
                    $isEpisode ? $data['episodeNumber'] : null
                );
            } else {
                $mapped = veoMapField($key, $data);
            }

            if (!empty($mapped)) {
                $mappedData[$key] = $mapped;
            }
        }

        return $mappedData;
    }

    public function mapCategories($data)
    {
        $categories = [];
        foreach ($this->categoryMapping as $categoryId => $cases) {
            $casePassing = 0;
            $rulesCount = isset($cases['rules']) ? count($cases['rules']) : 0;

            if ($rulesCount === 0) {
                continue;
            }

            foreach ($cases['rules'] as $filter) {
                $ruleMatched = false;
                switch ($filter['filter']) {
                    case "YEAR":
                        $ruleMatched = ($filter['value'] == $data['year']);
                        break;
                    case "CONTENT_TYPE":
                        $ruleMatched = ($filter['value'] == $data['contentType']['id']);
                        break;
                    case "COUNTRY":
                        foreach ($data['countries'] as $country) {
                            if ($filter['value'] == $country['id']) {
                                $ruleMatched = true;
                                break;
                            }
                        }
                        break;
                    case "GENRE":
                        foreach ($data['genres'] as $genre) {
                            if ($filter['value'] == $genre['id']) {
                                $ruleMatched = true;
                                break;
                            }
                        }
                        break;
                    case "LANGUAGE":
                        foreach ($data['languages'] as $language) {
                            if ($filter['value'] == $language['id']) {
                                $ruleMatched = true;
                                break;
                            }
                        }
                        if (!$ruleMatched) {
                            foreach ($data['subtitles'] as $subtitle) {
                                if ($filter['value'] == $subtitle['id']) {
                                    $ruleMatched = true;
                                    break;
                                }
                            }
                        }
                        break;
                    default:
                        break;
                }
                if ($ruleMatched) {
                    $casePassing++;
                }
            }

            if ($cases['type'] === 'AND' && $casePassing < $rulesCount) {
                continue;
            }
            if ($cases['type'] === 'OR' && $casePassing === 0) {
                continue;
            }

            $categories[] = $categoryId;
        }

        return array_unique($categories);
    }

    public function enrich($data)
    {
        $result = array_map(function ($item) {
            $item['synced'] = false;
            $item['loaded'] = false;

            return $item;
        }, $data);

        $rows = $this->matcherStrategy->prepareWhereQuery($data, $this->fieldMapping);
        if (!$rows) {
            return $result;
        }

        if (!$this->isSerialMode) {
            return $this->enrichDefault($rows, $result);
        }

        if ($this->newSettings['mode'] === 'EPISODES') {
            return $this->enrichWithEpisodes($rows, $result);
        }

        return $this->enrichWithSeriesModule($rows, $result);
    }

    private function enrichDefault($rows, $result)
    {
        foreach ($rows as $row) {
            $xfieldsdata = xfieldsdataload($row['xfields']);

            for ($i = 0; $i < count($result); $i++) {
                if (!$this->matcherStrategy->match($xfieldsdata, $result[$i], $this->fieldMapping)) {
                    continue;
                }

                $result[$i]['synced_id'] = $row['id'];
                $result[$i]['synced_date'] = $row['date'];
                $result[$i]['xfields'] = $xfieldsdata;
                $result[$i]['videoplayer'] = isset($xfieldsdata[$this->veoPlayerField]) ? $xfieldsdata[$this->veoPlayerField] : null;
                $result[$i]['synced'] = true;
                $result[$i]['loaded'] = (bool)$result[$i]['videoplayer'];
            }
        }

        return $result;
    }

    private function enrichWithEpisodes($rows, $result)
    {
        foreach ($rows as $row) {
            $xfieldsdata = xfieldsdataload($row['xfields']);

            for ($i = 0; $i < count($result); $i++) {
                if (!$this->matcherStrategy->match($xfieldsdata, $result[$i], $this->fieldMapping)) {
                    continue;
                }

                $res['synced_id'] = $row['id'];
                $res['xfields'] = $xfieldsdata;
                $res['videoplayer'] = isset($xfieldsdata[$this->veoPlayerField]) ? $xfieldsdata[$this->veoPlayerField] : null;
                $res['synced'] = true;
                $res['loaded'] = (bool)$res['videoplayer'];

                $result[$i]['synced'] = true;
                $result[$i]['loaded'] = $result[$i]['loaded'] || isset($xfieldsdata[$this->veoPlayerField]);

                if (isset($xfieldsdata[$this->seasonNumberField]) && isset($xfieldsdata[$this->episodeNumberField])) {
                    $res['seasonNumber'] = $xfieldsdata[$this->seasonNumberField];
                    $res['episodeNumber'] = $xfieldsdata[$this->episodeNumberField];

                    $result[$i]['episodes'][$xfieldsdata[$this->seasonNumberField]][$xfieldsdata[$this->episodeNumberField]] = $res;
                }
            }
        }

        return $result;
    }

    public function enrichWithSeriesModule($rows, $result)
    {
        global $db;

        $rowIds = [];
        foreach ($rows as $row) {
            $rowIds[] = $row['id'];
        }

        if (count($rowIds) == 0) {
            return $result;
        }

        $rowIds = implode(',', $rowIds);

        $episodes = [];

        if ($rowIds) {
            $q = $db->query("SELECT * FROM " . PREFIX . "_series_episodes WHERE news_id IN ({$rowIds});");
            while ($row = $db->get_row($q)) {
                $episodes[$row['news_id']][$row['season_num']][$row['episode_num']] = $row;
            }
        }

        foreach ($rows as $row) {
            $xfieldsdata = xfieldsdataload($row['xfields']);
            $players = json_decode($row['players'], true);

            $playerIndex = -1;
            foreach ($players as $key => $player) {
                $playerText = isset($player['text']) ? (string)$player['text'] : '';
                $playerLink = isset($player['link']) ? (string)$player['link'] : '';
                if (strpos($playerText, 'veoveo') !== false || strpos($playerLink, 'vv-player.php') !== false) {
                    $playerIndex = $key;
                    break;
                }
            }

            for ($i = 0; $i < count($result); $i++) {
                if (!$this->matcherStrategy->match($xfieldsdata, $result[$i], $this->fieldMapping)) {
                    continue;
                }

                $result[$i]['synced_id'] = $row['id'];
                $result[$i]['synced'] = true;
                $result[$i]['loaded'] = $playerIndex !== -1;
                $result[$i]['episodes'] = isset($episodes[$row['id']]) ? $episodes[$row['id']] : [];
            }
        }

        return $result;
    }

    public function apiRequest($query, $page, $pageSize)
    {
        if (is_string($query)) {
            $query = json_decode($query, true);
            unset($query['offset']);
        }

        veolog("Параметры API запроса: " . json_encode($query), $this->logFile);

        $contentApi = new ContentApi($this->apiClient);
        $res = $contentApi->getDetailedContents(array_merge([
            'pagination' => [
                'type' => 'page',
                'pageSize' => $pageSize,
                'page' => $page,
            ]
        ], $query));

        return $res['body'];
    }

    public function localRequest($page, $pageSize)
    {
        global $db;

        $offset = $db->safesql($page * $pageSize);
        $limit = $db->safesql($pageSize);

        $imdbIds = [];
        $kinopoiskIds = [];

        $episodes = [];
        $whereQuery = "xfields NOT LIKE '%{$this->veoPlayerField}%'";

        if ($this->isSerialMode && !$this->isEpisodesMode) {
            $newsIds = [];
            $q = $db->query("SELECT * FROM " . PREFIX . "_series_episodes WHERE players NOT LIKE '%{$this->veoPlayerField}%'");
            while ($row = $db->get_row($q)) {
                $newsIds[] = $row['news_id'];
                $players = json_decode($row['players'], true);

                $playerIndex = -1;
                foreach ($players as $key => $player) {
                    $playerText = isset($player['text']) ? (string)$player['text'] : '';
                    $playerLink = isset($player['link']) ? (string)$player['link'] : '';
                    if (strpos($playerText, 'veoveo') !== false || strpos($playerLink, 'vv-player.php') !== false) {
                        $playerIndex = $key;
                        break;
                    }
                }

                $row['players'] = $players ?: [];
                $row['loaded'] = $playerIndex !== -1;
                $episodes[$row['news_id']][$row['season_num']][$row['episode_num']] = $row;
            }

            $newsIds = array_unique($newsIds);
            $cnt = count($newsIds);
            $whereQuery = "id IN (" . implode(',', $newsIds) . ")";
        } else {
            $cnt = $db->super_query("SELECT count(id) as cnt FROM " . USERPREFIX . "_post WHERE {$whereQuery}");
            $cnt = $cnt['cnt'];
        }

        veolog("Найдено записей без плеера: {$cnt}, обрабатываем страницу {$page} (offset: {$offset}, limit: {$limit})", $this->logFile);

        $postQuery = $db->query("SELECT id, title, date, xfields FROM " . USERPREFIX . "_post WHERE {$whereQuery} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");

        $news = ['imdbId' => [], 'kinopoiskId' => [], 'total' => $cnt];

        $processedRows = 0;
        $skippedNoMatcher = 0;

        while ($row = $db->get_row($postQuery)) {
            $noMatcher = true;
            $processedRows++;
            $row['xfields'] = xfieldsdataload($row['xfields']);

            if ($this->isSerialMode && !$this->isEpisodesMode) {
                $row['episodes'] = isset($episodes[$row['id']]) ? $episodes[$row['id']] : [];
            }

            $recordTitle = mb_substr($row['title'], 0, 50);
            $recordId = $row['id'];

            veolog("Найдена запись без плеера: ID={$recordId}, название='{$recordTitle}'", $this->logFile);

            if ($this->imdbIdField && !empty($row['xfields'][$this->imdbIdField])) {
                $imdbId = veoFormatImdbId($row['xfields'][$this->imdbIdField]);

                $imdbIds[] = $imdbId;

                if ($this->isSerialMode && $this->isEpisodesMode) {
                    $news['imdbId'][$imdbId][$row['xfields'][$this->seasonNumberField]][$row['xfields'][$this->episodeNumberField]] = $row;
                } else {
                    $news['imdbId'][$imdbId] = $row;
                }

                $noMatcher = false;
            }

            if ($this->kinopoiskIdField && !empty($row['xfields'][$this->kinopoiskIdField])) {
                $kinopoiskIds[] = $row['xfields'][$this->kinopoiskIdField];
                $news['kinopoiskId'][$row['xfields'][$this->kinopoiskIdField]] = $row;
                $noMatcher = false;
            }

            if ($noMatcher) {
                $skippedNoMatcher++;
                veolog("Пропуск записи ID={$recordId} '{$recordTitle}': отсутствует сопоставления", $this->logFile);
                continue;
            }

            veolog("Запись ID={$recordId} '{$recordTitle}' готова для API", $this->logFile);
        }

        $news['processedRows'] = $processedRows;
        $news['skippedNoMatcher'] = $skippedNoMatcher;
        $news['imdbIds'] = array_unique($imdbIds);
        $news['kinopoiskIds'] = array_unique($kinopoiskIds);

        return $news;
    }

    public function create($data)
    {
        global $config, $db;

        $contentTypeId = $data['contentType']['id'];

        $seoData = $this->resolveSeoMetaAndTitle($contentTypeId, $data);
        $metatitle = $seoData['metatitle'];
        $metakeywords = $seoData['metakeywords'];
        $metadescr = $seoData['metadescr'];
        $title = $seoData['title'];

        if (version_compare($config['version_id'], '15.2', '>=')) {
            $altTitle = totranslit(stripslashes($title), true, false, $config['translit_url']);
        } else {
            $altTitle = totranslit(stripslashes($title), true, false);
        }

        $xfields = $this->setXfields($data);
        $categories = $this->mapCategories($data);

        $autoPublish = !isset($this->newSettings['auto-publish']) || $this->newSettings['auto-publish'] ? '1' : '0';

        veolog("Создание контента по тайтлу: {$data['title']}", $this->logFile);

        $newPost = [
            'date' => date("Y-m-d H:i:s"),
            'autor' => $db->safesql($this->newSettings['content-author']),
            'title' => $db->safesql($title),
            'short_story' => '',
            'full_story' => '',
            'category' => implode(',', $categories),
            'alt_name' => $db->safesql($altTitle),
            'descr' => $db->safesql($metadescr),
            'tags' => "",
            'metatitle' => $db->safesql($metatitle),
            'keywords' => $db->safesql($metakeywords),
            'xfields' => $db->safesql(implode('||', $xfields)),
            'allow_comm' => '1',
            'approve' => $autoPublish,
            'allow_main' => '1',
            'fixed' => '0',
            'allow_br' => '1',
            'symbol' => '',
        ];

        $description = $db->safesql($data['description']);
        if (!empty($this->newSettings['fill-story'])) {
            $newPost['short_story'] = $description;
            $newPost['full_story'] = $description;
        }

        $fields = implode(', ', array_keys($newPost));
        $values = implode("', '", array_values($newPost));

        $db->query("INSERT INTO " . PREFIX . "_post ({$fields}) VALUES ('{$values}');");
        $id = $db->insert_id();

        $extraFields = [
            'news_id' => $id,
            'allow_rate' => '1',
            'votes' => '0',
            'disable_index' => '0',
            'related_ids' => '',
            'access' => '',
            'user_id' => '1',
        ];
        if (version_compare($config['version_id'], '12', '>=')) {
            $extraFields = array_merge($extraFields, [
                'need_pass' => '0',
                'disable_search' => 0,
            ]);
        }

        if (version_compare($config['version_id'], '13.2', '>=') && !empty($categories)) {
            $categories = array_map(function ($item) use ($id) {
                return "('" . $id . "', '" . trim($item) . "')";
            }, $categories);
            $categories = implode(", ", $categories);

            $db->query("INSERT INTO " . PREFIX . "_post_extras_cats (news_id, cat_id) VALUES {$categories}");
        }

        $fields = implode(', ', array_keys($extraFields));
        $values = implode("', '", array_values($extraFields));

        $db->query("INSERT INTO " . PREFIX . "_post_extras ({$fields})  VALUES ('{$values}');");

        return $id;
    }

    public function update($data, $fields = [])
    {
        global $config, $db;

        $contentTypeId = $data['contentType']['id'];

        $xfields = $this->setXfields($data, $fields);
        $categories = $this->mapCategories($data);

        $onlyPlayerLink = count($fields) == 1 && $fields[0] == 'playerLink';

        if ($onlyPlayerLink) {
            $postUpdate = [
                'xfields' => $db->safesql(implode('||', $xfields)),
            ];
        } else {
            $postUpdate = [
                'date' => date("Y-m-d H:i:s"),
                'autor' => $db->safesql($this->newSettings['content-author']),
                'xfields' => $db->safesql(implode('||', $xfields)),
            ];

            $seoData = $this->resolveSeoMetaAndTitle($contentTypeId, $data);
            $metatitle = $seoData['metatitle'];
            $metakeywords = $seoData['metakeywords'];
            $metadescr = $seoData['metadescr'];
            $resolvedTitle = $seoData['title'];
            $hasTitleTemplate = $this->getTitleTemplate($contentTypeId) !== '';
            $isSerialTitleLocked = $this->isSerialMode && !$this->isEpisodesMode;

            if ($seoData['shouldApplySeoMeta'] && $hasTitleTemplate && !$isSerialTitleLocked) {
                $title = $resolvedTitle;
                if (version_compare($config['version_id'], '15.2', '>=')) {
                    $altTitle = totranslit(stripslashes($title), true, false, $config['translit_url']);
                } else {
                    $altTitle = totranslit(stripslashes($title), true, false);
                }

                $postUpdate['title'] = $title;
                $postUpdate['alt_name'] = $altTitle;
            }

            if (!empty($categories)) {
                $postUpdate['category'] = implode(',', $categories);
            }

            $description = $db->safesql($data['description']);
            if ($seoData['shouldApplySeoMeta']) {
                if ($metatitle) {
                    $postUpdate['metatitle'] = $metatitle;
                }
                if ($metakeywords) {
                    $postUpdate['keywords'] = $metakeywords;
                }
                if ($metadescr) {
                    $postUpdate['descr'] = $metadescr;
                }
            }
            if (!isset($this->newSettings['fill-story']) || $this->newSettings['fill-story']) {
                $postUpdate['short_story'] = $description;
                $postUpdate['full_story'] = $description;
            }
        }

        if ($onlyPlayerLink) {
            veolog("Проставляем ссылку контенту по тайтлу: {$data['title']}, kinopoiskId: {$data['kinopoiskId']}", $this->logFile);
        } else {
            veolog("Полное изменение контента по тайтлу: {$data['title']}, kinopoiskId: {$data['kinopoiskId']}", $this->logFile);
        }

        $setFields = [];
        foreach ($postUpdate as $field => $value) {
            $setFields[] .= "`{$field}` = '{$value}'";
        }
        $setFields = implode(', ', $setFields);

        $db->query("UPDATE " . PREFIX . "_post SET {$setFields} WHERE id='{$data['synced_id']}';");

        if (version_compare($config['version_id'], '13.2', '>=') && !empty($categories)) {
            $categories = array_map(function ($item) use ($data) {
                return "('" . $data['synced_id'] . "', '" . trim($item) . "')";
            }, $categories);
            $categories = implode(", ", $categories);

            $db->query("DELETE FROM " . PREFIX . "_post_extras_cats WHERE news_id = '{$data['synced_id']}';");
            $db->query("INSERT INTO " . PREFIX . "_post_extras_cats (news_id, cat_id) VALUES {$categories};");
        }
    }

    private function handleMeta($template, $data)
    {
        return preg_replace_callback('/\{(.*?)\}/', function ($matches) use ($data) {
            return veoMapField($matches[1], $data);
        }, $template);
    }

    private function loadPoster($mapped)
    {
        global $config, $member_id, $user_group;

        $_POST['imageurl'] = $mapped;
        $_REQUEST['userdir'] = !empty($this->newSettings['poster-path']) ? $this->newSettings['poster-path'] : '/files/';
        $area = $this->posterFieldAsImage ? 'xfieldsimage' : 'adminupload';

        if (version_compare($config['version_id'], '13.0', '>=')) {
            $t_size = isset($config['max_image']) ? $config['max_image'] : 200;
            $t_seite = isset($config['t_seite']) ? intval($config['t_seite']) : 0;

            if (version_compare($config['version_id'], '15.0', '>=')) {
                $_FILES['qqfile'] = "veoveo";
            }

            $fileLoader = new FileUploader($area, 0, "veoveo", $t_size, $t_seite, $t_size);
            $result = json_decode($fileLoader->FileUpload(), true);
            if (!empty($result['error'])) {
                throw new Exception("Не удалось загрузить постер: " . $result['error']);
            }

            return $this->posterFieldAsImage ? $result['xfvalue'] : $result['link'];
        }

        $path = !empty($this->newSettings['poster-path']) ? $this->newSettings['poster-path'] : '/files/';
        $path = ROOT_DIR . "/uploads" . $path;

        $fileLoader = new UploadFileViaURL();

        return $path . $fileLoader->saveFile($path, $fileLoader->getFileName());
    }

    private function resolveSeoMetaAndTitle($contentTypeId, $data)
    {
        $seoDisabled = $this->isSeoDisabled($contentTypeId);
        $metatitle = '';
        $metakeywords = '';
        $metadescr = '';

        if (!$seoDisabled) {

            $metaTitleTemplate = isset($this->newSettings["{$contentTypeId}-metatitle"])
                ? $this->newSettings["{$contentTypeId}-metatitle"]
                : '';
            $metaKeywordsTemplate = isset($this->newSettings["{$contentTypeId}-metakeywords"])
                ? $this->newSettings["{$contentTypeId}-metakeywords"]
                : '';
            $metaDescriptionTemplate = isset($this->newSettings["{$contentTypeId}-metadescription"])
                ? $this->newSettings["{$contentTypeId}-metadescription"]
                : '';

            $metatitle = mb_substr($this->handleMeta($metaTitleTemplate, $data), 0, 255);
            $metakeywords = mb_substr($this->handleMeta($metaKeywordsTemplate, $data), 0, 255);
            $metadescr = mb_substr($this->handleMeta($metaDescriptionTemplate, $data), 0, 200);
        }

        $titleSource = $data['title'];

        if (!$seoDisabled) {
            $titleTemplate = isset($this->newSettings["{$contentTypeId}-title-builder"])
                ? $this->newSettings["{$contentTypeId}-title-builder"]
                : '';
            if ($titleTemplate !== '' && !($this->isSerialMode && !$this->isEpisodesMode)) {
                $titleSource = $titleTemplate;
            }
        }

        $title = mb_substr($this->handleMeta($titleSource, $data), 0, 255);

        return [
            'metatitle' => $metatitle,
            'metakeywords' => $metakeywords,
            'metadescr' => $metadescr,
            'title' => $title,
            'shouldApplySeoMeta' => !$seoDisabled,
        ];
    }

    private function getTitleTemplate($contentTypeId)
    {
        return isset($this->newSettings["{$contentTypeId}-title-builder"])
            ? $this->newSettings["{$contentTypeId}-title-builder"]
            : '';
    }

    private function isSeoDisabled($contentTypeId)
    {
        return !empty($this->newSettings['disable-seo-' . $contentTypeId]);
    }

    private function setXfields($data, $fields = [])
    {
        $fieldMapping = $this->fieldMapping;

        if (!in_array($data['contentType']['id'], VeoConfig::resolveContentTypesWithEpisodes())) {
            unset($fieldMapping['seasonsCount']);
            unset($fieldMapping['episodesCount']);
        }

        $xfields = [];
        foreach ($fieldMapping as $key => $value) {
            if (!$value) {
                continue;
            }

            if ($key === 'playerLink') {
                $isEpisode = $this->isSerialMode && $this->isEpisodesMode;
                $mapped = $this->buildPlayerLink(
                    $data['id'],
                    $isEpisode,
                    $isEpisode ? $data['seasonNumber'] : null,
                    $isEpisode ? $data['episodeNumber'] : null
                );
            } else {
                $mapped = veoMapField($key, $data);
            }

            if (!empty($fields) && !in_array($key, $fields)) {
                continue;
            }

            if (!empty($this->newSettings['load-poster']) && $key === 'posterUrl' && empty($data['xfields'][$value])) {
                $mapped = $this->loadPoster($mapped);
            }

            $data['xfields'][$value] = $mapped;
        }

        if ($this->isSerialMode && $this->isEpisodesMode && $this->seasonNumberField) {
            $data['xfields'][$this->seasonNumberField] = $data['seasonNumber'];
        }

        if ($this->isSerialMode && $this->isEpisodesMode && $this->episodeNumberField) {
            $data['xfields'][$this->episodeNumberField] = $data['episodeNumber'];
        }

        foreach ($data['xfields'] as $key => $value) {
            if (empty($value)) {
                continue;
            }

            $xfields[] = $key . "|" . str_replace('|', '&#124;', $value);
        }

        return $xfields;
    }
}