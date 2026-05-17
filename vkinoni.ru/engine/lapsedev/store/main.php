<?php
// Конфиг
$stcounts = !empty($st_config['counts']) ? 1 : 0;
$staddress  = !empty($st_config['address']) ? 1 : 0;
$stware  = !empty($st_config['xware']) ? 1 : 0;
$stbonus = $member_id['bonus'] ?? 0;

$ajax .= <<<HTML
<script>
window.storeConfig = {
    ware: {$stware},
    counts: {$stcounts},
    currency: '{$st_config['currency']}',
	address: {$staddress},
	bonus: {$stbonus}
};
</script>
HTML;

$tpl->set_block("'\\[check=.*?\\](.*?)\\[/check=.*?\\]'si", "");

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

// Функционал доставки
if ($st_config['address']) {
	$filePath = ENGINE_DIR . '/lapsedev/store/admin/citylist.json';
	$cityList = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

	$tpl3 = new dle_template();
	$tpl3->dir = TEMPLATE_DIR;
	$tpl3->load_template('/store/delivery.tpl');

	if (preg_match("'\\[filial\\](.*?)\\[/filial\\]'si", $tpl3->copy_template, $matches)) {
		$filial_block_tpl = $matches[1];
		$filial_rendered = '';
		foreach ($cityList as $index => $city) {
			$fullAddress = "{$city['city']}, {$city['address']}";
			$filial_rendered .= str_replace(
				['{filial-city}', '{filial-addr}', '{filial-phone}', '{filial-id}'],
				[$city['city'], $city['address'], $city['phone'], $index],
				$filial_block_tpl
			);
		}
		$tpl3->copy_template = preg_replace("'\\[filial\\].*?\\[/filial\\]'si", $filial_rendered, $tpl3->copy_template);
	}

	if (preg_match("'\\[addr\\](.*?)\\[/addr\\]'si", $tpl3->copy_template, $matches)) {
		$addr_block_tpl = $matches[1];
		$addr_rendered = '';

		$result = $db->query("SELECT id, address, entrance, floor, apartment FROM " . PREFIX . "_st_deliv WHERE user = '{$member_id['user_id']}'");
		while ($row = $db->get_row($result)) {
			$fullAddress = trim($row['address']);
			$addr_rendered .= str_replace(
				['{addr-address}', '{addr-entrance}', '{addr-floor}', '{addr-apartment}', '{addr-id}'],
				[$row['address'], $row['entrance'], $row['floor'], $row['apartment'], $row['id']],
				$addr_block_tpl
			);
		}
		$tpl3->copy_template = preg_replace("'\\[addr\\].*?\\[/addr\\]'si", $addr_rendered, $tpl3->copy_template);
	}

	$ajax .= $tpl3->copy_template;
	$ajax .=  <<<html
		<script src="https://api-maps.yandex.ru/2.1/?lang=ru_RU&apikey={$st_config['yandexapi']}&suggest_apikey={$st_config['yandexapi2']}"></script>
		<script>
		let myMap, isInputChange = false, placemark = null;

		function centerMapByAddress(address) {
			if (!address) return;
			ymaps.geocode(address).then(function (res) {
				let firstGeoObject = res.geoObjects.get(0);
				if (firstGeoObject) {
					let coords = firstGeoObject.geometry.getCoordinates();
					isInputChange = true;
					myMap.setCenter(coords, 16);
					setPlacemark(coords, firstGeoObject.getAddressLine());
				}
			});
		}

		function setPlacemark(coords, address) {
			if (placemark) {
				myMap.geoObjects.remove(placemark);
			}
			placemark = new ymaps.Placemark(coords, { balloonContent: address });
			myMap.geoObjects.add(placemark);
		}

		function removePlacemark() {
			if (placemark) {
				myMap.geoObjects.remove(placemark);
				placemark = null;
			}
		}

		ymaps.ready(function () {
			// Получаем город из localStorage
			let storeData = localStorage.getItem('storeData');
			storeData = storeData ? JSON.parse(storeData) : { address: '' };
			let city = storeData.address ? storeData.address.split(',')[0] : '';

			if (!city) return;

			ymaps.geocode(city).then(function (res) {
				let firstGeoObject = res.geoObjects.get(0);
				if (firstGeoObject) {
					let coords = firstGeoObject.geometry.getCoordinates();
					myMap = new ymaps.Map('map', {
						center: coords,
						zoom: 15,
						controls: []
					});

					function setMode(mode) {
						if (mode === 'add') {
							removePlacemark();
							$('#center-marker').show();
							myMap.behaviors.enable('drag');
							myMap.behaviors.enable('scrollZoom');
						} else if (mode === 'view') {
							$('#center-marker').hide();
							myMap.behaviors.enable('drag');
							myMap.behaviors.enable('scrollZoom');
						}
					}

					$('[data-tab="devadd"]').on('click', function () {
						setMode('add');
					});

					$('[data-tab="devaddr"], [data-tab="devfilial"]').on('click', function () {
						setMode('view');
					});

					myMap.events.add('boundschange', function (e) {
						if (e.get('newCenter') && !isInputChange && $('#devadd').is(':visible')) {
							let coords = myMap.getCenter();
							ymaps.geocode(coords).then(function (res) {
								let firstGeoObject = res.geoObjects.get(0);
								if (firstGeoObject) {
									$('#address').val(firstGeoObject.getAddressLine());
								}
							});
						}
						isInputChange = false;
					});

					$('#address').on('change', function () {
						let query = $('#address').val();
						if (query.length > 3 && $('#devadd').is(':visible')) {
							ymaps.geocode(query).then(function (res) {
								let firstGeoObject = res.geoObjects.get(0);
								if (firstGeoObject) {
									let coords = firstGeoObject.geometry.getCoordinates();
									isInputChange = true;
									myMap.setCenter(coords, 16);
								}
							});
						}
					});

					$('#devaddr .store-deliv1_list input[type="radio"], #devfilial .store-deliv1_list input[type="radio"]').on('change', function () {
						let address = $(this).closest('label').find('div').clone().children().remove().end().text();
						centerMapByAddress(address);
					});

					$('[data-tab="devaddr"], [data-tab="devfilial"]').on('click', function () {
						let checked = $(this).find('.store-deliv1_list input[type="radio"]:checked');
						if (checked.length) {
							let address = checked.closest('label').find('div').clone().children().remove().end().text();
							centerMapByAddress(address);
						}
					});

					$('[data-tab="devadd"]').on('click', function () {
						removePlacemark();
					});

					if ($('#devadd').is(':visible')) {
						setMode('add');
					} else {
						setMode('view');
					}
					
					let storedAddress = localStorage.getItem('store_address'); // допустим, адрес в localStorage хранится так
					if (storedAddress) {
						$('#devaddr .store-deliv1_list input[type="checkbox"], #devfilial .store-deliv1_list input[type="checkbox"]').each(function() {
							let labelText = $(this).closest('label').find('div').clone().children().remove().end().text().trim();

							if (labelText === storedAddress) {
								$(this).prop('checked', true); // делаем активным
							} else {
								$(this).prop('checked', false); // остальные отключаем
							}
						});
					}
				}
			});
		});
		</script>
	html;
}
 
$tpl->set('{my-bonus}', $member_id['bonus'] ?: 0);
?>