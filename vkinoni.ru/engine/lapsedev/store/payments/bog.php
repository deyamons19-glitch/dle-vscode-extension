<?php
$client_id = "10000449"; // ID 
$client_secret = "cUsPJmFv5jru"; // KEY

function getToken($client_id, $client_secret) {
    $url = "https://oauth2.bog.ge/auth/realms/bog/protocol/openid-connect/token";
    $auth = base64_encode("$client_id:$client_secret");

    $headers = [
        "Authorization: Basic $auth",
        "Content-Type: application/x-www-form-urlencoded",
    ];
    $data = "grant_type=client_credentials";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);
    return isset($responseData['access_token']) ? $responseData['access_token'] : null;
}

if (isset($_GET['order_id'])) {
    $token = getToken($client_id, $client_secret);

    // Формируем корзину
    $basket = [];
    foreach ($goods as $item) {
        $basket[] = [
            "quantity" => $item['quantity'],
            "unit_price" => $item['price'],
            "product_id" => $item['id']
        ];
    }

    $data = [
        "callback_url" => "https://shopmania.ge/?do=pay&payment=bog",
        "external_order_id" => $order_id,
        "purchase_units" => [
			"currency" => "GEL",
			"total_amount" => $total,
			"basket" => $basket
        ],
        "redirect_urls" => [
            "fail" => "https://shopmania.ge/?do=pay&result=2",
            "success" => "https://shopmania.ge/?do=pay&result=3"
        ]
    ];

    $headers = [
        "Accept-Language: ka",
        "Authorization: Bearer $token",
        "Content-Type: application/json",
		"Content-type: application/json"
    ];
	
	$json_data = json_encode($data, JSON_UNESCAPED_SLASHES);

    $ch = curl_init('https://api.bog.ge/payments/v1/ecommerce/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	echo $json_data;
    $response = curl_exec($ch);
    curl_close($ch);

    $order = json_decode($response, true);
	
	// Перенаправляем пользователя на оплату
    if (isset($order['_links']['redirect']['href'])) {
        
        header("Location: {$order['_links']['redirect']['href']}");
        exit;
    } else {
        die("Failed to create order: " . json_encode($order));
    }
}
 else {
    $data = json_decode(file_get_contents('php://input'), true);
	if ($data['event'] === 'order_payment' && $data['body']['status'] === 'success') {
		updatestatus($db, $data['body']['external_order_id']);
	}
	http_response_code(200);
}
?>