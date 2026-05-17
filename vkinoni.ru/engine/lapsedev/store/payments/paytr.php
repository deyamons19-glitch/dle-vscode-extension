<?php
$merchant_id = '528597';
$merchant_key = 'hw9w8EIGFDLcTH8b';
$merchant_salt = 'fdBt8R7YQjCN2iYG';
$callback_link = 'https://site.com/';

if (isset($_GET['order_id'])) {
	$name = 'Test';
	$currency = "TL";
	$max_installment = "12";
	$link_type = "product";
	$min_count = "1";
	$required .= $min_count;
	$lang = "tr";
	$get_qr = 1;
	$required = $name . $total . $currency . $max_installment . $link_type . $lang;
	$expiry_date = date("Y-m-d H:i:s", time() + 86400);
	$max_count = "1";
	$paytr_token = base64_encode(hash_hmac('sha256', $required . $merchant_salt, $merchant_key, true));
	
	$post_vals = array(
		'merchant_id' => $merchant_id,
		'name' => $name,
		'price' => $total,
		'currency' => $currency,
		'max_installment' => $max_installment,
		'link_type' => $link_type,
		'lang' => $lang,
		'min_count' => $min_count,
		'email' => isset($email) ? $email : '',
		'expiry_date' => $expiry_date,
		'max_count' => $max_count,
		'get_qr' => $get_qr,
		'paytr_token' => $paytr_token,
		'callback_id' => $order_id,
		'callback_link' => $callback_link
	);

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, "https://www.paytr.com/odeme/api/link/create");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $post_vals);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 20);
	$result = @curl_exec($ch);

	if (curl_errno($ch)) {
		die("PAYTR LINK CREATE API request timeout. err:" . curl_error($ch));
	}

	curl_close($ch);

	$result = json_decode($result, true);

	if ($result['status'] == 'error') {
		die($result['reason']);
	} else {
		$link = $result['link'];
		print_r ($result);
		//header("Location: $link");
		//exit();
	}	
} else {
	$data = json_decode(file_get_contents('php://input'), true);

	$required_hash = $merchant_id . $data['merchant_oid'] . $data['status'] . $data['total_amount'] . $data['payment_amount'] . $data['payment_type'] . $data['currency'] . $data['callback_id'] . $merchant_salt;
	$calculated_hash = base64_encode(hash_hmac('sha256', $required_hash, $merchant_key, true));
	
	if ($data['hash'] === $calculated_hash) {
		if ($data['status'] === 'success') {
			echo "OK";
			updatestatus($db, $data['callback_id']);
		}
	}
}
?>