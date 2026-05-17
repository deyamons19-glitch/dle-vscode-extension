<?php
include ENGINE_DIR . '/lapsedev/store/config.php';

$sql = $db->query("SELECT c.*, o.time AS time FROM " . PREFIX . "_st_cart c LEFT JOIN " . PREFIX . "_st_order o ON o.id = c.oid WHERE ((c.type = 0 AND c.pid = '{$row['id']}') OR (c.type = 1 AND c.pid = '{$row['category']}')) AND o.see = 1 AND o.user_id = '{$member_id['user_id']}'");

$open_news = false;
$open_cats = false;
$tpl->set('{paydays}', '');
$tpl->set('{payend}', '');
$tpl->set('{catsdays}', '');
$tpl->set('{catsend}', '');			

while ($store = $sql->fetch_assoc()) {
	if ($store && !empty($member_id['user_id'])) {
		$purchase_time = (int)$store['time'];
		$xday = 0;
		
		foreach (explode('||', $store['pattern']) as $entry) {
			$parts = array_map('trim', explode('|', $entry));
			if (isset($parts[0], $parts[1]) && $parts[0] === $st_config['xday']) {
				$xday = (int)$parts[1];
				break;
			}
		}

		if ($xday > 0) {
			$end_time = $purchase_time + $xday * 86400;
			$now = time();

			if ($store['type'] == 0 && $store['pid'] == $row['id']) {
				$open_news = ($now <= $end_time);
				$tpl->set('{paydays}', $xday);
				$tpl->set('{payend}', date('d.m.Y H:i', $end_time));
			}

			if ($store['type'] == 1 && $store['pid'] == $row['category']) {
				$open_cats = ($now <= $end_time);
				$tpl->set('{catsdays}', $xday);
				$tpl->set('{catsend}', date('d.m.Y H:i', $end_time));
			}
		} else {
			if ($store['type'] == 0 && $store['pid'] == $row['id']) {
				$open_news = true;
				$tpl->set('{paydays}', '∞');
				$tpl->set('{payend}', '∞');
			}
			if ($store['type'] == 1 && $store['pid'] == $row['category']) {
				$open_cats = true;
				$tpl->set('{catsdays}', '∞');
				$tpl->set('{catsend}', '∞');
			}
		}
		
		foreach (explode('||', $store['pattern']) as $entry) {
            $parts = array_map('trim', explode('|', $entry));
            if (count($parts) >= 2 && $parts[0] !== $st_config['xday']) {
                $patternbasket_arr[] = $parts[0];
            }
        }
	}
}

// Новости
if ($open_news) {
    $tpl->set('[pay]', '');
    $tpl->set('[/pay]', '');
    $tpl->set_block("'\\[not-pay\\](.*?)\\[/not-pay\\]'si", '');
} else {
    $tpl->set_block("'\\[pay\\](.*?)\\[/pay\\]'si", '');
    $tpl->set('[not-pay]', '');
    $tpl->set('[/not-pay]', '');
}

// Категории
if ($open_cats) {
    $tpl->set('[cats]', '');
    $tpl->set('[/cats]', '');
    $tpl->set_block("'\\[not-cats\\](.*?)\\[/not-cats\\]'si", '');
} else {
    $tpl->set_block("'\\[cats\\](.*?)\\[/cats\\]'si", '');
    $tpl->set('[not-cats]', '');
    $tpl->set('[/not-cats]', '');
}

