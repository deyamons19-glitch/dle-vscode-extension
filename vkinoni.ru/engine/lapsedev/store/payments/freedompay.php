<?php
$merchant_id = ""; // ID Магазина
$secret_key = ""; // Секретный ключ
$salt = ""; // Рандомное слово
$currency = "KZT"; // Валюта
$desc = "test"; // Описание

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	define('DATALIFEENGINE', true);
	define('ROOT_DIR', substr(dirname(__FILE__), 0, -31));
	define('ENGINE_DIR', ROOT_DIR . '/engine');
	include_once ENGINE_DIR . '/classes/plugins.class.php';
	include_once ENGINE_DIR . '/data/config.php';
	include_once ENGINE_DIR . '/classes/mysql.php';
	include_once ENGINE_DIR . '/data/dbconfig.php';
	include_once ENGINE_DIR . '/lapsedev/store/payments/payments.php';

	$pg_result = $_POST['pg_result'];
	$pg_order_id = $_POST['pg_order_id'];
	$pg_amount = $_POST['pg_amount'];
	$pg_description = $_POST['pg_description'];
	$pg_currency = $_POST['pg_currency'];
	$pg_sig = $_POST['pg_sig'];

	if ($pg_result == 1) {
		updatestatus($db, $pg_order_id);
		file_put_contents('freedom-log.txt', date('Y-m-d H:i:s') . " - Yes!Order: $pg_order_id \n", FILE_APPEND);
	} else {
		file_put_contents('freedom-log.txt', date('Y-m-d H:i:s') . " - Error!Order: $pg_order_id \n", FILE_APPEND);
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['order_id'])) {
	$signatureString = "payment.php";
	$params = [
		'pg_order_id' => $order_id,
		'pg_merchant_id'=> $merchant_id,
		'pg_amount' => $total,
		'pg_description' => $desc,
		'pg_salt' => $salt,
		'pg_currency' => $currency,
		'pg_request_method' => 'POST'
	];
	ksort($params);
	foreach ($params as $key => $value) {
		$signatureString .= ";$value";
	}
	$signatureString .= ";$secret_key";
	$sign = md5($signatureString);

    echo <<<html
	<form id="paymentForm" method="post" action="https://api.freedompay.money/payment.php">
        <input type="hidden" name="pg_order_id" value="$order_id">
        <input type="hidden" name="pg_merchant_id" value="$merchant_id">
        <input type="hidden" name="pg_amount" value="$total">
        <input type="hidden" name="pg_description" value="$desc">
        <input type="hidden" name="pg_salt" value="$salt">
        <input type="hidden" name="pg_currency" value="$currency">
        <input type="hidden" name="pg_sig" value="$sign">
        <input type="hidden" name="pg_request_method" value="POST">
        <button type="submit">Оплатить</button>
    </form>
		

	<script>
    window.onload = function() {
        document.getElementById('paymentForm').submit();
    };
	</script>
html;
}
?>