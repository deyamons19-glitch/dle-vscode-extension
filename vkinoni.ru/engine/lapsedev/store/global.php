<?php 
if (!defined('DATALIFEENGINE')) {
    header("HTTP/1.1 403 Forbidden");
    header('Location: ../../');
    die("Hacking attempt!");
}

include ENGINE_DIR . '/lapsedev/store/config.php';
include ('engine/api/api.class.php');

// Функция пагинации
if (!function_exists('pagination')) {
	function pagination($name, $base, $page, $url, $items_per_page) {
		global $db;
		$page = max(1, intval($page));
		$offset = ($page - 1) * $items_per_page;
		$countQuery = "SELECT COUNT(*) AS total FROM ($base) AS filtered";
		$result = $db->query($countQuery);
		$total = $result ? $result->fetch_array(MYSQLI_ASSOC)['total'] : 0;
		$total_pages = ceil($total / $items_per_page);
		$total_pages = max(1, $total_pages);
		$sql = $db->query("$base LIMIT $offset, $items_per_page");
		$pagination_links = '<ul class="pagination">';
		for ($i = 1; $i <= $total_pages; $i++) {
			$active_class = ($i == $page) ? 'active' : '';
			$pagination_links .= "<li class='$active_class'><a href='{$url}&page=$i'>$i</a></li>";
		}
		$pagination_links .= '</ul>';

		return array('sql' => $sql, 'pag' => $pagination_links, 'count' => $total);
	}
}

// Генерация промокода
if (!function_exists('genPromo')) {
	function genPromo($inputCode = '') {
		if (empty($inputCode)) { 
			$characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
			$generatedCode = '';
			for ($i = 0; $i < 12; $i++) {
				$generatedCode .= $characters[rand(0, strlen($characters) - 1)];
			}
			return implode('-', str_split($generatedCode, 4));
		} else {
			return $inputCode;
		}
	}
}

// Фукнция парсера значения с БД
if (!function_exists('parseFields')) {
	function parseFields($fields, $name) {
		$fieldsArray = explode('||', $fields);
		foreach ($fieldsArray as $field) {
			if (!empty($field)) {
				$parts = explode('|', $field);
				if (count($parts) == 2) {
					list($fieldName, $fieldValue) = $parts;
					if ($fieldName == $name) {
						return $fieldValue;
					}
				}
			}
		}
		return null;
	}
}

// Статусы заказа
if (!function_exists('orderstatus')) {
	function orderstatus($see) {
		global $lang, $st_lang;
		switch ($see) {
			case 0:
				return [
					'class' => 'bg-warning',
					'bg'    => '#f6e4d2;',
					'color' => '#FF9800',
					'text'  => isset($lang['st_status3']) ? $lang['st_status3'] : $lang['st_status1']
				];
			case 1:
				return [
					'class' => 'bg-success',
					'bg'    => '#e5f6d2;',
					'color' => '#8bc34a',
					'text'  => isset($lang['st_status4']) ? $lang['st_status4'] : $lang['st_status0']
				];
			case 2:
				return [
					'class' => 'bg-danger',
					'bg'    => '#f6d2d2;',
					'color' => '#f44336',
					'text'  => isset($lang['st_status5']) ? $lang['st_status5'] : $lang['st_status2']
				];
			default:
				return [
					'class' => 'bg-secondary',
					'bg'    => '#000;',
					'color' => '#000'
				];
		}
	}
}

// Информация о товаре
if (!function_exists('goodstype')) {
	function goodstype($product) {
		global $st_lang, $lang;

		switch ($product) {
			case 0:
				return $st_lang['news'] ?? $lang['st_news'] ?? '';
			case 1:
				return $st_lang['cats'] ?? $lang['st_cats'] ?? '';
			case 2:
				return $st_lang['group'] ?? $lang['st_group'] ?? '';
			case 3:
				return $st_lang['invoice'] ?? $lang['st_invoice'] ?? '';
			default:
				return '';
		}
	}
}

