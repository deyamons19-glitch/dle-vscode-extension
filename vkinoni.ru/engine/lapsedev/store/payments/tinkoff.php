<?php
$shop_id = ''; // ID Магазина
$merchant_key = 'fao8h9iw4dxu71jp'; // Секретный ключ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if ($data['Success'] && $data['Status'] === 'CONFIRMED') {
        $orderId = $data['OrderId'];
		
		// Запись в бд если успешно
		updatestatus($db, $orderId);

        http_response_code(200);
        echo "OK";
    } else {
        file_put_contents('tinkoff_notification_log.txt', date('Y-m-d H:i:s') . " - Invalid notification: " . $json . "\n", FILE_APPEND);
        http_response_code(400);
        echo "Invalid notification";
    }
    
} else {
    $total = $total . '00';

    $data = array(
        "TerminalKey" => $shop_id,
        "Amount" => $total,
        "OrderId" => $order_id,
        "Description" => "Покупка товара",
    );

    $data["Password"] = $merchant_key;
    ksort($data);

    $values = implode("", $data);
    $token = hash('sha256', $values);
    $data["Token"] = $token;
    $json_data = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $headers = array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($json_data)
    );

    $options = array(
        'http' => array(
            'header'  => implode("\r\n", $headers),
            'method'  => 'POST',
            'content' => $json_data
        )
    );

    $context  = stream_context_create($options);
    $result = file_get_contents('https://securepay.tinkoff.ru/v2/Init', false, $context);
    $response = json_decode($result, true);

    if ($response['Success'] === true) {
        $payment_url = $response['PaymentURL'];
        header("Location: $payment_url");
        exit;
    } else {
        echo "Ошибка при запросе: {$response['ErrorCode']} - {$response['ErrorMessage']}";
    }
}
?>