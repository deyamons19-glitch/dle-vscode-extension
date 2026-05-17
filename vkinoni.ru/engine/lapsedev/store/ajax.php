<?php
// Проверка остатка
if (isset($_POST['action']) && $_POST['action'] === 'stock') {
	$id = intval($_POST['id']);
	$pattern = $_POST['pattern'] ?? '';
	$devtype = intval($_POST['devtype']);
	$address = $_POST['address'] ?? '';
	$city = $_POST['city'] ?? '';
	
	$stock = 0;

	$row = $db->super_query("SELECT xfields FROM " . PREFIX . "_post WHERE id='{$id}'");
	$wareField = parseFields($row['xfields'], 'ware');
	
	// Самовывоз: ищем точный адрес
	if($devtype === 0 && $address){ 
		$wareItems = explode('~~', $wareField);
		foreach($wareItems as $w){
			list($addr, $qty) = explode('~', $w);
			if(trim($addr) == trim($address)){
				$stock = intval($qty);
				break;
			}
		}
	// Доставка: суммируем остатки по городу	
	} elseif($devtype === 1 && $city){
		$wareItems = explode('~~', $wareField);
		foreach($wareItems as $w){
			list($addr, $qty) = explode('~', $w);
			if(strpos(trim($addr), trim($city)) !== false){
				$stock += intval($qty);
			}
		}
	}

	echo json_encode(['stock' => $stock]);
	exit;
}

// Промокоды
if(isset($_POST['action']) && $_POST['action'] === 'promo'){
    $cartItems = json_decode($_POST['cart'], true) ?? [];
    $promocode = trim($_POST['code'] ?? '');
    $promoPct = 0;

    if($promocode){
        $promo = $db->super_query("SELECT * FROM " . PREFIX . "_st_promo WHERE code='{$promocode}' LIMIT 1");

        if($promo){
            if($promo['status'] != 1 || $promo['term'] < time()){
                if($promo['term'] < time()){
                    $db->query("UPDATE " . PREFIX . "_st_promo SET status=0 WHERE id='{$promo['id']}'");
                }
                echo json_encode(['success' => false, 'sale' => 0, 'message' => $lang['st_promono']]);
                exit;
            }

            $promoType = (int)$promo['type'];
            $idList = array_filter(array_map('intval', explode(',', $promo['ids'])));
            $apply = false;
            $postCategories = [];

            // Проверка лимита активаций на пользователя
            if($promo['views'] > 0 && $member_id['user_id'] > 0){
                $usedCount = $db->super_query("SELECT COUNT(*) as total FROM " . PREFIX . "_st_order WHERE user_id = '{$member_id['user_id']}' AND promocode LIKE '%{$promocode}||%' AND see = '1'");
                if($usedCount['total'] >= $promo['views']){
                    echo json_encode(['success' => false, 'sale' => 0, 'message' => $lang['st_promolimit']]);
                    exit;
                }
            }

            // Проверка товаров в корзине
            if($promoType === 1 && $cartItems){
                $ids = implode(',', array_map(fn($i)=>(int)$i['id'],$cartItems));
                if($ids){
                    $result = $db->query("SELECT id, category FROM " . PREFIX . "_post WHERE id IN ({$ids})");
                    while($row=$db->get_row($result,true)){
                        $postCategories[$row['id']] = array_map('intval', explode(',', $row['category']));
                    }
                }
            }

            foreach($cartItems as $item){
                if((int)$item['type'] !== $promoType) continue;

                if(empty($idList)){
                    $apply = true;
                    break;
                }

                $itemId = (int)$item['id'];

                if($promoType === 1){
                    if(array_intersect($postCategories[$itemId] ?? [], $idList)){
                        $apply = true;
                        break;
                    }
                } else {
                    if(in_array($itemId, $idList)){
                        $apply = true;
                        break;
                    }
                }
            }

            if($apply){
                $promoPct = (int)$promo['sale'];
            }
        }
    }

    echo json_encode(['success' => $promoPct > 0, 'sale' => $promoPct, 'message' => $promoPct > 0 ? $lang['st_promo'] : $lang['st_promono']]);
    exit;
}

// Проверка цены доставки
if(isset($_POST['action']) && $_POST['action'] === 'deliveryPrice'){
    $cityName = $db->safesql($_POST['city']);
	$orderSum = floatval($_POST['sum'] ?? 0);
    $deliveryPrice = 0;

    $cityListFile = ROOT_DIR . '/engine/lapsedev/store/admin/citylist.json';
    if(file_exists($cityListFile)) {
        $cities = json_decode(file_get_contents($cityListFile), true);
        if($cities){
            foreach($cities as $city){
                if(mb_strtolower($city['city']) === mb_strtolower($cityName)){
                    if(isset($city['devs']) && is_array($city['devs'])){
                        $deliveryPrice = max(array_map('floatval', $city['devs']));
                    } else {
                        $deliveryPrice = floatval($city['dev']);
                    }
                    break;
                }
            }
        }
    }
	
	// Проверка бесплатной доставки
    $freeFrom = floatval($st_config['delivery_free'] ?? 0);
    if($freeFrom > 0 && $orderSum >= $freeFrom){
        $deliveryPrice = 0;
        $isFree = true;
    }

    echo json_encode(['price' => $deliveryPrice, 'free'  => $isFree]);
    exit;
}

