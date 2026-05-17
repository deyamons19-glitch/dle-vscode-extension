<?php
$shop = 6009; // ID вашего магазина
$currency = 'RUB'; // Валюта
$desc = 'MoreTheme'; // Описание
$secret = '1a1dde08351c2a6878215106354948fa'; // Cекретный ключ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sign = md5($_POST['amount'] . '|' . $_POST['payment_id'] . '|' . $_POST['shop'] . '|' . $_POST['currency'] . '|' . $_POST['desc'] . '|' . $secret);
	
	if ($sign != $_POST['sign']) {
		die('Подпись не совпадает.');
	}
	
	// Если успешно запись в бд
	$order_id = $_POST['payment_id'];
    updatestatus($db, $order_id);
	
} else {
	$sign = md5("$total|$order_id|$shop|$currency|$desc|$secret");

    echo <<<html
    <form id="payok-form" action='https://payok.io/pay' method= 'POST'>
		<input type='hidden' name= 'amount' value= "$total">
		<input type='hidden' name= 'payment' value= "$order_id">
		<input type='hidden' name= 'shop' value= "$shop">
		<input type='hidden' name= 'currency' value= "$currency">
		<input type='hidden' name= 'desc' value= "$desc">
		<input type='hidden' name= 'email' value= '' >
		<input type='hidden' name= 'method' value= 'cd' >
		<input type='hidden' name= 'sign' value= "$sign">
		<input type='submit' value='Купить'>
	</form>
    <script>
        window.onload = function() {
            document.getElementById('payok-form').submit();
        };
    </script>
html;
}
?>