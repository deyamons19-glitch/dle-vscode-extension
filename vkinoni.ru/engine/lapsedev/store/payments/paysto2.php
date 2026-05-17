<?php
$shopId = '26174'; // Ваш идентификатор магазина
$secretKey = '41LW767NVM1K33s8pDe0';      // Ваш секретный ключ
$returnUrl = 'https://test.many-courses.net/?do=pay&payment=paysto'; // URL возврата после оплаты

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$input = file_get_contents('php://input');
	parse_str($input, $data);
	
	$orderId = $data['x_invoice_num'];
	$status = $data['x_response_code'];
	if ($status === '1') {
		updatestatus($db, $orderId);
		echo "Оплата успешна. Статус обновлен.";
	}    
    http_response_code(200);
    exit;
} else {
	$x_login = $shopId;
	$x_amount = number_format($total, 2, '.', '');
	$x_currency_code = 'RUB';
	$x_line_item = '';
	
	foreach ($goods as $item) {
		$x_line_item .= $i. '<|>' . $item['title'] . $item['quantity'] . '<|>' . number_format($item['price'], 2, '.', '') . '<|>N'."\n";
		$i++;
	}
	$x_line_item = trim($x_line_item);

	$x_fp_sequence = uniqid();
	$x_fp_timestamp = time();
	$x_fp_hash = hash_hmac('md5', "$x_login^$x_fp_sequence^$x_fp_timestamp^$x_amount^$x_currency_code", $secretKey);

	$data = [
		'x_description' => '№' . $order_id,
		'x_login' => $x_login,
		'x_amount' => $x_amount,
		'x_currency_code' => $x_currency_code,
		'x_cart_currency' => 'RUB',
		'x_line_item' => $x_line_item,
		'x_email' => $row['email'],
		'x_fp_sequence' => $x_fp_sequence,
		'x_fp_timestamp' => $x_fp_timestamp,
		'x_fp_hash' => $x_fp_hash,
		'x_invoice_num' => $order_id,
		'x_relay_response' => 'TRUE',
		'x_relay_url' => $returnUrl,
	];

	$ch = curl_init('https://startweek.ru/pay/fullcard');
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Content-Type: application/x-www-form-urlencoded',
	]);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	
	if (preg_match('/<a\s+href="([^"]+)"/i', $response, $matches)) {
		header("Location: https://startweek.ru/{$matches[1]}");
	}
	exit;
}
?>