// Добавление адреса доставки
if(isset($_POST['action']) && $_POST['action'] === 'delivery'){
    $deliveryData = $_POST['delivery'] ?? [];

    if($deliveryData && is_array($deliveryData)) {
        $type = intval($deliveryData['type'] ?? 1);

        // Если доставка (devtype = 1), сохраняем в БД
        if($type === 1) {
            $userId  = $_COOKIE['dle_user_id'] ?? 0;
            $address = $db->safesql($deliveryData['address'] ?? '');
            $entrance  = $db->safesql($deliveryData['entrance'] ?? '');
            $floor     = $db->safesql($deliveryData['floor'] ?? '');
            $apartment = $db->safesql($deliveryData['apartment'] ?? '');

            if($address) {
                $exists = $db->super_query("SELECT * FROM " . PREFIX . "_st_deliv WHERE user='{$userId}' AND address='{$address}' LIMIT 1");
                if(!$exists) {
                    $db->query("INSERT INTO " . PREFIX . "_st_deliv (user, address, entrance, floor, apartment) VALUES ('{$userId}', '{$address}', '{$entrance}', '{$floor}', '{$apartment}')");
                }
            }
        }

        echo json_encode([
            'success' => true,
            'type' => $type,
            'address' => $deliveryData['address'] ?? '',
			'entrance' => $exists['entrance'] ?? '',
            'floor'    => $exists['floor'] ?? '',
            'apartment'=> $exists['apartment'] ?? ''
        ]);
        exit;
    }

    echo json_encode(['success' => false,'message' => 'Нет данных для сохранения']);
    exit;
}

// Удаление адреса доставки
if(isset($_POST['action']) && $_POST['action'] === 'deliverydel'){
    $id = intval($_POST['id'] ?? 0);
    if($id) {
        $db->query("DELETE FROM " . PREFIX . "_st_deliv WHERE id='{$id}'");
        echo json_encode(['success' => true, 'id' => $id]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'ID не указан']);
    exit;
}

// Вывод всех офисов для админпанели
if (isset($_POST['action']) && $_POST['action'] === 'offices') {
    $file = __DIR__ . '/admin/citylist.json';
    if (!file_exists($file)) {
        echo json_encode(['error' => 'citylist.json not found']);
        exit;
    }
    $json = file_get_contents($file);
    $offices = json_decode($json, true);
    if (!is_array($offices)) {
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    echo json_encode($offices);
    exit;
}

// Добавление заказа: поиск по типу
if (isset($_POST['action']) && $_POST['action'] === 'ordertype_search') {
    $type = $_POST['type'];
    $query = $_POST['query'];
    $items = [];

    if ($type === '0') {
        $result = $db->query("SELECT id, title, xfields FROM " . PREFIX . "_post WHERE title LIKE '%$query%'");
        while ($row = $result->fetch_assoc()) {
			$price = parseFields($row["xfields"], 'price');
            $items[] = ['id' => $row['id'], 'name' => $row['title'], 'price' => $price, 'pattern' => ''];
        }
    }

    if ($type === '1') {
        $catsJson = file_get_contents('admin/cats.json');
        $catsData = json_decode($catsJson, true);
        $priceLookup = [];
        foreach ($catsData as $cat) {
            $priceLookup[$cat['cat']] = $cat['price'];
        }
        $result = $db->query("SELECT id, name FROM " . PREFIX . "_category WHERE name LIKE '%$query%'");
        while ($row = $result->fetch_assoc()) {
            $catId = $row['id'];
            $price = '';
            $pattern = '';
            if (isset($priceLookup[$catId])) {
                $pricePatterns = explode(',', $priceLookup[$catId]);
                if (!empty($pricePatterns)) {
                    list($pattern, $price) = explode(':', trim($pricePatterns[0]));
                }
            }
            $items[] = ['id' => $row['id'], 'name' => $row['name'], 'price' => $price, 'pattern' => $pattern, 'prices' => $priceLookup[$catId]];
        }
    }

    header('Content-Type: application/json');
    echo json_encode($items, JSON_UNESCAPED_UNICODE);
    exit;
}

// Очистка кеша у новостей
if (isset($_POST['action']) && $_POST['action'] === 'cachenews') {
    clear_cache(array('news_'));
    echo 'OK';
    exit;
}

// Запрос новостей для категорий
if (isset($_POST['action']) && $_POST['action'] === 'catsnews') {
    $id = intval($_POST['id']);
    $newsOptions = '';
    $result = $db->query("SELECT id, title FROM " . PREFIX . "_post WHERE FIND_IN_SET('{$id}', category)");
    while ($row = $result->fetch_assoc()) {
        $newsOptions .= "<option value='{$row['id']}'>{$row['title']}</option>";
    }
    echo $newsOptions;
}
?>