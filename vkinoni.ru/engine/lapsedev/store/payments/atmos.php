<?php
$storeId = '1659'; // ID Магазина
$consumerKey = '8Lma5TRUUIsCAtvEq4teyAIn2bMa'; // Ключ
$consumerKeyTest = 'RMkZSMQNDq9kwHHUrzwE0k3GdBb7cnI5'; // Ключ
$consumerSecret = 'dZ5ktnvRButivBbP3biNDCjCCeIa'; // Ключ 2
$paymentUrl = 'https://checkout.pays.uz/invoice/get'; // Ссылка на оплату

// Получение токена
function getAccessToken($consumerKey, $consumerSecret) {
    $authHeader = base64_encode($consumerKey . ':' . $consumerSecret);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://partner.atmos.uz/token?grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . $authHeader,
    ]);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true)['access_token'];
}

// Создание транзакции
function createTransaction($accessToken, $storeId, $order_id, $total) {
    $transactionUrl = 'https://partner.atmos.uz/merchant/pay/create/checkout-ofd';
    $transactionData = [
        "amount" => $total,
        "account" => $order_id,
        "terminal_id" => "",
        "store_id" => $storeId,
        "lang" => "ru",
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $transactionUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($transactionData));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$accessToken = getAccessToken($consumerKey, $consumerSecret);
	
	$request = file_get_contents('php://input');
    $data = json_decode($request, true);

    if (isset($data['store_id'], $data['transaction_id'], $data['transaction_time'], $data['amount'], $data['invoice'], $data['sign'])) {
        $storeId = $data['store_id'];
        $transactionId = $data['transaction_id'];
        $amount = $data['amount'];
        $invoice = $data['invoice'];
        $sign = $data['sign'];

        $stringToHash = $storeId . $transactionId . $invoice . $amount . $consumerKeyTest;

        if (md5($stringToHash) === $sign) {
            $response = [
                "status" => 1,
                "message" => "Успешно"
            ];
			updateStatus($db, $invoice);
        } else {
            $response = [
                "status" => 0,
                "message" => "Неверная цифровая подпись"
            ];
        }
    } else {
        $response = [
            "status" => 0,
            "message" => "Отсутствуют обязательные параметры"
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
} else {
	$accessToken = getAccessToken($consumerKey, $consumerSecret);
	$transactionResponse = createTransaction($accessToken, $storeId, $order_id, $total);
	$transactionId = $transactionResponse['transaction_id'];
	
	if (!$accessToken) {
		echo "Не получен токен";
		exit;
	}
	
	if (!$transactionId) {
		echo "Не заполнено ID транзакции - $accessToken";
		exit;
	}

	if ($order_id && $total) {
		header("Location: $paymentUrl?storeId=$storeId&transactionId=$transactionId");
		exit;
	} else {
		echo "Не найдены данные номера заказа и цены";
	}
}

?>