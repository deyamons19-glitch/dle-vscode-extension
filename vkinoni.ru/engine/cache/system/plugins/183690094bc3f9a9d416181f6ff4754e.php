<?php
  
if( !defined( 'DATALIFEENGINE' ) OR !defined( 'LOGGED_IN' ) ) {
	header( "HTTP/1.1 403 Forbidden" );
	header ( 'Location: ../../' );
	die( "Hacking attempt!" );
}

if (isset($_POST['q_search']) or $_POST['action']=='parse' or $_POST['action']=='update') {
    ini_set("memory_limit","1024M");
	require_once DLEPlugins::Check(ENGINE_DIR . '/modules/alloha.php');
	exit();
}


$__name = "DLE Alloha";
$__descr = "Модуль для автоматического обновления и добавления фильмов и сериалов сайта DLE по базе alloha";

$config_mod = unserialize( file_get_contents( ENGINE_DIR . '/data/' . $mod . '.config' ) );
if ( !$config_mod ) $config_mod = array();

if ( $action ) {

	if( !$user_group[$member_id['user_group']]['admin_addnews'] ) {
		die( '{"success":false,"message":"' . $lang['index_denied'] . '"}' );
	}

  if ( $action == "clear" ) {
    $db->query("TRUNCATE " . PREFIX . "_alloha");
    @unlink(ENGINE_DIR . '/data/alloha.log');
    die('Операция выполнена');
  }

	if ( $action == "config" ) {

		$config_mod = is_array( $_POST['config'] ) ? $_POST['config'] : array();

		file_put_contents( ENGINE_DIR . '/data/' . $mod . '.config', serialize( $config_mod ) );

		die( '{"success":true,"message":"Настройки успешно сохранены"}' );

	}

	if( $action == "sections" ) {

		$row = $db->super_query( "SELECT id, name FROM " . PREFIX . "_admin_sections WHERE name = '{$mod}'" );

		if ( $row ) {

			$db->query("DELETE FROM " . PREFIX . "_admin_sections WHERE name = '{$mod}'");

			die( '{"success":true,"message":"Модуль убран из меню «Сторонние модули»"}' );

		} else {

			$db->query( "INSERT IGNORE INTO " . PREFIX . "_admin_sections (name, title, descr, icon, allow_groups) VALUES ('{$mod}', '{$__name}', '{$descr}', '', '1')" );

			die( '{"success":true,"message":"Модуль добавлен в меню «Сторонние модули»"}' );

		}

	}

}

if( !$user_group[$member_id['user_group']]['admin_addnews'] ) {
	msg( "error", $lang['index_denied'], $lang['index_denied'] );
}

function makeCheckBox($name, $selected) {
  $selected = $selected ? "checked" : "";
  return "<input class=\"switch\" type=\"checkbox\" name=\"$name\" value=\"1\" {$selected}>";
}

function makeDropDown($options, $name, $selected) {
    $output = "<select class=\"uniform\" style=\"min-width:100px;\" name=\"$name\">\r\n";
    foreach ( $options as $value => $description ) {
        $output .= "<option value=\"$value\"";
        if( $selected == $value ) {
            $output .= " selected ";
        }
        $output .= ">$description</option>\n";
    }
    $output .= "</select>";
    return $output;
}

$tags_arr = array(
    'poster'           => 'Постер',
    'poster_path'      => 'Постер (загружаемое изображение)',
    'title_ru'         => 'Название',
    'title_en'         => 'Оригинальное название',
    'title_alt'        => 'Альтернативное название',
    'token_movie'      => 'Token movie',
    'year'             => 'Год выхода',
    'description'      => 'Описание',
    'countries'        => 'Страны',
    'genres'           => 'Жанры',
    'actors'           => 'Актеры',
    'directors'        => 'Режиссеры',
    'producer'         => 'Продюсеры',
    'iframe_url'       => 'Плеер',
    'trailer'          => 'Трейлер',
    'kinopoisk_id'     => 'ID Kinopoisk',
    'imdb_id'          => 'ID IMDB',
    'tmdb_id'          => 'ID TMDB',
    'world_art_id'     => 'ID WORLD ART',
    'translator'       => 'Перевод',
    'quality'          => 'Качество видео',
    'last_season'      => 'Последний сезон',
    'last_episode'     => 'Последний эпизод',
    'episode_count'    => 'Кол-во эпизодов',
    'last_translate'   => 'Последняя озвучка',
    'rating_kp'        => 'Kinopoisk рейтинг',
    'rating_imdb'      => 'IMDB рейтинг',
    'rating_tmdb'      => 'TMDB рейтинг',
    'rating_world_art' => 'WORLD ART рейтинг',
    'rate_mpaa'        => 'Рейтинг материала по шкале MPAA',
    'premiere_ru'      => 'Премьера в россии',
    'premiere_world'   => 'Мировая премьера',
    'video_type'       => 'Тип видео (фильм, сериал...)', 
    'time'             => 'Продолжительность',
    'age'              => 'Возрастное ограничение',
    'slogan'           => 'Слоган',
    ':adv'             => 'Наличие рекламы: да / нет',
    ':lgbt'            => 'Наличие lgbt: да / нет',
    'episode_plus'   => 'Последняя серия + 1',
    'seasone_plus'   => 'Последний сезон + 1',
    'episode_type_1' => 'Форматированная серия вида 1 серия, 2 серия, 3 серия',
    'episode_type_2' => 'Форматированная серия вида 1 серия, 1-2 серия, 1-3 серия, 1-4 серия',
    'episode_type_3' => 'Форматированная серия вида 1 серия, 1,2 серия, 1,2,3 серия, 1,2,3,4 серия',
    'episode_type_4' => 'Форматированная серия + 1 вида: если 1 серия - 1,2 серия, если 2 серия - 1,2,3 серия, если 5 серия - 4,5,6 серия',
    'episode_type_5' => 'Форматированная серия + 1 вида 1,2 серия, 1,2,3 серия, 1,2,3,4,5 серия, 1-5,6,7 серия',
    'season_type_1'  => 'Форматированный сезон вида 1 сезон, 2 сезон, 3 сезон',
    'season_type_2'  => 'Форматированный сезон вида 1 сезон, 1-2 сезон, 1-3 сезон',
    'season_type_3'  => 'Форматированный сезон вида 1 сезон, 1,2 сезон, 1,2,3 сезон',  
    'season_type_4' => 'Форматированный сезон + 1 вида: если 1 сезон - 1,2 сезон, если 2 сезон - 1,2,3 сезон, если 5 сезон - 4,5,6 сезон',
    'season_type_5' => 'Форматированный сезон + 1 вида 1,2 сезон, 1,2,3 сезон, 1,2,3,4,5 сезон, 1-5,6,7 сезон', 
    ':uhd'        => 'UHD',
);

$sort_arr = array(
  'year&order_type=DESC' => 'по году, по убыванию', 
  'year&order_type=ASC' => 'по году, по возрастанию',
  'date&order_type=DESC' => 'по дате обновления, по убыванию', 
  'date&order_type=ASC' => 'по дате обновления, по возрастанию',
  'rating_kp&order_type=DESC'  => 'по рейтингу KinoPoisk, по убыванию',
  'rating_kp&order_type=ASC'  => 'по рейтингу KinoPoisk, по возрастанию',
  'imdb_rating&order=DESC'  => 'по рейтингу iMDB, по убыванию',
  'imdb_rating&order_type=ASC'  => 'по рейтингу iMDB, по возрастанию',
);

