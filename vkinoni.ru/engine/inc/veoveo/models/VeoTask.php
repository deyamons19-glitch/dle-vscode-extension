<?php

class VeoTask
{
    private $logFile;

    public function __construct($logFile = 'report')
    {
        $this->logFile = $logFile;
    }

    public function create($data)
    {
        global $db;

        veolog("Создание новой задачи планировщика", $this->logFile);

        $state = 'NEW';

        extract($data);

        $report = is_array($report) ? $report : [];

        $type = $db->safesql($type);
        $interval = $interval ? $db->safesql($interval) : 0;
        $totalPage = $totalPage ? $db->safesql($totalPage) : 0;
        $state = $db->safesql($state);
        $query = $db->safesql(json_encode($query));
        $report = $db->safesql(json_encode($report));

        veolog("Параметры задачи: тип={$type}, повторяемая={$isRepeatable}, интервал={$interval}, страниц={$totalPage}", $this->logFile);

        try {
            $db->query("INSERT INTO " . PREFIX . "_veo_task_scheduler 
            SET `type`='{$type}', `is_repeatable`={$isRepeatable}, `interval`='{$interval}', `total_page`='{$totalPage}', `state`='{$state}', `report`='{$report}', `query`='{$query}';");

            $taskId = $db->insert_id();
            veolog("Задача успешно создана с ID: {$taskId}", $this->logFile);

            return $taskId;
        } catch (Exception $ex) {
            veolog("Ошибка при создании задачи: " . $ex->getMessage(), $this->logFile);
            return false;
        }
    }

    public function update($id, $data)
    {
        global $db;

        veolog("Обновление задачи ID: {$id}", $this->logFile);

        if (!is_array($data) || empty($data)) {
            veolog("Ошибка: данные для обновления задачи пусты или не являются массивом", $this->logFile);
            return false;
        }

        $allowedFields = ['page', 'total_page', 'state', 'report', 'next_repeat', 'retry'];
        $setClauses = [];

        try {
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $value = $data[$field];

                    if ($field === 'report') {
                        $value = is_array($value) ? json_encode($value) : '[]';
                        $value = "'" . $db->safesql($value) . "'";
                    } elseif (is_numeric($value)) {
                        $value = $db->safesql($value);
                    } else {
                        $value = "'" . $db->safesql($value) . "'";
                    }

                    $setClauses[] = "{$field}={$value}";
                }
            }

            if (empty($setClauses)) {
                veolog("Ошибка: нет полей для обновления задачи {$id}", $this->logFile);
                return false;
            }

            $setSql = implode(", ", $setClauses);
            veolog("Обновляем поля задачи {$id}: " . implode(', ', array_keys($data)), $this->logFile);

            $result = $db->query("UPDATE " . PREFIX . "_veo_task_scheduler SET {$setSql} WHERE id={$id};");

            if ($result) {
                veolog("Задача {$id} успешно обновлена", $this->logFile);
            } else {
                veolog("Ошибка при обновлении задачи {$id}", $this->logFile);
            }
        } catch (Exception $ex) {
            veolog("Ошибка при обновлении задачи: " . $ex->getMessage(), $this->logFile);
        }

        return $result;
    }

    public function delete($id)
    {
        global $db;

        $id = $db->safesql($id);

        try {
            $db->query("DELETE FROM " . PREFIX . "_veo_task_scheduler WHERE id={$id}");
            veolog("Задача {$id} успешно удалена", $this->logFile);

        } catch (Exception $ex) {
            veolog("Ошибка при удалении задачи {$id}", $this->logFile);

            return false;
        }

        return true;
    }

    public function getTasks($page, $limit, $where = [], $or = false)
    {
        global $db;

        if (!$limit) {
            $limit = 10;
        }

        $operator = " AND ";
        if ($or) {
            $operator = " OR ";
        }

        $whereClause = "";
        if (!empty($where)) {
            $whereClause = " WHERE " . implode($operator, $where);
        }

        $draw = isset($_SESSION['veo']['draw']) ? $_SESSION['veo']['draw'] : 0;
        $draw++;

        $_SESSION['veo']['draw'] = $draw;

        $limitSql = "";
        if ($limit !== "none") {
            $offset = $db->safesql($page * $limit);
            $limit = $db->safesql($limit);

            $limitSql = "LIMIT {$limit} OFFSET {$offset}";
        }

        $totalCount = $db->super_query("SELECT count(id) as total_count FROM " . PREFIX . "_veo_task_scheduler {$whereClause}");
        $totalCount = $totalCount['total_count'];

        $tasks = [];
        $query = $db->query("SELECT * FROM " . PREFIX . "_veo_task_scheduler {$whereClause} ORDER BY id DESC {$limitSql}");

        while ($row = $db->get_row($query)) {
            if (!$row['report']) {
                $row['report'] = "{}";
            }

            $row['is_repeatable'] = (bool)$row['is_repeatable'];

            $tasks[] = $row;
        }

        return ['data' => $tasks, 'total' => $totalCount, 'draw' => $draw];
    }
}