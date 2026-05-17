<?php
$shopId = '<Ваш Идентификатор магазина>'; // Ваш идентификатор магазина
$secretKey = '<Ваш Секретный ключ>';      // Ваш секретный ключ
$returnUrl = 'https://example.com/success'; // URL возврата после оплаты

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if ($data && isset($data['event'])) {
        $event = $data['event'];
        $payment = $data['object'];

        if ($event === 'payment.succeeded') {
            $orderId = $payment['metadata']['order_id'];
			updatestatus($db, $orderId);
            echo "Оплата успешна. Статус обновлен.";
        } elseif ($event === 'payment.canceled') {
            $orderId = $payment['metadata']['order_id'];
            echo "Оплата отменена. Статус обновлен.";
        }
        http_response_code(200);
        exit;
    }
    http_response_code(400);
} else {
	$x_login = $shopId;
	$x_amount = number_format($total, 2, '.', '');
	$x_currency_code = 'RUB';
	$x_line_item = '';
	
	foreach ($goods as $item) {
		$x_line_item .= '0<|>' . $item['title'] . '<|>no disc<|>' . $item['quantity'] . '<|>' . number_format($item['price'], 2, '.', '') . '<|>Y&';
	}

	$x_fp_sequence = uniqid();
	$x_fp_timestamp = time();
	$x_fp_hash = hash_hmac('md5', "$x_login^$x_fp_sequence^$x_fp_timestamp^$x_amount^$x_currency_code", $secretKey);

	$data = [
		'x_description' => 'Оплата заказа №' . $order_id,
		'x_login' => $x_login,
		'x_amount' => $x_amount,
		'x_currency_code' => $x_currency_code,
		'x_cart_currency' => 'RUB',
		'x_line_item' => $x_line_item,
		'x_email' => '',
		'x_fp_sequence' => $x_fp_sequence,
		'x_fp_timestamp' => $x_fp_timestamp,
		'x_fp_hash' => $x_fp_hash,
		'x_invoice_num' => $order_id,
		'x_first_name' => '',
		'x_last_name' => '',
		'x_address' => '',
		'x_city' => '',
		'x_state' => '',
		'x_country' => '',
		'x_phone' => '',
		'x_relay_response' => 'TRUE',
		'x_relay_url' => $returnUrl,
	];

	$ch = curl_init('https://paysto.com/ru/pay/AuthorizeNet');
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Content-Type: application/x-www-form-urlencoded',
	]);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($httpCode === 200) {
		echo 'Перенаправление на платежную систему...';
		header('Location: https://paysto.com/ru/pay/AuthorizeNet?' . http_build_query($data));
		exit;
	} else {
		echo 'Ошибка при создании платежа: ' . $response;
	}
}
?>
