<?php

if (!defined('DATALIFEENGINE') || !defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($subaction)) {
    if (!isset($_REQUEST['user_hash']) || !$_REQUEST['user_hash'] || $_REQUEST['user_hash'] != $dle_login_hash) {
        die('Hacking attempt! User not found');
    }

    if ($subaction === 'save') {
        if (save_config($_POST['settings'])) {
            clear_cache_all();
            echo $lang['opt_sysok_1'];
        } else {
            http_response_code(520);
        }

        exit();
    } elseif ($subaction === 'update') {
        $tconfig = array_merge($tconfig, $_POST['settings']);
        $turbo = new Turbo($tconfig['api_token'] ?? '', $tconfig['site_id'] ?? null);
    }
}

?>

<?php echoheader("<i class=\"fa fa-dashboard position-left\"></i><span class=\"text-semibold\">{$lang['main_title']} {$tmodule['title']}</span>", ['?mod=options&action=options' => $lang['admin_other_section'], '?mod=' . $mod => $tmodule['title'], '' => $lang['settings_title']]); ?>

<div style="position:relative">
    <input type="text" class="form-control mb-10" name="search_system_settings" id="search_system_settings" placeholder="<?php echo $lang['settings_search']; ?>">
    <span id="foundresult" class="text-muted text-size-small hidden-xs" style="position: absolute;top: 3px;right: 0;"></span>
</div>

<div class="navbar navbar-default navbar-component navbar-xs">
    <ul class="nav navbar-nav visible-xs-block">
        <li class="full-width text-center"><a data-toggle="collapse" data-target="#navbar-filter"><i class="fa fa-bars"></i></a></li>
    </ul>
    <div class="navbar-collapse collapse" id="navbar-filter">
        <ul class="nav navbar-nav">
            <li class="active"><a href="#general" class="tip" title="<?php echo $lang['settings_tab_general_desc']; ?>"><i class="fa fa-cog"></i> <?php echo $lang['settings_tab_general']; ?></a></li>
            <li><a href="#player" class="tip" title="<?php echo $lang['player_tab_general_desc']; ?>"><i class="fa fa-play-circle"></i> <?php echo $lang['player_tab_general']; ?></a></li>
            <li><a href="#autolinks" class="tip" title="<?php echo $lang['settings_tab_autolinks_desc']; ?>"><i class="fa fa-link"></i> <?php echo $lang['settings_tab_autolinks']; ?></a></li>
            <li><a href="#cron" class="tip" title="<?php echo $lang['settings_tab_cron_desc']; ?>"><i class="fa fa-clock-o"></i> <?php echo $lang['settings_tab_cron']; ?></a></li>
        </ul>
    </div>
