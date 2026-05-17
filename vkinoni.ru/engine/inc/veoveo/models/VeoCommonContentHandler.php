<?php

class VeoCommonContentHandler implements IContentHandler
{
    private $contentManager;
    private $matcherStrategy;
    private $report;
    private $logFile;

    public function __construct($settings, $contentManager, $matcherStrategy, $logFile)
    {
        $this->contentManager = $contentManager;
        $this->matcherStrategy = $matcherStrategy;
        $this->logFile = $logFile;
    }

    public function setReport($report)
    {
        $this->report = $report;
    }

    public function handle($res, $taskType)
    {
        foreach ($res['data'] as $index => $veoContent) {
            $contentId = isset($veoContent['id']) ? $veoContent['id'] : 'неизвестный';
            $contentTitle = isset($veoContent['title']) ? mb_substr($veoContent['title'], 0, 50) : 'без названия';

            $nextIndex = $index + 1;
            switch ($taskType) {
                case "CREATE":
                    $this->performSolidCreation($veoContent, $nextIndex, $contentId, $contentTitle);
                    break;
                case "ONLY_UPDATE_PLAYER":
                    $this->performSolidUpdate($veoContent, $nextIndex, $contentId, $contentTitle, true, false, ['playerLink']);
                    break;
                case "UPDATE_PLAYER":
                    $this->performSolidUpdate($veoContent, $nextIndex, $contentId, $contentTitle, true, true, ['playerLink']);
                    break;
                case "ONLY_UPDATE_FULL":
                    $this->performSolidUpdate($veoContent, $nextIndex, $contentId, $contentTitle, false, false);
                    break;
                case "UPDATE_FULL":
                    $this->performSolidUpdate($veoContent, $nextIndex, $contentId, $contentTitle, false, true);
                    break;
            }
        }

        return $this->report;
    }

    public function handleLocal($apiData, $news, $taskType)
    {
        $processedLocalRecords = [];

        foreach ($apiData as $veoContent) {
            $contentId = isset($veoContent['id']) ? $veoContent['id'] : 'неизвестный';

            $matched = $this->tryMatch($news, $veoContent);
            if (!$matched) {
                veolog("Пропуск API контента (ID: {$contentId}): не найдено соответствие в локальной базе", $this->logFile);
                continue;
            }

            $veoContent['synced_id'] = $matched['id'];
            $veoContent['xfields'] = $matched['xfields'];

            try {
                if ($taskType == "UPDATE_EXISTING") {
                    $this->contentManager->update($veoContent);
                    $this->report['update']++;

                    veolog("Контент успешно обновлен", $this->logFile);
                } else {
                    $this->contentManager->update($veoContent, ['playerLink']);
                    $this->report['update']++;

                    veolog("Плеер контента успешно обновлен", $this->logFile);
                }

                $processedLocalRecords[] = $matched['id'];
            } catch (Exception $e) {
                $this->report['error']++;
                veolog("Ошибка при обновлении контента: " . $e->getMessage(), $this->logFile);
            }
        }

        $this->checkLocalRecords($news, $processedLocalRecords, 'imdbId');
        $this->checkLocalRecords($news, $processedLocalRecords, 'kinopoiskId');

        return $this->report;
    }

    private function performSolidCreation($veoContent, $nextIndex, $contentId, $contentTitle)
    {
        if ($veoContent['synced']) {
            $this->report['skip']++;
            $this->report['skip_existing']++;
            veolog("Пропуск создания контента #{$nextIndex} (ID: {$contentId}): уже синхронизирован", $this->logFile);
            return;
        }

        if (!$this->matcherStrategy->validate($veoContent)) {
            $this->report['skip']++;
            $this->report['skip_nomatcher']++;
            veolog("Пропуск создания контента #{$nextIndex} (ID: {$contentId}): нет валидных данных для сопоставления", $this->logFile);
            return;
        }

        $this->performCreation($veoContent, $nextIndex, $contentId, $contentTitle);
    }

    private function performSolidUpdate($veoContent, $nextIndex, $contentId, $contentTitle, $isOnlyPlayerUpdate, $isCreationAllow, $fields = [])
    {
        if ($veoContent['loaded'] && $isOnlyPlayerUpdate) {
            $this->report['skip']++;
            $this->report['skip_existing']++;
            veolog("Пропуск контента #{$nextIndex} (ID: {$contentId}): уже синхронизирован", $this->logFile);
            return;
        }

        if (!$veoContent['synced'] && $isCreationAllow && $this->matcherStrategy->validate($veoContent)) {
            $this->performSolidCreation($veoContent, $nextIndex, $contentId, $contentTitle);
            return;
        } else if (!$veoContent['synced']) {
            $this->report['skip']++;

            if ($isCreationAllow) {
                $this->report['skip_nomatcher']++;
            } else {
                $this->report['skip_nolocal']++;
            }
            veolog("Пропуск обновления #{$nextIndex} (ID: {$contentId}): нет валидных данных для сопоставления", $this->logFile);
            return;
        }

        $this->performUpdate($veoContent, $nextIndex, $contentId, $fields);
    }