// Отправка в телеграм
if (!function_exists('sendTelegram')) {
	function sendTelegram($order_id, $payment, $date, $total, $type, $user) {
		global $st_config, $st_lang, $config;
		if (empty($order_id) || empty($st_config["telegram-noti"])) return;
		$siteText = $st_lang['site'] ?? 'На сайте';
		$createdText = $st_lang['order_created'] ?? 'успешно создан заказ номер';
		$paidText = $st_lang['order_paid'] ?? 'успешно оплачен заказ номер';
		$orderText = $st_lang['order_number'] ?? 'Номер заказа';
		$paymentText = $st_lang['payment_system'] ?? 'Платежная система';
		$sumText = $st_lang['sum'] ?? 'Сумма';
		$dateText = $st_lang['date'] ?? 'Дата';
		$userText = $st_lang['user'] ?? 'Пользователь';
		$statusText = ($type == 1) ? $createdText : $paidText;

		$template =
			"{$siteText} {$config['http_home_url']} {$statusText} #{$order_id}\n".
			"{$orderText}: {$order_id}\n".
			"{$userText}: {$user}\n".
			"{$paymentText}: {$payment}\n".
			"{$sumText}: {$total} {$st_config['currency']}\n".
			"{$dateText}: {$date}";

		$url = "https://api.telegram.org/bot{$st_config['telegram-token']}/sendMessage";
		$postData = [
			'chat_id' => $st_config["telegram-id"],
			'message_thread_id' => $st_config["telegram-theme"],
			'text' => $template,
			'parse_mode' => 'HTML'
		];
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		$response = curl_exec($ch);
		curl_close($ch);
		return $response;
	}
}

