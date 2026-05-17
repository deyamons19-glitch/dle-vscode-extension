<?php

include_once ENGINE_DIR . '/inc/veoveo/functions.php';
include_once ENGINE_DIR . '/inc/veoveo/api.php';
include_once ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
include_once ENGINE_DIR . '/inc/veoveo/models/VeoRenewer.php';
include_once ENGINE_DIR . '/inc/veoveo/models/VeoPlugin.php';
include_once ENGINE_DIR . '/inc/veoveo/models/MatcherQueryBuilder.php';
include_once ENGINE_DIR . '/inc/veoveo/models/MatchStrategy.php';

$veoNewSettings = getNewVeoSettings();
$fieldMapping = getVeoFieldMapping();

$veoPlugin = new VeoPlugin($config, $veoNewSettings, $fieldMapping);
?>

<style>
    .veo-container {
        display: flex;
        align-items: end;
        flex-direction: column;
        position: fixed;
        bottom: 0;
        right: 40px;
        width: 340px;
        height: auto;
        z-index: 9998;
    }

    .veo-editor-btn {
        width: 140px;
        height: 40px;
        border-radius: 5px 5px 0 0;
    }

    .veo-editor-btn .fa {
        float: right;
        margin-top: -1px;
        font-size: 24px;
    }

    .veo-btn {
        background: #7C3AED;
        color: white;
        border: none;
    }

    .veo-btn:hover, .veo-btn:focus {
        color: white;
        background: #9459F4;
    }

    .veo-editor-container {
        height: 0;
        background: #fff;
        border-radius: 10px 0 0 0;
        overflow: hidden;
        padding: 0;
        transition: all 200ms;
        width: 340px;
        border-color: #dee2e6;
    }

    .veo-editor-container.show {
        height: auto;
        padding: 10px;
        border: 1px solid #dee2e6;
    }

    .veo-search-container {
        position: relative;
    }

    .search-icon {
        position: absolute;
        left: 10px;
        top: 42%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

    .search-input {
        width: 100%;
        padding: 8px 15px;
        padding-left: 35px;
        border: 1px solid #e0e0e0;
        background: none;
        border-radius: 6px;
    }

    .veo-by-search {
        margin-top: 15px;
    }

    .veo-data {
        padding: 2px 5px;
        border-radius: 5px;
        border: 1px solid #eee;
        cursor: pointer;
    }

    .veo-data:hover {
        background: #efefef;
    }

    .veo-data.selected {
        background: #eee;
    }

    .popover {
        z-index: 9999;
    }

    .veo-info {
        border-radius: 10px;
        margin-bottom: 20px;
        max-width: 800px;
        background: white;
        border: 1px solid #dee2e6;
    }

    .veo-info .title {
        color: #ffffff;
        border-radius: 10px 10px 0 0;
        padding: 10px 8px;
    }

    .veo-info p {
        padding: 8px;
    }

    .veo-error.veo-info .title {
        background: #FF4566;
    }

    .veo-container .help-button {
        background: #7C3AED;
    }

    .veo-container .help-button:before {
        color: #FFFFFF;
    }

    .dle_theme_dark .veo-editor-container {
        background: #1a1e29;
    }

    .dle_theme_dark .veo-data:hover, .dle_theme_dark .veo-data.selected {
        background: #333333;
    }

    .dle_theme_dark .veo-info {
        background: none;
        border: 1px solid white;
    }
</style>

<div class="veo-container">
    <button class="btn veo-btn veo-editor-btn">VeoVeo</button>
    <div class="veo-editor-container">
        <?php

        $errors = [];
        foreach ($veoPlugin->arrayMappingErrors() as $field) {
            if (empty($fieldMapping[$field['value']])) {
                $errors[] = $field['text'];
            }
        }

        if (empty($errors)):?>
            <?php
            $curNewsFields = xfieldsdataload($row['xfields']);

            $veoSearchQuery = isset($curNewsFields[$fieldMapping['kinopoiskId']]) ? $curNewsFields[$fieldMapping['kinopoiskId']] : "";
            ?>

            <div class="veo-search-container">
                <input type="text" value="<?php echo $veoSearchQuery; ?>" class="search-input" placeholder="Поиск">
                <span class="search-icon"><i class="fa fa-search"></i></span>
            </div>

            <hr>

            <h5>Найденный контент: <i class="help-button fa fa-question-circle" data-rel="popover" data-trigger="hover"
                                      data-placement="right"
                                      data-content="Введите запрос в поле для поиска контента"></i></h5>

            <div class="veo-by-search">
            </div>

            <hr>

            <div class="veo-btns">
                <h5>Тип заполнения: <i class="help-button fa fa-question-circle" data-rel="popover" data-trigger="hover"
                                       data-placement="right"
                                       data-content="Заполнить только ссылку на плеер или заполнить стандартные поля (заголовок, описание), все доп.поля и категории для которых указан маппинг в настройках плагина"></i>
                </h5>

                <button class="btn veo-btn veo-player">Проставить плеер</button>
                <button class="btn veo-btn veo-all">Все поля</button>
            </div>
        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class='veo-error veo-info'>
                    <div class='title'>Ошибка</div>
                    <p><?php echo $error; ?></p>
                </div>
            <?php endforeach; ?>

            <p>Для правильного заполнения в настройках модуля укажите сопоставление полей</p>
        <?php endif; ?>

    </div>
</div>

<script>
    if (typeof Growl === 'undefined') {
        window.Growl = {
            info: function (options) {
                DLEPush.info(options.text, options.title, options.life ? options.life : 5000);
            },
            warning: function (options) {
                DLEPush.warning(options.text, options.title, options.life ? options.life : 5000);
            },
            error: function (options) {
                DLEPush.error(options.text, options.title, options.life ? options.life : 5000);
            }
        }
    }

    $(document).ready(function () {
        var content = [];
        var mapping = <?php echo json_encode($fieldMapping); ?>;
        var veoDisableProxy = <?php echo !empty($veoNewSettings['disable-proxy']) ? 'true' : 'false'; ?>;
        var veoApiDomain = '<?php echo !empty($veoNewSettings['api-domain']) ? addslashes($veoNewSettings['api-domain']) : ''; ?>';
        var veoApiToken = '<?php echo !empty($veoNewSettings['api-token']) ? addslashes($veoNewSettings['api-token']) : ''; ?>';

        function buildVeoPlayerLink(movieId) {
            if (veoDisableProxy && veoApiDomain) {
                return veoApiDomain + '/balancer-api/iframe?token=' + encodeURIComponent(veoApiToken) + '&movie_id=' + movieId;
            }
            return '/vv-player.php?path=/&movie_id=' + movieId;
        }

        $.each(mapping, function(veoKey, fieldName) {
            if (!fieldName) return;

            var $input = $('#xf_' + fieldName.replace(/-/g, '_'))
                .add($('[name="xfield[' + fieldName + ']"]'))
                .first();

            if (!$input.length) return;

            var $row = $input.closest('.form-group, .xfieldsrow');
            if (!$row.length || $row.find('.veo-xfield-key').length) return;

            var span = '<span class="text-muted text-size-small veo-xfield-key">[xfields_' + fieldName + ']</span>';
            $row.find('label, .xfieldscolleft').first().append(span);
        });

        $('.veo-editor-btn').on('click', function () {
            $('.veo-editor-container').toggleClass('show');
            $('.veo-search-container .search-input').trigger('input');

            if ($('.veo-editor-container').hasClass('show')) {
                $(this).html('VeoVeo <i class="fa fa-close"></i>');
            } else {
                $(this).html('VeoVeo');
            }

            return false;
        });

        var debounceSearch;
        $('.veo-search-container .search-input').on('input', function () {
            clearTimeout(debounceSearch);

            var baseUrl = window.location.origin + window.location.pathname;
            var value = $(this).val();

            $('.veo-by-search').html("Идет поиск...");

            debounceSearch = setTimeout(() => {
                var requestParams = {
                    mod: "veoveo",
                    ajax: true,
                    action: 'content',
                    filters: {
                        textFilter: value
                    },
                    pagination: {
                        type: 'page',
                        page: 1,
                        pageSize: 5,
                    }
                };

                content = [];

                $.ajax({
                    method: 'GET',
                    url: baseUrl,
                    data: requestParams,
                    success: function (response) {
                        var container = $('.veo-by-search');

                        if (response.data.length === 0) {
                            container.html("Записей не найдено");
                            return;
                        }

                        container.html("");

                        response.data.forEach(d => {
                            content[d.id] = d;

                            container.append(`<div data-id="${d.id}" class="veo-data">${d.title}, ${d.year}</div>`);
                        });
                    },
                    error: function () {
                        Growl.error({
                            title: 'Ошибка',
                            text: `Не удалось выполнить запрос`
                        });
                    }
                });
            }, 250);
        });
        $(document).on('click', '.veo-data', function () {
            $('.veo-data').removeClass('selected');
            $(this).addClass('selected');

            return false;
        });
        $('.btn.veo-player').on('click', function () {
            var selected = $('.veo-data.selected').first();
            if (!selected.length) {
                Growl.error({
                    title: 'Ошибка',
                    text: 'Не выбран контент'
                });
                return false;
            }

            $('#xf_' + mapping.playerLink).val(buildVeoPlayerLink(selected.data('id')));

            Growl.info({
                title: 'Запрос выполнен',
                text: `Ссылка на плеер успешно проставлена`
            });

            return false;
        });
        $('.btn.veo-all').on('click', function () {
            var selected = $('.veo-data.selected').first();
            if (!selected.length) {
                Growl.error({
                    title: 'Ошибка',
                    text: 'Не выбран контент'
                });
                return false;
            }

            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'map_content',
                fields: content[selected.data('id')]
            };

            $.ajax({
                method: 'POST',
                url: '',
                data: requestParams,
                success: function (response) {
                    $('input[name=new_author]').val("VeoVeo");
                    $('#title').val(content[selected.data('id')].title);

                    var description = content[selected.data('id')].description;

                    if (typeof $.FroalaEditor !== 'undefined') {
                        $('#short_story').froalaEditor('html.set', description);
                        $('#full_story').froalaEditor('html.set', description);
                    } else if (typeof tinyMCE !== 'undefined') {
                        tinyMCE.get('short_story').setContent(description);
                        tinyMCE.get('full_story').setContent(description);
                    } else {
                        var shortStory = $('#short_story');
                        var fullStory = $('#full_story');

                        if (shortStory.hasClass('wysiwygeditor')) {
                            shortStory.froalaEditor('html.set', content[selected.data('id')].description);
                        } else {
                            shortStory.val(content[selected.data('id')].description);
                        }

                        if (fullStory.hasClass('wysiwygeditor')) {
                            fullStory.froalaEditor('html.set', content[selected.data('id')].description);
                        } else {
                            fullStory.val(content[selected.data('id')].description);
                        }
                    }

                    for (var key in response.data) {
                        if (key === 'posterUrl') continue;
                        $('#xf_' + mapping[key]).val(response.data[key]);
                    }

                    if (response.data.posterUrl && mapping.posterUrl) {
                        var xfId = mapping.posterUrl;
                        var $uploadArea = $('#xfupload_' + xfId);
                        var $fileInput = $uploadArea.find('input[type="file"]').first();
                        var posterUrl = response.data.posterUrl;

                        $.ajax({
                            method: 'POST',
                            url: '',
                            data: {
                                mod: 'veoveo',
                                ajax: true,
                                action: 'fetch_poster',
                                url: posterUrl
                            },
                            success: function (res) {
                                if (res.error) {
                                    $('#xf_' + xfId).val(posterUrl);
                                    Growl.error({title: 'Ошибка', text: res.error});
                                    return;
                                }

                                var binary = atob(res.data);
                                var bytes = new Uint8Array(binary.length);
                                for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                                var file = new File([new Blob([bytes], {type: res.mime})], res.name, {type: res.mime});

                                if (typeof file_uploaders !== 'undefined' && file_uploaders[xfId]) {
                                    file_uploaders[xfId].addFile(file, file.name);
                                } else if ($fileInput.length) {
                                    var dt = new DataTransfer();
                                    dt.items.add(file);
                                    $fileInput[0].files = dt.files;
                                    $fileInput[0].dispatchEvent(new Event('change', {
                                        bubbles: true
                                    }));
                                } else $('#xf_' + xfId).val(posterUrl);
                            },
                            error: function () {
                                $('#xf_' + xfId).val(posterUrl);
                                Growl.error({title: 'Ошибка', text: 'Не удалось загрузить постер'});
                            }
                        });
                    }

                    $('#xf_' + mapping.playerLink).val(buildVeoPlayerLink(selected.data('id')));

                    if (response.categories.length) {
                        $('#category').val(response.categories).trigger("chosen:updated");
                    }

                    Growl.info({
                        title: 'Успех',
                        text: `Поля успешно проставлены`
                    });
                },
                error: function () {
                    Growl.error({
                        title: 'Запрос выполнен',
                        text: `Не удалось выполнить запрос`
                    });
                }
            });

            return false;
        });
    })
</script>