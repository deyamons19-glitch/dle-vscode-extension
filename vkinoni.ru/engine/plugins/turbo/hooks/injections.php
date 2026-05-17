<?php

function inject_search_button() {
    global $tconfig, $tmodule, $lang, $dle_login_hash, $output, $xfieldmode;

    if ($xfieldmode == 'site' || empty($tconfig['xf_embed_url'])) {
        return;
    }

    $output .= <<<HTML
<script>
    $(function() {
        var xfEmbedUrl = $('#xf_{$tconfig['xf_embed_url']}');
        
        xfEmbedUrl.after('<button id="{$tmodule['name']}_search" class="visible-lg-inline-block btn bg-info-800 btn-sm btn-raised legitRipple ml-10"><i class="fa fa-search"></i></button>');
        
        $('#{$tmodule['name']}_search').on('click', function () {
            var searchButton = $(this);
            
            ShowLoading('');
            searchButton.attr('disabled', 'disabled');
            
            var xfieldsData = Object.fromEntries(
                [...new FormData($('form#addnews')[0])]
                .filter(([key]) => key.startsWith('xfield['))
            );
            
            $.post('?mod={$tmodule['name']}&action=ajax&subaction=search&user_hash={$dle_login_hash}', xfieldsData, function (data) {
                if (data.embed_url) {
                    xfEmbedUrl.val(data.embed_url);
                } else {
                    Growl.info({
                        title: '{$lang['notice_info_title']}',
                        text: data.text
                    });
                }
            }, 'json').complete(function () {
                HideLoading('');
                searchButton.removeAttr('disabled');
            });
            
            return false;
        });
    });
</script>
HTML;
}

function inject_helper_code() {
    global $tconfig, $tmodule, $tpl, $ajax, $xfieldsdata;

    if (empty($tconfig['helper']) || empty($tconfig['helper_url']) || !stristr($xfieldsdata, $tconfig['xf_embed_url'] . '|')) {
        return;
    }

    $js = get_cache($tmodule['name'] . '_helper_code', false, false, '15m');

    if (!$js) {
        $js = trim(@file_get_contents($tconfig['helper_url'] . '?' . time()), "\n");
        save_cache($tmodule['name'] . '_helper_code', $js);
    }

    if (stristr($js, '(function(){')) {
        $js = '<script>' . $js . '</script>';
        if (stristr($tpl->copy_template, '</head>')) {
            $tpl->set('</head>', $js . '</head>');
        } elseif (stristr($tpl->copy_template, '<body>')) {
            $tpl->set('<body>', '<body>' . $js);
        } else {
            $ajax .= $js;
        }
    }
}