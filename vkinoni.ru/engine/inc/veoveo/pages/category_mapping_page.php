<?php
$categoryMapping = getVeoCategoryMapping();

$filters = [
    "CONTENT_TYPE" => ["items" => [], "name" => "Тип контента"],
    "YEAR" => ["items" => [], "name" => "Год"],
    "LANGUAGE" => ["items" => [], "name" => "Язык"],
    "COUNTRY" => ["items" => [], "name" => "Страна"],
    "GENRE" => ["items" => [], "name" => "Жанр"],
];
$apiClient = $veoPlugin->resolveApiClient();
if ($apiClient !== null) {
    try {
        $filterApi = new FilterApi($apiClient);
        $contentTypes = $filterApi->getContentTypes();
        $years = $filterApi->getYears();
        $languages = $filterApi->getLanguages();
        $countries = $filterApi->getCountries();
        $genres = $filterApi->getGenres();
        $filters["CONTENT_TYPE"]["items"] = isset($contentTypes['body']) ? $contentTypes['body'] : [];
        $filters["YEAR"]["items"] = isset($years['body']) ? $years['body'] : [];
        $filters["LANGUAGE"]["items"] = isset($languages['body']) ? $languages['body'] : [];
        $filters["COUNTRY"]["items"] = isset($countries['body']) ? $countries['body'] : [];
        $filters["GENRE"]["items"] = isset($genres['body']) ? $genres['body'] : [];
    } catch (Exception $ex) {
        veolog("Ошибка API при загрузке фильтров на странице маппинга категорий: " . $ex->getMessage(), 'report');
    }
}
$filtersJs = [['children' => [['id' => 0, 'text' => 'Не используется']]]];
foreach ($filters as $filterSlug => $filter) {
    $js = ['text' => $filter['name'], 'children' => []];
    foreach ($filter['items'] as $child) {
        if ($filter['name'] == "Год") {
            $js['children'][] = ['id' => $filterSlug . '_' . $child, 'text' => (string)$child, 'value' => (string)$child, 'filter' => $filterSlug];
        } else {
            $js['children'][] = ['id' => $filterSlug . '_' . $child['id'], 'text' => $child['name'], 'value' => $child['id'], 'filter' => $filterSlug];
        }
    }

    $filtersJs[] = $js;
}
?>

<div class="veo-categorymap-card">
    <div id="pageDescription">
        <button class="btn btn-link" data-toggle="collapse" data-target="#collapsePageDescription" aria-expanded="true" aria-controls="collapsePageDescription">
            Руководство пользователя
            <i class="fa fa-chevron-down ml-5 mb-5"></i>
        </button>
    </div>

    <div id="collapsePageDescription" class="collapse" aria-labelledby="pageDescription">
        <p>
            На данной странице можно распределить контент по категориям в соответствии с Вашей структурой категорий.
            <br><br>
            Можно задать как однозначное соответствие, например:
        <ul>
            <li>тип контента Veoveo "фильмы" - на Вашу категорию фильмы</li>
        </ul>
        Так и сделать более точечное распределение, когда сопоставление должно удовлетворять нескольким условиям одновременно, например:
        <ul>
            <li>У Вас имеются две категории: "Фантастика/Фильмы" и "Фантастика/Сериалы" и чтобы правильно распределить контент
                по данным категориям нужно сопоставить первой категории = тип контента "фильмы" + жанр "фантастика", для второй тип контента "сериалы" + жанр "фантастика"
            </li>
        </ul>
        </p>
    </div>

    <hr>

    <?php if (count($cat_info) == 0):?>
        <p>У Вас пока нет ни одной категории на сайте.</p>
    <?php else:?>
    <form id="categoryMapping">
        <div class="form-grid">
            <div class="form-field">
                <label class="form-label">Категория на сайте</label>
            </div>
            <div class="form-field">
                <label class="form-label">В каком случае установится</label>
            </div>
            <div class="form-field">
                <label class="form-label">Условия</label>
            </div>
        </div>

        <?php foreach ($cat_info as $cat): ?>
            <?php
            $categoryMap = !empty($categoryMapping[$cat['id']]) ? $categoryMapping[$cat['id']] : null;
            ?>
            <div class="form-grid">
                <div class="form-field">
                    <label class="form-label"><?php echo $cat['name']; ?></label>
                </div>
                <div class="form-field">
                    <select name="operator">
                        <option <?php if ($categoryMap['type'] === "AND") echo "selected";?> value="AND">Когда выполнены все условия</option>
                        <option <?php if ($categoryMap['type'] === "OR") echo "selected";?> value="OR">Когда выполнено хоть одно условие</option>
                    </select>
                </div>
                <div class="form-field">
                    <?php foreach ($categoryMap['rules'] as $m):?>
                        <select class="filter-select" name="<?php echo $cat['id'];?>">
                            <?php foreach ($filters as $key => $filter):?>
                                <optgroup label="<?php echo $filter['name'];?>">
                                    <?php foreach ($filter['items'] as $filterItem):?>
                                        <?php
                                        $value = $filterItem['id'];
                                        $name = $filterItem['name'];
                                        if ($filter['name'] == "Год") {
                                            $value = $filterItem;
                                            $name = $filterItem;
                                        }

                                        $selected = $value == $m['value'] && $key == $m['filter'];
                                        $compositeId = $key . '_' . $value;
                                        ?>
                                        <option <?php if ($selected) echo "selected";?> value="<?php echo $compositeId;?>">
                                            <?php echo $name;?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    <?php endforeach; ?>
                    <button data-id="<?php echo $cat['id'];?>" class="add-rule">Добавить условие</button>
                </div>
            </div>
        <?php endforeach; ?>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </form>
    <?php endif;?>
</div>

<script>
    var filters = <?php echo json_encode($filtersJs);?>;
</script>
<script>
    $(document).ready(function() {
        $('.btn-link').on('click', function () {
            var fa = $(this).find(".fa");

            fa.toggleClass('fa-chevron-up')
                .toggleClass('fa-chevron-down');
        });
        $('select[name=operator]').select2({
            width: '100%',
        });
        $('.add-rule').on('click', function (event) {
            event.preventDefault();

            var id = $(this).data('id');

            $(this).before(`<select class="filter-select" name="${id}"></select>`);
            $(this).prev().select2({
                placeholder: "Не используется",
                width: '100%',
                data: filters,
                allowClear: true,
            })
        });
        $('.filter-select').select2({
            placeholder: "Не используется",
            width: '100%',
            data: filters,
            allowClear: true,
        });
        $('.veo-categorymap-card form').submit(function (event) {
            event.preventDefault();

            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'category_mapping',
                categories: {}
            };
            $(this).find('.filter-select').each(function() {
                var name = $(this).attr('name');
                var type = $(this).parents('.form-grid').find('select[name=operator]');
                var data = $(this).select2('data')[0];

                if (!requestParams.categories[name]) {
                    requestParams.categories[name] = {type: type.val(), rules: []};
                }

                if (data.id && data.id !== '0' && data.value) {
                    requestParams.categories[name].rules.push({
                        value: data.value,
                        filter: data.filter,
                    });
                }
            });

            $.ajax({
                type: 'POST',
                data: requestParams,
                success: function (response) {
                    Growl.info({
                        title: 'Данные сохранены',
                        text: `Маппинг сохранен`
                    });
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
</script>