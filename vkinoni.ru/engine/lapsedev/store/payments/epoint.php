<?php
$publicKey = ""; // Ваш публичный ключ
$privateKey = ""; // Ваш приватный ключ
$currency = "AZN"; // Валюта платежа
$language = "az"; // Язык отображения страницы
$description = "Тестовый платеж"; // Описание платежа
	
// Получение статуса платежа
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST['data'];
    $signature = $_POST['signature'];

    $server_signature = base64_encode(sha1($privateKey . $data . $privateKey, true));

    if ($server_signature === $signature) {
        $decoded_data = json_decode(base64_decode($data), true);
        $order_id = $decoded_data['order_id'];
        $status = $decoded_data['status'];

        // Успешно, открываем доступ
        updateStatus($db, $order_id);

        $log_message = "Payment status updated successfully for order ID: $order_id";
        error_log($log_message); // Записываем лог

        echo json_encode(['status' => 'success']);
    } else {
        $log_message = "Invalid signature received for order ID: $order_id";
        error_log($log_message); // Записываем лог

        echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    }   
} else {
    $json_string = json_encode([
        "public_key" => $publicKey,
        "amount" => $total,
        "currency" => $currency,
        "language" => $language,
        "order_id" => $order_id,
        "description" => $description,
    ]);

    $data = base64_encode($json_string);
    $sgn_string = $privateKey . $data . $privateKey;
    $signature = base64_encode(sha1($sgn_string, true));

    echo <<<html
    <form id="form" method="POST" action="https://epoint.az/api/1/checkout" accept-charset="utf-8">
        <input type="hidden" name="data" value="$data"/>
        <input type="hidden" name="signature" value="$signature"/>
        <input type="image" src="//epoint.az/images/wpb_ru.svg"/>
    </form>
    <script>
    window.onload = function() {
        document.getElementById('form').submit();
    };
    </script>
html;
}
?>