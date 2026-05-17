<?php
if (!defined('DATALIFEENGINE')) {
    header("HTTP/1.1 403 Forbidden");
    header('Location: ../../');
    die("Hacking attempt!");
}

include ENGINE_DIR . '/lapsedev/store/config.php';

if (!$is_logged) {
	$member_id['user_id'] = NULL;
	$member_id['bonus'] = 0;
	$member_id['email'] = NULL;
}

// Cтраница оформления заказа
if (isset($_GET['do']) && $_GET['do'] === 'cart' && count($_GET) === 1) {
	$paymentSystems = explode(',', $st_config['payments']);
	$paymentOptions = '';
	foreach ($paymentSystems as $paymentSystem) {
		if (isset($st_pay[$paymentSystem])) {
			list($title, $image) = explode(',', $st_pay[$paymentSystem]);
			$paymentOptions .= '
				<label>
					<input type="radio" name="payment_system" value="' . $paymentSystem . '" required>
					<img src="' . $image . '" alt="' . $title . '"> ' . $title . '
				</label>';
		}
	}

	$tpl -> load_template('store/order.tpl');
	
	// Тег для показа, что покупок у пользователя ещё не было
	if($is_logged) {
		$orderс = $db->super_query("SELECT COUNT(*) as cnt FROM " . PREFIX . "_st_order WHERE user_id='{$member_id['user_id']}' AND see = '1' LIMIT 1");
		if($orderс['cnt'] == 0){
			$tpl->set('[not-order]', "");
			$tpl->set('[/not-order]', "");
		} else {
			$tpl->set_block("'\\[not-order\\](.*?)\\[/not-order\\]'si", "");
		}
	} else {
		$tpl->set_block("'\\[not-order\\](.*?)\\[/not-order\\]'si", "");
	}

	if($st_config['address']){
		$tpl->set('[deliv]', "");
		$tpl->set('[/deliv]', "");
	} else{
		$tpl->set_block( "'\\[deliv\\](.*?)\\[/deliv\\]'si", "" );
	}
	
	// Для модуля PHONE
	$tpl->set('{my-phone}', $member_id['phone'] ?: '');
	if ($member_id['phone']) {
		$tpl->set('[phone]', "");
		$tpl->set('[/phone]', "");
		$tpl->set_block("'\\[not-phone\\](.*?)\\[/not-phone\\]'si", "");
	} else {
		$tpl->set_block("'\\[phone\\](.*?)\\[/phone\\]'si", "");
		$tpl->set('[not-phone]', "");
		$tpl->set('[/not-phone]', "");
	}
	
	$usebonus = isset($_POST['bonus']) ? 1 : 0;

	$bonus = intval($member_id['bonus']) * ((100 - $st_config['bonus']) / 100);
	$tpl->set( '{email}', stripslashes( $member_id['email'] ) );
	$tpl->set( '{bonus-user}', stripslashes( $member_id['bonus'] ? : 0 ) );
	$tpl->set( '{bonus}', stripslashes( $bonus ) ? : 0);
	$tpl->set( '{payment}', $paymentOptions);
	$tpl->set( '{currency}', $st_config['currency']);

	$tpl -> compile( 'content' );
	$tpl -> clear();
}


