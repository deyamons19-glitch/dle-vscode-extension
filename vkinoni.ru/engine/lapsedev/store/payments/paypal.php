<?php
$merchant_email = "erema061001@gmail.com"; // Ваш PayPal email
$paypal_key = "jeryin"; // Секретный ключ
$paypal_url = "https://ipnpb.paypal.com/cgi-bin/webscr";
	
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_post_data = file_get_contents('php://input');
    $raw_post_array = explode('&', $raw_post_data);
    $myPost = [];
    foreach ($raw_post_array as $keyval) {
        $keyval = explode('=', $keyval);
        if (count($keyval) == 2) {
            $myPost[$keyval[0]] = urldecode($keyval[1]);
        }
    }

    $req = 'cmd=_notify-validate';
    foreach ($myPost as $key => $value) {
        $value = urlencode($value);
        $req .= "&$key=$value";
    }

    $ch = curl_init($paypal_url);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Connection: Close']);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
	
    if (strcmp($res, "VERIFIED") == 0) {
		list($token, $order_id) = explode(':', $_POST['custom']);
		$token1 = md5($order_id . $_POST['mc_gross'] . "jeryin");
        if ($_POST['payment_status'] === 'Completed' && $token === $token1) {
			updatestatus($db, $order_id);
        }
    }

    exit;
} else {
	$token = md5($order_id . $total . $paypal_key);
    echo <<<HTML
    <form id="paypal-form" action="https://www.paypal.com/cgi-bin/webscr" method="post">
        <input type="hidden" name="cmd" value="_xclick">
        <input type="hidden" name="business" value="$merchant_email">
        <input type="hidden" name="item_name" value="Покупка товара">
        <input type="hidden" name="amount" value="$total">
        <input type="hidden" name="currency_code" value="RUB">
        <input type="hidden" name="return" value="https://moretheme.ru/?do=pay&result=1">
        <input type="hidden" name="cancel_return" value="https://moretheme.ru/?do=pay&result=2">
        <input type="hidden" name="custom" value="$token:$order_id">
        <input type="submit" value="Оплатить через PayPal">
    </form>
	<script>
    window.onload = function() {
        document.getElementById('paypal-form').submit();
    };
	</script>
HTML;
}
?>