<div class="veo-catalog">
    <div class="veo-filters">
        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="contentTypeId" data-placeholder="Тип контента"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_category">
            </select>
        </div>

        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="year" data-placeholder="Год"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_year">
            </select>
        </div>
        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="genreId" data-placeholder="Жанр"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_genre">
            </select>
        </div>
        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="countryId" data-placeholder="Страна"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_country">
            </select>
        </div>
        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="languageId" data-placeholder="Язык"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_language">
            </select>
        </div>
        <div class="veo-col-auto">
            <select class="filter-select" multiple="multiple" name="streamQuality" data-placeholder="Качество"
                    data-ajax--url="?mod=veoveo&ajax=true&action=filter_streamQuality">
            </select>
        </div>
        <div class="veo-col-auto">
            <div class="search-container">
                <input type="text" class="search-input" placeholder="Поиск">
                <span class="search-icon"><i class="fa fa-search"></i></span>
            </div>
        </div>
        <div class="veo-col-auto">
            <button class="extend-filters-btn"><b>Доп.фильтры</b></button>
        </div>

        <button class="clear-btn"><i class="fa fa-trash"></i> <b>Очистить</b></button>
    </div>

    <div class="collapse extended-filters">
        <div class="veo-filters">
            <div class="veo-col-auto">
                <h5>По кинопоиск Id</h5>
                <textarea placeholder="Список через запятую" name="kinopoiskId"></textarea>
            </div>
            <div class="veo-col-auto">
                <h5>По imdb Id</h5>
                <textarea placeholder="Список через запятую" name="imdbId"></textarea>
            </div>
        </div>
    </div>

    <div class="veo-filters">
        <label class="veo-content-select">
            <input class="form-control" name="isLgbt" type="checkbox" value="1"
                   data-placeholder="Игнорировать ЛГБТ-материалы">
            <span class="checkmark"></span>
            Не отображать контент с ЛГБТ-материалами
        </label>
    </div>

    <div class="table-container">
        <table id="veo-content">
        </table>
    </div>

    <div class="veo-catalog-actions">
        <div class="button-containers">
            <button class="btn btn-primary mr-10" data-toggle="modal" data-target="#taskModal">Запланировать задание
            </button>
            <div class="task-select">
                Выбрано <b></b>
            </div>
        </div>
        <div class="button-container-selection">
            <button class="btn clear-selection">Сбросить</button>
        </div>
    </div>

    <div class="modal" id="movieModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <h1></h1>
                <div class="veo-content-modal">
                    <div class="veo-poster">
                        <img src="">
                    </div>
                    <div class="veo-content-info">
                        <div class="veo-content-info-text"></div>
                    </div>
                </div>
                <div class="form-divider"></div>
                <br>
                <div class="veo-player-container">
                    <iframe></iframe>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="taskModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <h1>Новое фоновое задание</h1>
                <p>С помощью этой формы Вы можете создать задание для обработки контента, для запуска/отслеживания
                    прогресса перейдите на вкладку <b>планировщик</b></p>

                <div class="form-field">
                    <select name="type">
                        <option value="">Выберите тип операции</option>
                        <optgroup label="Для выбранных по фильтру">
                            <option value="CREATE">Добавить только новые записи</option>
                            <option value="ONLY_UPDATE_PLAYER">Проставить только ссылку на плеер</option>
                            <option value="ONLY_UPDATE_FULL">Обновить все поля</option>
                            <option value="UPDATE_PLAYER">Проставить только ссылку на плеер + добавить отсутствующие
                                записи
                            </option>
                            <option value="UPDATE_FULL">Обновить все поля + добавить отсутствующие записи</option>
                        </optgroup>
                        <optgroup label="Перебор записей в локальной базе">
                            <option value="UPDATE_EXISTING">Обновить все поля</option>
                            <option value="UPDATE_EXISTING_PLAYER">Проставить только ссылку на плеер</option>
                            <option value="REWRITE_EXISTING_PLAYER">Обновить URL плееров по текущим настройкам</option>
                        </optgroup>
                    </select>

                    <div class="task-infos">
                        <div class="task-info" data-value="CREATE">
                            <p>Будет добавлено задание на создание только отсутствующих записей по следующим
                                фильтрам:</p>
                            <div class="filters"></div>
                        </div>
                        <div class="task-info" data-value="ONLY_UPDATE_PLAYER">
                            <p>Будет добавлено задание на установку только ссылки на плеер (отсутствующие записи будут
                                игнорироваться) по следующим фильтрам:</p>
                            <div class="filters"></div>
                        </div>
                        <div class="task-info" data-value="ONLY_UPDATE_FULL">
                            <p>Будет добавлено задание на обновление всеx полей (отсутствующие записи будут
                                игнорироваться), для которых указано сопоставление полей
                                <b>(если сопоставление не указано - поле не меняется)</b>, по следующим фильтрам:</p>
                            <div class="filters"></div>
                        </div>
                        <div class="task-info" data-value="UPDATE_PLAYER">
                            <p>Будет добавлено задание на установку только ссылки на плеер, отсутствующие записи будут
                                добавлены по следующим фильтрам:</p>
                            <div class="filters"></div>
                        </div>
                        <div class="task-info" data-value="UPDATE_FULL">
                            <p>Будет добавлено задание на обновление всеx полей, для которых указано сопоставление полей
                                <b>(если сопоставление не указано - поле не меняется)</b>, отсутствующие записи будут
                                добавлены по следующим фильтрам:</p>
                            <div class="filters"></div>
                        </div>
                        <div class="task-info" data-value="UPDATE_EXISTING">
                            <p>Будет добавлено задание на поиск в Вашей базе всех записей без ссылки на плеер
                                и обновления всех полей, для которых указано сопоставление полей <b>(если
                                    сопоставление не указано - поле не меняется)</b></p>
                            <div class="count"></div>
                        </div>
                        <div class="task-info" data-value="UPDATE_EXISTING_PLAYER">
                            <p>Будет добавлено задание на поиск в Вашей базе всех записей без ссылки на плеер
                                и проставление только ссылки на плеер</p>
                            <div class="count"></div>
                        </div>
                        <div class="task-info" data-value="REWRITE_EXISTING_PLAYER">
                            <p>Перестраивает URL плеера у всех записей, созданных плагином
                                (поиск по xfield Veo ID), согласно текущим настройкам:
                                <b>«Отключить проксирование плеера»</b>, api-domain, api-token,
                                номера сезона/серии. Запросы к API не выполняются. Работает для
                                одиночных фильмов, сериалов в режиме эпизодов и сериалов через DLE Series.</p>
                            <div class="count"></div>
                        </div>
                    </div>
                </div>
                <div class="form-divider"></div>
                <div class="form-field">
                    <label class="veo-content-select">
                        <input class="form-control" name="is_repeatable" type="checkbox" value="1">
                        <span class="checkmark"></span>
                        Повторяемое задание
                    </label>
                </div>
                <div class="form-field">
                    <select name="interval">
                        <option value="">Периодичность выполнения</option>
                        <option value="3">3 часа</option>
                        <option value="6">6 часов</option>
                        <option value="12">12 часов</option>
                        <option value="24">24 часа</option>
                    </select>
                </div>
                <button class="btn btn-primary mr-10 new-task">Создать задание</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        var veolang = <?php echo json_encode($veolang[$config['langs']]);?>;

        $('.filter-pagination').select2();
        $('#taskModal select').select2({
            width: '100%'
        })
        $('.filter-select').select2({
            allowClear: true,
            closeOnSelect: false,
            multiple: true,
            cache: true,
            dropdownCssClass: 'wider-dropdown',
            pagingType: "full_numbers",
            templateResult: function (data, c) {
                if (!data.id) return data.text;

                return $(`
                    <div class="veo-select2" data-id="${data.id}">
                        <div class="veo-content-select">
                            <span class="checkmark"></span>
                        </div>
                        <span>${data.text}</span>
                    </div>
                `);
            },
            ajax: {
                dataType: 'json',
                delay: 250,
                processResults: function (data, params) {
                    var term = params.term || "";

                    var items = [];
                    if (data.length) {
                        items = data.map(function (item) {
                            if (typeof item === 'number') {
                                return {
                                    id: item,
                                    text: item,
                                }
                            }

                            return {
                                id: item.id,
                                text: item.name,
                            };
                        }).filter(item => String(item.text).toLowerCase().includes(term.toLowerCase()))
                    }

                    return {
                        results: items,
                        pagination: {
                            more: false
                        }
                    };
                },
            }
        });

        var columns = [{
            "render": function (data, type, row) {
                var checked = '';
                if (contentIds.indexOf(row['id'].toString()) !== -1) {
                    checked = 'checked';
                }

                return `<label class="veo-content-select">
                                <input class="form-control" ${checked} type="checkbox" value="${row['id']}">
                                <span class="checkmark"></span>
                            </label>`;
            },
            "title": "",
            "sorting": false
        },
            {
                "title": "Добавлен",
                "render": function (data, type, row) {
                    return row['createdAt'].split(" ")[0];
                }
            },
            {
                "title": "Название",
                "render": function (data, type, row) {
                    var content = '<div class="veo-title">';

                    if (row.isLgbt) {
                        content += `
                        <div class="veo-title-column">
                            <div class="lgbt">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_8146_31384)">
                                <path d="M0 0H16V16H0V0Z" fill="#770088"/>
                                <path d="M0 0H16V13.3333H0V0Z" fill="#004CFF"/>
                                <path d="M0 0H16V10.6667H0V0Z" fill="#028121"/>
                                <path d="M0 0H16V8H0V0Z" fill="#FFEE00"/>
                                <path d="M0 0H16V5.33333H0V0Z" fill="#FF8D00"/>
                                <path d="M0 0H16V2.66667H0V0Z" fill="#E50000"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_8146_31384">
                                <rect width="16" height="16" rx="8" fill="white"/>
                                </clipPath>
                                </defs>
                                </svg>
                                LGBT
                            </div>
                        </div>
                        `
                    }

                    content += `
                        <div class="veo-title-column">
                        <div class="veo-title">
                            <b>${row.title}</b>
                            <div class="additional">
                                <span>(${row.year})</span>
                                <span>${row.countries.map(item => item.name).join(', ')}</span>
                            </div>
                        </div>
                        <div class="veo-genre">
                            ${row.genres.map(item => item.name).join(', ')}
                        </div>
                        `;

                    content += `<div class="veo-load-bages">`;

                    if (row.synced !== undefined && row.synced) {
                        content += `
                        <div class="veo-load-status existing">
                            Есть на сайте
                        </div>
                        `
                    }

                    if (row.loaded !== undefined && row.loaded) {
                        content += `
                        <div class="veo-load-status with-player">
                            Уже с плеером
                        </div>
                        `
                    }

                    content += `</div></div></div>`;

                    return content;
                }
            },
            {
                "title": "Качество",
                "render": function (data, type, row) {
                    var content = '';
                    if (row.streamQuality) {
                        var quality = row.streamQuality.replace('_', '-')
                        content += `<span class="veo-quality">${row.streamQuality}</span>`;
                    }
                    else if (row.videoQuality) {
                        content += `<span class="veo-quality">${row.videoQuality}</span>`;
                    }
                    return content;
                }
            },
            {
                "title": "Рейтинги",
                "render": function (data, type, row) {
                    var content = '';

                    if (row.ratings.kinopoisk.rating) {
                        content += `
                            <div class="veo-content-rate">
                                <span class="kin">
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_7728_8808)"><path d="M2.54672 0V3.6856L5.2014 0H8.29227L3.80246 4.31925L12 0V2.74238L4.63962 5.34765L12 4.69737V7.30263L4.63962 6.65235L12 9.25762V12L3.80246 7.68075L8.29227 12H5.19919L2.54452 8.3144V12H0V0H2.54672Z" fill="currentColor"></path></g><defs><clipPath id="clip0_7728_8808"><rect width="12" height="12" fill="white"></rect></clipPath></defs>
                                    </svg>
                                    ${row.ratings.kinopoisk.rating}
                                </span>
                                <span class="vote">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-3 text-quinary"><path fill-rule="evenodd" clip-rule="evenodd" d="M12.0001 10.8001C12.9549 10.8001 13.8706 10.4208 14.5457 9.74568C15.2208 9.07055 15.6001 8.15488 15.6001 7.2001C15.6001 6.24532 15.2208 5.32964 14.5457 4.65451C13.8706 3.97938 12.9549 3.6001 12.0001 3.6001C11.0453 3.6001 10.1296 3.97938 9.45451 4.65451C8.77938 5.32964 8.4001 6.24532 8.4001 7.2001C8.4001 8.15488 8.77938 9.07055 9.45451 9.74568C10.1296 10.4208 11.0453 10.8001 12.0001 10.8001ZM3.6001 21.6001C3.6001 20.497 3.81737 19.4047 4.23951 18.3856C4.66165 17.3664 5.28039 16.4404 6.0604 15.6604C6.84041 14.8804 7.76642 14.2617 8.78556 13.8395C9.80469 13.4174 10.897 13.2001 12.0001 13.2001C13.1032 13.2001 14.1955 13.4174 15.2146 13.8395C16.2338 14.2617 17.1598 14.8804 17.9398 15.6604C18.7198 16.4404 19.3385 17.3664 19.7607 18.3856C20.1828 19.4047 20.4001 20.497 20.4001 21.6001H3.6001Z" fill="currentColor"></path></svg>
                                    ${row.ratings.kinopoisk.votes}
                                </span>
                            </div>`;
                    }
                    if (row.ratings.imdb.rating) {
                        content += `
                            <div class="veo-content-rate">
                                <span>
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_7728_8818)"><path fill-rule="evenodd" clip-rule="evenodd" d="M2 0C0.895431 0 0 0.895431 0 2V14C0 15.1046 0.895431 16 2 16H14C15.1046 16 16 15.1046 16 14V2C16 0.895431 15.1046 0 14 0H2ZM9.40473 5.08998C9.4807 4.97283 9.56543 4.88546 9.65871 4.82786C9.75221 4.77026 9.89245 4.74104 10.002 4.74104C10.1281 4.74104 10.2374 4.7672 10.3301 4.81951C10.4227 4.87183 10.4935 4.94501 10.5421 5.03934C10.5907 5.13367 10.62 5.22577 10.6298 5.31621C10.6396 5.40664 10.6446 5.5992 10.6446 5.89416V7.26543C10.6446 7.55871 10.6298 7.77687 10.6001 7.92045C10.5705 8.06376 10.5008 8.18842 10.3914 8.2936C10.2819 8.39906 10.1521 8.45165 10.0016 8.45165C9.8935 8.45165 9.75388 8.42049 9.66059 8.35788C9.56689 8.29555 9.48153 8.2015 9.4039 8.07628L9.40094 8.09189L9.40085 8.09236C9.39334 8.13198 9.37468 8.23041 9.34463 8.38765H8.48731V3.5H9.40473V5.08998ZM9.54706 7.74348C9.60508 7.74348 9.68188 7.71203 9.69941 7.64998C9.7111 7.60852 9.71986 7.4591 9.72591 7.2017V5.94925C9.72591 5.7425 9.7159 5.60755 9.69607 5.54438C9.67604 5.48122 9.59819 5.44977 9.54018 5.44977C9.48341 5.44977 9.44668 5.4776 9.42998 5.53242C9.41308 5.58779 9.40473 5.72664 9.40473 5.94925V7.24094C9.40473 7.45576 9.41412 7.59294 9.43332 7.65304C9.45252 7.71343 9.4903 7.74348 9.54706 7.74348ZM4.19888 5.82595L4.41948 3.54254H5.66351V8.43019H4.83207L4.82894 5.13113L4.49607 8.43019H3.90191L3.55088 5.20292L3.54796 8.43019H2.71381V3.54254H3.94845C3.98476 3.83861 4.02275 4.1856 4.06261 4.58435L4.16124 5.48321L4.19888 5.82595ZM2.39954 3.57458H1.44727V8.46224H2.39954V3.57458ZM7.95151 8.20564C7.8743 8.28884 7.77913 8.34727 7.66581 8.38038C7.59026 8.40265 7.41955 8.41906 7.15367 8.43019H6V3.54254H6.7104C7.17141 3.54254 7.43645 3.57092 7.59903 3.62713C7.76139 3.68334 7.88494 3.77572 7.96967 3.90428C8.05419 4.03284 8.10699 4.17614 8.12828 4.33392C8.14936 4.49141 8.16292 4.80139 8.16292 5.26386V6.98018C8.16292 7.41844 8.14456 7.71145 8.11346 7.85892C8.08257 8.00668 8.02852 8.12216 7.95151 8.20564ZM7.25155 4.98393C7.25155 4.76299 7.24612 4.62164 7.23569 4.55931C7.22525 4.49698 7.20104 4.45134 7.16348 4.42212C7.12591 4.39318 7.05517 4.37844 6.95144 4.37844V7.58678C7.08814 7.58678 7.17245 7.55033 7.20417 7.47687C7.23569 7.40341 7.25155 7.20418 7.25155 6.87889V4.98393Z" fill="currentColor"></path></g><defs><clipPath id="clip0_7728_8818"><rect width="12" height="12" fill="white"></rect></clipPath></defs>
                                    </svg>
                                    ${row.ratings.imdb.rating}
                                </span>
                                <span class="vote">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-3 text-quinary"><path fill-rule="evenodd" clip-rule="evenodd" d="M12.0001 10.8001C12.9549 10.8001 13.8706 10.4208 14.5457 9.74568C15.2208 9.07055 15.6001 8.15488 15.6001 7.2001C15.6001 6.24532 15.2208 5.32964 14.5457 4.65451C13.8706 3.97938 12.9549 3.6001 12.0001 3.6001C11.0453 3.6001 10.1296 3.97938 9.45451 4.65451C8.77938 5.32964 8.4001 6.24532 8.4001 7.2001C8.4001 8.15488 8.77938 9.07055 9.45451 9.74568C10.1296 10.4208 11.0453 10.8001 12.0001 10.8001ZM3.6001 21.6001C3.6001 20.497 3.81737 19.4047 4.23951 18.3856C4.66165 17.3664 5.28039 16.4404 6.0604 15.6604C6.84041 14.8804 7.76642 14.2617 8.78556 13.8395C9.80469 13.4174 10.897 13.2001 12.0001 13.2001C13.1032 13.2001 14.1955 13.4174 15.2146 13.8395C16.2338 14.2617 17.1598 14.8804 17.9398 15.6604C18.7198 16.4404 19.3385 17.3664 19.7607 18.3856C20.1828 19.4047 20.4001 20.497 20.4001 21.6001H3.6001Z" fill="currentColor"></path></svg>
                                    ${row.ratings.imdb.votes}
                                </span>
                            </div>`;
                    }

                    return content;
                },
            },
            {
                "title": "КП ID / IMDb ID",
                "render": function (data, type, row) {
                    var content = '';

                    if (row.kinopoiskId) {
                        content += `
                            <a class="veo-copy">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_7728_8808)"><path d="M2.54672 0V3.6856L5.2014 0H8.29227L3.80246 4.31925L12 0V2.74238L4.63962 5.34765L12 4.69737V7.30263L4.63962 6.65235L12 9.25762V12L3.80246 7.68075L8.29227 12H5.19919L2.54452 8.3144V12H0V0H2.54672Z" fill="currentColor"></path></g><defs><clipPath id="clip0_7728_8808"><rect width="12" height="12" fill="white"></rect></clipPath></defs></svg>
                                ${row.kinopoiskId}
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-3 text-fg-quinary group-hover:text-fg-quaternary"><path fill-rule="evenodd" clip-rule="evenodd" d="M2 5C2 3.34315 3.34315 2 5 2H13.1667C14.8235 2 16.1667 3.34315 16.1667 5V6.0034C16.1114 6.00114 16.0559 6 16.0002 6H9.8335C7.62436 6 5.8335 7.79086 5.8335 10V16.1667H5C3.34315 16.1667 2 14.8235 2 13.1667V5ZM11 8C9.34315 8 8 9.34315 8 11V19C8 20.6569 9.34315 22 11 22H19C20.6569 22 22 20.6569 22 19V11C22 9.34315 20.6569 8 19 8H11Z" fill="currentColor"></path></svg>
                            </a>
                        `;
                    }

                    if (row.imdbId) {
                        content += `
                            <a class="veo-copy">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_7728_8818)"><path fill-rule="evenodd" clip-rule="evenodd" d="M2 0C0.895431 0 0 0.895431 0 2V14C0 15.1046 0.895431 16 2 16H14C15.1046 16 16 15.1046 16 14V2C16 0.895431 15.1046 0 14 0H2ZM9.40473 5.08998C9.4807 4.97283 9.56543 4.88546 9.65871 4.82786C9.75221 4.77026 9.89245 4.74104 10.002 4.74104C10.1281 4.74104 10.2374 4.7672 10.3301 4.81951C10.4227 4.87183 10.4935 4.94501 10.5421 5.03934C10.5907 5.13367 10.62 5.22577 10.6298 5.31621C10.6396 5.40664 10.6446 5.5992 10.6446 5.89416V7.26543C10.6446 7.55871 10.6298 7.77687 10.6001 7.92045C10.5705 8.06376 10.5008 8.18842 10.3914 8.2936C10.2819 8.39906 10.1521 8.45165 10.0016 8.45165C9.8935 8.45165 9.75388 8.42049 9.66059 8.35788C9.56689 8.29555 9.48153 8.2015 9.4039 8.07628L9.40094 8.09189L9.40085 8.09236C9.39334 8.13198 9.37468 8.23041 9.34463 8.38765H8.48731V3.5H9.40473V5.08998ZM9.54706 7.74348C9.60508 7.74348 9.68188 7.71203 9.69941 7.64998C9.7111 7.60852 9.71986 7.4591 9.72591 7.2017V5.94925C9.72591 5.7425 9.7159 5.60755 9.69607 5.54438C9.67604 5.48122 9.59819 5.44977 9.54018 5.44977C9.48341 5.44977 9.44668 5.4776 9.42998 5.53242C9.41308 5.58779 9.40473 5.72664 9.40473 5.94925V7.24094C9.40473 7.45576 9.41412 7.59294 9.43332 7.65304C9.45252 7.71343 9.4903 7.74348 9.54706 7.74348ZM4.19888 5.82595L4.41948 3.54254H5.66351V8.43019H4.83207L4.82894 5.13113L4.49607 8.43019H3.90191L3.55088 5.20292L3.54796 8.43019H2.71381V3.54254H3.94845C3.98476 3.83861 4.02275 4.1856 4.06261 4.58435L4.16124 5.48321L4.19888 5.82595ZM2.39954 3.57458H1.44727V8.46224H2.39954V3.57458ZM7.95151 8.20564C7.8743 8.28884 7.77913 8.34727 7.66581 8.38038C7.59026 8.40265 7.41955 8.41906 7.15367 8.43019H6V3.54254H6.7104C7.17141 3.54254 7.43645 3.57092 7.59903 3.62713C7.76139 3.68334 7.88494 3.77572 7.96967 3.90428C8.05419 4.03284 8.10699 4.17614 8.12828 4.33392C8.14936 4.49141 8.16292 4.80139 8.16292 5.26386V6.98018C8.16292 7.41844 8.14456 7.71145 8.11346 7.85892C8.08257 8.00668 8.02852 8.12216 7.95151 8.20564ZM7.25155 4.98393C7.25155 4.76299 7.24612 4.62164 7.23569 4.55931C7.22525 4.49698 7.20104 4.45134 7.16348 4.42212C7.12591 4.39318 7.05517 4.37844 6.95144 4.37844V7.58678C7.08814 7.58678 7.17245 7.55033 7.20417 7.47687C7.23569 7.40341 7.25155 7.20418 7.25155 6.87889V4.98393Z" fill="currentColor"></path></g><defs><clipPath id="clip0_7728_8818"><rect width="12" height="12" fill="white"></rect></clipPath></defs></svg>
                                ${row.imdbId}
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-3 text-fg-quinary group-hover:text-fg-quaternary"><path fill-rule="evenodd" clip-rule="evenodd" d="M2 5C2 3.34315 3.34315 2 5 2H13.1667C14.8235 2 16.1667 3.34315 16.1667 5V6.0034C16.1114 6.00114 16.0559 6 16.0002 6H9.8335C7.62436 6 5.8335 7.79086 5.8335 10V16.1667H5C3.34315 16.1667 2 14.8235 2 13.1667V5ZM11 8C9.34315 8 8 9.34315 8 11V19C8 20.6569 9.34315 22 11 22H19C20.6569 22 22 20.6569 22 19V11C22 9.34315 20.6569 8 19 8H11Z" fill="currentColor"></path></svg>
                            </a>
                        `
                    }

                    return content;
                },
            },
            {
                "title": "Действия",
                "render": function (data, type, row) {
                    var content = `<div style="display: flex">`

                    if (row.synced && !row.loaded) {
                        content += `<button data-id="${row['id']}" class="btn fast-player-task mr-10">
                            Проставить плеер
                        </button>`;
                    }

                    content += `
                        <button style="width:45px" data-toggle="modal" data-id="${row['id']}" data-target="#movieModal" class="btn btn-primary">
                            <svg width="18" height="20" viewBox="0 0 18 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M16.4923 7.05848C18.5026 8.16624 18.5026 11.0338 16.4923 12.1415L4.35469 18.8299C2.40096 19.9066 0 18.5053 0 16.2884V2.91158C0 0.694733 2.40096 -0.706541 4.35468 0.370061L16.4923 7.05848Z" fill="white"/>
                            </svg>
                        </button>
                    </div>`;

                    return content;
                },
            },
        ];

        var urlParams = new URLSearchParams(document.location.search);
        var content = {
            filters: {},
            filter_cnt: 0,
            pagination: {
                offset: 0
            }
        }
        var contentIds = urlParams.getAll('ids');
        $('.veo-filters select, .veo-filters input[type=checkbox]').each(function () {
            var th = $(this);
            var values = urlParams.getAll(th.attr('name'));

            if (values.length) {
                if (th.attr('name') === 'isLgbt') {
                    values = values[0];

                    content.filters[th.attr('name')] = values;

                    th.prop('checked', values);

                    return;
                }

                content.filters[th.attr('name')] = values;

                $.ajax({
                    type: 'GET',
                    url: th.data('ajax--url')
                }).then(function (data) {
                    data = data.map(function (item) {
                        if (typeof item === 'number') {
                            return {
                                id: item,
                                text: item,
                            }
                        }

                        return {
                            id: item.id,
                            text: item.name,
                        };
                    }).filter(function (data) {
                        return values.indexOf(data.id.toString()) !== -1;
                    }).forEach(function (data) {
                        var option = new Option(data.text, data.id, true, true);
                        th.append(option).trigger('change', {clear: true});
                    });

                    th.trigger({
                        type: 'select2:select',
                        params: {
                            data: data
                        }
                    });
                });
            }
        });
        $('.veo-filters input[type=checkbox]').on('change', function (event, additional) {
            event.preventDefault();

            if ($(this).prop('checked'))
                content.filters[$(this).attr("name")] = false;
            else
                delete content.filters[$(this).attr("name")];

            if (additional && additional.clear !== undefined)
                return;

            contentIds = [];
            table.ajax.reload();
        });
        var debounceSearch2;
        $('.veo-filters textarea').on('keydown', function (event, additional) {
            clearTimeout(debounceSearch2);

            debounceSearch2 = setTimeout(() => {
                if ($(this).val() !== null && $(this).val().length)
                    content.filters[$(this).attr("name")] = $(this).val().split(",");
                else
                    delete content.filters[$(this).attr("name")];

                if (additional && additional.clear !== undefined)
                    return;

                contentIds = [];
                table.ajax.reload();
            }, 250);
        });
        $('.veo-filters select').on('change', function (event, additional) {
            event.preventDefault();

            if ($(this).val() !== null && $(this).val().length)
                content.filters[$(this).attr("name")] = $(this).val();
            else
                delete content.filters[$(this).attr("name")];

            if (additional && additional.clear !== undefined)
                return;

            contentIds = [];
            table.ajax.reload();
        }).on('select2:unselect', function (e) {
            var id = e.params.data.id.toString();
            var $select = $(e.target);
            var current = $select.val() || [];

            if (!current.includes(id))
                return;

            $select.val(current.filter(v => v !== id)).trigger('change');

            $('.veo-select2[data-id="' + id + '"]').parent().removeClass('select2-results__option--selected');
        });

        var xhr;
        var xhrDetail;
        var table = $('#veo-content').DataTable({
            columns: columns,
            searching: false,
            processing: true,
            serverSide: true,
            paging: true,
            autoWidth: false,
            displayStart: urlParams.get("offset") ?? 0,
            pageLength: 10,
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

                var page = data.start / settings._iDisplayLength;
                var requestParams = {
                    mod: "veoveo",
                    ajax: true,
                    action: 'content',
                    filters: content.filters,
                    pagination: {
                        type: 'page',
                        page: page + 1,
                        pageSize: content.pagination.pageSize ?? settings._iDisplayLength,
                    }
                };

                content.pagination.offset = page * settings._iDisplayLength;

                if (xhr) {
                    xhr.abort();
                }
                xhr = $.ajax({
                    method: 'GET',
                    data: requestParams,
                    success: function (response) {
                        content.filter_cnt = response.meta.total;

                        selectorShowing();

                        callback({
                            draw: response.draw,
                            recordsTotal: response.meta.total,
                            recordsFiltered: response.meta.total,
                            data: response.data
                        });
                    },
                    error: function (xhr, status, error) {
                        if (status === 'abort') {
                            return;
                        }

                        Growl.error({
                            title: 'Ошибка',
                            text: `Не удалось выполнить запрос`
                        });
                    }
                });
            },
        });

        var debounceSearch;
        $('.veo-col-auto .search-input').on('keydown', function (event, additional) {

            clearTimeout(debounceSearch);

            debounceSearch = setTimeout(() => {
                if ($(this).val())
                    content.filters['textFilter'] = $(this).val();
                else
                    delete content.filters['textFilter'];

                if (additional && additional.clear !== undefined)
                    return;

                contentIds = [];
                table.ajax.reload();
            }, 250);
        });
        $(document).on('click', '.fast-player-task', function () {
            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'new_task',
                data: {
                    type: "ONLY_UPDATE_PLAYER",
                    isRepeatable: false,
                    query: {
                        ids: [$(this).data('id')]
                    }
                },
            };

            var veoBadges = $(this).closest('tr').find('.veo-load-bages');
            var btn = $(this);

            $.ajax({
                method: 'POST',
                data: requestParams,
                success: function (response) {
                    try {
                        if (response.error || !response.id) {
                            throw "error";
                        }

                        $('#veo-loader').show();
                        $('.veo-status').html("Задание выполняется...");

                        taskIsRunning = true;

                        executeTask(response.id, executeCallback, errorCallback);

                        veoBadges.append('<div class="veo-load-status with-player">Уже с плеером</div>');
                        btn.remove();

                    } catch (error) {
                        Growl.error({
                            title: 'Ошибка',
                            text: `Не удалось выполнить запрос`
                        });
                        return;
                    }
                },
                error: function () {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });
        $('button.clear-btn').click(function () {
            $('.veo-filters select').val('').trigger('change', {clear: true});
            $('.veo-filters input[type=checkbox]').prop('checked', false).trigger('change', {clear: true});
            $('.veo-col-auto .search-input').val('').trigger('keydown', {clear: true});

            contentIds = [];
            content.filters = {};
            content.filter_cnt = 0;

            table.ajax.reload();
        });
        $('.veo-catalog-actions .clear-selection').on('click', function () {
            contentIds = [];

            $('#veo-content .veo-content-select input').prop('checked', false);
            $('.veo-catalog-actions select').val("").trigger('change');

            selectorShowing();
        });
        $('#taskModal input[name=is_repeatable]').on('change', function () {
            $('#taskModal select[name=interval]').prop('disabled', !$(this).prop('checked')).trigger('change.select2');
        });
        $('#taskModal select[name=type]').on('change', function () {
            $('#taskModal .task-info').hide();

            var v = $(this).val();
            if (!v) {
                return;
            }

            $('#taskModal .task-info[data-value=' + v + ']').show();

            var filterContainer = $('#taskModal .task-info[data-value=' + v + '] .filters');
            filterContainer.html("");
            if (filterContainer.length) {
                if (contentIds.length) {
                    filterContainer.append('<div class="filter"><b>Идентификаторы</b>' + contentIds + '</div>');

                    $('.veo-filters input[type=checkbox]').each(function () {
                        if (content.filters.hasOwnProperty($(this).attr('name'))) {
                            filterContainer.append('<div class="filter"><b>' + $(this).data('placeholder') + '</b></div>');
                        }
                    });

                    return;
                }

                if (Object.keys(content.filters).length === 0 || (Object.keys(content.filters).length === 1 && content.filters.hasOwnProperty('isLgbt'))) {
                    filterContainer.append('<div class="filter none"><b>Фильтры не выбраны</b></div>');
                    return;
                }

                $('.veo-filters select').each(function () {
                    if (content.filters[$(this).attr('name')]) {
                        var selectedTexts = $(this).find('option:selected').map(function () {
                            return $(this).text();
                        }).get();

                        filterContainer.append('<div class="filter"><b>' + $(this).data('placeholder') + '</b>' + selectedTexts + '</div>');
                    }
                });
                $('.veo-filters input[type=checkbox]').each(function () {
                    if (content.filters.hasOwnProperty($(this).attr('name'))) {
                        filterContainer.append('<div class="filter"><b>' + $(this).data('placeholder') + '</b></div>');
                    }
                });
            }
        });
        $('#taskModal .new-task').on('click', function () {
            var validate = true;
            var filters = content.filters;
            if (contentIds.length) {
                filters['ids'] = contentIds;
            }

            var taskType = $('#taskModal select[name=type]').val();

            if ((Object.keys(filters).length === 0 || content.filter_cnt === 0) &&
                taskType !== 'UPDATE_EXISTING' && taskType !== "UPDATE_EXISTING_PLAYER" && taskType !== "REWRITE_EXISTING_PLAYER") {

                if (Object.keys(filters).length === 0) {
                    Growl.error({
                        title: "Не удалось добавить задание",
                        text: "Можно создать задание только с выбранным фильтром"
                    });
                } else {
                    Growl.error({
                        title: "Не удалось добавить задание",
                        text: "Список доступных фильмов пуст"
                    });
                }

                validate = false;
            }

            var query = {...filters};
            query['offset'] = content.pagination.offset;

            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'new_task',
                data: {
                    isRepeatable: $('#taskModal input[name=is_repeatable]:checked').length,
                    query: query
                },
            };

            $('#taskModal select:not(:disabled)').each(function () {
                if (!$(this).val()) {
                    validate = false;
                    $(this).next().addClass('error');

                    var name = $(this).find("option").first().text();

                    Growl.error({
                        title: 'Заполните поле',
                        text: `Обязательное поле <b>${name}</b> не заполнено`
                    });
                } else {
                    requestParams.data[$(this).attr('name')] = $(this).val();

                    $(this).next().removeClass('error');
                }
            });
            if (!validate) {
                return;
            }

            $.ajax({
                method: 'POST',
                data: requestParams,
                success: function (response) {
                    $('#taskModal').modal('hide');

                    Growl.info({
                        title: 'Задание добавлено',
                        text: `Новое задание на загрузку добавлено`
                    });
                },
                error: function () {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });
        $('#veo-content').on('change', '.veo-content-select input', function () {
            var valueIndex = contentIds.indexOf($(this).val());

            if ($(this).prop('checked') && valueIndex === -1) {
                contentIds.push($(this).val());
            } else if (!$(this).prop('checked') && valueIndex !== -1) {
                contentIds.splice(valueIndex, 1);
            }

            selectorShowing();
        });
        $('.extend-filters-btn').on('click', function () {
            $('.extended-filters').collapse('toggle');
        });
        $('#taskModal').on('show.bs.modal', function (e) {
            $('#taskModal select[name=type]').trigger('change');
            $('#taskModal select[name=interval]').prop('disabled', !$('#taskModal input[name=is_repeatable]').prop('checked')).trigger('change.select2');
        });
        $('#movieModal').on('show.bs.modal', function (e) {
            var th = $(this);
            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'single_content',
                id: $(e.relatedTarget).data('id')
            };

            if (xhrDetail) {
                xhrDetail.abort();
            }
            xhrDetail = $.ajax({
                method: 'GET',
                data: requestParams,
                success: function (content) {
                    var contentContainer = th.find(".veo-content-info-text");

                    th.find("h1").text(content.title);
                    contentContainer.html("");
                    contentContainer.append(`<p>` +
                        ifSettedShow(content, 'year', null) +
                        ifSettedShow(content, 'duration', d => d + ' мин') +
                        ifSettedShow(content, 'ratings.kinopoisk.rating', null) +
                        ifSettedShow(content, 'ratings.kinopoisk.votes', null) +
                        ifSettedShow(content, 'ratings.imdb.rating', null) +
                        ifSettedShow(content, 'ratings.imdb.votes', null) +
                        ifSettedShow(content, 'genres', joinToTextByName) +
                        ifSettedShow(content, 'countries', joinToTextByName) +
                        ifSettedShow(content, 'languages', joinToTextByName) +
                        ifSettedShow(content, 'voiceAuthors', null) +
                        ifSettedShow(content, 'audioTracks', null) +
                        ifSettedShow(content, 'streamQuality', null) +
                        ifSettedShow(content, 'videoQuality', null) +
                        ifSettedShow(content, 'subtitles', joinToTextByName) +
                        ifSettedShow(content, 'directors', null) +
                        ifSettedShow(content, 'cast', null) +
                        ifSettedShow(content, 'screenwriters', null) +
                        ifSettedShow(content, 'producers', null) +
                        ifSettedShow(content, 'operators', null) +
                        ifSettedShow(content, 'composers', null) +
                        ifSettedShow(content, 'artists', null) +
                        ifSettedShow(content, 'editors', null) +
                        ifSettedShow(content, 'seasonsCount', null, cnt => cnt > 0) +
                        ifSettedShow(content, 'episodesCount', null, cnt => cnt > 0) +
                        ifSettedShow(content, 'endYear', null, y => y > 0) +
                        `</p>`);
                    contentContainer.append(`<p>${content.description}</p>`);

                    th.find(".veo-poster img").attr("src", content.posterUrl).on("error", function () {
                        $(this).attr("src", "/uploads/veoposter.png");
                    });
                    th.find("iframe").attr("src", "/vv-player.php?path=/&admin=1&disable_checking_available=1&disabled_share=1&movie_id=" + content.id);
                },
                error: function (xhr, status, error) {
                    if (status === 'abort') {
                        return;
                    }

                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });
        });

        $('#movieModal').on('hide.bs.modal', function () {
            $(this).find("iframe").attr("src", "");
        });

        $('#veo-content').on('click', '.veo-copy', function () {
            navigator.clipboard.writeText($(this).text().trim());
            Growl.info({
                title: 'Запрос выполнен',
                text: `ID скопирован в буфер`
            });
        })

        function ifSettedShow(content, key, handler, altChecker = undefined) {
            if (altChecker !== undefined && !altChecker(content[key])) {
                return ``;
            }

            var value = (typeof handler === 'function') ? handler(content[key]) : content[key];

            if (!value) {
                return ``;
            }

            return `<b>${veolang.content[key]}:</b> ${value}<br>`;
        }

        function joinToTextByName(data) {
            return data.map(obj => `${obj.name}`).join(", ");
        }

        function selectorShowing() {
            var selector = $('.button-containers .task-select');
            var count = content.filter_cnt;
            if (contentIds.length && content.filter_cnt) {
                count = contentIds.length;
            }

            if (count && (Object.keys(content.filters).length !== 0 || contentIds.length)) {
                var endings = [" элемент", " элемента", " элементов"];
                var endingIndex = 2;
                switch (count % 10) {
                    case 1:
                        endingIndex = 0;
                        break;
                    case 2:
                    case 3:
                    case 4:
                        endingIndex = 1;
                        break;
                    default:
                        break;
                }

                selector.addClass("show");
                selector.find("b").text(count + endings[endingIndex]);
            } else {
                selector.removeClass("show");
            }
        }
    });

    function executeCallback(response) {
        try {
            response = JSON.parse(response);
        } catch (error) {
            Growl.error({
                title: 'Ошибка',
                text: `Во время выполнения задания произошла ошибка`
            });

            $('#veo-loader').hide();

            return;
        }

        switch (response.status) {
            case "complete":
                $('#veo-loader').hide();

                Growl.info({
                    title: 'Запрос выполнен',
                    text: `Фоновое задание выполнено`
                });

                break;
            case "progress":
                var progress = calcProgress(response.page, response.total_page, false);

                $('.veo-status').html(`Задание выполняется... ( ${progress}% )`);

                if (!taskIsRunning) {
                    $('#veo-loader').hide();

                    break;
                }

                setTimeout(executeTask(id, executeCallback, errorCallback), 200);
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

                Growl.error({
                    title: 'Ошибка',
                    text: Array.isArray(response.text) ? response.text.join('<br>') : response.text
                });
        }
    }

    function executeTask(id, callback, errorCallback) {
        $.ajax({
            method: 'GET',
            url: '/vv-cron.php',
            data: {
                id: id,
            },
            success: function (response) {
                callback(response);
            },
            error: function (jqXHR, textStatus, errorThrown) {
                errorCallback(jqXHR, textStatus, errorThrown);
            }
        });
    }

    function errorCallback(jqXHR, textStatus, errorThrown) {
        $('#veo-loader').hide();

        Growl.error({
            title: `Ошибка ${jqXHR.status}`,
            text: `Не удалось выполнить запрос: ${errorThrown}`
        });
    }

    function calcProgress(page, totalPage, isNew) {
        var progress = 0;
        if (totalPage == 0) {
            progress = isNew ? 0 : 100;
        } else {
            progress = page / totalPage * 100;
        }

        return Math.round(progress);
    }
</script>