// Показать или скрыть бесплатный доступ
$cats_json = @file_get_contents('engine/lapsedev/store/admin/cats.json');
$cats_data = json_decode($cats_json, true);
$free_access = false;
$categories = explode(',', $row['category']);
foreach ($cats_data as $cat_item) {
	if (in_array($cat_item['cat'], $categories)) {
		$news_list = explode(',', $cat_item['news']);
		$groups_list = explode(',', $cat_item['groups']);
		if (in_array((string)$member_id['user_group'], $groups_list) || in_array($row['id'], $news_list)) {
			$free_access = true;
			break;
		}
	}
}
if ($free_access) {
    $tpl->set('[catsfree]', "");
    $tpl->set('[/catsfree]', "");
    $tpl->set_block("'\\[not-catsfree\\](.*?)\\[/not-catsfree\\]'si", "");
} else {
    $tpl->set_block("'\\[catsfree\\](.*?)\\[/catsfree\\]'si", "");
    $tpl->set('[not-catsfree]', "");
    $tpl->set('[/not-catsfree]', "");
}

// ID категории
$tpl->copy_template = preg_replace_callback(
    '/\\{catsid\\}/i',
    function () use ($row) {
        return explode(',', $row['category'])[0] ?? '';
    },
    $tpl->copy_template
);

// Цена категории по дню
$tpl->copy_template = preg_replace_callback(
    '/\\{cats-(\\d+) day-(\\d+)\\}/i',
    function ($matches) use ($cats_data) {
        $category_id = $matches[1];
        $day_to_find = $matches[2];
        $first_price = null;

        foreach ($cats_data as $cat_item) {
            if ($cat_item['cat'] == $category_id) {
                foreach (explode(',', $cat_item['price']) as $item) {
                    [$day, $price] = explode(':', $item);
                    if (trim($day) === $day_to_find) return trim($price);
                    if ($first_price === null) $first_price = trim($price);
                }
                break;
            }
        }

        return $first_price ?? '';
    },
    $tpl->copy_template
);

// Первая цена категории
$tpl->copy_template = preg_replace_callback(
    '/\\{catsprice\\}/i',
    function () use ($cats_data, $row) {
        $category_id = explode(',', $row['category'])[0] ?? '';
        foreach ($cats_data as $cat_item) {
            if ($cat_item['cat'] == $category_id) {
                $normalized_price = str_replace(', ', ',', $cat_item['price']);
                $price_items = explode(',', $normalized_price);
                if (isset($price_items[0])) {
                    $price_pair = explode(':', $price_items[0]);
                    return isset($price_pair[1]) ? trim($price_pair[1]) : '';
                }
            }
        }
        return '';
    },
    $tpl->copy_template
);

// Первый день категории 
$tpl->copy_template = preg_replace_callback(
    '/\\{catsdaytime\\}/i',
    function () use ($cats_data, $row) {
        $category_id = explode(',', $row['category'])[0] ?? '';
        foreach ($cats_data as $cat_item) {
            if ($cat_item['cat'] == $category_id) {
                $price_items = explode(', ', $cat_item['price']);
                return isset($price_items[0]) ? trim(explode(':', $price_items[0])[0]) : '';
            }
        }
        return '';
    },
    $tpl->copy_template
);

// Вывод в наличии или нет в городе
$tpl->copy_template = preg_replace_callback(
    '/\[(not-)?city=([^\]]+)\](.*?)\[\/\1?city\]/is',
    function($matches) use ($row) {
        $negate = $matches[1] === 'not-';
        $targetCity = trim($matches[2]);
        $content = $matches[3];
        $xware = parseFields($row['xfields'], $st_config["xware"]);
        $cityFound = false;
        if ($xware) {
            $parts = explode('~~', $xware);
            foreach ($parts as $entry) {
                $chunks = explode('~', $entry);
                if (count($chunks) === 2) {
                    $location = trim($chunks[0]);
                    $qty = (int)trim($chunks[1]);
                    $city = explode(',', $location)[0];

                    if ($city === $targetCity && $qty > 0) {
                        $cityFound = true;
                        break;
                    }
                }
            }
        }
        if (($cityFound && !$negate) || (!$cityFound && $negate)) {
            return $content;
        }
        return '';
    },
    $tpl->copy_template
);

// Характеристики
$patternbasket = implode(',', array_unique(is_array($patternbasket_arr) ? $patternbasket_arr : []));
$tpl->set('{my-pattern}', $patternbasket);