$translations_arr = [
  1 => '2x2',
  2 => 'Agatha Studdio',
  3 => 'AlexFilm',
  4 => 'AlFair Studio',
  5 => 'Alt Pro',
  6 => 'AMS',
  7 => 'Amedia',
  8 => 'Ancord',
  9 => 'AniDUB',
  10 => 'Anilibria',
  11 => 'AXN Sci-fi',
  12 => 'BaibaKo',
  13 => 'Coldfilm',
  14 => 'СТС',
  15 => 'datynet',
  16 => 'den904',
  17 => 'Discovery',
  18 => 'Diva Universal',
  19 => 'DreamRecords',
  20 => 'Filiza Studio',
  21 => 'Flux-Team',
  22 => 'Fox',
  23 => 'F-TRAIN',
  24 => 'Gears Media',
  25 => 'GladiolusTV',
  26 => 'GREEN TEA',
  27 => 'HamsterStudio',
  28 => 'НТВ',
  29 => 'IdeaFilm',
  30 => 'Jaskier',
  31 => 'Jetvis Studio',
  32 => 'Jimmy J.',
  33 => 'Lord32x',
  34 => 'LostFilm',
  35 => 'Lw13pro',
  36 => 'MC Entertainment',
  38 => 'Narkom Pro',
  39 => 'Newstudio',
  40 => 'Nice-Media',
  41 => 'Novafilm',
  42 => 'Novamedia',
  43 => 'Ozz',
  44 => 'Paramount Comedy',
  45 => 'PashaUp',
  46 => 'Prichudiki',
  47 => 'ProjektorShow',
  48 => 'R.A.I.M',
  49 => 'SET Russia',
  50 => 'Sony Sci-Fi',
  51 => 'Sony Turbo',
  52 => 'To4ka',
  53 => 'Tycoon',
  54 => 'Universal Russia',
  55 => 'Victory-Films',
  56 => 'ViruseProject',
  57 => 'VO-production',
  58 => 'xaros',
  59 => 'xixidok',
  60 => 'Zamez',
  61 => 'АРК ТВ',
  62 => 'Гаврилов',
  63 => 'Гоблин',
  64 => 'Дасевич',
  65 => 'Двухголосый закадровый',
  66 => 'Дублированный',
  67 => 'Есарев',
  68 => 'Живов',
  69 => 'Кубик в Кубе',
  70 => 'Кураж-бамбей',
  71 => 'Матвеев',
  72 => 'Многоголосый закадровый',
  73 => 'Невафильм',
  74 => 'Несмертельное оружие',
  75 => 'Одноголосый закадровый',
  76 => 'Первый канал',
  77 => 'Сербин',
  78 => 'Студия Райдо',
  79 => 'Субтитры',
  80 => 'Сыендук',
  81 => 'Шадинский',
  82 => 'Не требуется',
  83 => 'Пифагор',
  84 => 'Синема УС',
  85 => 'HDrezka Studio',
  86 => 'MuzoBoz',
  87 => 'Профессиональный многоголосый',
  88 => 'Любительский двухголосый',
  89 => 'Любительский',
  90 => 'Дублированный (звук с TS)',
  91 => 'Двухголосый (звук с TS)',
  92 => 'Не требуется (звук с TS)',
  93 => 'Оригинальный',
  94 => 'KiraiMedia',
  95 => 'Студийная Банда',
  96 => 'TVShows',
  98 => 'Studio Films',
  99 => 'VSI Moscow',
  100 => 'RG.Paravozik',
  101 => 'Кириллица',
  102 => 'СВ-Дубль',
  103 => 'Любительский одноголосый',
  104 => '1001 Cinema',
  105 => 'MTV',
  106 => 'Кравец',
  107 => 'OMSKBIRD records',
  109 => 'SDI Media',
  110 => 'NewStation',
  111 => 'Finargot',
  112 => 'Good People',
  114 => 'FocusStudio',
  115 => 'Т.О Друзей',
  116 => 'Эй Би Видео',
  117 => 'SunShine Studio',
  118 => 'Pazl Voice',
  120 => 'GoldTeam',
  121 => 'Профессиональный двухголосый',
  122 => 'KerobTV',
  123 => 'Любительский многоголосый',
  124 => 'Octopus',
  125 => 'Crazy Cat',
  126 => 'SoftBox',
  127 => 'Levelin',
  128 => 'JAM',
  129 => 'Кубик в Кубе & Ко',
  130 => 'MoyGolos',
  131 => 'Киреев',
  132 => 'Чадов',
  133 => 'Гланц и Королёва',
  134 => 'ТВ3',
  135 => 'Гоблин (Кинотеатр)',
  136 => 'Гоблин - цензура',
  137 => 'DoubleRec',
  138 => 'Рен-ТВ',
  139 => 'FanStudio',
  140 => 'Zone Vision',
  141 => 'Honey&Haseena',
  143 => 'Гоблин ПП',
  144 => 'Zee TV',
  146 => 'ShowJet',
  147 => 'Greb&Creative',
  148 => 'Профессиональный многоголосый (звук с TS)',
  149 => 'Россия 2',
  150 => 'KosharaSerials',
  151 => 'WestFilm',
  152 => 'WVoice',
  153 => 'Колобок',
  154 => 'Украинский',
  155 => 'Amber',
  156 => 'Kansai',
  157 => 'Akari Group',
  158 => 'AniStar',
  159 => 'HardSub',
  160 => 'Erai-raws',
  161 => 'JekaSub',
  162 => 'Rezan & Linok',
  163 => 'AniMaunt',
  164 => 'AniMedia',
  165 => 'Anything Group',
  166 => 'Onibaku',
  167 => 'SHIZA Project',
  168 => 'Flarrow Films',
  169 => 'SoundFilm',
  170 => 'Syncmer',
  171 => 'ТВЦ',
  173 => 'Рыбов & Трындяйкина',
  174 => 'Red Media',
  175 => 'Selena',
  176 => 'ICG',
  177 => 'OnisFilms',
  178 => 'AniFilm',
  179 => 'ДТВ',
  180 => 'CBS Drama',
  181 => 'AnimeVos',
  182 => 'Lucky Production',
  183 => 'Субтитры СоветРомантики',
  184 => 'STEPonee',
  185 => 'LovelyVox',
  186 => 'Позитив',
  187 => 'NewComers',
  188 => 'Дохалов',
  189 => 'SDIncorporation',
  190 => 'Мобильное телевидение',
  191 => 'Инис',
  192 => 'Ultradox',
  193 => 'Crunchyroll',
  194 => 'Rumble',
  195 => 'Persona99',
  196 => 'XDub Dorama',
  197 => 'Amazing Dubbing',
  198 => 'HighHopes',
  199 => 'Храм Дорам',
  200 => 'AniT',
  201 => 'W³: voices',
  202 => 'HMP Production',
  203 => 'Pus\'ki Production',
  204 => 'AniRai',
  205 => 'AniRise',
  206 => 'The Kitchen Russia',
  207 => 'FRONDA',
  208 => 'HDrezka Studio. 18+',
  209 => 'Не требуется. 18+',
  210 => 'MiraiDUB',
  211 => 'ОРТ',
  212 => 'Визгунов',
  213 => 'AnimeVost',
  214 => 'Force Media',
  215 => 'Dream Cast',
  216 => 'AB-Video',
  217 => 'ViP Serials',
  218 => 'AMG',
  219 => 'FSG Phoenixes',
  220 => 'Дубляж Flarrow Films',
  221 => 'SlothSound',
  222 => 'РуАниме',
  223 => 'National Geographic',
  224 => 'RuDub',
  225 => 'History',
  226 => 'In-Voice',
  227 => 'LineFilm',
  228 => 'HOMESTUDIO',
  229 => 'RVISION',
  230 => 'RealFake',
  231 => 'Казахский',
  232 => 'Tikcine TV',
  233 => 'Red Head Sound',
  234 => 'Дубляж Red Head Sound',
  235 => 'Дубляж ЯСКЪ',
  236 => 'DubLik.TV',
  237 => 'Укр. Субтитры',
  239 => 'Time Media Group',
  240 => 'Voice Project Studio',
  241 => 'LE-Production',
  242 => 'RedRussian1337',
  243 => 'Contentica',
  244 => 'SesDizi',
  245 => 'AveTurk',
  246 => 'AlisaDirilis',
  247 => 'Русский репортаж',
  248 => 'ETV+',
  249 => 'Dubbing-Pro',
  250 => 'MKStudio',
  251 => 'Light Breeze',
  252 => 'IRON VOICE',
  253 => 'Dizi Denizi',
  254 => 'Автоперевод',
  255 => 'SmileDub',
  256 => 'tvhub',
  257 => 'HotVoice 41',
  258 => 'Онлайн озвучка',
  259 => 'ПВА ШОУ',
  260 => 'DEEP',
  262 => 'CLS Media',
  263 => 'Всё сведено',
  264 => 'SoftBox Стажёры',
  265 => 'SoftBox Plus',
  266 => 'TrueDubbing Studio',
  267 => 'Юпикс',
  268 => 'Unicorn',
  269 => 'Head Pack Films',
  270 => 'Нейросеть',
  271 => 'AniBaza',
  272 => 'NewStation 18+',
  274 => 'OnWave 18+',
  275 => 'OnWave',
  276 => 'Дубляж HDrezka St.',
  277 => 'Дубляж HDrezka St. 18+',
  278 => 'AniPlague',
  279 => 'Английский',
  280 => 'Комната Диди',
  281 => 'Shikoku Studio',
  282 => 'LightFamily',
  283 => 'Kazoku Project',
  284 => 'MoonWalkers',
  285 => 'FumoDub',
  286 => 'Comedy Central',
  287 => 'AveBrasil',
  288 => 'Карповский',
  289 => 'Гаевский',
  290 => 'Володарский',
  291 => 'Дольский',
  292 => 'Немахов',
  293 => 'Горчаков',
  294 => 'Королёв',
  295 => 'Белов',
  297 => 'Яроцкий',
  298 => 'Дубляж HotVoice 41',
  299 => 'Яроцкий 18+',
  300 => 'Киномания',
  301 => 'Супербит',
  302 => 'Котов',
  303 => 'RedTail',
  304 => 'ТО Дубляжная',
  305 => 'J&N Union',
  306 => 'Turok1990',
  307 => 'Санаев',
  308 => 'Укр. HDRezka St.',
  309 => 'AniJoy',
  310 => 'VF-Studio',
  311 => 'HORIZON',
  312 => 'MovieDalen',
  313 => 'ViruseProject 18+',
  314 => 'Youkai Studio',
  315 => 'Voize',
  316 => 'GoLTFilm',
  317 => 'Heatsound',
  318 => 'RGB'
];

