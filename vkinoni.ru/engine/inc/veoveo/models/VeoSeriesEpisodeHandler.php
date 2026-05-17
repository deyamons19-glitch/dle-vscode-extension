<?php

class VeoSeriesEpisodeHandler implements IContentHandler
{
    private $settings;
    private $contentManager;
    private $matcherStrategy;
    private $report;
    private $logFile;

    public function __construct($settings, $contentManager, $matcherStrategy, $logFile)
    {
        $this->settings = $settings;
        $this->contentManager = $contentManager;
        $this->matcherStrategy = $matcherStrategy;
        $this->logFile = $logFile;
    }

    public function setReport($report)
    {
        $this->report = $report;
    }

    private function buildPlayerLink($movieId, $season, $episode)
    {
        return VeoContentManager::composePlayerUrl($this->settings, $movieId, $season, $episode);
    }

    public function handle($res, $taskType)
    {
        foreach ($res['data'] as $index => $veoContent) {
            if (empty($veoContent['episodesBySeason'])) {
                $this->report['skip']++;
                $this->report['skip_noepisodes']++;

                continue;
            }

            $data = [];
            foreach ($veoContent['episodesBySeason'] as $seasonNumber => $value) {
                for ($i = 1; $i <= $value; $i++) {
                    $nextIndex = $index + 1;

                    $dataCandidate = [];
                    switch ($taskType) {
                        case "CREATE":
                            $dataCandidate = $this->performCreation($veoContent, $seasonNumber, $i, $nextIndex);
                            break;
                        case "ONLY_UPDATE_PLAYER":
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, true, false, true);
                            break;
                        case "UPDATE_PLAYER":
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, true, true, true);
                            break;
                        case "ONLY_UPDATE_FULL":
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, false, false);
                            break;
                        case "UPDATE_FULL":
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, false, true);
                            break;
                    }

                    if (empty($dataCandidate)) {
                        continue;
                    }

                    $veoContent['synced'] = true;
                    $veoContent['synced_id'] = $dataCandidate['news_id'];

