<?php
$public = '';
$secret = '';
$currency = 'rub';
$paymentSystem = 'Card4';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $sign = $data['sign'] ?? null;
    $amount = $data['amount'] ?? null;
    $orderId = $data['orderId'] ?? null;

    $calculatedSign = md5($amount . $orderId . $secret);
    if ($sign && $calculatedSign === $sign) {
        updatestatus($db, $orderId);
        http_response_code(200);
        die('OK');
    } else {
        echo 'Ошибка: подпись не совпадает.';
    }
} else {
    $sign = md5($total . $currency . $order_id . $paymentSystem . $secret);
	echo <<<html
    <form id="paymentForm" action="https://merchant.betatransfer.io/api/payment?token=$public" method="POST">
		<input type="hidden" name="amount" value="$total">
		<input type="hidden" name="currency" value="$currency">
		<input type="hidden" name="orderId" value="$order_id">
		<input type="hidden" name="paymentSystem" value="$paymentSystem">
		<input type="hidden" name="sign" value="$sign">
		<input type="hidden" name="sign" value="$sign">
		<input type="hidden" name="sign" value="$sign">
	</form>
	<script>
		document.getElementById('paymentForm').submit();
	</script>
html;
}
