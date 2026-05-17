<?php
$secret_word = ''; // Секретное слово
$merchant_secret = ''; // Секретное слово 2
$merchant_id = ''; // Номер магазина
$currency = 'RUB'; // Валюта

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;

	$sign = md5($merchant_id.':'.$_REQUEST['AMOUNT'].':'.$merchant_secret.':'.$_REQUEST['MERCHANT_ORDER_ID']);
    if ($sign == $_REQUEST['SIGN']) {
        $orderId = $data['MERCHANT_ORDER_ID'];
		updatestatus($db, $orderId);

        die('YES');
    } else {
        file_put_contents('freekassa_log.txt', date('Y-m-d H:i:s') . " - Payment not successful\n", FILE_APPEND);
        die('wrong sign');
    }
} else {
	$sign = md5($merchant_id.':'.$total.':'.$secret_word.':'.$currency.':'.$order_id);

    echo <<<html
    <form id="freekassa-form" method="GET" action="https://pay.freekassa.ru/">
        <input type="hidden" name="m" value="$merchant_id"/>
        <input type="hidden" name="oa" value="$total"/>
        <input type="hidden" name="o" value="$order_id"/>
        <input type="hidden" name="s" value="$sign"/>
        <input type="hidden" name="currency" value="$currency"/>
        <input type="hidden" name="i" value="1"/>
        <input type="hidden" name="lang" value="ru"/>
        <input type="submit" name="pay" value="Оплатить"/>
    </form>
    <script>
        window.onload = function() {
            document.getElementById('freekassa-form').submit();
        };
    </script>
html;
}
?>