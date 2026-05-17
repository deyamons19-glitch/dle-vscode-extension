<?php

$fieldValueMapping = getVeoFields();

$dleFields = [];
$dleImageFields = [];
foreach (xfieldsload() as $xfield) {
    if (in_array($xfield[3], ['text', 'textarea', 'htmljs', 'select', 'datetime'])) {
        $dleFields[$xfield[0]] = $xfield[1];
    }
    if (in_array($xfield[3], ['image'])) {
        $dleImageFields[$xfield[0]] = $xfield[1];
    }
}

foreach ($fieldMapping as $key => $field) {
    $fieldValueMapping[$key]['value'] = $field;
}
?>
<style>
    .form-field {
        margin-bottom: 0;
    }
    .xfields-code {
        font-size:12px;
        display:inline;
    }
</style>

<div class="veo-fieldmap-card">
    <form>
        <?php foreach ($fieldValueMapping as $key => $field): ?>
            <div class="form-grid">
                <div class="form-field">
                    <label class="form-label"><?php echo $field['name']; ?></label>
                    <div class="xfields-code-wrap" style="<?php echo $field['value'] ? '' : 'display:none'; ?>">
                        <code class="xfields-code"><?php echo $field['value'] ? 'xfields_' . htmlspecialchars($field['value']) : ''; ?></code>
                    </div>
                </div>
                <div class="form-field form-field-flex">
                    <select class="filter-select" name="<?php echo $key ?>">
                        <option value="">Не используется</option>
                        <?php foreach ($dleFields as $k => $f): ?>
                            <option <?php if ($k == $field['value']) echo "selected" ?> value="<?php echo $k; ?>">
                                <?php echo $f; ?>
                            </option>
                        <?php endforeach; ?>

                        <?php if ($key == 'posterUrl'):?>
                            <?php foreach ($dleImageFields as $k => $f): ?>
                                <option <?php if ($k == $field['value']) echo "selected" ?> value="<?php echo $k; ?>">
                                    <?php echo $f; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif;?>
                    </select>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="button-group">
            <button type="submit" class="btn btn-primary">Сохранить</button>
        </div>
    </form>
</div>

<script>
    function hasDuplicates(obj) {
        const values = Object.values(obj);
        const seen = new Set();
        const duplicates = new Set();

        values.forEach(value => {
            if (value === '') {
                return;
            }

            if (seen.has(value)) {
                duplicates.add(value);
            } else {
                seen.add(value);
            }
        });

        return duplicates.size > 0;
    }

    $(document).ready(function () {
        $('.filter-select').select2({
            width: '100%'
        });

        $('.veo-fieldmap-card .filter-select').on('change', function () {
            var val = $(this).val();
            var row = $(this).closest('.form-grid');
            var wrap = row.find('.xfields-code-wrap');
            var code = row.find('.xfields-code');
            code.text(val ? 'xfields_' + val : '');
            wrap.toggle(!!val);
        });

        $('.veo-fieldmap-card form').submit(function (event) {
            event.preventDefault();

            var requestParams = {
                mod: "veoveo",
                ajax: true,
                action: 'field_mapping',
                fields: {}
            };
            $(this).find('select').each(function () {
                requestParams.fields[$(this).attr('name')] = $(this).val();
            });

            if (hasDuplicates(requestParams.fields)) {
                Growl.error({
                    title: 'Ошибка маппинга',
                    text: `Нельзя указать одно поле для нескольких значений`
                });
                return;
            }

            $.ajax({
                type: 'POST',
                data: requestParams,
                success: function (response) {
                    <?php if ($needReload) echo "location.reload();"; else echo "Growl.info({
                        title: 'Данные сохранены',
                        text: `Маппинг сохранен`
                    });"?>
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