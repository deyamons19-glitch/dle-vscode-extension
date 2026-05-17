<?php if (!defined('DATALIFEENGINE')) { die('Access denied'); }

$contentTypes = [];
$apiClient = $veoPlugin->resolveApiClient();
if ($apiClient !== null) {
    $filterApi = new FilterApi($apiClient);
    $contentTypes = getVeoFilter($filterApi, "filter_category");

    if (is_string($contentTypes)) {
        $contentTypes = json_decode($contentTypes, true);
    }

    if (!is_array($contentTypes)) {
        $contentTypes = [];
    }
}

$fieldValueMapping = getVeoFields();

$seasonsValueMapping = [
    "season-number" => [
        "name" => "Дополнительное поле для номера сезона",
        "value" => "",
    ],
    "episode-number" => [
        "name" => "Дополнительное поле для номера эпизода",
        "value" => "",
    ],
];

$seriesMapping = [
    "season" => [],
    "episode" => [],
];

if ($veoPlugin->isSeriesPluginInstalled) {
    include_once(DLEPlugins::Check(ENGINE_DIR . '/data/series.php'));

    if (!empty($veoNewSettings['series-mapping'])) {
        $seriesMapping = $veoNewSettings['series-mapping'];
    }

    foreach ($fieldValueMapping as $key => $value) {
        $seriesMapping['season'][$key] = [
            "name" => $value['name'],
            "value" => isset($seriesMapping['season'][$key]) ? $seriesMapping['season'][$key] : "",
        ];
        $seriesMapping['episode'][$key] = [
            "name" => $value['name'],
            "value" => isset($seriesMapping['episode'][$key]) ? $seriesMapping['episode'][$key] : "",
        ];
    }
}

$dleFields = [];
foreach (xfieldsload() as $xfield) {
    if (in_array($xfield[3], ['text', 'textarea'])) {
        $dleFields[$xfield[0]] = $xfield[1];
    }
}

foreach ($veoNewSettings as $key => $field) {
    if (!isset($seasonsValueMapping[$key])) {
        continue;
    }

    $seasonsValueMapping[$key] = [
        'name' => $seasonsValueMapping[$key]['name'],
        'value' => $field,
    ];
}

$toggleShowClass = $veoPlugin->isVersionWithoutPlugins ? 'show' : 'in';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>

<?php if (!isset($veoNewSettings['instruction'])): ?>
    <div class="veo-task-info veo-info">
        <div class="title">Информация о работе плагина</div>
        <p>
            Подробную информацию о работе плагина вы можете прочитать в нашей
            <a target="_blank" href="https://veoveo.io/instructions-dle">инструкции</a>.
            <br>
            <button class="mt-15 btn dont-show">Больше не показывать</button>
        </p>
    </div>
<?php endif; ?>

<?php if (!defined('DATALIFEENGINE')) { die('Access denied'); }

$audioLangs = isset($veoNewSettings['langs-order']) ? $veoNewSettings['langs-order'] : ['RUS', 'UKR', 'ENG'];

$defaultFields = [
    'content-author' => 'Veoveo',
    'fill-story' => ['name' => 'Заполнять описание'],
];
foreach ($defaultFields as $key => $field) {
    if (!isset($veoNewSettings[$key])) {
        $veoNewSettings[$key] = $field;
    }
}

$seoFieldNames = [
    'metatitle' => 'Meta заголовок',
    'metadescription' => 'Meta описание',
    'metakeywords' => 'Meta ключевые слова',
];
$seoFields = [];
foreach ($veoNewSettings as $key => $setting) {
    if (strpos($key, 'meta') !== false) {
        $seoFields[$key] = $setting;
    }
}

?>

