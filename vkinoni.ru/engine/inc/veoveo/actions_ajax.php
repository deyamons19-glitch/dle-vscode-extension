<?php
$client = $veoPlugin->resolveApiClient();
$contentApi = $client !== null ? new ContentApi($client) : null;
$filterApi = $client !== null ? new FilterApi($client) : null;

$res = [];
try {
    switch ($_REQUEST['action']) {
        case "save_log":
            $text = $_REQUEST['text'];
            if (!$text) {
                $res = ['result' => 'error', 'error' => 'Не передан текст ошибки'];
                break;
            }

            veolog($text, 'report');

            $res = ['result' => 'success'];
            break;
        case "download_log":
            $filename = $_REQUEST['filename'];
            if (!$filename) {
                $res = ['result' => 'error', 'error' => 'Не передано имя файла'];
                break;
            }

            $filepath = ENGINE_DIR . '/inc/veoveo/reports/' . $filename . '.log';

            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($filepath));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Expires: 0');

            readfile($filepath);
            return;
        case "clear_logs":
            foreach (["report", "task_report"] as $log) {
                file_put_contents(ENGINE_DIR . '/inc/veoveo/reports/' . $log . '.log', "");
            }

            $res = ['result' => 'success'];
            break;
        case "clear_log":
            $result = 'error';
            if (!$_REQUEST['filename']) {
                $res = ['result' => $result, 'error' => 'Не передано имя файла'];
                break;
            }

            if (file_put_contents(ENGINE_DIR . '/inc/veoveo/reports/' . $_REQUEST['filename'] . '.log', "") !== false) {
                $result = 'success';
            }

            $fileSize = getFileSize(ENGINE_DIR . '/inc/veoveo/reports/' . $_REQUEST['filename'] . '.log');

            $res = array_merge(['result' => $result], $fileSize);
            break;
        case "settings":
            $fields = isset($_REQUEST['fields']) && is_array($_REQUEST['fields']) ? $_REQUEST['fields'] : [];
            if (isset($fields['player-customization'])) {
                $pc = $fields['player-customization'];
                $fields['player-customization'] = is_array($pc) ? json_encode($pc, JSON_UNESCAPED_UNICODE) : (string) $pc;
            }

            $json = json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $file = ENGINE_DIR . '/data/veosettings.json';

            if (file_put_contents($file, $json) === false) {
                $res = ['result' => 'error', 'error' => 'Не удалось записать veosettings.json'];
                break;
            }

            $res = ['result' => 'success'];
            break;
        case "field_mapping":
            $values = [];
            foreach ($_REQUEST['fields'] as $key => $value) {
                $key = $db->safesql($key);
                $value = $db->safesql($value);
                $values[] = "('$key', '$value')";
            }

            $values_str = implode(', ', $values);

            $db->query("
                INSERT INTO " . PREFIX . "_veo_field_mapping (veo_field, field)
                VALUES $values_str
                ON DUPLICATE KEY UPDATE
                    field = VALUES(field);
            ");

            getVeoFieldMapping(true);

            $res = ['result' => 'success'];
            break;
        case "category_mapping":
            $file = ENGINE_DIR . '/data/veocategories.json';
            $json = json_encode($_REQUEST['categories'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            if (!file_put_contents($file, $json) !== false) {
                $res = ['result' => 'error'];
                break;
            }

            $res = ['result' => 'success'];
            break;
        case "filter_category":
        case "filter_year":
        case "filter_country":
        case "filter_language":
        case "filter_genre":
        case "filter_streamQuality":
            $res = getVeoFilter($filterApi, $_REQUEST['action']);
            break;
        case "new_task":
            $task = new VeoTask();
            $taskId = $task->create($_REQUEST['data']);
            if (!$taskId) {
                $res = ['error' => 'Не удалось выполнить запрос'];
                break;
            }

            $res = ['id' => $taskId];
            break;
        case "update_task":
            $task = new VeoTask();
            if (!$task->update($_REQUEST['id'], $_REQUEST['data']))
                $res = ['error' => 'Не удалось выполнить запрос'];
            break;
        case "delete_task":
            $task = new VeoTask();
            if (!$task->delete($_REQUEST['id']))
                $res = ['error' => 'Не удалось выполнить запрос'];
            break;
        case "tasks":
            $task = new VeoTask();
            $res = $task->getTasks($_REQUEST['pagination']['page'], $_REQUEST['pagination']['pageSize']);
            break;
        case "fetch_poster":
            $url = isset($_REQUEST['url']) ? trim($_REQUEST['url']) : '';
            if (!$url) {
                $res = ['error' => 'Не передана ссылка на постер'];
                break;
            }

            $imageData = @file_get_contents($url);
            if ($imageData === false || strlen($imageData) === 0) {
                $res = ['error' => 'Не удалось скачать постер — изображение недоступно по ссылке'];
                break;
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->buffer($imageData);
            if (strpos($mime, 'image/') !== 0) {
                $res = ['error' => 'Постер не является изображением (получен тип: ' . $mime . ')'];
                break;
            }

            $name = basename(parse_url($url, PHP_URL_PATH) ?: '');
            $mimeSubtype = explode('/', $mime)[1];
            $res = ['mime' => $mimeSubtype, 'name' => $name, 'data' => base64_encode($imageData)];
            break;
        case "map_content":
            $veoContent = new VeoContentManager(
                $veoPlugin->resolveApiClient(),
                $veoNewSettings,
                $fieldMapping,
                getVeoCategoryMapping(),
                $veoPlugin->resolveStrategy(),
                'task_report'
            );

            $fieldsForMap = $_REQUEST['fields'];
            if (!empty($fieldsForMap['id']) && $veoPlugin->isValid) {
                $apiBody = $contentApi->getContent($fieldsForMap['id'])['body'];
                $fieldsForMap = array_replace($apiBody, $fieldsForMap);
            }

            $res = [
                'data' => $veoContent->mapFields($fieldsForMap),
                'categories' => $veoContent->mapCategories($fieldsForMap)
            ];

            break;
        case "content":
            $request = [];
            foreach ($_REQUEST['filters'] as $key => $value) {
                if (!empty($_REQUEST['filters'][$key])) {
                    $request[$key] = $_REQUEST['filters'][$key];
                }
            }

            if (empty($_REQUEST['pagination'])) {
                $request['pagination'] = [
                    'type' => 'page',
                    'pageSize' => 10,
                    'page' => 1,
                ];
            } else {
                $request['pagination'] = $_REQUEST['pagination'];
            }

            if (!$veoPlugin->isValid) {
                $res = ['error' => 'Не удалось выполнить запрос - не заданы важные для работы значения'];
                break;
            }

            $veoContent = new VeoContentManager(
                $veoPlugin->resolveApiClient(),
                $veoNewSettings,
                $fieldMapping,
                getVeoCategoryMapping(),
                $veoPlugin->resolveStrategy(),
                'task_report'
            );

            $res = $contentApi->getLightContents($request);
            $res = $res['body'];
            $res['data'] = $veoContent->enrich($res['data']);

            break;
        case "single_content":
            if (empty($_REQUEST['id'])) {
                $res = ['error' => 'Не удалось выполнить запрос'];
                break;
            }

            try {
                $apiClient = $veoPlugin->resolveApiClient();
                $apiClient->setDecodeJson(true);

                $veoContent = new VeoContentManager(
                    $apiClient,
                    $veoNewSettings,
                    $fieldMapping,
                    getVeoCategoryMapping(),
                    $veoPlugin->resolveStrategy(),
                    'task_report'
                );

                $res = $contentApi->getContent($_REQUEST['id']);
                $res = $res['body'];

                if (!in_array($res['contentType']['id'], VeoConfig::resolveContentTypesWithEpisodes())) {
                    unset($res['seasonsCount']);
                    unset($res['episodesCount']);
                }
            } catch (Exception $ex) {
                veolog("Не удалось выполнить запрос: {$ex->getMessage()}", 'report');

                $res = ['error' => 'Не удалось выполнить запрос'];
            }

            break;
        default:
            $res = ['error' => 'Не удалось выполнить запрос'];
            break;
    }
} catch (Exception $e) {
    $res = ['error' => 'Не удалось выполнить запрос'];

    veolog("Не удалось выполнить запрос: {$e->getMessage()}", 'report');
}

if (is_array($res)) {
    $res = json_encode($res);
}
echo $res;
?>