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
		} elseif ($event === 'payment.canceled') {
			$orderId = $payment['metadata']['order_id'];
		}
		http_response_code(200);
		exit;
	}

	http_response_code(400);
} else {
    $data = [
		'amount' => [
			'value' => $total,
			'currency' => 'RUB',
		],
		'confirmation' => [
			'type' => 'redirect',
			'return_url' => $returnUrl,
		],
		'capture' => true,
		'description' => 'Оплата заказа №' . $order_id,
		'metadata' => [
			'order_id' => $order_id,
		],
	];
	$jsonData = json_encode($data);

	$ch = curl_init('https://api.yookassa.ru/v3/payments');
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Content-Type: application/json',
		'Idempotence-Key: ' . uniqid(),
	]);
	curl_setopt($ch, CURLOPT_USERPWD, $shopId . ':' . $secretKey);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($httpCode === 200 || $httpCode === 201) {
		$responseData = json_decode($response, true);
		$confirmationUrl = $responseData['confirmation']['confirmation_url'];
		header('Location: ' . $confirmationUrl);
		exit;
	} else {
		echo 'Ошибка при создании платежа: ' . $response;
	}
}
?>