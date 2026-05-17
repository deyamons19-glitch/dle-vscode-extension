<?php

class VeoPlugin
{
    private $config;

    private $settings;

    private $newSettings;

    private $mapping;

    private $apiClient;

    private $strategy;

    private $strategySlug;

    public $isValid;

    public $isTokenValid;

    public $isMatchingValid;

    public $isSerialMode;

    public $isUseSeriesIntegration;

    public $isVersionWithoutPlugins;

    public $isVersionWithoutPhpInstaller;

    public $isSeriesPluginInstalled;

    public function __construct($config, $settings, $mapping)
    {
        global $db;

        $newSettings = getNewVeoSettings();

        $strategy = null;
        $isMatchingValid = true;
        $strategySlug = isset($newSettings['matching']) ? $newSettings['matching'] : '';
        switch ($strategySlug) {
            case 'KINOPOISK_IMDB_VEO':
                $strategy = new KinopoiskImdbVeoStrategy(new KinopoiskImdbVeoQueryBuilder());
                break;
            case 'KINOPOISK_IMDB':
                $strategy = new KinopoiskImdbStrategy(new KinopoiskImdbQueryBuilder());
                break;
            case 'KINOPOISK_VEO':
                $strategy = new KinopoiskVeoStrategy(new KinopoiskVeoQueryBuilder());
                break;
            case 'KINOPOISK':
                $strategy = new KinopoiskBaseStrategy(new KinopoiskBaseQueryBuilder());
                break;
            case 'IMDB_VEO':
                $strategy = new IMDbVeoStrategy(new IMDbVeoQueryBuilder());
                break;
            case 'IMDB':
                $strategy = new ImdbBaseStrategy(new ImdbBaseQueryBuilder());
                break;
            default:
                $isMatchingValid = false;
        }

        $this->isVersionWithoutPlugins = version_compare($config['version_id'], '13.0', '<');
        $this->isVersionWithoutPhpInstaller = version_compare($config['version_id'], '13.2', '<');
        $newSettings = self::actualize($newSettings);

        $this->config = $config;
        $this->settings = $settings;
        $this->newSettings = $newSettings;
        $this->mapping = $mapping;
        $this->strategy = $strategy;
        $this->strategySlug = $strategySlug;
        $this->apiClient = $this->createApiClient();
        $this->isTokenValid = !empty($newSettings['api-token']);
        $this->isMatchingValid = $isMatchingValid;
        $this->isSerialMode = !empty($this->newSettings['mode']) && $this->newSettings['mode'] !== 'COMMON';
        $this->isUseSeriesIntegration = $this->isSerialMode && $this->newSettings['mode'] === 'SERIES';

        if (!$this->isVersionWithoutPlugins)
        {
            $plugin = $db->super_query("SELECT id FROM " . PREFIX . "_plugins where name='Series'");
            $this->isSeriesPluginInstalled = !empty($plugin);
        }

        $this->isValid = $this->validate();
    }

    public function resolveApiClient()
    {
        return $this->apiClient;
    }

    public function resolveStrategy()
    {
        return $this->strategy;
    }

    public function arrayErrors()
    {
        $errors = [];

        if (!$this->isTokenValid) {
            $errors[] = "Неверный или пустой api токен";
        }

        if (!$this->isMatchingValid) {
            $errors[] = "Вам нужно выбрать как проставлять плеер";
        }

        $requiredMapping = $this->arrayMappingErrors();

        if ($this->isSerialMode) {
            $requiredMapping[] = [
                "text" => "Отсутствует сопоставление поля для номера сезона",
                "value" => 'seasonNumber',
            ];
            $requiredMapping[] = [
                "text" => "Отсутствует сопоставление поля для номера серии",
                "value" => 'episodeNumber',
            ];
        }

        foreach ($requiredMapping as $field) {
            if (empty($this->mapping[$field['value']])) {
                $errors[] = $field['text'];
            }
        }

        return $errors;
    }