$country_arr = array(
  'Австралия',
  'Австрия',
  'Азербайджан',
  'Албания',
  'Алжир',
  'Американское Самоа',
  'Ангилья',
  'Англия',
  'Ангола',
  'Андорра',
  'Антигуа и Барбуда',
  'Аргентина',
  'Армения',
  'Аруба',
  'Афганистан',
  'Багамы',
  'Бангладеш',
  'Барбадос',
  'Бахрейн',
  'Бейкер',
  'Белиз',
  'Беларусь',
  'Бельгия',
  'Бенилюкс',
  'Бенин',
  'Болгария',
  'Боливия',
  'Бонэйр',
  'Бопутатсвана',
  'Босния и Герцеговина',
  'Ботсвана',
  'Бразилия',
  'Бруней',
  'Буркина-Фасо',
  'Бурунди',
  'Бутан',
  'Вануату',
  'Ватикан',
  'Великобритания',
  'Венгрия',
  'Венда',
  'Венесуэла',
  'Вьетнам',
  'Габон',
  'Гаити',
  'Гайана',
  'Гамбия',
  'Гана',
  'Гватемала',
  'Гвинея',
  'Гвинея-Бисау',
  'Германия',
  'Гернси',
  'Гибралтар',
  'Гондурас',
  'Гонконг',
  'Сомали',
  'Гренада',
  'Греция',
  'Грузия',
  'Гуам',
  'Дания',
  'Конго',
  'Косово',
  'Джибути',
  'Джонстон',
  'Джубаленд',
  'Доминика',
  'Доминикана',
  'Египет',
  'Замбия',
  'Зимбабве',
  'Израиль',
  'Имамат Оман',
  'Индия',
  'Индонезия',
  'Иордания',
  'Ирак',
  'Иран',
  'Ирландия', 
  'Исландия',
  'Испания',
  'Италия',
  'Йемен',
  'Султанат Касири',
  'Кабо-Верде',
  'Казахстан',
  'Камбоджа',
  'Камерун',
  'Канада',
  'Катар',
  'Кашубия',
  'Кенедугу',
  'Кения',
  'Киргизия',
  'Кирибати',
  'Китай',
  'Колумбия',
  'Коморы',
  'Конго',
  'Корея Северная',
  'Корея Южная',
  'Нидерланды',
  'Конго',
  'Коста-Рика', 
  'Куба',
  'Кувейт',
  'Кюрасао',
  'Лаос',
  'Латвия',
  'Лесото',
  'Либерия',
  'Ливан',
  'Ливия',
  'Литва',
  'Лихтенштейн',
  'Люксембург',
  'Маврикий',
  'Мавритания',
  'Мадагаскар',
  'Малави',
  'Малайзия',
  'Мали',
  'Мальдивы',
  'Мальта',
  'Марокко',
  'Мартиазо',
  'Мексика',
  'Мидуэй',
  'Мозамбик',
  'Молдавия',
  'Молдова',
  'Монако',
  'Монголия',
  'Монтсеррат',
  'Мьянма',
  'Намибия',
  'Науру',
  'Непал',
  'Нигер',
  'Нигерия',
  'Нидерланды',
  'Никарагуа',
  'Ниуэ',
  'Новая Зеландия',
  'Новая Каледония',
  'Норвегия',
  'Остров Норфолк', 
  'ОАЭ',
  'Оман',
  'Пакистан',
  'Палау',
  'Панама',
  'Парагвай',
  'Перу',
  'Польша',
  'Португалия',
  'Пуэрто Рико',
  'Ангилья',
  'Закистан',
  'Кипр',
  'Логон',
  'Россия',
  'Руанда',
  'Румыния',
  'Сальвадор',
  'Самоа',
  'Сан-Марино',
  'Саудовская Аравия',
  'Северная Ирландия',
  'Северная Македония',
  'Сейшельские Острова ',
  'Сенегал',
  'Сент-Люсия',
  'Сербия',
  'Силенд',
  'Сингапур',
  'Синт-Мартен',
  'Синт-Эстатиус',
  'Сирия',
  'Сискей',
  'Словакия',
  'Словения',
  'Соломоновы Острова',
  'Сомали',
  'Сомалиленд',
  'Судан',
  'Суринам',
  'СССР',
  'США',
  'Сьерра-Леоне',
  'Таджикистан',
  'Таиланд',
  'Тайвань',
  'Танзания',
  'Того',
  'Токелау',
  'Тонга',
  'Торо',
  'Транскей',
  'Тринидад',
  'Тобаго',
  'Тувалу',
  'Тунис',
  'Туркмения',
  'Турция',
  'Уганда',
  'Узбекистан',
  'Украина',
  'Уругвай',
  'Уэйк',
  'Уэльс',
  'ФШМ',
  'Фиджи',
  'Филиппины',
  'Финляндия',
  'Фландренсис',
  'Фолклендские острова',
  'Франция',
  'Французская Полинезия',
  'Хауленд',
  'Хиршабелле',
  'Хорватия',
  'Центральноафриканская Республика',
  'Чад',
  'Черногория',
  'Чехия',
  'Чили',
  'Швейцария',
  'Швеция',
  'Шотландия',
  'Шри-Ланка',
  'Эквадор',
  'Экваториальная Гвинея',
  'Эритрея',
  'Эсватини',
  'Эстония',
  'Эфиопия',
  'Южная Георгия',
  'ЮАР',
  'Южный Судан',
  'Ямайка',
  'Япония',
);

$main = "";

foreach ( array( 
  'title'       => 'Заголовок новости:', 
  'short_story' => 'Краткое описание:',
  'full_story'  => 'Полное описание:',  		
  'metatitle'   => 'Метатег Title:', 
  'descr'       => 'Метатег Description:', 
  'keywords'    => 'Метатег Keywords:',
  'tags'        => 'Теги новости:',
  'alt_name'    => 'ЧПУ новости:',
  'api_token'   => 'Ваш API-токен в видеобалансере Alloha:', 
  'secret_key'  => 'Секретный ключ для крона:',
	) as $name => $title ) {

	$main .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">{$title}</h6><span></span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><input name=\"config[{$name}]\" class=\"form-control\" value=\"" . ( isset( $config_mod[$name] ) ? $config_mod[$name] : "" ) . "\"></td></tr>";

}

$main .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Имя пользователя, от имени которого будут добавляться публикации:</h6><span></span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><input name=\"config[author]\" class=\"form-control\" value=\"" .$config_mod['author'] . "\"></td></tr>";

