<?php
$apiKey = 'ВАШ_API_KEY'; // Binance API Key
$secretKey = 'ВАШ_SECRET_KEY'; // Binance Secret Key
$apiUrl = 'https://bpay.binanceapi.com'; // URL Binance API
$currency = 'USD'; // Валюта

function sendRequest($url, $headers, $body) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $response];
}

// Создание заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {
    $order_id = 'UNIQUE_ORDER_ID_' . time();
    $timestamp = round(microtime(true) * 1000);
    $nonce = bin2hex(random_bytes(16));
	
    $body = json_encode([
        'merchantTradeNo' => $order_id,
        'totalFee' => $total,
        'currency' => $currency,
        'productDetail' => 'Оплата товара',
    ]);
	
    $payload = "$timestamp\n$nonce\n$body\n";
    $signature = strtoupper(hash_hmac('sha512', $payload, $secretKey));

    $headers = [
        'Content-Type: application/json',
        'BinancePay-Timestamp: ' . $timestamp,
        'BinancePay-Nonce: ' . $nonce,
        'BinancePay-Certificate-SN: ' . $apiKey,
        'BinancePay-Signature: ' . $signature,
    ];
    list($httpCode, $response) = sendRequest("$apiUrl/binancepay/openapi/v2/order", $headers, $body);
    echo $httpCode == 200 ? 'Заказ создан успешно: ' . print_r(json_decode($response, true), true) : 'Ошибка создания заказа: HTTP ' . $httpCode . ' - ' . $response;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_BINANCEPAY_SIGNATURE'])) {
    $data = json_decode(file_get_contents('php://input'), true);

    // Проверка наличия необходимых полей
    if (isset($data['merchantTradeNo'], $data['status'], $data['timestamp'], $data['nonce'], $data['signature'])) {
        $payload = "{$data['timestamp']}\n{$data['nonce']}\n" . json_encode($data['data']) . "\n";
        $calculatedSignature = strtoupper(hash_hmac('sha512', $payload, $secretKey));

        if ($calculatedSignature === $_SERVER['HTTP_BINANCEPAY_SIGNATURE']) {
            // Проверка статуса оплаты
            if ($data['status'] === 'PAID') {
                $orderId = $data['merchantTradeNo'];
                updatestatus($db, $orderId); // Обновляем статус заказа в БД
                http_response_code(200);
                echo json_encode(['status' => 'success', 'message' => 'Payment confirmed']);
            } else {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Payment not successful']);
            }
        } else {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    }
}
?>