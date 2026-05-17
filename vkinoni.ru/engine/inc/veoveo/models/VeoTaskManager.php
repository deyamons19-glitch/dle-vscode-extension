<?php

/**
 * Планировщик заданий (единый файл для DLE и WordPress, см. plugin/image.dockerfile).
 *
 * VEO-4203: контракт с обработчиком — IContentHandler::handle($res, $taskType) и
 * handleLocal($apiData, $news, $taskType). При мерже в master не оставлять «смесь»:
 * если подтянуть сюда старый handle(query, addMissing, fields, page) и ветки
 * CATALOG/LOCAL без одновременного обновления IContentHandler, VeoCommonContentHandler
 * и всех реализаций IContentHandler, крон и ручной запуск задач сломаются
 * (ArgumentCountError / неверная логика create vs update).
 */
class VeoTaskManager
{
    private $contentHandler;
    private $contentManager;
    private $taskManager;
    private $retryLimit;
    private $pageSize;
    private $report;
    private $logFile;

    public function __construct($taskManager, $contentHandler, $contentManager, $retryLimit, $pageSize, $logFile)
    {
        $this->taskManager = $taskManager;
        $this->contentHandler = $contentHandler;
        $this->contentManager = $contentManager;
        $this->retryLimit = $retryLimit;
        $this->pageSize = $pageSize;
        $this->logFile = $logFile;
        $this->report = [
            'skip' => 0,
            'skip_existing' => 0,
            'skip_nomatcher' => 0,
            'skip_nolocal' => 0,
            'skip_noepisodes' => 0,
            'add' => 0,
            'update' => 0,
            'handle_series' => 0,
            'error' => 0,
            'total' => 0,
        ];
    }

    public function executeTasks($isHandExecution)
    {
        if ($isHandExecution) {
            $taskId = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
            if ($taskId <= 0) {
                return json_encode([
                    'status' => 'error',
                    'text'    => 'Некорректный id задания',
                ]);
            }
            $tasks = $this->taskManager->getTasks(0, 1, ["id = {$taskId}"]);
        } else {
            $tasks = $this->taskManager->getTasks(0, 'none', ["state IN ('NEW','IN_PROGRESS')", "is_repeatable = 1"], true);
        }

        if (empty($tasks)) {
            return json_encode(['status' => 'none']);
        }

        $response = ['status' => 'none'];
        foreach ($tasks['data'] as $task) {
            if ($task['state'] === 'CANCELED' && $task['retry'] >= $this->retryLimit) {
                continue;
            }

            if (!$task['is_repeatable'] && !in_array($task['state'], ['NEW', 'IN_PROGRESS'])) {
                continue;
            }

            if (!$isHandExecution && $task['is_repeatable'] && strtotime($task['next_repeat']) > time()) {
                continue;
            }

            if (!$isHandExecution && $task['is_repeatable'] && $task['state'] === 'PAUSED') {
                continue;
            }

            $page = $task['page'] ?: 1;
            if ($task['is_repeatable'] && $task['state'] === 'QUEUED') {
                $page = 1;
            }

            try {
                $updateData = ['state' => 'IN_PROGRESS', 'retry' => $task['retry'] + 1];

                veolog("======================= Запуск задания {$task['id']}, с типом {$task['type']}, page: {$page} =======================", $this->logFile);

                switch ($task['type']) {
                    case "CREATE":
                    case "ONLY_UPDATE_PLAYER":
                    case "ONLY_UPDATE_FULL":
                    case "UPDATE_PLAYER":
                    case "UPDATE_FULL":
                        $res = $this->handle($task['query'], $task['type'], $page);
                        break;
                    case "UPDATE_EXISTING":
                    case "UPDATE_EXISTING_PLAYER":
                        // api нумерация начинается с 1, здесь сделаем хак на -1
                        $res = $this->handleLocal($task['type'], $page - 1);
                        break;
                    case "REWRITE_EXISTING_PLAYER":
                        $res = $this->handleRewrite($task, $page - 1);
                        break;
                    default:
                        throw new Exception("Некорректный тип задания {$task['type']}");
                }

                $page++;

                if (!isset($res['meta']['total'])) {
                    throw new Exception("Пустой или некорректный ответ");
                }

                $response = ['status' => 'progress'];

                if ($page > $res['meta']['pages']) {
                    $page = $res['meta']['pages'];
                    $updateData['state'] = $task['is_repeatable'] ? 'QUEUED' : 'COMPLETED';
                    $updateData['next_repeat'] = date("Y-m-d H:i:s", time() + $task['interval'] * 3600);

                    veolog("======================= Задание завершено успешно {$task['id']} =======================", $this->logFile);

                    if ($task['type'] === 'REWRITE_EXISTING_PLAYER' && function_exists('clear_cache')) {
                        clear_cache();
                        veolog("REWRITE: кеш DLE очищен после завершения задания {$task['id']}", $this->logFile);
                    }

                    $response['status'] = 'complete';
                } else {
                    $response['page'] = $page;
                    $response['total_page'] = $res['meta']['pages'];
                }

                $taskReport = json_decode($task['is_repeatable'] && in_array($task['state'], ['QUEUED', 'PAUSED', 'CANCELED']) ? "{}" : $task['report'], true);
                foreach ($res['report'] as $key => $value) {
                    if (!isset($taskReport[$key]) || $key == 'total') {
                        $taskReport[$key] = $value;
                    } else {
                        $taskReport[$key] += $value;
                    }
                }

                $updateData = array_merge($updateData, [
                    'report' => $taskReport,
                    'page' => $page,
                    'total_page' => $res['meta']['pages']
                ]);
            } catch (Exception $ex) {
                $updateData['state'] = 'CANCELED';

                $response = ['status' => 'error', 'text' => 'Ошибка при выполнении задания'];

                if ($task['is_repeatable']) {
                    $updateData['next_repeat'] = date("Y-m-d H:i:s", time() + $task['interval'] * 3600);
                }

                veolog("Ошибка при выполнении задания: code {$ex->getCode()} message: " . $ex->getMessage() . "\r\n" . $ex->getTraceAsString(), $this->logFile);
            }

            $this->taskManager->update($task['id'], $updateData);
        }

        return json_encode($response);
    }

