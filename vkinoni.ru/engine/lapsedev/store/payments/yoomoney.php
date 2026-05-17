<?php
$notification_secret = '1GxEOSct1PALpgo6fMMNC4hK'; // Ваш секретный ключ
$paymentsid = '4100117052518026'; // Номер кошелька
$commission = 0.02; // Процент комиссии (2%)
$total1 = round($total * (1 + $commission), 2);
	
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    $hash_string = $data['notification_type'] . '&' . $data['operation_id'] . '&' . $data['amount'] . '&' . $data['currency'] . '&' . $data['datetime'] . '&' . $data['sender'] . '&' . $data['codepro'] . '&' . $notification_secret . '&' . $data['label'];
    $calculated_hash = sha1($hash_string);
    $received_hash = $data['sha1_hash'];
    
    if ($calculated_hash === $received_hash) {
        $orderId = $data['label'];
        updatestatus($db, $orderId);
		http_response_code(200);
    }
} else {
    echo <<<html
	<form id="yoomoney-form" method="POST" action="https://yoomoney.ru/quickpay/confirm">
		<input type="hidden" name="receiver" value="$paymentsid"/>
		<input type="hidden" name="label" value="$order_id"/>
		<input type="hidden" name="quickpay-form" value="button"/>
		<input type="hidden" name="sum" value="$total1" data-type="number"/>
		<label><input type="radio" name="paymentType" value="PC" checked/>ЮMoney</label>
		<label><input type="radio" name="paymentType" value="AC"/>Банковской картой</label>
		<input type="submit" value="Перевести"/>
	</form>
	<script>
    window.onload = function() {
        document.getElementById('yoomoney-form').submit();
    };
	</script>
html;
}
?>