    public function arrayMappingErrors()
    {
        $requiredMapping = [];
        switch ($this->strategySlug) {
            case 'KINOPOISK_IMDB_VEO':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Imdb ID",
                    "value" => "imdbId",
                ];
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'KINOPOISK_IMDB':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Imdb ID",
                    "value" => "imdbId",
                ];
                break;
            case 'KINOPOISK_VEO':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'KINOPOISK':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                break;
            case 'IMDB_VEO':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Imdb ID",
                    "value" => "imdbId",
                ];
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'IMDB':
                $requiredMapping[] = [
                    "text" => "Отсутствует сопоставление для Imdb ID",
                    "value" => 'imdbId',
                ];
        }

        return $requiredMapping;
    }

    public function renderErrors()
    {
        $requiredMapping = [
            [
                "title" => "Необходимо заполнить сопоставление полей",
                "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для ссылки на плеер",
                "value" => "playerLink",
            ]
        ];

        switch ($this->strategySlug) {
            case 'KINOPOISK_IMDB_VEO':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Imdb ID",
                    "value" => "imdbId",
                ];
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'KINOPOISK_IMDB':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Imdb ID",
                    "value" => "imdbId",
                ];
                break;
            case 'KINOPOISK_VEO':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'KINOPOISK':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Кинопоиск ID",
                    "value" => "kinopoiskId",
                ];
                break;
            case 'IMDB_VEO':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Imdb ID",
                    "value" => "imdbId",
                ];
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Veoveo ID",
                    "value" => "id",
                ];
                break;
            case 'IMDB':
                $requiredMapping[] = [
                    "title" => "Необходимо заполнить сопоставление полей",
                    "text" => "Необходимо указать на вкладке 'Сопоставление полей' дополнительное поле для Imdb ID",
                    "value" => "imdbId",
                ];
        }

        if (!$this->isTokenValid) {
            $title = 'Неверный или пустой api токен';
            $text = "Укажите верный api токен, в случае возникновения проблем проверьте его корректность в <a class='veo-lk' href='https://veoveo.io/auth'>личном
                кабинете</a> или обратитесь в поддержку";

            echo $this->fillErrorHtml($title, $text);
        }

        if (!$this->isMatchingValid) {
            $title = "Необходимо выбрать значение";
            $text = "Вам нужно выбрать как проставлять плеер, это можно сделать на странице настроек";

            echo $this->fillErrorHtml($title, $text);
        }

        if ($this->isSerialMode && !$this->isUseSeriesIntegration)
        {
            if (empty($this->newSettings['season-number']))
            {
                $title = "Необходимо заполнить сопоставление полей";
                $text = "Необходимо указать на вкладке 'Настройки' дополнительное поле для номера сезона";

                echo $this->fillErrorHtml($title, $text);
            }

            if (empty($this->newSettings['episode-number']))
            {
                $title = "Необходимо заполнить сопоставление полей";
                $text = "Необходимо указать на вкладке 'Настройки' дополнительное поле для номера серии";

                echo $this->fillErrorHtml($title, $text);
            }
        }

        foreach ($requiredMapping as $field) {
            if (empty($this->mapping[$field['value']])) {
                echo $this->fillErrorHtml($field['title'], $field['text']);
            }
        }
    }

    private function validate()
    {
        if (!$this->isTokenValid) {
            return false;
        }

        if (!$this->isMatchingValid) {
            return false;
        }

        if ($this->isSerialMode && !$this->isSerialModeValid()) {
            return false;
        }

        switch ($this->strategySlug) {
            case 'KINOPOISK_IMDB_VEO':
                return !empty($this->mapping['kinopoiskId']) && !empty($this->mapping['imdbId']) && !empty($this->mapping['id']);
            case 'KINOPOISK_IMDB':
                return !empty($this->mapping['kinopoiskId']) && !empty($this->mapping['imdbId']);
            case 'KINOPOISK_VEO':
                return !empty($this->mapping['kinopoiskId']) && !empty($this->mapping['id']);
            case 'KINOPOISK':
                return !empty($this->mapping['kinopoiskId']);
            case 'IMDB_VEO':
                return !empty($this->mapping['imdbId']) && !empty($this->mapping['id']);
            case 'IMDB':
                return !empty($this->mapping['imdbId']);
            default:
                return false;
        }
    }

    private function isSerialModeValid()
    {
        if ($this->isUseSeriesIntegration && !$this->isSeriesPluginInstalled) {
            return false;
        }

        if (!$this->isUseSeriesIntegration && (empty($this->newSettings['season-number']) || empty($this->newSettings['episode-number']))) {
            return false;
        }

        return true;
    }

    private function fillErrorHtml($title, $text)
    {
        return "
            <div class='veo-error veo-info'>
                <div class='title'>{$title}</div>
                <p>{$text}</p>
            </div>";
    }

    private function createApiClient()
    {
        global $config;

        if (empty($this->newSettings['api-token'])) {
            return null;
        }

        $configuration = new VeoApiConfiguration();
        $configuration->setHost($this->newSettings['api-domain']);
        $configuration->setPlatform("DLE");
        $configuration->setPlatformVersion($config['version_id']);
        $configuration->setAccessToken(trim($this->newSettings['api-token']));
        return new ApiClient($configuration);
    }

    public static function actualize($settings)
    {
        global $config;

        $lastActualize = !empty($settings['last-actualize']) ? $settings['last-actualize'] : 0;
        $now = time();

        if (($now - $lastActualize) < VeoConfig::$actualizePeriod) {
            return $settings;
        }

        $renewer = new VeoRenewer(VeoConfig::$apiHost, 'DLE', $config['version_id'], VeoConfig::$apiVersion, $settings['api-token']);
        $newDomain = $renewer->requestNew();

        $settings['last-actualize'] = $now;
        $settings['api-domain'] = $newDomain;

        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        if (!file_put_contents(ENGINE_DIR . '/data/veosettings.json', $json) !== false) {
            veolog('Не удалось сохранить настройки', 'report');
        }

        return $settings;
    }
}