// Вывод кнопок выбора характерстик
$tpl->copy_template = preg_replace_callback(
    '/\{pattern=(\w+)(?:\s+name="([^"]+)")?\}/',
    function($matches) use ($row, $patternbasket) {
        $patternField = $matches[1];
        $patternName = $matches[2] ?? $patternField;
        $xpattern = parseFields($row["xfields"], $patternField);
        if (!empty($xpattern)) {
            $patternParts = explode(',', $xpattern);
            $patternHtml = '<div class="store-pattern">';
            foreach ($patternParts as $patternPart) {
                if (strpos($patternPart, ':') !== false) {
                    list($name, $price) = explode(':', $patternPart, 2);
                    $name = trim($name);
                    $price = trim($price);
                    $value = htmlspecialchars("$patternName|$name|$price", ENT_QUOTES, 'UTF-8');
                    $patternHtml .= "<label><input type='radio' name='pattern_$patternField' value='$value'/> $name</label>";
                }
            }
            $patternHtml .= '</div>';
            return $patternHtml;
        }
        return '';
    },
    $tpl->copy_template
);

// Вывод если есть эта характеристика
$tpl->copy_template = preg_replace_callback(
    '/\[pattern=(\w+)\](.*?)\[\/pattern\]/s',
    function($matches) use ($row) {
        $patternField = $matches[1];
        $xpattern = parseFields($row["xfields"], $patternField);
        return !empty($xpattern) ? $matches[2] : '';
    },
    $tpl->copy_template
);

// Вывод первой цены или названия
$tpl->copy_template = preg_replace_callback(
    '/\{pattern=(\w+)\s+(name|price)\}/',
    function($matches) use ($row) {
        $patternField = $matches[1];
        $type = $matches[2];
        $xpattern = parseFields($row["xfields"], $patternField);
        if (!empty($xpattern)) {
            $patternParts = explode(',', $xpattern);
            if (!empty($patternParts[0]) && strpos($patternParts[0], ':') !== false) {
                list($name, $price) = explode(':', $patternParts[0], 2);
                return ($type === 'name') ? trim($name) : trim($price);
            }
        }
        return '';
    },
    $tpl->copy_template
);

// Вывод если куплена характеристика
$tpl->copy_template = preg_replace_callback(
    '/\[pay-pattern=(.*?)\](.*?)\[\/pay-pattern\]/s',
    function($matches) use ($patternbasket) {
        $patternName = trim($matches[1]);
        $purchasedPatterns = array_map('trim', explode(',', $patternbasket));
        return in_array($patternName, $purchasedPatterns) ? $matches[2] : '';
    },
    $tpl->copy_template
);

// Валюта
$tpl->set('{currency}', $st_config['currency'] ?? '');

// Бонусы
$tpl->set('{my-bonus}', $member_id['bonus'] ?: 0);

// Общее кол-во покупок
if ($st_config["ordercounts"]) {
	$info = $db->super_query("SELECT COUNT(*) AS paycount, MAX(o.time) AS paylast FROM " . PREFIX . "_st_cart c LEFT JOIN " . PREFIX . "_st_order o ON o.id = c.oid WHERE c.type = 0 AND c.pid = '{$row['id']}' AND o.see = 1");

	$tpl->set('{paycount}', $info['paycount']);
	if ($info['paycount'] > 0) {
		$tpl->set('[paycount]', '');
		$tpl->set('[/paycount]', '');
		$tpl->set_block("'\\[not-paycount\\](.*?)\\[/not-paycount\\]'si", '');
	} else {
		$tpl->set_block("'\\[paycount\\](.*?)\\[/paycount\\]'si", '');
		$tpl->set('[not-paycount]', '');
		$tpl->set('[/not-paycount]', '');
	}

	if ($info['paylast'] > 0) {
		$timeDiff = time() - $info['paylast'];
		$units = [31536000 => 'лет',2592000 => 'месяцев',604800 => 'недель',86400 => 'дней',3600 => 'часов',60 => 'минут'];
		$buyTimeText = 'Только что';
		foreach ($units as $seconds => $label) {
			if ($timeDiff >= $seconds) {
				$buyTimeText = floor($timeDiff / $seconds) . " $label назад";
				break;
			}
		}
	} else {
		$buyTimeText = '';
	}

	$tpl->set('{paylast}', $buyTimeText);
}

