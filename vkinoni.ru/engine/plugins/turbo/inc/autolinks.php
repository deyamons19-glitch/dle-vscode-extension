<?php

if (!defined('DATALIFEENGINE') || !defined('LOGGED_IN')) {
    header('HTTP/1.1 403 Forbidden');
    header('Location: ../../');
    die('Hacking attempt!');
}

?>

<?php echoheader("<i class=\"fa fa-dashboard position-left\"></i><span class=\"text-semibold\">{$lang['main_title']} {$tmodule['title']}</span>", ['?mod=options&action=options' => $lang['admin_other_section'], '?mod=' . $mod => $tmodule['title'], '' => $lang['autolinks_title']]); ?>

<div class="stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); column-gap: 1.25rem;">
    <div class="alert alert-info alert-styled-left alert-arrow-left alert-component">
        <div style="font-size: 2rem;"><?php echo number_format(get_stats('all'), 0, ',', ' '); ?></div>
        <?php echo $lang['autolinks_stats_all']; ?>
    </div>
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-component">
        <div style="font-size: 2rem;"><?php echo number_format(get_stats('player'), 0, ',', ' '); ?></div>
        <?php echo $lang['autolinks_stats_player']; ?>
    </div>
    <div class="alert alert-warning alert-styled-left alert-arrow-left alert-component">
        <div style="font-size: 2rem;"><?php echo number_format(get_stats('no_player'), 0, ',', ' '); ?></div>
        <?php echo $lang['autolinks_stats_no_player']; ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <?php echo $lang['autolinks_info']; ?>
    </div>
    <div class="panel-body">
        <div class="progress">
            <div id="progressbar" class="progress-bar progress-blue" style="width:0%;"><span></span></div>
        </div>
        <span id="progress" style="float: right;">0%</span>
        <span id="status"><?php echo $lang['autolinks_status_1']; ?></span>
    </div>
    <div class="panel-footer">
        <a href="?mod=<?php echo $mod; ?>&action=settings#autolinks" class="btn bg-slate-600 btn-sm btn-raised" style="float: right;"><?php echo $lang['main_menu_settings']; ?></a>
        <input type="submit" id="button" class="btn bg-teal btn-sm btn-raised" value="<?php echo $lang['autolinks_start']; ?>"><input type="hidden" id="rebuild_ok" name="rebuild_ok" value="0">
    </div>
</div>

<script>
    $(function() {
        var status = $('#status'),
            progressBar = $('#progressbar'),
            progress = $('#progress'),
            startButton = $('#button');

        startButton.on('click', function () {
            status.html('<?php echo $lang['autolinks_status_2']; ?>');
            progressBar.css('width', '0%');
            progress.html('0%');

            startButton.attr('disabled', 'disabled');

            var eventSource = new EventSource('?mod=<?php echo $mod; ?>&action=ajax&subaction=start_autolinks&user_hash=<?php echo $dle_login_hash; ?>'),
                isProcessing = true;

            eventSource.onmessage = function (event) {
                var data = JSON.parse(event.data);

                if (data.status) {
                    status.html(data.status);
                    progressBar.css('width', data.progress + '%');
                    progress.html(data.progress + '%');

                    if (data.progress >= 100) {
                        eventSource.close();
                        startButton.removeAttr('disabled');
                        isProcessing = false;
                        Growl.info({
                            title: '<?php echo $lang['notice_success_title']; ?>',
                            text: '<?php echo $lang['autolinks_status_5']; ?>'
                        });
                    }
                } else {
                    eventSource.close();
                    eventSource.onerror(event);
                }
            };

            eventSource.onerror = function (event) {
                var data = event.data ? JSON.parse(event.data) : {};

                status.html('<?php echo $lang['autolinks_status_0']; ?>');
                startButton.attr('disabled', false);
                isProcessing = false;
                Growl.error({
                    title: '<?php echo $lang['notice_error_title']; ?>',
                    text: data.error || '<?php echo $lang['autolinks_status_0']; ?>'
                });
            }

            window.onbeforeunload = function () {
                if (isProcessing) {
                    return '<?php echo $lang['autolinks_is_processing']; ?>';
                }
            };

            var updateStats = function () {
                if (isProcessing) {
                    $('.stats').load(window.location.href + ' .stats > *', function () {
                        setTimeout(updateStats, 1000);
                    });
                } else {
                    $('.stats').load(window.location.href + ' .stats > *');
                }
            }

            updateStats();

            return false;
        });
    });
</script>

<?php echofooter(); ?>
