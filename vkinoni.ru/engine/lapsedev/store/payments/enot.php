<?php
$MERCHANT_ID = ""; // ID Магазина
$SECRET_WORD  = ""; // Секретный ключ
$secret_word2 = 'enot_secret_word2'; // Секретный ключ 2
	
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$merchant = $_REQUEST['merchant'];
 
    $sign = md5($merchant.':'.$_REQUEST['amount'].':'.$secret_word2.':'.$_REQUEST['merchant_id']);
 
    if ($sign != $_REQUEST['sign_2']) {
        die('bad sign!');
    }
 
    echo "Good";
    $orderId = $_REQUEST['merchant_id'];
		
	// Запись в бд если успешно
    updatestatus($db, $orderId);
	
} else {
    $sign = md5($MERCHANT_ID.':'.$total.':'.$SECRET_WORD.':'.$order_id);
		 
    echo <<<html
    <form id="form" method="POST" action='https://enot.io/pay'>
        <input type="hidden" name="m" value="$MERCHANT_ID">
        <input type="hidden" name="oa" value="$total">
        <input type="hidden" name="o" value="$order_id">
        <input type="hidden" name="s" value="$sign">
        <input type="submit" value="Оплатить">
    </form>
	<script>
    window.onload = function() {
        document.getElementById('form').submit();
    };
	</script>
html;
}
?>