// Обработка оплаты
if (isset($_POST['action']) && $_POST['action'] === 'order') {
	$phone = $db->safesql($_POST['tel']);
	$email = $db->safesql($_POST['email']);
	
	$cart = json_decode(html_entity_decode($_POST['cart'] ?? '[]'), true);
	
	if (empty($cart)) {
		header("Location: /?do=cart&result=2");
		exit();
	}

	$address = trim($_POST['address'] ?? '');
	$devtype = intval($_POST['devtype'] ?? 1);
	$promo_in = trim($_POST['promocode'] ?? '');
	$useBonus = isset($_POST['bonus']);
	
	$total = 0;
	$cartRows = [];
	$patternsToCheck = explode(',', $st_config['xpattern']);

	foreach ($cart as $item) {
		$id = intval($item['id']);
		$type = intval($item['type']);
		$pattern = $item['pattern'] ?? '';
		$count = max(1, intval($item['count']));
		
		// Платная новость
		if ($type === 0) {
			$row = $db->super_query("SELECT xfields FROM " . PREFIX . "_post WHERE id='{$id}' LIMIT 1");
			if (!$row) continue;

			// Базовая цена
			$price = parseFields($row['xfields'], $st_config['xprice']);
			$price = intval(str_replace(' ', '', $price));
			
			// Бонусы
			$pbonus = parseFields($row['xfields'], $st_config['xbonus']);

			if ($pattern) {
				$price = 0;
				$cartPatterns = explode('||', $pattern);

				foreach ($cartPatterns as $cp) {
					$cpParts = explode('|', $cp);
					if (count($cpParts) !== 3) continue;

					$valueInCart = trim($cpParts[1]);

					foreach ($patternsToCheck as $patternField) {
						$patternField = trim($patternField);
						if ($patternField === '') continue;

						$fieldData = parseFields($row['xfields'], $patternField);
						if (!$fieldData) continue;

						$variants = explode(',', $fieldData);
						foreach ($variants as $v) {
							[$name, $pval] = explode(':', $v);
							$name = trim($name);
							$pval = intval(str_replace(' ', '', $pval));

							if ($name === $valueInCart) {
								$price += $pval;
								break 2;
							}
						}
					}
				}
			}
		}
		
		// Платная категория
		if ($type === 1) {
			$price = 0;
			$pbonus = 0;

			$catsFile = ROOT_DIR . '/engine/lapsedev/store/admin/cats.json';
			if (!file_exists($catsFile)) continue;

			$cats = json_decode(file_get_contents($catsFile), true);
			if (!$cats) continue;

			$patternParts = explode('|', $pattern);
			if (count($patternParts) !== 2) continue;

			$valueInCart = trim($patternParts[1]);

			foreach ($cats as $cat) {
				if ((string)$cat['cat'] !== (string)$id) continue;

				if (empty($cat['price'])) break;
				$variants = explode(',', $cat['price']);
				foreach ($variants as $v) {
					[$days, $pval] = explode(':', $v);
					if (trim($days) === $valueInCart) {
						$price = intval($pval);
						break 2;
					}
				}
			}
		}
		
		// Платная группа
		if ($type === 2) {
			$price = 0;
			$pbonus = 0;

			preg_match('/\d+/', $item['id'], $matches);
			if (!$matches) continue;
			$groupId = intval($matches[0]);

			if (!isset($st_config['groups'][$groupId])) continue;

			$groupPrices = $st_config['groups'][$groupId];

			$patternParts = explode('|', $pattern);
			if (count($patternParts) !== 2) continue;

			$valueInCart = trim($patternParts[1]);

			$variants = explode(',', $groupPrices);
			foreach ($variants as $v) {
				[$days, $pval] = explode(':', $v);
				if (trim($days) === $valueInCart) {
					$price = intval($pval);
					break;
				}
			}
		}
		
		// Выставление счета
		if ($type === 3) {
			$pbonus = 0;
			$price = intval(str_replace(' ', '', $item['price']));
		}
		
		$total += ($price * $count);
		
		$cartRows[] = [
			'pid'     => $id,
			'title'   => $db->safesql($item['title']),
			'image'   => $db->safesql($item['img']),
			'type'    => $type,
			'pattern' => $db->safesql($pattern),
			'qty'     => $count,
			'price'   => $price,
			'bonus'   => $pbonus,
		];
	}
	
	// Бонусы
	$bonusUsed = 0;
	if ($useBonus && $is_logged) {
		$bonusAvailable = intval($member_id['bonus'] ?? 0);
		$bonusUsed = min($bonusAvailable, $total);
		$total -= $bonusUsed;
	}
	
	// Промокоды
	if ($promo_in !== '') {
		$promo = $db->super_query("SELECT * FROM " . PREFIX . "_st_promo WHERE code='$promo_in' AND status=1 AND (term IS NULL OR term > UNIX_TIMESTAMP()) LIMIT 1");

		if ($promo) {
			$sale = intval($promo['sale']);
			$discount = floor($total * $sale / 100);
			$total -= $discount;
			$promobd = $promo_in . '||' . $sale;
		}
	}
	
	// Если доставка то цену доставки
	$deliveryPrice = 0;
	$delivery = [];
	
	if($st_config['address']) {
		// Проверка стоимости доставки
		if ($devtype === 1 && $address !== '') {
			$cityName = trim(explode(',', $address)[0]);

			$cityListFile = ROOT_DIR . '/engine/lapsedev/store/admin/citylist.json';

			if (file_exists($cityListFile)) {

				$cities = json_decode(file_get_contents($cityListFile), true);

				if ($cities) {
					foreach ($cities as $city) {
						if (mb_strtolower($city['city']) === mb_strtolower($cityName)) {

							if (isset($city['devs']) && is_array($city['devs'])) {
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
			if($freeFrom > 0 && $total >= $freeFrom){
				$deliveryPrice = 0;
			}

			$total += $deliveryPrice;
		}
		
		// Добавление адреса в массив
		if ($address && $devtype === 1) {
			$row = $db->super_query("SELECT entrance, floor, apartment FROM " . PREFIX . "_st_deliv WHERE user='{$member_id['user_id']}' AND address = '{$address}' LIMIT 1");
			$delivery = array_merge($delivery, [
				'devaddress' => '-',
				'address' => $address,
				'price' => $deliveryPrice,
				'comment' => '-',
				'type1' => $lang['st_devtype1'],
				'type' => $devtype,
				'entrance' => $row['entrance'] ?? '',
				'floor' => $row['floor'] ?? '',
				'apartment' => $row['apartment'] ?? '',
				'comment' => $row['comment'] ?? ''
			]);
		} else {
			$delivery = array_merge($delivery, [
				'devaddress' => '',
				'address' => $address,
				'price' => $deliveryPrice,
				'comment' => '',
				'type1' => $lang['st_devtype0'],
				'type' => $devtype,
				'comment' => ''
			]);
		}
	}
	
	$delivery1 = json_encode($delivery, JSON_UNESCAPED_UNICODE);
	$payments = $db->safesql($_POST['payment_system']);
	$comment = $db->safesql($_POST['comment']);
	
	// Доп. поля
	$xfields = '';
	if (!empty($_POST['fields']) && is_array($_POST['fields'])) {
		foreach ($_POST['fields'] as $key => $data) {
			$value = isset($data['value']) ? trim($data['value']) : '';
			if ($value === '') continue;
			$label = isset($data['label']) ? $db->safesql($data['label']) : ucfirst($key);
			$safe_key = $db->safesql($key);
			$value = $db->safesql($value);
			$xfields .= "{$safe_key}|{$label}|{$value}||";
		}
	}
	
	$result = $db->query("INSERT INTO " . PREFIX . "_st_order (user_id, email, payments, promocode, bonus, phone, delivery, total, time, xfields, see, comment) VALUES ('{$member_id['user_id']}', '{$email}', '{$payments}', '{$promobd}', '{$bonus}', '{$phone}', '{$delivery1}', '{$total}', UNIX_TIMESTAMP(), '$xfields', '0', '{$comment}')");
	
	if($result) {
		$id = $db->insert_id();
		
		// Добавление товаров в бд
		foreach ($cartRows as $row) {
			$db->query("
				INSERT INTO " . PREFIX . "_st_cart
				(oid, pid, title, image, type, pattern, quantity, price, bonus, hash)
				VALUES
				(
					'{$id}',
					'{$row['pid']}',
					'{$row['title']}',
					'{$row['image']}',
					'{$row['type']}',
					'{$row['pattern']}',
					'{$row['qty']}',
					'{$row['price']}',
					'{$row['bonus']}',
					'0'
				)
			");
		}
		
		// Уведомление об успешном созданном заказе
		if ($is_logged && $st_config["email-noti"]) {
			$row_mail = $db->super_query("SELECT * FROM " . PREFIX . "_email WHERE name='st_wapay' LIMIT 1");
			if ($row_mail) {
				$date = date('d.m.Y H:i');
				$mail = new dle_mail($config, $row_mail['use_html']);
				$template = stripslashes($row_mail['template']);
				$template = str_replace(
					["{%user%}", "{%payments%}", "{%id%}", "{%total%}", "{%date%}"],
					[$member_id['name'], $payments, $id, $total, $date],
					$template
				);
				$mail->send($member_id['email'], $st_config['pm-subj'], $template);
				if ($st_config["pm-subj"]) {
					$dle_api->send_pm_to_user($member_id['user_id'],$st_config['pm-subj'],$template,$st_config["pm-login"]);
				}
			}
		}
		
		header("Location: /?do=cart&payment=$payments&order_id=$id&total=$total");
		exit();
	}
}

if (isset($_GET['payment'])) {
	$order_id = $_GET['order_id'];
	$payment = $_GET['payment'];
	$total = $_GET['total'];
    include ENGINE_DIR . '/lapsedev/store/payments/' . $payment . '.php';
    exit();
}

// Страница успешности, статуса
if (isset($_GET['result'])) {
    $result = intval($_GET['result']);
	$text = htmlspecialchars($_GET['text'] ?? '', ENT_QUOTES, 'UTF-8');
    $tpl->load_template('store/cart.tpl');
	$tpl->set('{text}', $text);
	if ($text) {
		$tpl->set('[text]', "");
		$tpl->set('[/text]', "");
		$tpl->set_block("'\\[not-text\\](.*?)\\[/not-text\\]'si", "");
	} else {
		$tpl->set_block("'\\[text\\](.*?)\\[/text\\]'si", "");
		$tpl->set('[not-text]', "");
		$tpl->set('[/not-text]', "");
	}
	$tpl->set_block("'\\[not-cart\\](.*?)\\[/not-cart\\]'si", "");
	$tpl->set_block("'\\[cart\\](.*?)\\[/cart\\]'si", "");
    $tpl->set_block("'\\[check=(?!{$result})\\d+\\](.*?)\\[/check=\\d+\\]'si", '');
    $tpl->set_block("'\\[check={$result}\\](.*?)\\[/check={$result}\\]'si", '$1');
    $tpl->compile('content');
    $tpl->clear();
}

// Страница моих заказов
if (isset($_GET['orders'])) {
    $tpl->load_template('store/myorder.tpl');

    $orders = $db->query("SELECT * FROM " . PREFIX . "_st_order WHERE user_id = '{$member_id['user_id']}' ORDER BY time DESC");
    $order_count = $orders->num_rows;
    $order_ids = [];

    preg_match('/\[order\](.*?)\[\/order\]/s', $tpl->copy_template, $matches_order);
    $orderTemplate = $matches_order[1] ?? '';
    $orders_html = '';

    if ($order_count > 0 && $orderTemplate) {
        while ($order = $orders->fetch_assoc()) {
            $orderHtml = $orderTemplate;
            $order_ids[] = $order['id'];

            preg_match('/\[list\](.*?)\[\/list\]/s', $orderHtml, $matches_list);
            $listTemplate = $matches_list[1] ?? '';
            $goodsHtml = '';

            $goods = $db->query("SELECT * FROM " . PREFIX . "_st_cart WHERE oid = '{$order['id']}'");
            while ($product = $goods->fetch_assoc()) {
                $item_link = '/index.php?newsid=' . $product['id'];

                $item_pattern = '';
                foreach (explode('||', $product['pattern']) as $part) {
                    $p = explode('|', $part);
                    if (count($p) >= 2) {
                        $item_pattern .= $p[0] . ': ' . $p[1];
                        if (!empty($p[2]) && $p[2] > 0) $item_pattern .= ' (' . $p[2] . $st_config['currency'] . ')';
                        $item_pattern .= '<br>';
                    }
                }

                if ($product['type'] === '0') {
                    $url = "/index.php?newsid={$product['pid']}";
                } elseif ($product['type'] === '1') {
                    $cat = $db->super_query("SELECT alt_name FROM " . PREFIX . "_category WHERE id = '{$product['pid']}'");
                    $url = "/index.php?do=cat&category={$cat['alt_name']}";
                } else {
                    $url = "/?do=cart&print={$product['pid']}";
                }
				
				$item_total = $product['price'] * ($product['quantity'] ?: 1);

                $goodsHtml .= str_replace(
                    ['{item-id}', '{item-title}', '{item-pattern}', '{item-price}', '{item-link}', '{item-quantity}', '{currency}', '{item-total}'],
                    [$product['pid'], $product['title'], $item_pattern, $product['price'], $url, $product['quantity'] == 0 ? 1 : $product['quantity'], $st_config['currency'], $item_total],
                    $listTemplate
                );
            }

            $delivery = !empty($order['delivery']) ? json_decode($order['delivery'], true) : [];
            $orderHtml = preg_replace('/\[list\](.*?)\[\/list\]/s', $goodsHtml, $orderHtml);
			
			if (!empty($order['xfields'])) {
				foreach (explode('||', $order['xfields']) as $entry) {
					if (empty($entry)) continue;
					list($finame, $filabel, $fivalue) = explode('|', $entry);
					$orderHtml = str_replace('{field-' . $finame . '}', $fivalue ?? '', 
						preg_replace("'\\[field-{$finame}\\](.*?)\\[/field-{$finame}\\]'si", !empty($fivalue) ? "\\1" : "", $orderHtml)
					);
				}
			}
			$orderHtml = preg_replace('/\{field-[^\}]+\}/', '', $orderHtml);

            $orderHtml = str_replace(
                [
                    '{id}','{date}','{price}','{currency}','{status}','{order-count}',
                    '{dev-status}','{dev-comment}','{dev-type}','{dev-office}','{dev-km}','{dev-price}',
                    '{promocode}','{sale}'
                ],
                [
                    $order['id'],
                    date('d.m.Y H:i', $order['time']),
                    $order['total'],
                    $st_config['currency'],
                    orderstatus($order['see'])['text'],
                    $order_count,
                    $delivery['status'] ?? '',
                    $delivery['comment'] ?? '',
                    $delivery['type1'] ?? '',
                    $delivery['devaddress'] ?? '',
                    '-',
                    $delivery['price'] ?? 0,
                    explode('||', $order['promocode'])[0] ?? '',
                    intval(explode('||', $order['promocode'])[1] ?? 0)
                ],
                $orderHtml
            );

            if (!empty($delivery['price'])) {
                $orderHtml = preg_replace("'\\[dev-price\\](.*?)\\[/dev-price\\]'si", "\\1", $orderHtml);
            } else {
                $orderHtml = preg_replace("'\\[dev-price\\](.*?)\\[/dev-price\\]'si", "", $orderHtml);
            }

            $promosale = intval(explode('||', $order['promocode'])[1] ?? 0);
            $promocode = explode('||', $order['promocode'])[0] ?? '';
            if ($promosale > 0 && $promocode) {
                $orderHtml = preg_replace("'\\[sale\\](.*?)\\[/sale\\]'si", "\\1", $orderHtml);
            } else {
                $orderHtml = preg_replace("'\\[sale\\](.*?)\\[/sale\\]'si", "", $orderHtml);
            }

            $orders_html .= $orderHtml;
        }

        $tpl->copy_template = preg_replace('/\[order\](.*?)\[\/order\]/s', $orders_html, $tpl->copy_template);
    } else {
        $tpl->set_block("'\\[order\\](.*?)\\[/order\\]'si", '');
    }

    $tpl->set('{order-count}', $order_count ?? 0);
    $tpl->set('{order-id}', !empty($order_ids) ? implode(', ', $order_ids) : '0');
    $tpl->compile('content');
    $tpl->clear();
}

// Страница чека
if (isset($_GET['print'])) {
    $print = (int)$_GET['print'];

    $order = $db->super_query("SELECT * FROM " . PREFIX . "_st_order WHERE id = '{$print}'");
	$user1 = $db->super_query("SELECT name, fullname FROM " . PREFIX . "_users WHERE user_id = '{$order['user_id']}'");

    if ($order) {
        $delivery = !empty($order['delivery']) ? json_decode($order['delivery'], true) : [];
        list($promocode, $promosale) = explode('||', $order['promocode']);
        $promosale = intval($promosale);

        $tpl->load_template('store/print.tpl');

        $tpl->set('{id}', $order['id']);
        $tpl->set('{date}', date('d.m.Y H:i', $order['time']));
        $tpl->set('{user-login}', $user1['name']);
		$tpl->set('{user-name}', $user1['fullname']);
		$tpl->set('{user-email}', $order['email']);
        $tpl->set('{dev-type}', $delivery['type1']);
        $tpl->set('{dev-office}', $delivery['devaddress']);
		$tpl->set('{dev-km}', '-');
        $tpl->set('{dev-status}', $delivery['status']);
		$tpl->set('{dev-comment}', $delivery['comment']);
        $tpl->set('{dev-price}', $delivery['price']);
        $tpl->set('{total}', $order['total']);
        $tpl->set('{currency}', $st_config['currency']);
        $tpl->set('{address}', $delivery['address']);
        $tpl->set('{phone}', $order['phone']);
        $tpl->set('{promocode}', $promocode);
        $tpl->set('{sale}', $promosale);

        if ($delivery['price'] > 0) {
            $tpl->set_block("'\\[dev-price\\](.*?)\\[/dev-price\\]'si", "\\1");
        } else {
            $tpl->set_block("'\\[dev-price\\](.*?)\\[/dev-price\\]'si", "");
        }

        if ($promosale > 0 && $promocode) {
            $tpl->set_block("'\\[sale\\](.*?)\\[/sale\\]'si", "\\1");
        } else {
            $tpl->set_block("'\\[sale\\](.*?)\\[/sale\\]'si", "");
        }

        preg_match("'\\[list\\](.*?)\\[/list\\]'si", $tpl->copy_template, $listMatches);
        $listTemplate = $listMatches[1] ?? '';
        $goodsListHtml = '';

        $goods = $db->query("SELECT * FROM " . PREFIX . "_st_cart WHERE oid = '{$order['id']}'");
        while ($product = $goods->fetch_assoc()) {
            $item_link = '/index.php?newsid=' . $product['id'];

			$item_pattern = '';
			foreach (explode('||', $product['pattern']) as $part) {
				$p = explode('|', $part);
				if (count($p) >= 2) {
					$item_pattern .= $p[0] . ': ' . $p[1];
					if (!empty($p[2]) && $p[2] > 0) $item_pattern .= ' (' . $p[2] . $st_config['currency'] .')';
					$item_pattern .= '<br>';
				}
			}
			
			if ($product['type'] === '0') {
                $url = "/index.php?newsid={$product['pid']}";
            } elseif ($product['type'] === '1') {
                $cat = $db->super_query("SELECT alt_name FROM " . PREFIX . "_category WHERE id = '{$product['pid']}'");
                $url = "/index.php?do=cat&category={$cat['alt_name']}";
            } else {
				$url = "/?do=cart&print={$product['pid']}";
			}

            $itemHtml = str_replace(
                ['{item-id}', '{item-title}', '{item-pattern}', '{item-price}', '{item-link}', '{item-quantity}', '{currency}'],
                [$product['pid'], $product['title'], $item_pattern, $product['price'], $url, $product['quantity'] == 0 ? 1 : $product['quantity'], $st_config['currency']],
                $listTemplate
            );
            $goodsListHtml .= $itemHtml;
        }

        $tpl->set_block("'\\[list\\](.*?)\\[/list\\]'si", $goodsListHtml);
        $tpl->compile('content');
        $tpl->clear();
    }
}

// Выставление счета
if (isset($_GET['add'])) {
    $url = $_GET['add'];

    $decodedString = urldecode(base64_decode(str_replace(['-', '_'], ['+', '/'], $url) . str_repeat('=', 4 - strlen($url) % 4)));
    list($productName, $productPrice) = explode('|', $decodedString);

    $pid = rand(100000, 999999);

    $script = <<<JS
		<script>
		(function(){
			let store = localStorage.getItem('storeData');
			store = store ? JSON.parse(store) : { cart: [], devtype: 1, address: '' };

			const item = {
				id: "{$pid}",
				type: 3,
				title: "{$productName}",
				img: "https://{$_SERVER['HTTP_HOST']}/templates/{$config['skin']}/dleimages/noimage.jpg",
				pattern: "",
				count: 1,
				price: parseFloat("{$productPrice}".replace(/\\s+/g, '')),
				stock: 999999
			};

			store.cart.push(item);
			localStorage.setItem('storeData', JSON.stringify(store));

			window.location.href = '/?do=cart';
		})();
		</script>
	JS;

    $tpl->result['content'] = $script;
    $tpl->clear();
}
?>