<form class="veo-settings-form">
    <h3>Основные настройки</h3>

    <div class="veo-settings-card">
        <div class="form-field">
            <label class="form-label">Api Token</label>
            <input type="password" name="api-token" class="form-input password-dots"
                   value="<?php veo_e($veoNewSettings['api-token']); ?>">
        </div>

        

        <div class="form-field">
            <label class="form-label">Как проставлять плеер?</label>

            <?php
            $selected_matching = isset($veoNewSettings['matching']) ? $veoNewSettings['matching'] : 'KINOPOISK_IMDB_VEO';
            $selected_matching = explode('_', $selected_matching);

            $matching_options = [
                'KINOPOISK' => 'кинопоиск ID',
                'IMDB' => 'imdb ID',
                'VEO' => 'veoveo ID'
            ];
            ?>

            <input type="text" style="display: none" name="matching" value="<?php veo_e(implode('_', $selected_matching)); ?>">
            <?php foreach ($matching_options as $value => $label): ?>
                <div class="form-field form-flex">
                    <label class="form-label" for="matching_<?php veo_e($value); ?>">Сопоставлять по <?php veo_e($label); ?></label>
                    <label class="veo-content-select">
                        <input
                            id="matching_<?php veo_e($value); ?>"
                            class="form-control matching-cb" <?php if (in_array($value, $selected_matching)) echo "checked"; ?>
                            value="<?php veo_e($value); ?>" type="checkbox">
                        <span class="checkmark"></span>
                    </label>
                </div>
            <?php endforeach; ?>
            <p class="form-help text-danger mt-5" id="matching-error" style="display: none;">Допустимы только комбинации: Кинопоиск+IMDb+Veoveo, Кинопоиск+IMDb, Кинопоиск+Veoveo, только Кинопоиск, IMDb+Veoveo, только IMDb.</p>

            <div id="pageDescription" class="info-link mt-10">
                <a class="btn btn-link" data-toggle="collapse" data-target="#collapsePageDescription"
                   aria-expanded="true" aria-controls="collapsePageDescription">
                    Какое значение мне выбрать?
                    <i class="fa fa-chevron-down ml-5 mb-5"></i>
                </a>
            </div>

            <div id="collapsePageDescription" class="collapse" aria-labelledby="pageDescription">
                <p>
                    Это зависит от того, какой контент Вы публикуете на сайте.
                    Например: Если Вам нужно чтобы на сайте были только фильмы с Кинопоиск ID - нужно выбрать значение
                    'по кинопоиск ID'. В таком случае фильмы в Нашей базе у которых нет Кинопоиск ID не будут попадать к
                    Вам на сайт.
                    <br>
                    Если же Вам нет необходимости ограничивать контент то рекомендуем указать значение 'по кинопоиск ID
                    + по imdb ID + по veoveo ID'.
                    В таком варианте любой контент который есть у нас в базе будет добавляться на сайт.
                </p>

                <h5>Почему может отсутствовать Кинопоиск ID или IMDb ID:</h5>
                <ul>
                    <li>Фильм ещё не появился на Кинопоиске или IMDb</li>
                    <li>Информация ещё не поступила в Нашу базу</li>
                </ul>
                <p>В ситуациях когда один или оба ID отсутствуют можно выбрать значение с использованием Нашего
                    внутреннего идентификатора Veoveo ID.
                    Через него плагин будет определять новость точно так же как это делается по кинопоиск ID/IMDb
                    ID.</p>

                <h5>Как работает сопоставление:</h5>

                <p><b>по кинопоиск ID + по imdb ID + по veoveo ID:</b><br>
                    Если Кинопоиск ID отсутствует, система ищет совпадение по IMDb ID.<br>
                    Если отсутствуют оба поля — используется Veoveo ID.
                </p>

                <p><b>По Кинопоиск ID, а при его отсутствии — по IMDb ID:</b><br>
                    Если Кинопоиск ID отсутствует, система ищет совпадение по IMDb ID.<br>
                    Если отсутствуют оба поля — контент <b>игнорируется</b>.
                </p>

                <p><b>По Кинопоиск ID, а при его отсутствии — по Veoveo ID:</b><br>
                    Если Кинопоиск ID отсутствует, система ищет совпадение по Veoveo ID.<br>

                <p><b>По Кинопоиск ID:</b><br>
                    Если Кинопоиск ID отсутствует — контент <b>игнорируется</b>.</p>

                <p><b>По IMDb ID, а при его отсутствии — по Veoveo ID:</b><br>
                    Если нет IMDb ID, используется Veoveo ID.<br>

                <p><b>По IMDb ID:</b><br>
                    Если IMDb ID отсутствует — контент <b>игнорируется</b>.</p>
            </div>
        </div>

        <div class="form-field form-flex">
            <label class="form-label">Публиковать новые</label>
            <label class="veo-content-select">
                <input name="auto-publish"
                        class="form-control" <?php if (!isset($veoNewSettings['auto-publish']) || $veoNewSettings['auto-publish']) echo "checked"; ?>
                       value="1" type="checkbox">
                <span class="checkmark"></span>
            </label>
        </div>

        <hr>

        <?php
        $selectedGlobalMode = isset($veoNewSettings['mode']) ? $veoNewSettings['mode'] : 'COMMON';

        $globalModes = [
            'COMMON' => 'Общий',
            'EPISODES' => 'Для сериалов',
            'SERIES' => 'Для сериалов (через модуль Series)',
        ];
        ?>

        <div class="form-field">
            <label class="form-label">Режим работы плагина</label>

            <select name="mode">
                <?php foreach ($globalModes as $value => $label): ?>
                    <option value="<?php veo_e($value); ?>" <?php echo ($value === $selectedGlobalMode) ? 'selected' : ''; ?>>
                        <?php veo_e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div id="pageDescription2" class="info-link mt-10">
                <a class="btn btn-link" data-toggle="collapse" data-target="#collapsePageDescription2"
                   aria-expanded="true" aria-controls="collapsePageDescription2">
                    Плагин по разному создает новости в зависимости от выбранного значения
                    <i class="fa fa-chevron-down ml-5 mb-5"></i>
                </a>
            </div>

            <div id="collapsePageDescription2" class="collapse" aria-labelledby="pageDescription2">
                <p>
                <ul>
                    <li>Общий - вне зависимости сериал или фильм создается одна новость. У сериалов плеер будет с выбором серий и сезонов. Если у Вас сайт для сериалов,
                        возможно Вам подойдет один из нижестоящих вариантов</li>
                    <li>Для сериалов - в этом режиме сериал будет состоять из множества новостей = одна новость - одна серия. У плеера не будет возможности выбора серий и сезонов.</li>
                    <li>Для сериалов (через модуль Series) - если у Вас сериал создан через плагин Series - Вам нужно использовать этот вариант.
                        У плеера не будет возможности выбора серий и сезонов.</li>
                </ul>
                <br>
                <br>
                </p>
            </div>
        </div>

        <div id="perEpisodesSettings" class="collapse <?php echo $veoPlugin->isSerialMode ? $toggleShowClass : ''; ?>">
            <div id="perEpisodesExtendFields" class="collapse <?php echo !$veoPlugin->isUseSeriesIntegration ? $toggleShowClass : ''; ?>">
                <?php foreach ($seasonsValueMapping as $key => $field): ?>
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label"><?php veo_e($field['name']); ?></label>
                        </div>
                        <div class="form-field">
                            <select class="filter-select" name="<?php veo_e($key); ?>">
                                <option value="">Не задано</option>
                                <?php foreach ($dleFields as $k => $f): ?>
                                    <option <?php if ($k == $field['value']) echo "selected" ?>
                                        value="<?php veo_e($k); ?>">
                                        <?php veo_e($f); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="seriesModMapping" class="collapse <?php echo $veoPlugin->isUseSeriesIntegration ? $toggleShowClass : ''; ?>">
                <?php if (!$veoPlugin->isSeriesPluginInstalled): ?>
                    <p>Плагин series не установлен</p>
                <?php else: ?>

                    <ul class="nav nav-pills mb-3" id="ct-tab" role="tablist">
                        <li class="nav-item active" role="presentation">
                            <button class="nav-link" id="series-season" data-toggle="pill"
                                    data-target="#series-season-home" type="button" role="tab"
                                    aria-controls="series-season-home" aria-selected="true">
                                Поля сезона
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="series-episode" data-toggle="pill"
                                    data-target="#series-episode-home" type="button" role="tab"
                                    aria-controls="series-episode-home" aria-selected="true">
                                Поля серии
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="series-tabContent">
                        <div class="tab-pane fade active in" id="series-season-home"
                             role="tabpanel" aria-labelledby="series-season">
                            <div class="form-grid">
                                <label class="form-label">Поле источник в Api Veoveo</label>
                                <label class="form-label">Поля плагина Series</label>
                            </div>

                            <hr>

                            <?php foreach ($seriesMapping['season'] as $key => $field): ?>
                                <div class="form-grid">
                                    <div class="form-field">
                                        <label class="form-label"><?php veo_e($field['name']); ?></label>
                                    </div>
                                    <div class="form-field">
                                        <select class="filter-select" name="series[season][<?php veo_e($key); ?>]">
                                            <option value="">Не задано</option>
                                            <?php foreach ($series_options['fields']['season'] as $k => $f): ?>
                                                <option <?php if ($k == $field['value']) echo "selected" ?>
                                                    value="<?php veo_e($k); ?>">
                                                    <?php veo_e($f[1]); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="tab-pane fade" id="series-episode-home" role="tabpanel" aria-labelledby="series-episode">
                            <div class="form-grid">
                                <label class="form-label">Поле источник в Api Veoveo</label>
                                <label class="form-label">Поля плагина Series</label>
                            </div>

                            <hr>

                            <?php foreach ($seriesMapping['episode'] as $key => $field): ?>
                                <div class="form-grid">
                                    <div class="form-field">
                                        <label class="form-label"><?php veo_e($field['name']); ?></label>
                                    </div>
                                    <div class="form-field">
                                        <select class="filter-select" name="series[episode][<?php veo_e($key); ?>]">
                                            <option value="">Не задано</option>
                                            <?php foreach ($series_options['fields']['episode'] as $k => $f): ?>
                                                <option <?php if ($k == $field['value']) echo "selected" ?>
                                                    value="<?php veo_e($k); ?>">
                                                    <?php veo_e($f[1]); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <div style="<?php if (!$veoPlugin->isTokenValid) echo "display: none"; ?>">
        <h3>Настройки по типу контента</h3>
        <div class="veo-settings-card veo-settings-category">
            <ul class="nav nav-pills mb-3" id="ct-tab" role="tablist">
                <?php
                for ($i = 0; $i < count($contentTypes); $i++):?>
                    <?php $slug = $contentTypes[$i]['slug']; ?>

                    <li class="nav-item <?php if (!$veoPlugin->isVersionWithoutPlugins && !$i) echo "active"; ?>" role="presentation">
                        <button class="nav-link <?php if ($veoPlugin->isVersionWithoutPlugins && !$i) echo "active"; ?>" id="ct-<?php echo $slug; ?>" data-toggle="pill"
                                data-target="#home-<?php echo $slug; ?>" type="button" role="tab"
                                aria-controls="home-<?php echo $slug; ?>" aria-selected="true">
                            <?php echo $contentTypes[$i]['name']; ?>
                        </button>
                    </li>
                <?php endfor; ?>
            </ul>

            <div class="tab-content" id="ct-tabContent">
                <?php for ($i = 0; $i < count($contentTypes); $i++): ?>
                    <?php
                    $id = $contentTypes[$i]['id'];
                    $slug = $contentTypes[$i]['slug'];
                    ?>

                    <div class="tab-pane fade <?php if (!$i) echo "active in"; ?>" id="home-<?php echo $slug; ?>"
                         role="tabpanel" aria-labelledby="ct-<?php echo $slug; ?>">
                        <h4>Настройки SEO</h4>
                        <hr>

                        <div class="form-field form-flex">
                            <label class="form-label">Отключить автозаполнение метаполей</label>
                            <label class="veo-content-select">
                                <input name="disable-seo-<?php echo $id; ?>"
                                       class="form-control" <?php if (isset($veoNewSettings['disable-seo-' . $id]) && $veoNewSettings['disable-seo-' . $id]) echo "checked"; ?>
                                       value="1" type="checkbox">
                                <span class="checkmark"></span>
                            </label>
                        </div>

                        <div class="form-grid">
                            <div class="form-field">
                                <label class="veo-text-label form-label">Заголовок новости:<i
                                        class="help-button visible-lg-inline-block text-primary-600 fa fa-question-circle position-right"
                                        data-rel="popover" data-trigger="hover" data-placement="right"
                                        <?php if ($veoPlugin->isVersionWithoutPlugins) echo 'title="Если пустое - ставится название фильма из базы Veoveo"'; else
                                            echo 'data-content="Если пустое - ставится название фильма из базы Veoveo"'; ?>
                                    ></i></label>
                            </div>
                            <div class="form-field">
                                <input type="text" name="<?php veo_e("{$id}-title-builder"); ?>" class="form-input"
                                       value="<?php veo_e(!empty($veoNewSettings[$id . '-title-builder']) ? $veoNewSettings[$id . '-title-builder'] : ''); ?>">
                            </div>
                        </div>

                        <?php foreach ($seoFieldNames as $field => $seoName) : ?>
                            <?php
                                $value = !empty($veoNewSettings["{$id}-{$field}"]) ? $veoNewSettings["{$id}-{$field}"] : '';
                            ?>

                            <div class="form-grid">
                                <div class="form-field">
                                    <label class="veo-text-label form-label"><?php veo_e($seoName); ?>: <i
                                            class="help-button visible-lg-inline-block text-primary-600 fa fa-question-circle position-right"
                                            data-rel="popover" data-trigger="hover" data-placement="right"
                                            <?php if ($veoPlugin->isVersionWithoutPlugins) echo 'title="Если пустое - при обновлении новости не будет перезаписывать данные"';
                                            else echo 'data-content="Если пустое - при обновлении новости не будет перезаписывать данные"'; ?>
                                        ></i></label>
                                </div>
                                <div class="form-field">
                                    <input type="text" class="form-input" name="<?php veo_e("{$id}-{$field}"); ?>"
                                           value="<?php veo_e($value); ?>">
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <p>
                            Список доступных тегов:<br><br>

                            <b>{content_title}</b> - название<br>
                            <b>{description}</b> - описание<br>
                            <b>{content_type}</b> - тип контента<br>
                            <b>{category_name}</b> - категория<br>
                            <b>{content_release_year}</b> - год выхода<br>
                            <b>{content_director}</b> - режиссеры<br>
                            <b>{cast}</b> - актеры<br>
                            <b>{producers}</b> - продюсеры<br>
                            <b>{operators}</b> - операторы<br>
                            <b>{composers}</b> - композиторы<br>
                            <b>{artists}</b> - художники<br>
                            <b>{editors}</b> - сценаристы<br>
                            <b>{kinopoisk_rating}</b> - рейтинг на кинопоиске<br>
                            <b>{imdb_rating}</b> - рейтинг на imdb<br>
                            <b>{age_restriction}</b> - возрастной рейтинг<br>
                            <b>{voice_authors}</b> - роли озвучивали<br>

                            Список доступных тегов (только для посерийного использования):<br><br>

                            <b>{season_number}</b> - номер сезона<br>
                            <b>{episode_number}</b> - номер серии<br>
                        </p>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <h3>Дополнительные настройки</h3>
        <div class="veo-settings-card">
            <div class="form-field">
                <label class="form-label">Порядок аудиодорожек в плеере</label>
                <ul id="lang-list">
                    <?php foreach ($audioLangs as $lang): ?>
                        <li data-lang="<?php veo_e($lang); ?>" class="lang-item">
                            <span>☰</span>
                            <?php veo_e($veolang['audio'][$lang]); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="form-field">
                <label class="form-label">Автор новости</label>
                <input type="text" name="content-author" class="form-input"
                       value="<?php veo_e($veoNewSettings['content-author']); ?>">
            </div>

            <div class="form-field form-flex">
                <label class="form-label" for="fill-story">Заполнять описание новости</label>
                <label class="veo-content-select">
                    <input name="fill-story"
                           id="fill-story"
                           class="form-control" <?php if (!isset($veoNewSettings['fill-story']) || $veoNewSettings['fill-story']) echo "checked"; ?>
                           value="1" type="checkbox">
                    <span class="checkmark"></span>
                </label>
            </div>

            <div class="form-field form-flex">
                <label class="form-label" for="disable-proxy">Отключить проксирование плеера</label>
                <label class="veo-content-select">
                    <input name="disable-proxy"
                           id="disable-proxy"
                           class="form-control" <?php if (!empty($veoNewSettings['disable-proxy'])) echo "checked"; ?>
                           value="1" type="checkbox">
                    <span class="checkmark"></span>
                </label>
            </div>
            <p class="form-help text-warning mt-5" id="disable-proxy-resync-note" style="display: none;">
            Настройка изменена. Чтобы изменения применились к уже созданным новостям,
            сохраните настройки, создайте и запустите задание «Обновить URL плееров по текущим настройкам».
            </p>

            <div class="form-field form-flex">
                <label class="form-label" for="load-poster">Загружать постеры на сервер</label>
                <label class="veo-content-select">
                    <input name="load-poster"
                           class="form-control" <?php if (!empty($veoNewSettings['load-poster'])) echo "checked"; ?>
                           value="1" type="checkbox">
                    <span class="checkmark"></span>
                </label>
            </div>

            <div id="convertSettings"
                 class="collapse <?php echo !empty($veoNewSettings['load-poster']) ? $toggleShowClass : ''; ?>">
                <div class="form-field">
                    <label class="form-label">Путь для загрузки постеров
                        <i class="help-button visible-lg-inline-block text-primary-600 fa fa-question-circle position-right"
                           data-rel="popover" data-trigger="hover" data-placement="right"
                            <?php if ($veoPlugin->isVersionWithoutPlugins) echo 'data-title="Путь относительно папки uploads"';
                            else echo 'data-content="Путь относительно папки uploads"'; ?>
                        ></i>
                    </label>
                    <input name="poster-path" class="form-control"
                           value="<?php veo_e(!empty($veoNewSettings['poster-path']) ? $veoNewSettings['poster-path'] : '/files/'); ?>"
                           type="text">
                </div>
            </div>
        </div>

        <h3>Кастомизация плеера</h3>
        <div class="veo-settings-card">
            <div class="form-field">
                <label class="form-label">Посмотреть вариант плеера:</label>
                <select class="customization-variant">
                    <option value="<?php echo VeoConfig::$customizationMovieId?>">Для фильма</option>
                    <option value="<?php echo VeoConfig::$customizationSerialId?>">Для сериала</option>
                </select>
            </div>

            <div class="form-field form-flex">
                <label class="form-label">Скрыть название контента в плеере</label>
                <label class="veo-content-select">
                    <input name="hide-player-title"
                           class="form-control" <?php if (!empty($veoNewSettings['hide-player-title'])) echo "checked"; ?>
                           value="1" type="checkbox">
                    <span class="checkmark"></span>
                </label>
            </div>

            <div class="player-preview">
                <iframe id="player"
                        src="/vv-player.php?path=/&admin=1&hide_title=<?php echo (int)!empty($veoNewSettings['hide-player-title']) ?>&movie_id=<?php echo VeoConfig::$customizationMovieId ?>&disable_checking_available=1"></iframe>
            </div>

            <?php
            $names = getVeoPlayerCustomizationNames();
            ?>

            <table class="player-customization">
                <?php foreach (getPlayerStyles($veoNewSettings) as $name => $value): ?>
                    <?php if (!isset($names[$name])) continue; ?>

                    <tr>
                        <td>
                            <?php veo_e($names[$name]); ?>
                        </td>
                        <td>
                            <input class="customization-variable" name="<?php veo_e($name); ?>"
                                   value="<?php veo_e($value); ?>"
                                   type="<?php veo_e(getVeoPlayerCustomizationType($name)); ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <h3>Логи плагина</h3>

        <div class="veo-settings-card veo-logs">

            <div class="form-grid">
                <div class="form-field">
                    <label class="form-label veo-text-label">Лимит ротации логов (Мегабайт)
                        <i class="help-button visible-lg-inline-block text-primary-600 fa fa-question-circle position-right"
                           data-rel="popover" data-trigger="hover" data-placement="right"
                            <?php if ($veoPlugin->isVersionWithoutPlugins) echo 'title="При достижении заданного размера файл логов будет перезаписан - для экономии места"';
                            else echo 'data-content="При достижении заданного размера файл логов будет перезаписан - для экономии места"'; ?>
                        ></i>
                    </label>
                </div>
                <div class="form-field">
                    <label class="veo-content-select">
                        <input class="form-input" name="log-rotation-size" type="text" value="50">
                    </label>
                </div>
            </div>

            <?php
            $logs = [
                "report" => [
                    "name" => "Общий лог",
                ],
                "task_report" => [
                    "name" => "Cron лог",
                ],
            ];
            ?>

            <table class="mt-15">
                <tr>
                    <th>
                        Название
                    </th>
                    <th>
                        Размер
                    </th>
                    <th style="text-align: center">
                        Действия
                    </th>
                </tr>

                <?php foreach ($logs as $logSlug => $log): ?>
                    <?php
                    $logSizes = getFileSize(ENGINE_DIR . "/inc/veoveo/reports/" . $logSlug . ".log");
                    $logSize = $logSizes['b'] . ' байт';

                    if ($logSizes['mb'] >= 1) {
                        $logSize = $logSizes['mb'] . ' Мегабайт';
                    } else if ($logSizes['kb'] >= 1) {
                        $logSize = $logSizes['kb'] . ' Килобайт';
                    }
                    ?>

                    <tr>
                        <td class="td-label"><?php veo_e($log['name']); ?></td>
                        <td><?php veo_e($logSize); ?></td>
                        <td>
                            <a class="btn btn-secondary" download="veoveo_<?php veo_e($logSlug); ?>.log"
                               href="?mod=veoveo&ajax=true&action=download_log&filename=<?php veo_e($logSlug); ?>">Скачать</a>
                            <a class="btn btn-warning clear-log" data-name="<?php veo_e($logSlug); ?>">Очистить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <button class="btn btn-warning mt-15 clear-logs">Очистить все</button>
        </div>
    </div>

    <div class="button-group button-sticky">
        <button type="submit" class="btn btn-primary">Сохранить</button>
    </div>