    private function performCreation($veoContent, $nextIndex, $contentId, $contentTitle)
    {
        veolog("Создание нового контента #{$nextIndex} (ID: {$contentId}, название: {$contentTitle})", $this->logFile);

        try {
            $this->contentManager->create($veoContent);
            $this->report['add']++;

            veolog("Контент #{$nextIndex} успешно создан", $this->logFile);
        } catch (Exception $e) {
            $this->report['error']++;
            veolog("Ошибка при создании контента #{$nextIndex}: " . $e->getMessage(), $this->logFile);
        }
    }

    private function performUpdate($veoContent, $nextIndex, $contentId, $fields = [])
    {
        veolog("Обновление #{$nextIndex} (ID: {$contentId}, CMS ID: {$veoContent['synced_id']})", $this->logFile);

        try {
            $this->contentManager->update($veoContent, $fields);
            $this->report['update']++;

            veolog("Запись #{$nextIndex} успешно обновлена", $this->logFile);
        } catch (Exception $e) {
            $this->report['error']++;
            veolog("Ошибка при обновлении плеера #{$nextIndex}: " . $e->getMessage(), $this->logFile);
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

        $idField      = isset($fieldMapping['id'])         ? $fieldMapping['id']         : '';
        $playerField  = isset($fieldMapping['playerLink']) ? $fieldMapping['playerLink'] : '';
        $seasonField  = isset($settings['season-number'])  ? $settings['season-number']  : '';
        $episodeField = isset($settings['episode-number']) ? $settings['episode-number'] : '';

        if (!$idField || !$playerField) {
            throw new Exception('Не замаплены xfields для Veo ID или ссылки на плеер');
        }

        $safeIdField = $db->safesql($idField);
        $safeLastId  = (int)$lastId;
        $limit       = (int)$pageSize;

        $totalOnFirstPage = null;
        if ($safeLastId === 0) {
            $cntRow = $db->super_query("
                SELECT COUNT(id) AS cnt FROM " . USERPREFIX . "_post
                WHERE xfields LIKE '%{$safeIdField}|%'
            ");
            $totalOnFirstPage = (int)$cntRow['cnt'];
        }

        $q = $db->query("
            SELECT id, xfields FROM " . USERPREFIX . "_post
            WHERE id > {$safeLastId}
              AND xfields LIKE '%{$safeIdField}|%'
            ORDER BY id ASC
            LIMIT {$limit}
        ");

        $cases   = [];
        $ids     = [];
        $maxId   = $safeLastId;
        $updated = 0;

        while ($row = $db->get_row($q)) {
            $xf = xfieldsdataload($row['xfields']);
            $veoId = isset($xf[$idField]) ? trim($xf[$idField]) : '';
            if ($veoId === '') {
                if ((int)$row['id'] > $maxId) $maxId = (int)$row['id'];
                continue;
            }

            $season  = ($seasonField  && !empty($xf[$seasonField]))  ? (int)$xf[$seasonField]  : null;
            $episode = ($episodeField && !empty($xf[$episodeField])) ? (int)$xf[$episodeField] : null;

            $xf[$playerField] = VeoContentManager::composePlayerUrl($settings, $veoId, $season, $episode);

            $pairs = [];
            foreach ($xf as $k => $v) {
                if (empty($v)) continue;
                $pairs[] = $k . '|' . str_replace('|', '&#124;', $v);
            }
            $newXfields = implode('||', $pairs);

            $id = (int)$row['id'];
            $cases[$id] = $newXfields;
            $ids[]      = $id;
            if ($id > $maxId) $maxId = $id;
            $updated++;
        }

        if (!empty($cases)) {
            $caseSql = '';
            foreach ($cases as $id => $val) {
                $caseSql .= " WHEN {$id} THEN '" . $db->safesql($val) . "'";
            }
            $idList = implode(',', $ids);
            $db->query("
                UPDATE " . USERPREFIX . "_post
                SET xfields = CASE id {$caseSql} END
                WHERE id IN ({$idList})
            ");
        }

        $this->report['update'] += $updated;
        veolog("REWRITE одиночных: обновлено {$updated} записей, последний id={$maxId}", $this->logFile);

        return [
            'report'              => $this->report,
            'last_id'             => $maxId,
            'processed'           => $updated,
            'total_on_first_page' => $totalOnFirstPage,
        ];
    }
}