                    $data[] = $dataCandidate;
                }
            }

            if (count($data) > 0) {
                $this->performEpisodeCreation($data);
            }
        }

        return $this->report;
    }

    public function handleLocal($apiData, $news, $taskType)
    {
        $processedLocalRecords = [];

        foreach ($apiData as $index => $veoContent) {
            $contentId = isset($veoContent['id']) ? $veoContent['id'] : 'неизвестный';

            $matched = $this->tryMatch($news, $veoContent);
            if (!$matched) {
                veolog("Пропуск API контента (ID: {$contentId}): не найдено соответствие в локальной базе", $this->logFile);
                continue;
            }

            $veoContent['synced_id'] = $matched['id'];
            $veoContent['xfields'] = $matched['xfields'];
            $veoContent['episodes'] = $matched['episodes'];

            try {

                $data = [];
                foreach ($veoContent['episodesBySeason'] as $seasonNumber => $value) {
                    for ($i = 1; $i <= $value; $i++) {
                        $nextIndex = $index + 1;

                        if ($taskType == "UPDATE_EXISTING") {
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, false, false);
                        } else {
                            $dataCandidate = $this->performUpdate($veoContent, $seasonNumber, $i, $nextIndex, true, false);
                        }

                        if (empty($dataCandidate)) {
                            continue;
                        }

                        $veoContent['synced'] = true;
                        $veoContent['synced_id'] = $dataCandidate['news_id'];

                        $data[] = $dataCandidate;

                        $processedLocalRecords[] = $matched['id'];
                    }
                }

                if (count($data) > 0) {
                    $this->performEpisodeCreation($data);
                }

            } catch (Exception $e) {
                $this->report['error']++;
                veolog("Ошибка при обновлении контента: " . $e->getMessage(), $this->logFile);
            }
        }

        $this->checkLocalRecords($news, $processedLocalRecords, 'imdbId');
        $this->checkLocalRecords($news, $processedLocalRecords, 'kinopoiskId');

        return $this->report;
    }

    private function performCreation($veoContent, $seasonNumber, $episodeNumber, $nextIndex)
    {
        $contentId = 'неизвестный';
        $contentTitle = 'без названия';

        if (!$veoContent['synced'] && !$this->matcherStrategy->validate($veoContent)) {
            $this->report['skip']++;
            $this->report['skip_nomatcher']++;
            veolog("Пропуск создания контента #{$nextIndex} (ID: {$contentId}): нет валидных данных для сопоставления", $this->logFile);
            return [];
        }

        if (!$veoContent['synced']) {
            $veoContent['synced_id'] = $this->performContentCreation($veoContent, $nextIndex, $contentId, $contentTitle);
        }

        if (!$veoContent['synced_id']) {
            $this->report['skip']++;
            $this->report['skip_nomatcher']++;
            veolog("Пропуск создания контента #{$nextIndex} (ID: {$contentId}): не удалось создать", $this->logFile);
            return [];
        }

        $this->performSeasonCreation($veoContent, $seasonNumber);

        $episodeData = [];
        $isEpisodeExists = false;
        if (isset($veoContent['episodes'][$seasonNumber][$episodeNumber])) {
            $isEpisodeExists = true;
            $episodeData = $veoContent['episodes'][$seasonNumber][$episodeNumber];

            $contentId = $episodeData['contentId'];
        } else if (isset($veoContent['id'])) {
            $contentId = $veoContent['id'];
        }

        if ($isEpisodeExists) {
            $this->report['skip']++;
            $this->report['skip_existing']++;
            veolog("Пропуск создания контента #{$nextIndex} (ID: {$contentId}): уже синхронизирован", $this->logFile);
            return [];
        }

        $veoContent['seasonNumber'] = $seasonNumber;
        $veoContent['episodeNumber'] = $episodeNumber;

        return $this->prepareEpisodeCreation($veoContent, $episodeData, $seasonNumber, $episodeNumber);
    }

    private function performUpdate($veoContent, $seasonNumber, $episodeNumber, $nextIndex, $isOnlyPlayerUpdate, $isCreationAllow, $isPlayerRewrite = false)
    {
        $contentId = 'неизвестный';

        $isEpisodeExists = false;
        if (isset($veoContent['episodes'][$seasonNumber][$episodeNumber])) {
            $isEpisodeExists = true;
            $episodeData = array_merge($veoContent, $veoContent['episodes'][$seasonNumber][$episodeNumber]);

            $contentId = $episodeData['id'];
        } else if (isset($veoContent['id'])) {
            $contentId = $veoContent['id'];
        }

        if ($isEpisodeExists && $episodeData['loaded'] && $isOnlyPlayerUpdate && !$isPlayerRewrite) {
            $this->report['skip']++;
            $this->report['skip_existing']++;
            veolog("Пропуск контента #{$nextIndex} (ID: {$contentId}): уже синхронизирован", $this->logFile);
            return [];
        }

        if (!$isEpisodeExists && $isCreationAllow && $this->matcherStrategy->validate($veoContent)) {
            $this->performContentCreation($veoContent, $seasonNumber, $episodeNumber, $nextIndex);
            return [];
        } else if (!$isEpisodeExists) {
            $this->report['skip']++;

            if ($isCreationAllow) {
                $this->report['skip_nomatcher']++;
            } else {
                $this->report['skip_nolocal']++;
            }
            veolog("Пропуск обновления #{$nextIndex} (ID: {$contentId}): нет валидных данных для сопоставления", $this->logFile);
            return [];
        }

        $this->performSeasonCreation($veoContent, $seasonNumber, $isOnlyPlayerUpdate);

        $episodeData['seasonNumber'] = $seasonNumber;
        $episodeData['episodeNumber'] = $episodeNumber;

        return $this->prepareEpisodeCreation($veoContent, $episodeData, $seasonNumber, $episodeNumber, $isOnlyPlayerUpdate);
    }

    private function performContentCreation($veoContent, $nextIndex, $contentId, $contentTitle)
    {
        veolog("Создание нового контента #{$nextIndex} (ID: {$contentId}, название: {$contentTitle})", $this->logFile);

        try {
            $id = $this->contentManager->create($veoContent);
            $this->report['add']++;

            veolog("Контент #{$nextIndex} успешно создан", $this->logFile);

            return $id;
        } catch (Exception $e) {
            $this->report['error']++;
            veolog("Ошибка при создании контента #{$nextIndex}: " . $e->getMessage(), $this->logFile);
        }

        return null;
    }

    private function performSeasonCreation($veoContent, $seasonNumber, $isOnlyPlayerUpdate = false)
    {
        global $db;

        $existed = $db->super_query("SELECT id FROM `" . PREFIX . "_series_seasons` WHERE news_id = {$veoContent['synced_id']} AND season_num = {$seasonNumber}");

        if ($isOnlyPlayerUpdate && !empty($existed) && $existed['id']) {
            return;
        }

        foreach ($this->settings['series-mapping']['season'] as $key => $value) {
            if (!$value) {
                continue;
            }

            $fields[$value] = veoMapField($key, $veoContent);
        }

        $contentTypeId = $veoContent['contentType']['id'];

        $metatitle = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metatitle"]) ?
            $this->settings["{$contentTypeId}-metatitle"] : '', $veoContent), 0, 255);
        $metakeywords = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metakeywords"]) ?
            $this->settings["{$contentTypeId}-metakeywords"] : '', $veoContent), 0, 255);
        $metadescr = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metadescription"]) ?
            $this->settings["{$contentTypeId}-metadescription"] : '', $veoContent), 0, 200);

        $data = [
            'news_id' => $veoContent['synced_id'],
            'season_num' => $seasonNumber,
            'metatitle' => $db->safesql($metatitle),
            'descr' => $db->safesql($metakeywords),
            'keywords' => $db->safesql($metadescr),
            'fields' => $db->safesql($this->mapFields($fields)),
            'date' => time(),
            'approve' => 1,
            'shorturl' => 0,
            'flag' => 0,
        ];

        $dublicators = [];
        foreach ($data as $key => $value) {
            $dublicators[] = "`{$key}` = '{$value}'";
        }

        $fields = "(`" . implode("`,`", array_keys($data)) . "`)";
        $values = "('" . implode("','", array_values($data)) . "')";
        $dublicators = implode(',', $dublicators);

        $db->query("INSERT INTO `" . PREFIX . "_series_seasons` {$fields} VALUES {$values} ON DUPLICATE KEY UPDATE {$dublicators}");
    }

    private function prepareEpisodeCreation($veoContent, $episodeData, $seasonNumber, $episodeNumber, $isOnlyPlayerUpdate = false)
    {
        global $db;

        $players = [];
        $fields = [];

        if (!empty($episodeData)) {
            $players = is_array($episodeData['players']) ? $episodeData['players'] : json_decode($episodeData['players'], true);
            $fields = xfieldsdataload($episodeData['fields']);
            $metaData = [
                'metatitle' => $episodeData['metatitle'],
                'keywords' => $episodeData['keywords'],
                'descr' => $episodeData['descr'],
            ];
        }

        $playerIndex = -1;
        foreach ($players as $key => $player) {
            $playerText = isset($player['text']) ? (string)$player['text'] : '';
            $playerLink = isset($player['link']) ? (string)$player['link'] : '';
            if (strpos($playerText, 'veoveo') !== false || strpos($playerLink, 'vv-player.php') !== false) {
                $playerIndex = $key;
                break;
            }
        }

        if ($playerIndex === -1) {
            $players[] = [
                'text' => 'veoveo',
                'link' => $this->buildPlayerLink($veoContent['id'], $seasonNumber, $episodeNumber)
            ];
        } else {
            $players[$playerIndex]['link'] = $this->buildPlayerLink($veoContent['id'], $seasonNumber, $episodeNumber);
        }

        if (!$isOnlyPlayerUpdate) {
            foreach ($this->settings['series-mapping']['episode'] as $key => $value) {
                if (!$value) {
                    continue;
                }

                $fields[$value] = veoMapField($key, $veoContent);
            }

            $contentTypeId = $veoContent['contentType']['id'];

            $metatitle = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metatitle"]) ?
                $this->settings["{$contentTypeId}-metatitle"] : '', $veoContent), 0, 255);
            $metakeywords = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metakeywords"]) ?
                $this->settings["{$contentTypeId}-metakeywords"] : '', $veoContent), 0, 255);
            $metadescr = mb_substr($this->handleMeta(!empty($this->settings["{$contentTypeId}-metadescription"]) ?
                $this->settings["{$contentTypeId}-metadescription"] : '', $veoContent), 0, 200);

            $metaData = [
                'metatitle' => '',
                'keywords' => '',
                'descr' => '',
            ];
            if ($metatitle) {
                $metaData['metatitle'] = $metatitle;
            }
            if ($metakeywords) {
                $metaData['keywords'] = $metakeywords;
            }
            if ($metadescr) {
                $metaData['descr'] = $metadescr;
            }
        }

        return [
            'news_id' => $veoContent['synced_id'],
            'season_num' => $seasonNumber,
            'episode_num' => $episodeNumber,
            'metatitle' => $db->safesql($metaData['metatitle']),
            'descr' => $db->safesql($metaData['descr']),
            'keywords' => $db->safesql($metaData['keywords']),
            'fields' => $db->safesql($this->mapFields($fields)),
            'players' => json_encode($players, JSON_UNESCAPED_UNICODE),
            'date' => time(),
            'approve' => 1,
            'flag' => 0,
        ];
    }

    private function handleMeta($template, $data)
    {
        return preg_replace_callback('/\{(.*?)\}/', function ($matches) use ($data) {
            return veoMapField($matches[1], $data);
        }, $template);
    }

    private function mapFields($fields)
    {
        $xfields = [];
        foreach ($fields as $key => $value) {
            if (empty($value)) {
                continue;
            }

            $xfields[] = $key . "|" . str_replace(["|", "'"], ['&#124;'], $value);
        }

        return implode('||', $xfields);
    }

    private function performEpisodeCreation($data)
    {
        global $db;

        $fields = ['news_id', 'season_num', 'episode_num', 'metatitle', 'descr', 'keywords', 'fields', 'players', 'date', 'approve', 'flag'];
        $fields = "(`" . implode("`,`", $fields) . "`)";
        $dublicators = [
            'metatitle = VALUES(metatitle)',
            'descr = VALUES(descr)',
            'keywords = VALUES(keywords)',
            'fields = VALUES(fields)',
            'players = VALUES(players)',
        ];
        $dublicators = implode(',', $dublicators);

        foreach ($data as $dataArray) {
            $values[] = "('" . implode("','", array_values($dataArray)) . "')";
        }
        $values = implode(',', $values);
        $cnt = count($data);

        try {
            $db->query("INSERT INTO `" . PREFIX . "_series_episodes` {$fields} VALUES {$values} ON DUPLICATE KEY UPDATE {$dublicators}");

            $this->report['handle_series'] += $cnt;
        } catch (Exception $e) {
            $this->report['error'] += $cnt;

            veolog("Ошибка при создании серий: " . $e->getMessage(), $this->logFile);
        }
    }

    private function tryMatch($news, $veoContent)
    {
        if (!empty($veoContent['imdbId']) && isset($news['imdbId'][$veoContent['imdbId']])) {
            return $news['imdbId'][$veoContent['imdbId']];
        }

        if (!empty($veoContent['kinopoiskId']) && isset($news['kinopoiskId'][$veoContent['kinopoiskId']])) {
            return $news['kinopoiskId'][$veoContent['kinopoiskId']];
        }

        return null;
    }

    private function checkLocalRecords($news, $processedLocalRecords, $key)
    {
        foreach ($news[$key] as $localRecord) {
            if (!in_array($localRecord['id'], $processedLocalRecords)) {
                $this->report['skip']++;
                $this->report['skip_nolocal']++;
            }
        }
    }

    public function handleRewrite($lastId, $pageSize)
    {
        global $db;

        $settings     = getNewVeoSettings();
        $fieldMapping = getVeoFieldMapping();

        $idField = isset($fieldMapping['id']) ? $fieldMapping['id'] : '';
        if (!$idField) {
            throw new Exception('Не замаплен xfield для Veo ID');
        }

        $safeIdField = $db->safesql($idField);
        $safeLastId  = (int)$lastId;
        $limit       = (int)$pageSize;

        $totalOnFirstPage = null;
        if ($safeLastId === 0) {
            $cntRow = $db->super_query("
                SELECT COUNT(se.id) AS cnt
                FROM " . PREFIX . "_series_episodes se
                JOIN " . USERPREFIX . "_post p ON p.id = se.news_id
                WHERE p.xfields LIKE '%{$safeIdField}|%'
                  AND (
                        se.players LIKE '%vv-player.php%'
                     OR se.players LIKE '%veoveo%'
                     OR se.players LIKE '%balancer-api/iframe%'
                  )
            ");
            $totalOnFirstPage = (int)$cntRow['cnt'];
        }

        $q = $db->query("
            SELECT se.id, se.news_id, se.season_num, se.episode_num, se.players, p.xfields
            FROM " . PREFIX . "_series_episodes se
            JOIN " . USERPREFIX . "_post p ON p.id = se.news_id
            WHERE se.id > {$safeLastId}
              AND p.xfields LIKE '%{$safeIdField}|%'
              AND (
                    se.players LIKE '%vv-player.php%'
                 OR se.players LIKE '%veoveo%'
                 OR se.players LIKE '%balancer-api/iframe%'
              )
            ORDER BY se.id ASC
            LIMIT {$limit}
        ");

        $cases   = [];
        $ids     = [];
        $maxId   = $safeLastId;
        $updated = 0;

        while ($row = $db->get_row($q)) {
            $seId = (int)$row['id'];
            if ($seId > $maxId) $maxId = $seId;

            $xf = xfieldsdataload($row['xfields']);
            $veoId = isset($xf[$idField]) ? trim($xf[$idField]) : '';
            if ($veoId === '') {
                continue;
            }

            $players = json_decode($row['players'], true);
            if (!is_array($players)) {
                continue;
            }

            $playerIndex = -1;
            foreach ($players as $key => $player) {
                $text = isset($player['text']) ? (string)$player['text'] : '';
                $link = isset($player['link']) ? (string)$player['link'] : '';
                if ($text === 'veoveo'
                    || strpos($link, 'vv-player.php') !== false
                    || strpos($link, 'balancer-api/iframe') !== false) {
                    $playerIndex = $key;
                    break;
                }
            }

            if ($playerIndex === -1) {
                continue;
            }

            $players[$playerIndex]['link'] = VeoContentManager::composePlayerUrl(
                $settings,
                $veoId,
                (int)$row['season_num'],
                (int)$row['episode_num']
            );

            $cases[$seId] = json_encode($players, JSON_UNESCAPED_UNICODE);
            $ids[]        = $seId;
            $updated++;
        }

        if (!empty($cases)) {
            $caseSql = '';
            foreach ($cases as $seId => $val) {
                $caseSql .= " WHEN {$seId} THEN '" . $db->safesql($val) . "'";
            }
            $idList = implode(',', $ids);
            $db->query("
                UPDATE " . PREFIX . "_series_episodes
                SET players = CASE id {$caseSql} END
                WHERE id IN ({$idList})
            ");
        }

        $this->report['update'] += $updated;
        veolog("REWRITE эпизодов (DLE Series): обновлено {$updated} записей, последний id={$maxId}", $this->logFile);

        return [
            'report'             => $this->report,
            'last_id'            => $maxId,
            'processed'          => $updated,
            'total_on_first_page' => $totalOnFirstPage,
        ];
    }
}