</div>
<form action='' method="post" class="systemsettings">
    <div id="general" class="panel panel-flat">
        <div class="panel-body border-bottom">
            <?php echo $lang['settings_tab_general_desc']; ?>
        </div>
        <table class="table table-striped">
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_general_api_token']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_general_api_token_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5"><input dir="auto" type="text" class="form-control" name="settings[api_token]" value="<?php echo $tconfig['api_token'] ?? null; ?>" required></td>
            </tr>
            <tr class="row-site_id">
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_general_site_id']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_general_site_id_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5">
                    <select class="uniform" name="settings[site_id]" required>
                        <?php foreach ($turbo->sites()->perPage(100)->get()['data'] ?? [] as $site) { ?>
                            <option value="<?php echo $site['id']; ?>"<?php echo (!empty($tconfig['site_id']) && $tconfig['site_id'] == $site['id'] ? ' selected' : ''); ?>><?php echo $site['title'] . ' (' . $site['domain'] . ')'; ?></option>
                        <?php } ?>
                    </select>
                </td>
            </tr>
        </table>
    </div>

    <div id="player" class="panel panel-flat" style="display:none">
        <div class="panel-body border-bottom">
            <?php echo $lang['player_tab_general_desc']; ?>
        </div>
        <table class="table table-striped">
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['player_general_helper']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['player_general_helper_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5">
                    <input type="hidden" name="settings[helper]" value="0">
                    <input class="switch" type="checkbox" name="settings[helper]" value="1" <?php echo !empty($tconfig['helper']) ? 'checked' : ''; ?>>
                </td>
            </tr>
        </table>
    </div>

    <div id="autolinks" class="panel panel-flat" style="display:none">
        <div class="panel-body border-bottom">
            <?php echo $lang['settings_tab_autolinks_desc']; ?>
        </div>
        <table class="table table-striped">
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_autolinks_xf_embed_url']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_autolinks_xf_embed_url_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5">
                    <select class="uniform" name="settings[xf_embed_url]">
                        <?php foreach (['' => ['', '']] + xfieldsload() as $xfield) { ?>
                            <option value="<?php echo $xfield[0]; ?>"<?php echo (!empty($tconfig['xf_embed_url']) && $tconfig['xf_embed_url'] == $xfield[0] ? ' selected' : ''); ?>><?php echo $xfield[1] ? $xfield[1] . ' (' . $xfield[0] . ')' : $xfield[0]; ?></option>
                        <?php } ?>
                    </select>
                </td>
            </tr>
            <?php foreach (get_content_id_names() as $content_id_name) { ?>
                <tr>
                    <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_autolinks_xf_' . $content_id_name]; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_autolinks_xf_' . $content_id_name . '_desc']; ?></div></td>
                    <td class="col-xs-6 col-sm-6 col-md-5">
                        <select class="uniform" name="settings[xf_<?php echo $content_id_name; ?>]">
                            <?php foreach (['' => ['', '']] + xfieldsload() as $xfield) { ?>
                                <option value="<?php echo $xfield[0]; ?>"<?php echo (!empty($tconfig['xf_' . $content_id_name]) && $tconfig['xf_' . $content_id_name] == $xfield[0] ? ' selected' : ''); ?>><?php echo $xfield[1] ? $xfield[1] . ' (' . $xfield[0] . ')' : $xfield[0]; ?></option>
                            <?php } ?>
                        </select>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div id="cron" class="panel panel-flat" style="display:none">
        <div class="panel-body border-bottom">
            <?php echo $lang['settings_tab_cron_desc']; ?>
        </div>
        <table class="table table-striped">
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_cron_autolinks']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_cron_autolinks_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5">
                    <input type="hidden" name="settings[cron_autolinks]" value="0">
                    <input class="switch" type="checkbox" name="settings[cron_autolinks]" value="1" <?php echo !empty($tconfig['cron_autolinks']) ? 'checked' : ''; ?>>
                </td>
            </tr>
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_cron_schedule']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_cron_schedule_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5">
                    <select class="uniform" name="settings[cron_schedule]">
                        <?php foreach ([1 => $lang['settings_cron_schedule_1'], 2 => $lang['settings_cron_schedule_2'], 3 => $lang['settings_cron_schedule_3'], 4 => $lang['settings_cron_schedule_4'], 6 => $lang['settings_cron_schedule_6'], 12 => $lang['settings_cron_schedule_12'], 24 => $lang['settings_cron_schedule_24']] as $key => $value) { ?>
                            <option value="<?php echo $key; ?>"<?php echo (!empty($tconfig['cron_schedule']) && $tconfig['cron_schedule'] == $key ? ' selected' : ''); ?>><?php echo $value; ?></option>
                        <?php } ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="col-xs-6 col-sm-6 col-md-7"><h6 class="media-heading text-semibold"><?php echo $lang['settings_cron_string']; ?></h6><div class="text-muted text-size-small hidden-xs"><?php echo $lang['settings_cron_string_desc']; ?></div></td>
                <td class="col-xs-6 col-sm-6 col-md-5"><pre><code>* * * * * <?php echo PHP_BINARY ?: (function_exists('shell_exec') ? trim(shell_exec('which php')) : '') ?: '/usr/bin/php'; ?> -f <?php echo PLUGIN_DIR . '/cron.php'; ?> >/dev/null 2>&1</code></pre></td>
            </tr>
        </table>
    </div>

    <div style="margin-bottom:30px;">
        <input type="hidden" name="mod" value="<?php echo $mod; ?>">
        <input type="hidden" name="action" value="<?php echo $action; ?>">
        <input type="hidden" name="subaction" value="save">
        <input type="hidden" name="user_hash" value="<?php echo $dle_login_hash; ?>">
        <button type="submit" class="btn bg-teal btn-raised position-left"><i class="fa fa-floppy-o position-left"></i><?php echo $lang['user_save']; ?></button>
    </div>
</form>

<script>
    $(function() {
        function highlightText(searchTerm, element) {
            if (!element || element.length === 0) return;

            element.find('.highlighted-text').each(function () {
                $(this).replaceWith($(this).text());
            });

            if (!searchTerm) return;

            var content = element.html();
            var regex = new RegExp('(' + searchTerm + ')(?![^<]*>|[^<>]*<\/)', "gi");

            var highlightedContent = content.replace(regex, '<span class="highlighted-text">$&</span>');

            element.html(highlightedContent);
        }

        $('#search_system_settings').keyup(function () {
            var findText = $(this).val().toLowerCase();
            var tabs = 0;
            var totalcount = 0;

            $.each($('.panel-flat'), function () {
                var count = 0;
                $.each($(this).find('.table tbody tr').find('td:eq(0)'), function () {
                    if ($(this).text().toLowerCase().indexOf(findText) === -1) {
                        highlightText(null, $(this).find('h6'));
                        highlightText(null, $(this).find('div'));
                        $(this).parent().hide();
                    } else {
                        count++;
                        totalcount++;
                        $(this).parent().show();

                        if (findText) {
                            highlightText(findText, $(this).find('h6'));
                            highlightText(findText, $(this).find('div'));
                        } else {
                            highlightText(null, $(this).find('h6'));
                            highlightText(null, $(this).find('div'));
                        }
                    }

                    if (count > 0) {
                        $('#navbar-filter').find('li:eq(' + tabs + ')').show();
                    } else {
                        $('#navbar-filter > ul').find('li:eq(' + tabs + ')').hide();
                    }
                });
                tabs++;
            });

            if (!$('#navbar-filter > ul').children(':not([style*="display: none"])').hasClass('active')) {
                $('#navbar-filter > ul').children(':not([style*="display: none"])').first().find('a').click();
            }

            if (!totalcount) {
                $('.panel-flat .table tbody tr').show();
                $('#navbar-filter > ul').children().show();
                $('#foundresult').text('<?php echo $lang['settings_search_not_found']; ?>');
            } else {
                $('#foundresult').text('');
            }
        });

        $('#navbar-filter li').on('click', function() {
            $('#navbar-filter li').removeClass('active');
            $(this).addClass('active');

            var a = $(this).find('a');

            $('#' + a.attr('aria-describedby')).remove();

            $('.systemsettings > .panel.panel-flat').hide();
            $(a.attr('href')).show();

            return false;
        });

        if (window.location.hash) {
            $('a[href="' + window.location.hash + '"]').click();
        }

        var updateTimeout = null;
        $('input[name="settings[api_token]"]').on('input', function () {
            $(this).val($(this).val().trim());

            var apiToken = $(this).val();

            clearTimeout(updateTimeout);
            if (apiToken) {
                updateTimeout = setTimeout(function () {
                    $('.row-site_id').load(window.location.href + ' .row-site_id > *', {
                        ...Object.fromEntries(new FormData($('form.systemsettings')[0]).entries()),
                        subaction: 'update'
                    }, function () {
                        $('.row-site_id select.uniform').selectpicker();
                    });
                }, 500);
            }
        });

        $('form.systemsettings').on('submit', function (event) {
            event.preventDefault();

            $.ajax({
                url: $(this).attr('action'),
                type: $(this).attr('method').toUpperCase(),
                data: $(this).serialize(),
                success: function (response) {
                    Growl.info({
                        title: '<?php echo $lang['opt_sysok']; ?>',
                        text: response
                    });
                },
                error: function (xhr, status, error) {
                    Growl.error({
                        title: '<?php echo $lang['opt_error']; ?>',
                        text: error
                    });
                }
            });
        });
    });
</script>

<?php echofooter(); ?>