    private function handle($query, $taskType, $page)
    {
        veolog("Начало обработки задания: тип={$taskType}, страница={$page}, размер страницы={$this->pageSize}", $this->logFile);

        try {
            $res = $this->contentManager->apiRequest($query, $page, $this->pageSize);
            veolog("API запрос выполнен успешно. Получено элементов: " . count($res['data']) . ", общий count: " . $res['meta']['total'], $this->logFile);
        } catch (Exception $e) {
            veolog("Ошибка при выполнении API запроса в методе handle: " . $e->getMessage(), $this->logFile);
            return ['meta' => ['total' => 0, 'pages' => 0], 'report' => $this->report];
        }

        $this->report['total'] = $res['meta']['total'];

        $res['data'] = $this->contentManager->enrich($res['data']);

        $this->contentHandler->setReport($this->report);
        $res['report'] = $this->contentHandler->handle($res, $taskType);

        veolog("Завершение обработки {$taskType}: пропущено={$this->report['skip']}, добавлено={$this->report['add']}, обновлено={$this->report['update']}, всего={$this->report['total']}", $this->logFile);

        return $res;
    }

    private function handleLocal($taskType, $page)
    {
        $news = $this->contentManager->localRequest($page, $this->pageSize);
        $cnt = $news['total'];
        $processedRows = $news['processedRows'];
        $skippedNoMatcher = $news['skippedNoMatcher'];
        $imdbIds = $news['imdbIds'];
        $kinopoiskIds = $news['kinopoiskIds'];

        $cntNews = count($news['imdbId']) + count($news['kinopoiskId']);
        veolog("Обработано записей из БД: {$processedRows}, пропущено без поля сопоставления: {$skippedNoMatcher}, готово для API: " . $cntNews, $this->logFile);

        $this->report['skip'] = $skippedNoMatcher;
        $this->report['skip_nomatcher'] = $skippedNoMatcher;

        if (!$cntNews) {
            veolog("Не найдено новостей для простановки плееров", $this->logFile);
            return ['meta' => ['total' => $cnt, 'pages' => ceil($cnt / $this->pageSize)], 'report' => $this->report];
        }

        $apiData = [];

        try {
            $imdbIds = $this->filterIds($imdbIds);
            $kinopoiskIds = $this->filterIds($kinopoiskIds);

            if (count($imdbIds) > 0) {
                $res = $this->contentManager->apiRequest(['imdbId' => $imdbIds], 1, count($imdbIds));
                $apiData = $this->mergeUniqueData($apiData, $res['data']);
            } else {
                veolog("Нет значений imdbId для запроса по api", $this->logFile);
            }

            if (count($kinopoiskIds) > 0) {
                $res = $this->contentManager->apiRequest(['kinopoiskId' => $kinopoiskIds], 1, count($kinopoiskIds));
                $apiData = $this->mergeUniqueData($apiData, $res['data']);
            } else {
                veolog("Нет значений kinopoiskId для запроса по api", $this->logFile);
            }

            veolog("API запрос выполнен успешно. Получено элементов: " . count($apiData), $this->logFile);
        } catch (Exception $e) {
            veolog("Ошибка при выполнении API запроса в методе handle: " . $e->getMessage(), $this->logFile);
            return ['meta' => ['total' => $cnt, 'pages' => ceil($cnt / $this->pageSize)], 'report' => $this->report];
        }

        $this->contentHandler->setReport($this->report);
        foreach ($this->contentHandler->handleLocal($apiData, $news, $taskType) as $key => $value) {
            if (!isset($this->report[$key]) || $key == 'total') {
                $this->report[$key] = $value;
            } else {
                $this->report[$key] += $value;
            }
        }

        $res['meta'] = ['total' => $cnt, 'pages' => ceil($cnt / $this->pageSize)];
        $res['report'] = $this->report;

        veolog("Завершение handleExisting {$taskType}: пропущено={$this->report['skip']}, добавлено={$this->report['add']}, обновлено={$this->report['update']}, всего страниц=" . ceil($cnt / $this->pageSize), $this->logFile);

        return $res;
    }