$add_film        = makeCheckBox('config[add_film]', $config_mod['add_film']);
$add_multfilm    = makeCheckBox('config[add_multfilm]', $config_mod['add_multfilm']);
$add_multserial  = makeCheckBox('config[add_multserial]', $config_mod['add_multserial']);
$add_serial      = makeCheckBox('config[add_serial]', $config_mod['add_serial']);
$add_anime       = makeCheckBox('config[add_anime]', $config_mod['add_anime']);
$add_animeserial = makeCheckBox('config[add_animeserial]', $config_mod['add_animeserial']);
$add_tvshow      = makeCheckBox('config[add_tvshow]', $config_mod['add_tvshow']);
$add_trailer      = makeCheckBox('config[add_trailer]', $config_mod['add_trailer']);

$main .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Добавлять на сайт:</h6></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">".
  '<div style="margin-bottom:10px">'.$add_film.' Фильмы</div>'.
  '<div style="margin-bottom:10px">'.$add_multfilm.' Мультфильмы</div>'.
	'<div style="margin-bottom:10px">'.$add_multserial.' Мультсериалы</div>'.
	'<div style="margin-bottom:10px">'.$add_serial.' Сериалы</div>'.
	'<div style="margin-bottom:10px">'.$add_anime.' Аниме</div>'.
  '<div style="margin-bottom:10px">'.$add_animeserial.' Аниме-сериалы</div>'.
	'<div style="margin-bottom:10px">'.$add_tvshow.' TV-шоу</div>'.
  '<div style="margin-bottom:10px">'.$add_trailer.' Трейлеры</div>'.
	"</td></tr>";

$main .= "<tr>
    <td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">
        <h6 class=\"media-heading text-semibold\">Массовый парсинг материалов по ID Кинопоиска через крон:</h6>
        <span>Укажите список ID Кинопоиска через запятую (например, 6749,666)</span>
    </td>
    <td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">
        <input type=\"text\" name=\"config[mass_ids]\" class=\"form-control\" value=\"" . ( isset( $config_mod['mass_ids'] ) ? $config_mod['mass_ids'] : "" ) . "\">
    </td>
</tr>";

$main .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Черный список:</h6><span>Укажите список ID Кинопоиска (каждый с новой строки)</span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><textarea name=\"config[blacklist]\" style=\"height:200px;\" class=\"form-control\">" . ( isset( $config_mod['blacklist'] ) ? $config_mod['blacklist'] : "" ) . "</textarea></td></tr>";

$main .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Исключить новости:</h6><span>Укажите список ID новостей, для которых данные при автоматическом обновлении обновляться не будут (каждый с новой строки).</span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><textarea name=\"config[exclude_news]\" style=\"height:200px;\" class=\"form-control\">" . ( isset( $config_mod['exclude_news'] ) ? $config_mod['exclude_news'] : "" ) . "</textarea></td></tr>";