// Первая дата группы
$tpl->copy_template = preg_replace_callback(
    '/\{groups-day=(\d+)\}/i',
    function($matches) use ($st_config) {
        $groupId = (int)$matches[1];
        if (isset($st_config['groups'][$groupId])) {
            $periods = explode(',', $st_config['groups'][$groupId]);
            if (!empty($periods[0])) {
                list($day,) = explode(':', $periods[0]) + [null,null];
                return $day ?? '';
            }
        }
        return '';
    },
    $tpl->copy_template
);

// Первая цена группы
$tpl->copy_template = preg_replace_callback(
    '/\{groups-price=(\d+)\}/i',
    function($matches) use ($st_config) {
        $groupId = (int)$matches[1];
        if (isset($st_config['groups'][$groupId])) {
            $periods = explode(',', $st_config['groups'][$groupId]);
            if (!empty($periods[0])) {
                list(,$price) = explode(':', $periods[0]) + [null,null];
                return $price ?? '';
            }
        }
        return '';
    },
    $tpl->copy_template
);

// Остаток по складу выбранного города
if ($st_config["address"]) {
	$tpl->copy_template = preg_replace_callback(
		'/\{ware\}/i',
		function () use ($row, $db, $st_config) {
			$stockCount = 0;
			$cityCookie = $_COOKIE['city'] ?? '';
			$city = $cityCookie ? trim(explode(',', $cityCookie, 2)[0]) : ''; // только город

			if ($st_config['xware'] && $city) {
				$xfields = $db->super_query("SELECT xfields FROM " . PREFIX . "_post WHERE id='{$row['id']}'");
				$wareField = parseFields($xfields['xfields'], 'ware');

				if ($wareField) {
					$wareItems = explode('~~', $wareField);
					foreach ($wareItems as $wareItem) {
						[$address, $quantity] = array_map('trim', explode('~', $wareItem) + ['', 0]);
						$quantity = (int)$quantity;

						if (mb_stripos($address, $city) !== false) {
							$stockCount += $quantity;
						}
					}
				}
			}

			return $stockCount;
		},
		$tpl->copy_template
	);

	// Доступно ли на складе по выбранному городу
	$tpl->copy_template = preg_replace_callback(
		'#\[(ware|not-ware)\](.*?)\[/\1\]#is',
		function ($matches) use ($row, $db, $st_config) {
			$tagType = $matches[1];
			$content = $matches[2];
			$stockCount = 0;
			$cityCookie = $_COOKIE['city'] ?? '';
			$city = $cityCookie ? trim(explode(',', $cityCookie, 2)[0]) : '';
			if ($st_config['xware'] && $city) {
				$xfields = $db->super_query("SELECT xfields FROM " . PREFIX . "_post WHERE id='{$row['id']}'");
				$wareField = parseFields($xfields['xfields'], 'ware');
				if ($wareField) {
					$wareItems = explode('~~', $wareField);
					foreach ($wareItems as $wareItem) {
						[$address, $quantity] = array_map('trim', explode('~', $wareItem) + ['', 0]);
						$quantity = (int)$quantity;

						if (mb_stripos($address, $city) !== false) {
							$stockCount += $quantity;
						}
					}
				}
			}
			if ($tagType === 'ware') {
				return $stockCount > 0 ? $content : '';
			} else {
				return $stockCount > 0 ? '' : $content;
			}
		},
		$tpl->copy_template
	);
}
?>