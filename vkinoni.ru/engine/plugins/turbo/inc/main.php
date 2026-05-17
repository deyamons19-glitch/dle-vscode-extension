<?php

if (!defined('DATALIFEENGINE') || !defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

?>

<?php echoheader("<i class=\"fa fa-dashboard position-left\"></i><span class=\"text-semibold\">{$lang['main_title']} {$tmodule['title']}</span>", ['?mod=options&action=options' => $lang['admin_other_section'], '' => $tmodule['title']]); ?>

<div class="panel panel-default">
    <div class="panel-heading">
        <?php echo $lang['main_menu']; ?>
    </div>
    <div class="list-bordered">

        <div class="row box-section">
            <div class="col-sm-6 media-list media-list-linked">
                <a class="media-link" href="?mod=<?php echo $mod; ?>&action=autolinks">
                    <div class="media-left"><img src="engine/skins/images/links.png" class="img-lg section_icon"></div>
                    <div class="media-body">
                        <h6 class="media-heading text-semibold"><?php echo $lang['main_menu_autolinks']; ?></h6>
                        <span class="text-muted"><?php echo $lang['main_menu_autolinks_desc']; ?></span>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 media-list media-list-linked">
                <a class="media-link" href="?mod=<?php echo $mod; ?>&action=settings">
                    <div class="media-left"><img src="engine/skins/images/tools.png" class="img-lg section_icon"></div>
                    <div class="media-body">
                        <h6 class="media-heading text-semibold"><?php echo $lang['main_menu_settings']; ?></h6>
                        <span class="text-muted"><?php echo $lang['main_menu_settings_desc']; ?></span>
                    </div>
                </a>
            </div>
        </div>

    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        <ul class="nav nav-tabs nav-tabs-solid">
            <li class="active"><a href="#stats" data-toggle="tab"><i class="fa fa-bar-chart position-left"></i> <?php echo $lang['main_stats']; ?></a></li>
        </ul>
    </div>
    <div class="panel-tab-content tab-content">
        <div class="tab-pane active" id="stats">
            <table class="table table-sm">
                <tr>
                    <td class="col-md-3 col-sm-6"><?php echo $lang['main_stats_content_player']; ?></td>
                    <td class="col-md-9 col-sm-6"><?php echo number_format(get_stats('player'), 0, ',', ' '); ?></td>
                </tr>
                <tr>
                    <td class="col-md-3 col-sm-6"><?php echo $lang['main_stats_content_no_player']; ?></td>
                    <td class="col-md-9 col-sm-6"><?php echo number_format(get_stats('no_player'), 0, ',', ' '); ?></td>
                </tr>
                <tr>
                    <td class="col-md-3 col-sm-6"><?php echo $lang['main_stats_cron_last_at']; ?></td>
                    <td class="col-md-9 col-sm-6"><?php echo file_exists(PLUGIN_DIR . '/data/cron.lock') ? date('d.m.Y H:i:s', filemtime(PLUGIN_DIR . '/data/cron.lock')) : $lang['main_stats_cron_last_at_never']; ?></td>
                </tr>
                <tr>
                    <td class="col-md-3 col-sm-6"><?php echo $lang['main_stats_cache_size']; ?></td>
                    <td class="col-md-9 col-sm-6 cache_size"><?php echo formatsize(get_cache_size()); ?></td>
                </tr>
                <tr>
                    <td class="col-md-3 col-sm-6"><?php echo $lang['main_stats_version']; ?></td>
                    <td class="col-md-9 col-sm-6"><?php echo $tplugin['version']; ?></td>
                </tr>
            </table>
        </div>
    </div>
    <div class="panel-footer">
        <button id="check_update" name="check_update" class="btn bg-slate-600 btn-sm btn-raised"><i class="fa fa-exclamation-circle"></i> <?php echo $lang['main_check_update']; ?></button>&nbsp;
        <button id="clear_cache" name="clear_cache" class="btn bg-danger-600 btn-sm btn-raised"><i class="fa fa-trash"></i> <?php echo $lang['main_clear_cache']; ?></button>
    </div>
</div>

<script>
    $(function() {
        $('#check_update').on('click', function () {
            ShowLoading('');
            $.get('?mod=<?php echo $mod; ?>&action=ajax&subaction=check_update&user_hash=<?php echo $dle_login_hash; ?>', function (data) {
                HideLoading('');
                if (data.version) {
                    DLEconfirm('<?php echo $lang['plugins_upgr_s1']; ?> ' + data.version + '<br><br><?php echo $lang['plugins_upgr_s2']; ?>', '<?php echo $lang['p_info']; ?>', function () {
                        ShowLoading('');
                        $.ajax({
                            url: '?mod=<?php echo $mod; ?>&action=ajax&subaction=update&user_hash=<?php echo $dle_login_hash; ?>',
                            data: data,
                            type: 'POST',
                            dataType: 'json',
                            success: function (data) {
                                HideLoading('');
                                if (data.status === 'succes') {
                                    window.location.reload();
                                } else {
                                    Growl.error({
                                        title: '<?php echo $lang['notice_error_title']; ?>',
                                        text: data.text
                                    });
                                }
                            },
                            error: function (data) {
                                HideLoading('');
                                Growl.error({
                                    title: '<?php echo $lang['notice_error_title']; ?>',
                                    text: data.responseText
                                });
                            }
                        });
                    });
                } else {
                    Growl.info({
                        title: '<?php echo $lang['p_info']; ?>',
                        text: data.text
                    });
                }
            }, 'json');
            return false;
        });

        $('#clear_cache').on('click', function () {
            $.get('?mod=<?php echo $mod; ?>&action=ajax&subaction=clear_cache&user_hash=<?php echo $dle_login_hash; ?>', function (data) {
                $('.cache_size').html('0 b');
                Growl.info({
                    title: '<?php echo $lang['p_info']; ?>',
                    text: data.text
                });
            }, 'json');
            return false;
        });
    });
</script>

<?php echofooter(); ?>