$first_new = makeCheckBox('config[first_new]', $config_mod['first_new']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Добавлять сначала новинки:</h6>
        <span class="text-muted text-size-small hidden-xs">если включено, то сначала будут добавляться новые фильмы (по годам), иначе — так, как они находятся в базе, по порядку.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$first_new.'</td>
    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Порядок добавления:</h6>
        <span class="text-muted text-size-small hidden-xs">вы можете выбрать порядок добавления. по дате или по рейтингу. по возрастанию или убыванию</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.makeDropDown($sort_arr, 'config[film_sort_by]', $config_mod['film_sort_by']).'</td>
    </tr>';


$only_uhd = makeCheckBox('config[only_uhd]', $config_mod['only_uhd']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Добавлять только 4K-качество:</h6>
        <span class="text-muted text-size-small hidden-xs">Если включено, то будут добавляться только фильмы в формате 4K.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$only_uhd.'</td>
    </tr>';

$not_add_if_no_poster = makeCheckBox('config[not_add_if_no_poster]', $config_mod['not_add_if_no_poster']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Не добаввлять без постера</h6>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$not_add_if_no_poster.'</td>
    </tr>';

$not_add_if_no_descr = makeCheckBox('config[not_add_if_no_descr]', $config_mod['not_add_if_no_descr']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Не добаввлять без описания</h6>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$not_add_if_no_descr.'</td>
    </tr>';

$not_add_if_no_ads = makeCheckBox('config[not_add_if_no_ads]', $config_mod['not_add_if_no_ads']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Не добавлять с вшитой рекламой</h6>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$not_add_if_no_ads.'</td>
    </tr>';

$not_add_if_no_lgbt = makeCheckBox('config[not_add_if_no_lgbt]', $config_mod['not_add_if_no_lgbt']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Не добавлять LGBT</h6>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$not_add_if_no_lgbt.'</td>
    </tr>';


$trailer_cat = [];
foreach ($cat_info as $cat_arr) {
  if (intval($config_mod['trailer_cat']) == $cat_arr['id']) {
    $trailer_cat[] = '<option value="'.$cat_arr['id'].'" selected>'.$cat_arr['name'].'</option>';
  } else {
    $trailer_cat[] = '<option value="'.$cat_arr['id'].'">'.$cat_arr['name'].'</option>';
  }
}

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Категория с трейлерами/анонсами:</h6>
        <span class="text-muted text-size-small hidden-xs">Укажите вашу категорию с трейлерами/анонсами фильмов. Модуль удалит эту категорию, при появлении материала в базе Alloha.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <select name="config[trailer_cat]" class="categoryselect" style="width: 100%; max-width: 350px;">
          <option value="0">===Выбрать из списка===</option>
          '.implode("\n", is_array($trailer_cat) ? $trailer_cat : []).'
        </select>
      </td>
    </tr>';

$translations = $config_mod['allow_translation'] ? $config_mod['allow_translation'] : [];
foreach ($translations_arr as $id => $value) {
    if (in_array($id, $translations)) {
        $translations_select[] = '<option value="'.$id.'" selected>'.$value.'</option>';
    } else {
        $translations_select[] = '<option value="'.$id.'">'.$value.'</option>';
    }
}


$genres_arr = array(
    'аниме',
    'биография',
    'боевик',
    'вестерн',
    'военный',
    'детектив',
    'детский',
    'для взрослых',
    'документальный',
    'драма',
    'игра',
    'история',
    'комедия',
    'концерт',
    'короткометражка',
    'криминал',
    'мелодрама',
    'музыка',
    'мультфильм',
    'мюзикл',
    'новости',
    'приключения',
    'реальное ТВ',
    'семейный',
    'спорт',
    'ток-шоу',
    'триллер',
    'ужасы',
    'фантастика',
    'фильм-нуар',
    'фэнтези',
    'церемония'
);

$allow_genre = $config_mod['allow_genre'] ? $config_mod['allow_genre'] : [];
foreach ($genres_arr as $value) {
	if (in_array(mb_strtolower($value, 'utf-8'), $allow_genre)) {
		$genre_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'" selected>'.$value.'</option>';
	}
	else {
		$genre_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'">'.$value.'</option>';
	}
}

// $disallow_genre = $config_mod['disallow_genre'] ? $config_mod['disallow_genre'] : [];
//foreach ($genres_arr as $value) {
//  if (in_array(mb_strtolower($value, 'utf-8'), $disallow_genre)) {
//    $dgenre_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'" selected>'.$value.'</option>';
//  }
//  else {
//    $dgenre_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'">'.$value.'</option>';
//  }
//}


$allow_country = $config_mod['allow_country'] ? $config_mod['allow_country'] : [];
foreach ($country_arr as $value) {
	if (in_array(mb_strtolower($value, 'utf-8'), $allow_country)) {
		$country_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'" selected>'.$value.'</option>';
	}
	else {
		$country_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'">'.$value.'</option>';
	}
}


$disallow_country = $config_mod['disallow_country'] ? $config_mod['disallow_country'] : [];
foreach ($country_arr as $value) {
  if (in_array(mb_strtolower($value, 'utf-8'), $disallow_country)) {
    $dcountry_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'" selected>'.$value.'</option>';
  }
  else {
    $dcountry_select[] = '<option value="'.mb_strtolower($value, 'utf-8').'">'.$value.'</option>';
  }
}


$allow_year = $config_mod['allow_year'] ? $config_mod['allow_year'] : [];

for ($i=1880; $i < 20+date('Y'); $i++) { 
	if (in_array($i, $allow_year)) {
		$year_select[] = '<option value="'.$i.'" selected>'.$i.'</option>';
	}
	else {
		$year_select[] = '<option value="'.$i.'">'.$i.'</option>';
	}
}


$disallow_year = $config_mod['disallow_year'] ? $config_mod['disallow_year'] : [];

for ($i=1880; $i < 20+date('Y'); $i++) { 
  if (in_array($i, $disallow_year)) {
    $not_year_select[] = '<option value="'.$i.'" selected>'.$i.'</option>';
  }
  else {
    $not_year_select[] = '<option value="'.$i.'">'.$i.'</option>';
  }
}

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Допустимые озвучки:</h6>
        <span class="text-muted text-size-small hidden-xs">Будут добавляться публикации только с выбранными озвучками. Если ничего не выбрано, то будут добавлены публикации со всеми озвучками.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <select data-placeholder="Выберите озвучку" name="config[allow_translation][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $translations_select).'</select>
      </td>
    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Допустимые жанры:</h6>
        <span class="text-muted text-size-small hidden-xs">Будут добавляться публикации только определенных жанров. Если ничего не выбрано, то будут добавлены публикации всех жанров.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите жанр" name="config[allow_genre][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $genre_select).'</select></td>
    </tr>';

// $main .= '<tr>
 //     <td class="col-xs-6 col-sm-6 col-md-7 white-line">
//        <h6 class="media-heading text-semibold">Запрещенные жанры:</h6>
//        <span class="text-muted text-size-small hidden-xs">Будут запрещены для публикации определенные жанры. Если ничего не выбрано, то все будут публиковаться новости всех жанров.</span>
//      </td>
//      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите жанр" name="config[disallow_genre][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $dgenre_select).'</select></td>
//    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Допустимые страны:</h6>
        <span class="text-muted text-size-small hidden-xs">Будут добавляться публикации только определенных стран. Если ничего не выбрано, то будут добавлены публикации всех стран.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите страну" name="config[allow_country][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $country_select).'</select></td>
    </tr>';



$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Запрещенные страны:</h6>
        <span class="text-muted text-size-small hidden-xs">Будут запрещены для публикации определенные страны. Если ничего не выбрано, то все будут публиковаться новости всех стран.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите страну" name="config[disallow_country][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $dcountry_select).'</select></td>
    </tr>';


$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Допустимые года:</h6>
        <span class="text-muted text-size-small hidden-xs">Будут добавляться публикации только определенных годов. Если ничего не выбрано, то все будут добавляться публикации всех годов.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите год" name="config[allow_year][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $year_select).'</select></td>
    </tr>';


$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Запрещенные года:</h6>
        <span class="text-muted text-size-small hidden-xs">Не будут добавляться публикации только определенных годов. Если ничего не выбрано, то будут добавляться публикации всех годов.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><select data-placeholder="Выберите год" name="config[disallow_year][]" class="categoryselect" multiple="" style="width: 100%; max-width: 350px;">'.implode('', $not_year_select).'</select></td>
    </tr>';


$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Фильтр по рейтингу Kinopoisk:</h6>
        <span class="text-muted text-size-small hidden-xs">будет отсортированы фильмы по рейтингу Kinopoisk (например 7.5)</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[rating_kp]" class="form-control" value="'.$config_mod['rating_kp'].'"></td>
    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Фильтр по рейтингу IMDB:</h6>
        <span class="text-muted text-size-small hidden-xs">фильмы будут отсортированы по рейтингу IMDB (например 7.5)</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[rating_imdb]" class="form-control" value="'.$config_mod['rating_imdb'].'"></td>
    </tr>';       



    $main .= '<tr>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line">
            <h6 class="media-heading text-semibold">Максимум актеров:</h6>
            <span class="text-muted text-size-small hidden-xs">можно указать ограничение на кол-во актеров</span>
          </td>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[max_actors]" class="form-control" value="'.$config_mod['max_actors'].'"></td>
        </tr>';


    $main .= '<tr>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line">
            <h6 class="media-heading text-semibold">Максимум режиссёров:</h6>
            <span class="text-muted text-size-small hidden-xs">можно указать ограничение на кол-во режиссёров</span>
          </td>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[max_directors]" class="form-control" value="'.$config_mod['max_directors'].'"></td>
        </tr>'; 

    $main .= '<tr>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line">
            <h6 class="media-heading text-semibold">Ограничить количество добавляемых качеств видео:</h6>
            <span class="text-muted text-size-small hidden-xs">можно указать ограничение на кол-во указываемых качесв, например, чтобы вместо 4, добавлялось всего 1</span>
          </td>
          <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[max_quality]" class="form-control" value="'.$config_mod['max_quality'].'"></td>
        </tr>'; 



$go_moder = makeCheckBox('config[go_moder]', $config_mod['go_moder']);
$go_moder_trailer = makeCheckBox('config[go_moder_trailer]', $config_mod['go_moder_trailer']);
$conditionEmptyDescr = makeCheckBox('config[go_moder_empty_descr]', $config_mod['go_moder_empty_descr']);
$conditionEmptyPoster = makeCheckBox('config[go_moder_empty_poster]', $config_mod['go_moder_empty_poster']);

$update_if_quality = makeCheckBox('config[update_if_quality]', $config_mod['update_if_quality']);
$update_if_seasone = makeCheckBox('config[update_if_seasone]', $config_mod['update_if_seasone']);
$update_if_change_translate = makeCheckBox('config[update_if_change_translate]', $config_mod['update_if_change_translate']);

$disable_index = makeCheckBox('config[disable_index]', $config_mod['disable_index']);
$disable_ads = makeCheckBox('config[disable_ads]', $config_mod['disable_ads']);
$disable_lgbt = makeCheckBox('config[disable_lgbt]', $config_mod['disable_lgbt']);
$upload_poster = makeCheckBox('config[upload_poster]', $config_mod['upload_poster']);
$alt_kp_poster = makeCheckBox('config[alt_kp_poster]', $config_mod['alt_kp_poster']);

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Сколько прибавлять к серии/сезону:</h6>
        <span class="text-muted text-size-small hidden-xs">для форматированных серий и сезонов.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[plus]" class="form-control" value="'.$config_mod['plus'].'"></td>
    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Загружать постер на сайт:</h6>
        <span class="text-muted text-size-small hidden-xs">Если включено, то постер будет загружаться вам на сервер. Иначе будет ссылка на сторонний ресурс.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$upload_poster.'</td>
    </tr>';

$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Парсить постер с альтернативного источника КиноПоиск:</h6>
        <span class="text-muted text-size-small hidden-xs">Если включено, постер будет загружаться с альтернативного источника КиноПоиск.</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$alt_kp_poster.'</td>
    </tr>';


$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Размер постера:</h6>
        <span class="text-muted text-size-small hidden-xs">например 200x300 или 120 или 0 для сохранения оригинального изображения</span>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line"><input name="config[poster_size]" class="form-control" value="'.$config_mod['poster_size'].'"></td>
    </tr>'; 

$mass_series = makeCheckBox('config[mass_series]', $config_mod['mass_series']);
$main .= '<tr>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">Использовать посерийный модуль:</h6>
      </td>
      <td class="col-xs-6 col-sm-6 col-md-7 white-line">'.$mass_series.'</td>
    </tr>';

    $not_add_if_no_ads = makeCheckBox('config[not_add_if_no_ads]', $config_mod['not_add_if_no_ads']);
    $not_add_if_no_lgbt = makeCheckBox('config[not_add_if_no_lgbt]', $config_mod['not_add_if_no_lgbt']);

$main .= <<<HTML
<tr>
    <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">
            Сначала отправлять на модерацию:
        </h6>
        <h6 class="media-heading text-semibold">
            На модерацию при отсутствии описания:
        </h6>
        <h6 class="media-heading text-semibold">
            На модерацию при отсутствии постера:
        </h6>
         <h6 class="media-heading text-semibold">
            Отправлять на модерацию трейлеры:
        </h6>
    </td>
    <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <div style="margin-bottom: 7px">
            $go_moder
        </div>
        <div style="margin-bottom: 7px">
            $conditionEmptyDescr
        </div>
        <div style="margin-bottom: 7px">
            $conditionEmptyPoster
        </div>
        <div>$go_moder_trailer</div>
        
    </td>
</tr>
<tr>
    <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <h6 class="media-heading text-semibold">
            Поднимать фильмы / мультфильмы / аниме при  смене качества:
        </h6>
        <h6 class="media-heading text-semibold">
            Поднимать сериалы / мультсериалы / аниме-сериалы при смене сезонов и серий:
        </h6>
        <h6 class="media-heading text-semibold">
            Поднимать сериалы при смене озвучки:
        </h6>
        <h6 class="media-heading text-semibold">
            Запретить индексацию страницы для поисковиков:
        </h6>
    </td>
    <td class="col-xs-6 col-sm-6 col-md-7 white-line">
        <div style="margin-bottom: 7px">
            $update_if_quality
        </div>
        <div style="margin-bottom: 7px">
            $update_if_seasone
        </div>
        <div style="margin-bottom: 7px">
            $update_if_change_translate
        </div>
        <div style="margin-bottom: 7px">
            $disable_index
        </div>
    </td>
</tr>
HTML;


$xfields = "";

foreach ( xfieldsload() as $xfield ) {

	$options = "";

foreach ($tags_arr as $key => $value) {
    if ( ($xfield[3] == "yesorno" && substr($key, 0, 1) == ":") 
        || (in_array($xfield[3], array('text', 'textarea', 'htmljs', 'select')) && substr($key, 0, 1) != ":" && $key != 'poster_path')
        || (($xfield[3] == 'image' || $xfield[3] == 'imagegalery') && ($key == 'poster_path')) ) {
        
        $key = trim($key, ':');

        if ( in_array($config_mod['xfields'][$xfield[0]], array('{' . $key . '}', '{xf-' . $key . '}' ) ) ) {
            $selected = " selected";
        } else {
            $selected = "";
        }

        $options .= '<option value="{' . $key . '}"' . $selected . '>' . $value . '</option>';
    }
}

	if ( $options != "" )  $xfields .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">{$xfield[1]}</h6><span>Дополнительное поле [{$xfield[0]}]</span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><select name=\"config[xfields][{$xfield[0]}]\" style=\"width:100%;max-width:350px;\" class=\"uniform\"><option value=\" \">--- не выбрано ---</option>{$options}</select></td></tr>";

}

$genre_arr = array(
  '4K',
  'сериал',
  'фильм',
  'зарубежный',
  'арт-хаус',
  'дорама',
  'аниме',
  'аниме сериал',
  'биография',
  'боевик', 
  'вестерн',
  'военный',
  'детектив',
  'детский', 
  'документальный',
  'драма',
  'игра',
  'история',
  'комедия',
  'концерт',
  'короткометражка',
  'полнометражный',
  'криминал',
  'мелодрама',
  'мистический',
  'музыка',
  'мультфильм',
  'мультсериал',
  'мюзикл',
  'новости',
  'путешествия',
  'приключения',
  'развлекательный',
  'реальное тв',
  'семейный',	
  'спорт',
  'ток-шоу',
  'тв шоу',
  'триллер',
  'трейлер',
  'ужасы',
  'фантастика',
  'фильм-нуар',
  'фэнтези',
  'церемония',
  'для взрослых',
'Австралия',
'Австрия',
'Азербайджан',
'Албания',
'Алжир',
'Ангола',
'Андорра',
'Антарктида',
'Антильские Острова',
'Аргентина',
'Армения',
'Аруба',
'Афганистан',
'Багамы',
'Бангладеш',
'Барбадос',
'Бахрейн',
'Беларусь',
'Бельгия',
'Бенин',
'Бермуды',
'Болгария',
'Боливия',
'Босния и Герцеговина',
'Ботсвана',
'Бразилия',
'Бруней-Даруссалам',
'Буркина-Фасо',
'Бурунди',
'Бутан',
'Ватикан',
'Великобритания',
'Венгрия',
'Венесуэла',
'Вьетнам',
'Вьетнам Северный',
'Гаити',
'Гана',
'Гваделупа',
'Гватемала',
'Гвинея-Бисау',
'Германия',
'Германия (ГДР)',
'Германия (ФРГ)',
'Гибралтар',
'Гондурас',
'Гонконг',
'Гренландия',
'Греция',
'Грузия',
'Дания',
'Джибути',
'Доминикана',
'Египет',
'Замбия',
'Зимбабве',
'Израиль',
'Индия',
'Индонезия',
'Иордания',
'Ирак',
'Иран',
'Ирландия',
'Исландия',
'Испания',
'Италия',
'Йемен',
'Кабо-Верде',
'Казахстан',
'Каймановы острова',
'Камбоджа',
'Камерун',
'Канада',
'Катар',
'Кения',
'Кипр',
'Киргизия',
'Китай',
'Колумбия',
'Конго',
'Корея Северная',
'Корея Южная',
'Косово',
'Коста-Рика',
'Куба',
'Кувейт',
'Лаос',
'Латвия',
'Лесото',
'Ливан',
'Ливия',
'Литва',
'Лихтенштейн',
'Люксембург',
'Маврикий',
'Мавритания',
'Мадагаскар',
'Макао',
'Македония',
'Малави',
'Малайзия',
'Мали',
'Мальдивы',
'Мальта',
'Марокко',
'Мартиника',
'Мексика',
'Мозамбик',
'Молдова',
'Монако',
'Монголия',
'Мьянма',
'Намибия',
'Непал',
'Нигерия',
'Нидерланды',
'Никарагуа',
'Новая Зеландия',
'Норвегия',
'ОАЭ',
'Оман',
'Остров Мэн',
'Пакистан',
'Палестина',
'Панама',
'Парагвай',
'Перу',
'Польша',
'Португалия',
'Пуэрто Рико',
'Реюньон',
'Российская империя',
'Россия',
'Руанда',
'Румыния',
'СССР',
'США',
'Сальвадор',
'Саудовская Аравия',
'Северная Македония',
'Сенегал',
'Сент-Китс и Невис',
'Сербия',
'Сербия и Черногория',
'Сингапур',
'Сирия',
'Словакия',
'Словения',
'Сомали',
'Судан',
'Таджикистан',
'Таиланд',
'Тайвань',
'Танзания',
'Тунис',
'Туркменистан',
'Турция',
'Уганда',
'Узбекистан',
'Украина',
'Уругвай',
'Фарерские острова',
'Филиппины',
'Финляндия',
'Франция',
'Французская Полинезия',
'Хорватия',
'Чад',
'Черногория',
'Чехия',
'Чехословакия',
'Чили',
'Швейцария',
'Швеция',
'Шри-Ланка',
'Эквадор',
'Эритрея',
'Эстония',
'Эфиопия',
'ЮАР',
'Югославия',
'Югославия (ФР)',
'Ямайка',
'Япония'
);

for($i=date('Y')+4;$i>=1880;$i--) $genre_arr[] = $i;

$cats = "";

foreach ($cat_info as $cat) {
	$options = "";

	foreach ($genre_arr as $genre)
		$options .= '<option value="' . $genre . '"' . (in_array($genre, (array)$config_mod['category'][$cat['id']]) ? ' selected' : '') . '>' . $genre . '</option>';

	$cat_id = $cat['parentid'];
	$name = $cat['name'];

	while ($cat_id) {
		$name = $cat_info[$cat_id]['name'] . ' / ' . $name;
		$cat_id = $cat_info[$cat_id]['parentid'];
	}

	$cats .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">{$name}</h6><span>категория [ID:{$cat['id']}]</span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><select name=\"config[category][{$cat['id']}][]\" style=\"width:100%;max-width:350px;\" class=\"categoryselect\" multiple>{$options}</select></td></tr>";
}


$tags = "";

foreach ($tags_arr as $key => $value) {
	$tags .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">{$value}</h6><span></span></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">[if_{$key}] {{$key}} [/if_{$key}]<br>[ifnot_{$key}] данных нету [/ifnot_{$key}]</td></tr>";
}

echoheader( $__name, $__descr );


$row = $db->super_query( "SELECT COUNT(*) as count FROM " . PREFIX . "_post" );

$last_file = ENGINE_DIR.'/data/alloha.last.file';

if(!empty($_REQUEST['start_new']) && is_scalar($_REQUEST['start_new']) && 1 == $_REQUEST['start_new'])
{
  unlink($last_file);
  sleep(1);
}

if (!file_exists($last_file)) {
  $startfrom = $rebuildcount = 0;
  file_put_contents($last_file, "0|0");
}
else {
  $data = file_get_contents($last_file);
  $data = explode('|', $data);
  $startfrom = $data[0];
  $rebuildcount = $data[1];
}



$serial_arr = [
  'episode_plus' => 'Последняя серия + 1',
  'seasone_plus' => 'Последний сезон + 1',
  'episode_type_1' => 'Форматированная серия вида 1 серия, 2 серия, 3 серия',
  'episode_type_2' => 'Форматированная серия вида 1 серия, 1-2 серия, 1-3 серия, 1-4 серия',
  'episode_type_3' => 'Форматированная серия вида 1 серия, 1,2 серия, 1,2,3 серия, 1,2,3,4 серия',
  'episode_type_4' => 'Форматированная серия + 1 вида: если 1 серия - 1,2 серия, если 2 серия - 1,2,3 серия, если 5 серия - 4,5,6 серия',
  'episode_type_5' => 'Форматированная серия + 1 вида 1,2 серия, 1,2,3 серия, 1,2,3,4,5 серия, 1-5,6,7 серия',
  'season_type_1' => 'Форматированный сезон вида 1 сезон, 2 сезон, 3 сезон',
  'season_type_2' => 'Форматированный сезон вида 1 сезон, 1-2 сезон, 1-3 сезон',
  'season_type_3' => 'Форматированный сезон вида 1 сезон, 1,2 сезон, 1,2,3 сезон',
  'season_type_4' => 'Форматированный сезон + 1 вида: если 1 сезон - 1,2 сезон, если 2 сезон - 1,2,3 сезон, если 5 сезон - 4,5,6 сезон',
  'season_type_5' => 'Форматированный сезон + 1 вида 1,2 сезон, 1,2,3 сезон, 1,2,3,4,5 сезон, 1-5,6,7 сезон',
];

$serial_arr =[];
  

foreach ($serial_arr as $key => $value) {

  $options = "";

  foreach ( xfieldsload() as $xfield ) {

    if ( $xfield[3]=='text' ) {


      
      if ( isset($config_mod['xfields'][$key]) && '{'.$xfield[0].'}'== $config_mod['xfields'][$key]) {
        $selected = " selected";
      } else {
        $selected = "";
      }

      $options .= '<option value="{' . $key . '}"' . $selected . '>' . $xfield[1] . '</option>';
    }
  }

  if ( $options != "" )  $serial_tab .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7\"><h8 class=\"media-heading text-semibold\">{$value}</h8></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><select name=\"config[xfields][$key]\" style=\"width:100%;max-width:350px;\" class=\"uniform\"><option value=\" \">--- не выбрано ---</option>{$options}</select></td></tr>";

}


$rebuild = "";

$enable_iframe       = makeCheckBox('config[enable_iframe]', $config_mod['enable_iframe']);
$enable_uhd          = makeCheckBox('config[enable_uhd]', $config_mod['enable_uhd']);
$enable_translation  = makeCheckBox('config[enable_translation]', $config_mod['enable_translation']);
$enable_trailer      = makeCheckBox('config[enable_trailer]', $config_mod['enable_trailer']);

$rebuild .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Проставлять iframe:</h6></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">".
  '<div style="margin-bottom:10px">'.$enable_iframe.' Iframe</div>'.
  "</td></tr>";

$rebuild .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Проставлять UHD:</h6></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">".
  '<div style="margin-bottom:10px">'.$enable_uhd.' UHD</div>'.
  "</td></tr>";

$rebuild .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Проставлять перевод:</h6></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">".
  '<div style="margin-bottom:10px">'.$enable_translation.' Перевод</div>'.
  "</td></tr>";

$rebuild .= "<tr><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\"><h6 class=\"media-heading text-semibold\">Проставлять трейлер:</h6></td><td class=\"col-xs-6 col-sm-6 col-md-7 white-line\">".
  '<div style="margin-bottom:10px">'.$enable_trailer.' Трейлер</div>'.
  "</td></tr>";


?>
<div class="row">
	<div class="col-md-12">
		<div class="<?=($config['version_id']>=12)?"panel":"box"?>">
		    <div class="<?=($config['version_id']>=12)?"panel-heading":"box-header"?>">
				<ul class="nav nav-tabs <?=($config['version_id']>=12)?"nav-tabs-solid":"nav-tabs-left"?>">
					<li class="active">
						<a href="#main" data-toggle="tab">
							<i class="fa fa-home position-left"></i> 
							Заголовок и метатеги
						</a>
					</li>		

					<li>
						<a href="#xfields" data-toggle="tab">
							<i class="fa fa-tasks position-left"></i> 
							Дополнительные поля
						</a>
					</li>	

					<li>
						<a href="#cats" data-toggle="tab">
							<i class="fa fa-tasks position-left"></i> 
							Категории
						</a>
					</li>	

					<li>
						<a href="#tags" data-toggle="tab">
							<i class="fa fa-pencil-square-o position-left"></i>
							Теги
						</a>
					</li>	
          <li>
            <a href="#update" data-toggle="tab">
              <i class="fa fa-tv position-left"></i>
           Автообновление
            </a>
          </li> 
          <li>
            <a href="#rebuild" data-toggle="tab">
              <i class="fa fa-code position-left"></i>
              Простановка
            </a>
          </li> 			
				</ul>
			</div>

			<form id="config">
	            <div class="box-content">
	                <div class="tab-content">  	                  
		                <div class="tab-pane active" id="main">
				<div class="panel-body">
					Общие настройки
				</div>
	                    	<table class="table table-normal">
							    <tbody>
									<?=$main?>
							    </tbody>
							</table>							
	                    </div>

	                    <div class="tab-pane" id="xfields">
	                    	<table class="table table-normal">
							    <tbody>
									<?=$xfields?>
							    </tbody>
							</table>							
	                    </div>

	                    <div class="tab-pane" id="cats">
	                    	<table class="table table-normal">
							    <tbody>
									<?=$cats?>
							    </tbody>
							</table>							
	                    </div>




	                    <div class="tab-pane" id="tags">
	                    	<div style="padding: 25px;text-align: center;font-size: 14px">Список тегов для вывода информации в заголовок, метатеги и теги новости. Используйте во вкладке «Заголовок и метатеги».</div>
	                    	<table class="table table-normal">
							    <tbody>
									<?=$tags?>
							    </tbody>
							</table>							
	                    </div>


                      <div class="tab-pane" id="update">
                        <div class="panel-body">
                          <h6 class="media-heading text-semibold">Настройка автообновления данных на уже существующих фильмах.</h6><br>
                          Данный раздел связан с настройкой автоматического обновления и поднятия новостей на сайте через крон &last.
                        </div>
<?php
$selected_mass_update_fields = !empty($config_mod['mass_update_fields']) ? (array) $config_mod['mass_update_fields'] : [];
$selected_conditional_mass_update = !empty($config_mod['conditional_mass_update_fields']) ? (array) $config_mod['conditional_mass_update_fields'] : [];
$all_xfields = xfieldsload();
?>
<table class="table table-normal">
    <tbody>

        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Настройка для обновления пустых полей:</h6>
                <span class="text-muted text-size-small hidden-xs">
                    Выберите, какие поля обновлять, только если они ещё не заполнены.
                </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?php
                $options_conditional = "";
                foreach ($all_xfields as $xfield) {
                    if (in_array($xfield[0], $selected_mass_update_fields)) continue;
                    $selected = in_array($xfield[0], $selected_conditional_mass_update) ? ' selected' : '';
                    $options_conditional .= '<option value="' . $xfield[0] . '"' . $selected . '>' . $xfield[1] . '</option>';
                }
                ?>
                <select data-placeholder="Выберите поля" name="config[conditional_mass_update_fields][]" class="categoryselect" multiple style="width: 100%; max-width: 350px; display: none;">
                    <?= $options_conditional; ?>
                </select>
            </td>
        </tr>

        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Поля для принудительного обновления:</h6>
                <span class="text-muted text-size-small hidden-xs">
                         Выберите, какие дополнительные поля обновлять, даже если они заполнены при выходе новой серии/сезона или качества у материала.                
                  </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?php
                $options_forced = "";
                foreach ($all_xfields as $xfield) {
                    if (in_array($xfield[0], $selected_conditional_mass_update)) continue;
                    $selected = in_array($xfield[0], $selected_mass_update_fields) ? ' selected' : '';
                    $options_forced .= '<option value="' . $xfield[0] . '"' . $selected . '>' . $xfield[1] . '</option>';
                }
                ?>
                <select data-placeholder="Выберите поля" name="config[mass_update_fields][]" class="categoryselect" multiple style="width: 100%; max-width: 350px; display: none;">
                    <?= $options_forced; ?>
                </select>
            </td>
        </tr>
        
        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Отправлять не найденные на сайте материалы в очередь на добавление:</h6>
                <span class="text-muted text-size-small hidden-xs">
                    Если включено, при работе автообновления, не найденные на сайте материалы будут добавляться в очередь для последующего добавления по крону на сайт (в массовый парсинг ID KP).</bt>
                    <b>Рекомендуется</b> для тех, кто хочет всегда новинки с базы первыми подтягивать.
                </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?= makeCheckBox('config[send_not_found_to_mass_ids]', $config_mod['send_not_found_to_mass_ids']); ?>
            </td>
        </tr>
        
    </tbody>
</table>
</div>


                      <div class="tab-pane" id="rebuild">
                        <div class="panel-body">
                          Простановка данных на уже существующих фильмах.<br>
                          <b>Внимание:</b> Перед простановкой, пожалуйста, заполните все предыдущие вкладки и сохраните. Также настоятельно рекомендуем сделать резервную копию вашей базы данных.<br>
                          Простановка будет происходить независимо от включения автодобавления и автообновления. Будут заполнены только выбранные вами категории и дополнительные поля.
                        </div>

<?php
$selected_fields = !empty($config_mod['update_fields']) ? (array) $config_mod['update_fields'] : [];
$selected_conditional = !empty($config_mod['conditional_update_fields']) ? (array) $config_mod['conditional_update_fields'] : [];
$all_xfields = xfieldsload();
?>
<table class="table table-normal">
    <tbody>
        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Проставлять только пустые поля:</h6>
                <span class="text-muted text-size-small hidden-xs">
                    Если включено, то будут проставляться только если указанные ниже поля не заполнены.
                </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?= makeCheckBox('config[update_only_empty]', $config_mod['update_only_empty']); ?>
            </td>
        </tr>

        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Какие поля проставлять:</h6>
                <span class="text-muted text-size-small hidden-xs">
                    Выберите, какие поля нужно проставить
                </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?php
                $options_conditional = "";
                foreach ($all_xfields as $xfield) {
                    $selected = in_array($xfield[0], $selected_conditional) ? ' selected' : '';
                    $options_conditional .= '<option value="' . $xfield[0] . '"' . $selected . '>' . $xfield[1] . '</option>';
                }
                ?>
                <select data-placeholder="Выберите поля" name="config[conditional_update_fields][]" class="categoryselect" multiple style="width: 100%; max-width: 350px; display: none;">
                    <?= $options_conditional; ?>
                </select>
            </td>
        </tr>

        <tr>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <h6 class="media-heading text-semibold">Поля для принудительного обновления:</h6>
                <span class="text-muted text-size-small hidden-xs">
                    Выберите какие поля проставлять принудительно, даже если они заполнены:
                </span>
            </td>
            <td class="col-xs-6 col-sm-6 col-md-7 white-line">
                <?php
                $options = "";
                foreach ($all_xfields as $xfield) {
                    $selected = in_array($xfield[0], $selected_fields) ? ' selected' : '';
                    $options .= '<option value="' . $xfield[0] . '"' . $selected . '>' . $xfield[1] . '</option>';
                }
                ?>
                <select data-placeholder="Выберите поля" name="config[update_fields][]" class="categoryselect" multiple style="width: 100%; max-width: 350px; display: none;">
                    <?= $options; ?>
                </select>
            </td>
        </tr>
    </tbody>
</table>



                        <div class="panel-body">
                          <div class="progress">
                            <div id="progressbar" class="progress-bar progress-blue" style="width:0%;"><span></span></div>
                          </div>
                        </div>
                        
                        <div class="panel-body">
                          Общее количество новостей:&nbsp;<?=$row['count'];?>,&nbsp;обработано:&nbsp;<span class="text-danger"><span id="newscount"><?=$rebuildcount;?></span></span>&nbsp;<span id="progress"></span>
                        </div>
                        
                        <div class="panel-footer">
                          <a id="button" class="btn bg-teal btn-sm btn-raised position-left"><?if($rebuildcount>0):?>Продолжить простановку<?else:?>Начать простановку<?endif;?></a>
                          <?if($rebuildcount>0):?><a id="start_new" class="btn bg-danger btn-sm btn-raised position-left">Начать заново</a><?endif;?>
                        </div>
                      </div>

	                </div>

	                <div class="<?=($config['version_id']>=12)?"panel-footer":"box-footer"?> padded">
                     <input onclick="save_config(); return false;" class="btn bg-teal btn-raised legitRipple" type="submit" value="Сохранить настройки">

                     <button type="button" class="btn bg-danger btn-raised legitRipple" id="clear-tbl">Обновить очередь</button>

                     <input onclick="switch_sections(); return false" class="btn <?=($config['version_id']>=12)?"btn-bluebg-primary-600":"btn-blue"?>" style="float: right;" type="button" value="Ссылка в меню «Сторонние модули» (вкл/выкл)">
                   </div>
	            </div>
	        </form>
        </div>
    </div>
</div>

<script type="text/javascript">
function save_config() {	
	$.post('<?=$config['admin_path']?>?mod=<?=$mod?>&action=config', $('#config').serialize(), function(data){ 
		data = JSON.parse(data);
    Growl.info({
        title: 'Информация',
        text: data.message
    });
	});  
}

$(function(){
  $('#clear-tbl').click(function() {
    DLEconfirm('Желаете очистить таблицу?','Подтверждение',function(){
      $.post('',{action:'clear'}, function(d){
        Growl.info({
            title: 'Информация',
            text: d
        });
      });
    })
  });
});

function switch_sections() {	
	$.get('<?=$config['admin_path']?>?mod=<?=$mod?>&action=sections', null, function(data){
		data = JSON.parse(data);
		DLEalert( data.message, '<?=$__name?>' );
	});  
}

$('.categoryselect').chosen({no_results_text: 'Ничего не найдено'});
</script>

<script>
var total = <?=$row['count'];?>;
var startfrom = <?=$startfrom;?>;
var rebuildcount = <?=$rebuildcount;?>;

var proc = Math.round( (100 * rebuildcount) / total );
if (proc>=100){
  proc = 100;
  $('#button').attr("disabled", "disabled");
}
$('#progressbar').css( "width", proc + '%' );

$(function() {
  $('#button').click(function() {
    $("#progress").ajaxError(function(event, request, settings){
      $(this).html('<?=$lang['nl_error'];?>');
      $('#button').attr("disabled", false);
    });
    $('#progress').html('<?=$lang['rebuild_status'];?>');
    $('#button').attr("disabled", "disabled");
    $('#button').val("<?=$lang['rebuild_forw'];?>");
    senden(startfrom);
    return false;
  });
  
  $('#start_new').click(function() {
    $('#newscount').html(0);
    $('#progressbar').css("width", '0%');
    $('#start_new').hide();
    $("#progress").ajaxError(function(event, request, settings){
      $(this).html('<?=$lang['nl_error'];?>');
      $('#button').attr("disabled", false);
    });
    $('#progress').html('<?=$lang['rebuild_status'];?>');
    $('#button').attr("disabled", "disabled");
    $('#button').val("<?=$lang['rebuild_forw'];?>");
    senden(0,1);
    return false;
  });
});

function senden(startfrom, start_new=0){
  $.post("engine/ajax/controller.php?mod=alloha_rebuild&user_hash=<?=$dle_login_hash;?>", { startfrom: startfrom, start_new: start_new },
    function(data){
      if (data) {
        if (data.status == "ok") {
          $('#newscount').html(data.rebuildcount);
          var proc = Math.round( (100 * data.rebuildcount) / total );
          if ( proc > 100 ) proc = 100;
          $('#progressbar').css( "width", proc + '%' );
              if (data.rebuildcount >= total) {
                 $('#progress').html('<?=$lang['rebuild_status_ok'];?>');
              }
              else { 
                 senden(data.startfrom);
              }
        }
      }
    }, "json").fail(function() {
      $('#progress').html('<?=$lang['nl_error'];?>');
      $('#button').attr("disabled", false);
    });
  return false;
}
</script>

<div style="padding: 10px 0px 30px 0px;text-align: center;">
  Интернет-магазин <<Всё для вебмастера>>: <a style="color: blue" href="https://codescript.ru" target="_blank">CodeScript.Ru</a>  | Telegram-канал:<a style="color: blue" href="https://t.me/codescript_shop" target="_blank"> @codescript_shop</a>
</div>

<?php echofooter(); ?>