    private function handleRewrite($task, $page)
    {
        $rewritePageSize = 200;

        $taskReport = json_decode($task['report'] ?: '{}', true);
        if (!is_array($taskReport)) $taskReport = [];

        $lastId = ($page > 0 && isset($taskReport['last_id'])) ? (int)$taskReport['last_id'] : 0;

        veolog("REWRITE: старт page={$page}, lastId={$lastId}, pageSize={$rewritePageSize}", $this->logFile);

        $this->contentHandler->setReport($this->report);
        $result = $this->contentHandler->handleRewrite($lastId, $rewritePageSize);

        if ($lastId === 0 && isset($result['total_on_first_page']) && $result['total_on_first_page'] !== null) {
            $total = (int)$result['total_on_first_page'];
        } else {
            $total = isset($taskReport['total']) ? (int)$taskReport['total'] : 0;
        }

        $report = isset($result['report']) && is_array($result['report']) ? $result['report'] : $this->report;
        $report['total']   = $total;
        $report['last_id'] = $result['last_id'];

        $processed = isset($result['processed']) ? (int)$result['processed'] : 0;

        if ($total > 0) {
            $pages = max(1, (int)ceil($total / $rewritePageSize));
        } else {
            $pages = $page + 1;
        }

        if ($processed === 0) {
            $pages = $page + 1;
        }

        veolog("REWRITE: итог page={$page}, processed={$processed}, lastId={$result['last_id']}, total={$total}, pages={$pages}", $this->logFile);

        return [
            'meta'   => ['total' => $total, 'pages' => $pages],
            'report' => $report,
        ];
    }

    private function mergeUniqueData($current, $newData)
    {
        foreach ($newData as $newContent) {
            if (!isset($current[$newContent['id']])) {
                $current[$newContent['id']] = $newContent;
            }
        }

        return $current;
    }

    private function filterIds($ids)
    {
        return array_filter($ids, function ($value) {
            return $value !== null && $value !== '';
        });
    }
}