</form>

<script>
    var langList = document.getElementById('lang-list');
    if (langList) {
        new Sortable(langList, {
            animation: 150
        });
    }

    $(document).ready(function () {
        $('.customization-variable').on('change', customizePlayer);
        $('select[name=mode], .filter-select, .customization-variant').select2({
            width: '100%'
        });

        var allowedMatching = ['KINOPOISK_IMDB', 'KINOPOISK_IMDB_VEO', 'KINOPOISK_VEO', 'KINOPOISK', 'IMDB_VEO', 'IMDB'];
        $(document).on('change', 'input.matching-cb', function () {
            var selected = [];
            $('input.matching-cb:checked').each(function () {
                selected.push($(this).val());
            });
            var matchingValue = selected.length ? selected.join('_') : '';
            if (!matchingValue || allowedMatching.indexOf(matchingValue) === -1) {
                $(this).prop('checked', !$(this).prop('checked'));
                $('#matching-error').show();
                return;
            }
            $('#matching-error').hide();
            $('input[name="matching"]').val(matchingValue);
        });
        $('.customization-variant').on('change', function () {
            $('#player')
                .attr('src', '/vv-player.php?path=/&admin=1&movie_id=' + $(this).val() + '&disable_checking_available=1')
                .on("load", customizePlayer);
        });
        $("select[name=mode]").on('change', function () {
            if ($(this).val() === 'EPISODES') {
                $('#perEpisodesSettings').collapse('show');
                $('#perEpisodesExtendFields').collapse('show');
                $('#seriesModMapping').collapse('hide');
            } else if ($(this).val() === 'SERIES') {
                $('#perEpisodesSettings').collapse('show');
                $('#perEpisodesExtendFields').collapse('hide');
                $('#seriesModMapping').collapse('show');
            } else {
                $('#perEpisodesSettings').collapse('hide');
            }
        });
        $('input[name=load-poster]').on("change", function () {
            $('#convertSettings').collapse('toggle');
        });
        $('#disable-proxy').on('change', function () {
            $('#disable-proxy-resync-note').show();
        });
        $('.btn-link').on('click', function () {
            var fa = $(this).find(".fa");

            fa.toggleClass('fa-chevron-up')
                .toggleClass('fa-chevron-down');
        });
        $('.dont-show').on('click', function () {
            $.ajax({
                type: 'POST',
                data: {
                    mod: "veoveo",
                    ajax: true,
                    action: 'settings',
                    fields: {
                        instruction: true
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
        $('.clear-logs').on('click', function () {
            var th = $(this);
            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'clear_logs'
            };

            $.ajax({
                type: 'POST',
                data: requestParams,
                success: function (response) {
                    th.prev().find('tr td:nth-child(2)').html("0 Килобайт");

                    Growl.info({
                        title: 'Запрос выполнен',
                        text: `Очистка завершена`
                    });
                },
                error: function (xhr, status, error) {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });

            return;
        });
        $('.clear-log').on('click', function () {
            var th = $(this);
            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'clear_log',
                filename: th.data('name'),
            };

            $.ajax({
                type: 'POST',
                data: requestParams,
                success: function (response) {
                    if (response.result === "error") {
                        Growl.error({
                            title: 'Ошибка',
                            text: `Не удалось выполнить запрос`
                        });
                        return;
                    }

                    var size = response.kb + " Килобайт";
                    if (response.mb > 0) {
                        size = response.mb + " Мегабайт";
                    }

                    th.parent().prev().html(size);

                    Growl.info({
                        title: 'Запрос выполнен',
                        text: `Очистка файла выполнена`
                    });
                },
                error: function (xhr, status, error) {
                    Growl.error({
                        title: 'Ошибка',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });

            return;
        });
        $('form.veo-settings-form').submit(function (event) {
            event.preventDefault();

            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'settings',
                fields: {},
            };

            $(this).find('input[type=text], input[type=password], select').each(function () {
                if ($(this).hasClass('customization-variable') || $(this).hasClass('customization-variant')
                    || $(this).attr('name').startsWith('series[')) {
                    return;
                }

                requestParams.fields[$(this).attr('name')] = $(this).val();
            });

            var series = {
                season: {},
                episode: {},
            };

            $('.filter-select[name^="series[season]"]').each(function () {
                let key = $(this).attr('name').match(/season\]\[(.*?)\]/)[1];
                series.season[key] = $(this).val();
            });
            $('.filter-select[name^="series[episode]"]').each(function () {
                let key = $(this).attr('name').match(/episode\]\[(.*?)\]/)[1];
                series.episode[key] = $(this).val();
            });
            requestParams.fields['series-mapping'] = series;

            $(this).find('input[type=checkbox]').each(function () {
                requestParams.fields[$(this).attr('name')] = $(this).prop('checked') ? 1 : 0;
            });

            var customizationData = {};
            $(this).find('.customization-variable').each(function () {
                customizationData[$(this).attr('name')] = $(this).val();
            });

            requestParams.fields['player-customization'] = customizationData;

            var langs = [];
            $('#lang-list li').each(function () {
                langs.push($(this).data('lang'));
            });

            requestParams.fields['langs-order'] = JSON.stringify(langs);

            $.ajax({
                type: 'POST',
                data: requestParams,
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
    });

    function customizePlayer() {
        const iframe = document.getElementById('player');
        const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;

        const styles = iframeDoc.head.querySelectorAll('style');
        var rootStyle = null;

        styles.forEach(style => {
            if (style.textContent.includes(':root')) {
                rootStyle = style;
            }
        });

        if (!rootStyle) {
            return;
        }

        let cssText = rootStyle.textContent;

        var customizationData = {};
        $(document).find('.customization-variable').each(function () {
            customizationData[$(this).attr('name')] = $(this).val();
        });

        for (var variable in customizationData) {
            var value = customizationData[variable];
            var regex = new RegExp(`(${variable}\\s*:\\s*)([^;]+)(;)`, 'i');
            cssText = cssText.replace(regex, `$1${value}$3`);
        }

        rootStyle.textContent = cssText;
    }
</script>