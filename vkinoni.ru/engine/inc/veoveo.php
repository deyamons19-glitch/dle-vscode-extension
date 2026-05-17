<?php
include ENGINE_DIR . '/data/veoveo.config.php';
include ENGINE_DIR . '/inc/veoveo/api.php';
include ENGINE_DIR . '/inc/veoveo/locale.php';
include ENGINE_DIR . '/inc/veoveo/functions.php';
include ENGINE_DIR . '/inc/veoveo/models/VeoConfig.php';
include ENGINE_DIR . '/inc/veoveo/models/VeoRenewer.php';
include ENGINE_DIR . '/inc/veoveo/models/VeoPlugin.php';
include ENGINE_DIR . '/inc/veoveo/models/MatcherQueryBuilder.php';
include ENGINE_DIR . '/inc/veoveo/models/MatchStrategy.php';
include ENGINE_DIR . '/inc/veoveo/models/VeoContentManager.php';
include ENGINE_DIR . '/inc/veoveo/models/VeoTask.php';

$veoSettings = getVeoSettings();
$fieldMapping = getVeoFieldMapping();
$veoNewSettings = getNewVeoSettings();

$currentDomain = empty($veoNewSettings['api-domain']) ? VeoConfig::$apiHost : $veoNewSettings['api-domain'];

$veoPlugin = new VeoPlugin($config, $veoNewSettings, $fieldMapping);

if (!empty($_REQUEST['ajax'])) {
    include(ENGINE_DIR . '/inc/veoveo/actions_ajax.php');
    header('Content-Type: application/json; charset=UTF-8');
    exit();
}

echoheader("<i class=\"fa fa-video-camera position-left\"></i><span class=\"text-semibold\">Veoveo видеобалансер</span>", 'Veoveo');

include ENGINE_DIR . '/inc/veoveo/base_assets.php';
?>

    <main class="veoveo-content">
        <?php

        $veoNewSettings['installed'] = true;
        if ($veoPlugin->isVersionWithoutPhpInstaller) {
            include_once ENGINE_DIR . '/inc/veoveo/vv-installer.php';
        }

        $menu = [
            "catalog_page" => [
                "name" => "Каталог",
                "icon" => "fa-list",
            ],
            "settings_page" => [
                "name" => "Настройки",
                "icon" => "fa-cog",
                "start" => true,
            ],
            "field_mapping_page" => [
                "name" => "Сопоставление полей",
                "icon" => "fa-sitemap",
                "start" => true,
            ],
            "category_mapping_page" => [
                "name" => "Сопоставление категорий",
                "icon" => "fa-sitemap",
            ],
            "profile_page" => [
                "name" => "Профиль",
                "icon" => "fa-user",
            ],
            "tasks_page" => [
                "name" => "Планировщик",
                "icon" => "fa-clock-o",
            ],
        ];

        $activeTab = 'catalog_page';
        if (!$veoPlugin->isValid) {
            $activeTab = 'settings_page';

            if ($_GET['act'] == 'field_mapping_page') {
                $activeTab = 'field_mapping_page';
            }
        } else if ($_GET['act']) {
            $activeTab = $_GET['act'];
        }

        ?>

        <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css" rel="stylesheet">

        <nav class="veo-sidebar">
            <?php
            foreach ($menu as $key => $menuItem) {
                if (!$veoPlugin->isValid && !isset($menuItem['start'])) {
                    continue;
                }

                $active = '';
                if ($activeTab == $key) {
                    $active = 'active';
                }

                extract($menuItem);

                if($key == 'profile_page') {
                    echo "<a href='https://veoveo.io/webmaster/profile' target='_blank' class='nav-item'><i class='fa $icon'></i><b>$name</b></a>";
                    continue;
                }

                echo "<a href='?mod=veoveo&act=$key' class='nav-item $active'><i class='fa $icon'></i><b>$name</b></a>";
            }
            ?>
        </nav>

        <?php
        $needReload = false;
        if (!$veoNewSettings['installed']):?>
            <div class="veo-error veo-info">
                <div class="title">Не удалось завершить установку</div>
                <p>Обратитесь в Нашу <a href="https://t.me/veoveosupport">тех.поддержку</a>, в папке плагина (/engine/inc/veoveo/reports/report.log) находится лог плагина
                    приложите его к запросу</p>
            </div>
            <?php die(); ?>
        <?php endif;

        if (!$veoPlugin->isValid) {
            $needReload = true;
            $veoPlugin->renderErrors();
        }

        include ENGINE_DIR . '/inc/veoveo/pages/' . $activeTab . '.php';
        ?>

        <div id="veo-loader" style="display: none;">
            <div class="spinner">
                <img src="/uploads/veoloader.png">
            </div>
            <span class="veo-status"></span>
            <button id="stopButton" class="btn btn-danger">Остановить</button>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    </main>

<?php

echofooter();