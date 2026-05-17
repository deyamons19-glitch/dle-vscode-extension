<?php if (!isset($veoSettings['taskinfo'])): ?>
    <div class="veo-task-info veo-info">
        <div class="title">Добавление контента по расписанию</div>
        <p>
            Для того чтобы регулярно получать новый контент, рекомендуется настроить работу плагина через Cron.
            Подробнее узнать про Cron Вы можете в
            <a target="_blank" href="https://help.reg.ru/support/hosting/php-asp-net-i-skripty/planirovshchik-cron#0">инструкции</a>.
            <br><br>
            Для выполнения фоновых заданий плагина по Cron необходимо настроить файл vv-cron.php, который после установки плагина
            находится в корне Вашего сайта. Рекомендуется установить этот файл на ежеминутное исполнение, что соответствует
            строке в crontab:
        </p>
        <pre>
            * * * * * /your/path/to/site/vv-cron.php
        </pre>
        <p>
            /your/path/to/site/ - должен быть Вашим путем до сайта на сервере
            <br>
            <button class="mt-15 btn dont-show">Больше не показывать</button>
        </p>
    </div>
<?php endif; ?>

<div class="table-container">
    <table id="tasks">
    </table>
</div>

<script>
    $(document).ready(function () {
        var columns = [
            {
                "data": "id",
                "title": "ID",
                "sorting": false,
            },
            {
                "title": "Дата создания",
                "sorting": false,
                render: function (data, type, row) {
                    return new Intl.DateTimeFormat('ru-RU', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    }).format(new Date(row['date']));
                },
            },
            {
                "title": "Тип",
                "render": function (data, type, row) {
                    switch (row['type']) {
                        case "CREATE":
                            return "<b>Для выбранных по фильтру:</b> Только новый контент";
                        case "ONLY_UPDATE_PLAYER":
                            return "<b>Для выбранных по фильтру:</b> Только ссылку на плеер";
                        case "UPDATE_PLAYER":
                            return "<b>Для выбранных по фильтру:</b> Только ссылку на плеер + добавить недостающий контент";
                        case "ONLY_UPDATE_FULL":
                            return "<b>Для выбранных по фильтру:</b> Обновить все поля";
                        case "UPDATE_FULL":
                            return "<b>Для выбранных по фильтру:</b> Обновить все поля + добавить недостающий контент";
                        case "UPDATE_EXISTING":
                            return "<b>Перебор записей в локальной базе:</b> Обновить все поля";
                        case "UPDATE_EXISTING_PLAYER":
                            return "<b>Перебор записей в локальной базе:</b> Проставить только ссылку на плеер";
                        case "REWRITE_EXISTING_PLAYER":
                            return "<b>Перебор записей в локальной базе:</b> Обновить URL плееров по текущим настройкам";
                        default:
                            return "";
                    }
                },
                "sorting": false
            },
            {
                "title": "Прогресс",
                "render": function (data, type, row) {
                    return calcProgress(row.page, row.total_page, row['state'] === 'NEW') + '%';
                },
            },
            {
                "title": "Статистика",
                "render": function (data, type, row) {
                    if (row['report'] === '[]')
                    {
                        return "-";
                    }

                    var report = JSON.parse(row['report']);

                    var text = "";
                    if (report.skip)
                    {
                        text += `Пропущено (всего): ${report.skip}<br>`;
                    }
                    if (report.skip_existing)
                    {
                        text += `Пропущено (уже добавлено): ${report.skip_existing}<br>`;
                    }
                    if (report.skip_nomatcher)
                    {
                        text += `Пропущено (пустое поле kpid или др): ${report.skip_nomatcher}<br>`;
                    }
                    if (report.skip_nolocal)
                    {
                        text += `Пропущено (соответствий не найдено): ${report.skip_nolocal}<br>`;
                    }
                    if (report.skip_noepisodes)
                    {
                        text += `Пропущено (нет данных о сериях): ${report.skip_noepisodes}<br>`;
                    }
                    if (report.add)
                    {
                        text += `Добавлено новостей: ${report.add}<br>`;
                    }
                    if (report.update)
                    {
                        text += `Обновлено новостей: ${report.update}<br>`;
                    }
                    if (report.handle_series)
                    {
                        text += `Обработано эпизодов: ${report.handle_series}<br>`;
                    }
                    if (report.error)
                    {
                        text += `Произошла ошибка: ${report.error}<br>`;
                    }
                    if (report.total)
                    {
                        text += `Записей в задании: ${report.total}<br>`;
                    }

                    return text;
                },
                "sorting": false
            },
            {
                "title": "Статус",
                "render": function (data, type, row) {
                    switch (row['state']) {
                        case "NEW":
                            return "Создано";
                        case "IN_PROGRESS":
                            return "Выполняется";
                        case "QUEUED":
                            return "В очереди";
                        case "PAUSED":
                            return "Остановлено";
                        case "COMPLETED":
                            return "Завершено";
                        case "CANCELED":
                            return "Отменено";
                        default:
                            return "";
                    }
                },
                "sorting": false
            },
            {
                "title": "Повторяемое задание",
                "render": function (data, type, row) {
                    if (!row['is_repeatable']) {
                        return "Нет";
                    }

                    return `<p>Периодичность выполнения: ${row['interval']} ч<br>
                               Следующее выполнение: ${row['next_repeat']}</p>`;
                }
            },
            {
                "title": "Действия",
                "render": function (data, type, row) {
                    var params = JSON.parse(row['query']);
                    var startStop = '';

                    const queryParams = new URLSearchParams();

                    for (const key in params) {
                        if (params.hasOwnProperty(key)) {
                            if (Array.isArray(params[key])) {
                                params[key].forEach(value => {
                                    queryParams.append(key, value);
                                });
                            } else {
                                queryParams.append(key, params[key]);
                            }
                        }
                    }

                    queryParams.append('mod', 'veoveo');
                    queryParams.append('act', 'catalog_page');

                    if (row['is_repeatable'] && row['state'] !== 'PAUSED') {
                        startStop = `<button class="btn start-stop" data-id="${row['id']}" data-state="${row['state']}">Остановить</button>`;
                    } else if (row['is_repeatable'] && row['state'] === 'PAUSED') {
                        startStop = `<button class="btn start-stop" data-id="${row['id']}" data-state="${row['state']}">Возобновить</button>`;
                    }

                    switch (row['type']) {
                        case "CREATE":
                        case "ONLY_UPDATE_PLAYER":
                        case "UPDATE_PLAYER":
                        case "ONLY_UPDATE_FULL":
                        case "UPDATE_FULL":
                            return `
                            <a href="admin.php?${queryParams.toString()}" class="btn btn-primary">Перейти на фильтр в каталоге</a>
                            <button class="btn btn-secondary execute-task" data-id="${row['id']}">Запустить вручную</button>
                            ${startStop}
                            <button class="btn delete-task" data-id="${row['id']}">Удалить</button>`;
                        case "UPDATE_EXISTING":
                        case "UPDATE_EXISTING_PLAYER":
                        case "REWRITE_EXISTING_PLAYER":
                            return `
                            <button class="btn btn-secondary execute-task" data-id="${row['id']}">Запустить вручную</button>
                            ${startStop}
                            <button class="btn delete-task" data-id="${row['id']}">Удалить</button>`;
                        default:
                            return "";
                    }
                },
                "sorting": false,
            },
        ];

        var tasks = {
            pagination: {}
        }
        var tasksTable = $('#tasks').DataTable({
            columns: columns,
            searching: false,
            processing: true,
            serverSide: true,
            paging: true,
            autoWidth: false,
            language: {
                emptyTable: "По вашему запросу ничего не найдено",
                paginate: {
                    first: "",
                    previous: "",
                    next: "",
                    last: ""
                }
            },
            lengthChange: false,
            ajax: function (data, callback, settings) {
                var requestParams = {
                    mod: "veoveo",
                    ajax: true,
                    action: 'tasks',
                    pagination: {
                        type: 'page',
                        page: data.start / settings._iDisplayLength,
                        pageSize: tasks.pagination.pageSize ?? settings._iDisplayLength,
                    }
                };

                $.ajax({
                    method: 'GET',
                    data: requestParams,
                    success: function (response) {
                        callback({
                            draw: response.draw,
                            recordsTotal: response.total,
                            recordsFiltered: response.total,
                            data: response.data
                        });
                    },
                    error: function () {
                        Growl.error({
                            title: 'Ошибка',
                            text: `Не удалось выполнить запрос`
                        });
                    }
                });
            },
        });

        var taskIsRunning = true;
        $('#tasks').on('click', '.execute-task', function () {
            $('#veo-loader').show();
            $('.veo-status').html("Задание выполняется...");

            taskIsRunning = true;

            executeTask($(this).data('id'));
        });
        $('#tasks').on('click', '.start-stop', function () {
            var state = $(this).data('state');
            var targetState = 'PAUSED';
            if (state === 'PAUSED') {
                targetState = 'QUEUED';
            }

            $.ajax({
                method: 'GET',
                data: {
                    mod: "veoveo",
                    ajax: true,
                    action: 'update_task',
                    id: $(this).data('id'),
                    data: {
                        state: targetState,
                    }
                },
                success: function (response) {
                    Growl.info({
                        title: 'Запрос выполнен',
                        text: state === 'PAUSED' ? 'Задание добавлено в очередь' : 'Задание остановлено'
                    });

                    tasksTable.ajax.reload();
                },
                error: function () {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });
        $('#tasks').on('click', '.delete-task', function () {
            $.ajax({
                method: 'GET',
                data: {
                    mod: "veoveo",
                    ajax: true,
                    action: 'delete_task',
                    id: $(this).data('id'),
                },
                success: function (response) {
                    Growl.info({
                        title: 'Запрос выполнен',
                        text: `Задание удалено`
                    });

                    tasksTable.ajax.reload();
                },
                error: function () {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });
        $('#stopButton').on('click', function () {
            $('.veo-status').html("Остановка задания...");

            taskIsRunning = false;
        });
        $('.dont-show').on('click', function () {
            $.ajax({
                type: 'POST',
                data: {
                    mod: "veoveo",
                    ajax: true,
                    action: 'settings',
                    fields: {
                        taskinfo: true
                    },
                },
                success: function (response) {
                    location.reload();
                },
                error: function (xhr, status, error) {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });

        function executeTask(id) {
            $.ajax({
                method: 'GET',
                url: '/vv-cron.php',
                data: {
                    id: id,
                },
                success: function (response) {
                    try {
                        response = JSON.parse(response);
                    } catch (error) {
                        Growl.error({
                            title: 'Ошибка',
                            text: `Во время выполнения задания произошла ошибка`
                        });

                        saveToLog(`JS task error:: ${error.message}`);

                        $('#veo-loader').hide();
                        tasksTable.ajax.reload();

                        return;
                    }

                    switch (response.status) {
                        case "complete":
                            $('#veo-loader').hide();

                            Growl.info({
                                title: 'Запрос выполнен',
                                text: `Фоновое задание выполнено`
                            });
                            tasksTable.ajax.reload();

                            break;
                        case "progress":
                            var progress = calcProgress(response.page, response.total_page, false);

                            $('.veo-status').html(`Задание выполняется... ( ${progress}% )`);

                            if (!taskIsRunning) {
                                $('#veo-loader').hide();
                                tasksTable.ajax.reload();

                                break;
                            }

                            setTimeout(executeTask(id), 200);
                            break;
                        case "none":
                            $('#veo-loader').hide();
                            Growl.info({
                                title: 'Запрос выполнен',
                                text: `Задание уже выполнено`
                            });
                            break;
                        default:
                            $('#veo-loader').hide();

                            var text = Array.isArray(response.text) ? response.text.join('<br>') : response.text;

                            saveToLog(`JS task error:: ${text}`);

                            Growl.error({
                                title: 'Ошибка',
                                text: text
                            });

                            tasksTable.ajax.reload();
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    $('#veo-loader').hide();

                    tasksTable.ajax.reload();

                    saveToLog(`JS task error:: ${jqXHR.status}:: ${errorThrown}`);

                    Growl.error({
                        title: `Ошибка ${jqXHR.status}`,
                        text: `Не удалось выполнить запрос: ${errorThrown}`
                    });
                }
            });
        }
    });

    function calcProgress(page, totalPage, isNew)
    {
        var progress = 0;
        if (totalPage == 0) {
            progress = isNew ? 0 : 100;
        } else {
            progress = page / totalPage * 100;
        }

        return Math.round(progress);
    }

    function saveToLog(errorText)
    {
        $.ajax({
            method: 'POST',
            data: {
                mod: "veoveo",
                ajax: true,
                action: 'save_log',
                text: errorText,
            },
            success: function (response) {}
        });
    }
</script>