// Обновление статуса заказа
if (!function_exists('updatestatus')) {
	function updatestatus($db, $order_id) {
		global $_TIME, $_IP, $st_config, $dle_api, $config, $member_id, $st_lang, $mail;
		
		$row = $db->super_query("SELECT time, user_id, bonus, payments, total, delivery FROM " . PREFIX . "_st_order WHERE id = '$order_id'");
		
		$db->query("UPDATE " . PREFIX . "_st_order SET see = '1' WHERE id = '$order_id'");
		
		$date = date('d.m.Y H:i', $row['time']);
		
		$user = null;
		if ($row['user_id']) {
			$user = $db->super_query("SELECT bonus, name, email FROM " . PREFIX . "_users WHERE user_id = '{$row['user_id']}'");
		}
		
		// Переход в группу после успешной оплаты 
		if ($st_config['group']) {
			list($group_id, $days) = explode(':', $st_config['group']);
			$limit = strtotime("+$days days");
			$db->query("UPDATE " . PREFIX . "_users SET user_group = '$group_id', time_limit = '$limit' WHERE user_id = '{$row['user_id']}'");
			$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '307', '{$user['name']} to group №$group_id [$days days]')" );
		}

		// Вычитание бонусов
		if ($row['user_id'] && $row['bonus']) {
			$db->query("UPDATE " . PREFIX . "_users SET bonus = bonus - {$row['bonus']} WHERE user_id = '{$row['user_id']}'");
			$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '304', '{$user['name']} -{$row['bonus']} б')" );
		}
		
		// Если есть промокод увеличиваем views
		if ($row['promocode']) {
			$promoCode = trim(explode('||', $row['promocode'])[0]);
			if ($promoCode) {
				$db->query("UPDATE " . PREFIX . "_st_promo SET views = views + 1 WHERE code='$promoCode'");
				$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '305', '{$user['name']} - $promoCode')" );
			}
		}	
		
		// Работа с товарами
		$sql = $db->query("SELECT pid as id, quantity, title, pattern, price, type FROM " . PREFIX . "_st_cart WHERE oid = '$order_id'");

		while ($product = $sql->fetch_assoc()) {
			
			// Смена группы после покупки товара, только если тип = 2 (группы)
			if ($row['user_id'] && isset($st_config['groups'][$product['id']]) && $product['type'] == 2) {
				$days = parseFields($product['pattern'], $st_config['xday']);
				if ($days > 0) {
					$periodsStr = $st_config['groups'][$product['id']];
					$periods = explode(',', $periodsStr);
					$applied = false;
					foreach ($periods as $p) {
						list($cfgDays, $cfgPrice) = explode(':', $p) + [0,0];
						if ((int)$cfgDays === (int)$days) {
							$applied = true;
							break;
						}
					}
					if ($applied) {
						$limit = strtotime("+$days days");
						$db->query("UPDATE " . PREFIX . "_users SET user_group = '{$product['id']}', time_limit = '$limit' WHERE user_id = '{$row['user_id']}'");
						$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '307', '{$user['name']} to group №{$product['id']} [$days days]')" );
						$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '300', '{$user['name']} +$xbonus б')" );
					}
				}
			}
			
			// Все для типа = 0 (новости)
			if($product['type'] == 0) {
				$post = $db->super_query("SELECT id, title, xfields, autor FROM " . PREFIX . "_post WHERE id = '{$product['id']}'");
				
				$emailPosts[] = $post;
				
				// Смена количества товара на складе, только если тип = 0 (новости)
				if ($st_config['xware']) {
					$xfields = $post["xfields"];
					$wareRaw = parseFields($xfields, $st_config["xware"]);
					$deliveryData = json_decode($row["delivery"], true);
					$deliveryAddress = $deliveryData['devaddress'] ?? '';

					if ($wareRaw && $deliveryAddress) {
						$wareParts = explode('~~', $wareRaw);
						$newParts = [];

						foreach ($wareParts as $part) {
							$pieces = explode('~', $part);
							if (count($pieces) == 2) {
								$location = trim($pieces[0]);
								$qty = (int)trim($pieces[1]);

								if ($location === $deliveryAddress) {
									$qty = max(0, $qty - $product['quantity']);
								}

								$newParts[] = $location . '~' . $qty;
							}
						}

						$newWare = implode('~~', $newParts);
						$newWare = htmlspecialchars($newWare, ENT_QUOTES, 'UTF-8');
						$newXfields = preg_replace('#(ware\|)(.*?)(\||$)#', 'ware|' . $newWare, $xfields);
						$db->query("UPDATE " . PREFIX . "_post SET xfields = '" . $db->safesql($newXfields) . "' WHERE id = '{$product['id']}'");
						$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '302', '{$product['title']} - $location [$qty])')" );
					}
				}
				
				// Прибавление бонусов
				$xbonus = parseFields($post["xfields"], $st_config["xbonus"]);
				if ($xbonus && $row['user_id']) {
					$db->query("UPDATE " . PREFIX . "_users SET bonus = bonus + $xbonus WHERE user_id = '{$row['user_id']}'");
					$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '300', '{$user['name']} +$xbonus б')" );
				}
				
				// Прибавление автору по проценту
				if ($row['user_id'] && $post['autor'] && $st_config['market'] > 0) {
					$amount = ($product['price'] * $product['quantity']) * ($st_config['market'] / 100);
					$db->query("UPDATE " . PREFIX . "_users SET bonus = bonus + $amount WHERE name = '{$post['autor']}'");
					$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$post['autor']}', '{$_TIME}', '{$_IP}', '301', '{$post['autor']} +$amount б')" );
				}
			}
		}
		
		// Уведомление об успешной оплате
		if ($st_config["email-noti"]) {
			$row_mail = $db->super_query("SELECT * FROM " . PREFIX . "_email WHERE name='st_subuy' LIMIT 1");
			if ($row_mail) {
				$date = date('d.m.Y H:i', $row['time']);
				$mail = new dle_mail($config, $row_mail['use_html']);
				$template = stripslashes($row_mail['template']);
				$template = str_replace(
					["{%user%}", "{%payments%}", "{%id%}", "{%total%}", "{%date%}"],
					[$user['name'], $row['payments'], $order_id, $row['total'], $date],
					$template
				);

				$template = preg_replace_callback('#\[post\](.*?)\[/post\]#si', function($m) use ($emailPosts) {
					$result = '';
					foreach ($emailPosts as $p) {
						$line = $m[1];
						$line = str_replace('{post-title}', $p['title'], $line);
						$line = preg_replace_callback(
							'/\{post-fields=([^\}]+)\}/',
							function($f) use ($p) {
								return parseFields($p['xfields'], $f[1]) ?? '';
							},
							$line
						);
						$result .= trim($line) . "\n";
					}
					return $result;
				}, $template);
				
				$template = preg_replace_callback('/\[attachment=(\d+):([^\]]+)\]/i', function($matches) use ($config) {
					$id = intval($matches[1]);
					$filename = htmlspecialchars($matches[2]);
					$encodedId = urlencode(base64_encode($id) . md5($id . DBHOST . DBNAME));
					return "<a href=\"{$config['http_home_url']}index.php?do=download&id={$encodedId}\">{$filename}</a>";
				}, $template);

				$mail->send($user['email'], $st_config['pm-subj'], $template);
				if ($st_config["pm-subj"]) {
					$dle_api->send_pm_to_user($row['user_id'],$st_config['pm-subj'],$template,$st_config["pm-login"]);
				}
				$db->query( "INSERT INTO " . PREFIX . "_admin_logs (name, date, ip, action, extras) values ('{$user['name']}', '{$_TIME}', '{$_IP}', '306', '{$user['name']}')" );
			}
		}
		sendTelegram($order_id, $row['payments'], $date, $row['total'], 1, $user['name']);
	}
}
?>