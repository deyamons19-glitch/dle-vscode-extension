<?php
$apiBaseUrl = 'https://api.cashinout.io';
$apiToken = '49acb4609ed9cf1eb5c3b22825595e30'; // Токен для авторизации в API
$currencyId = 0; // ID валюты (WUD)
$callbackUrl = 'https://test.many-courses.net/?do=pay&payment=cashinout'; // URL для уведомлений
$redirectUrl = 'https://many-courses.net/'; // URL для редиректа после оплаты

if (isset($_GET['order_id'])) {
	$data = [
		'amount' => "$total",
		'currency' => $currencyId,
		'currencies' => [$currencyId],
		'durationSeconds' => 86400,
		'callbackUrl' => $callbackUrl,
		'redirectUrl' => $redirectUrl,
		'externalText' => $order_id,
	];

	$ch = curl_init("$apiBaseUrl/merchant/createOneTimeInvoice");
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => json_encode($data),
		CURLOPT_HTTPHEADER => [
			'Content-Type: application/json',
			"Authorization: $apiToken",
		],
	]);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($httpCode === 200) {
		$responseArray = json_decode($response, true);
		if (isset($responseArray['ok']) && $responseArray['ok'] == 1 && isset($responseArray['data'])) {
			$invoiceId = $responseArray['data'];
			header("Location: https://pay.cashinout.io/$invoiceId?lang=ru");
			exit;
		} else {
			echo "Ошибка в ответе API: ";
			print_r($responseArray);
		}
	} else {
		echo "HTTP Код ошибки: $httpCode\n";
		echo "Ответ API: $response";
	}
} else {
	$data = json_decode(file_get_contents('php://input'), true);

	/*$originalSignature = $data['signature'];
	if ($originalSignature === null) {
		http_response_code(400);
		echo 'Missing signature';
		exit;
	}

	unset($data['signature']);
	ksort($data);
	$checkString = '';
	foreach ($data as $key => $value) {
		$checkString .= "$key=$value\n";
	}
	$checkString = rtrim($checkString, "\n");
	$calculatedSignature = hash_hmac('sha256', $checkString, $apiToken);

	// Сравнение подписи
	if (!hash_equals($calculatedSignature, $originalSignature)) {
		http_response_code(403);
		echo 'Invalid signature';
		exit;
	}*/
	
	$orderId = $data['externalText'];
	if ($data['status'] === 'paid') {
		updatestatus($db, $orderId);
		http_response_code(200);
		echo 'OK';
	}
}
?>