<?php
$merchant_login = "demo"; // Идентификатор магазина
$password_1 = ""; // Пароль №1
$password_2 = ""; // Пароль №2
$description = "Интернет магазин"; // Описание
$currency = "RUB"; // Валюта
$shp_item = "1"; // Тип


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$out_summ = $_REQUEST["OutSum"];
	$inv_id = $_REQUEST["InvId"];
	$sign = $_REQUEST["SignatureValue"];
	
	$sign = strtoupper($sign);
	$my_crc = strtoupper(md5("$out_summ:$inv_id:$mrh_pass2:Shp_item=$shp_item"));

	// Проверка корректности подписи
	if ($my_crc !=$crc) {
		echo "bad sign\n";
		exit();
	}
	
	echo "OK$inv_id\n";
	
	// Если успешно запись в бд
	$order_id = $_REQUEST["InvId"];
    updatestatus($db, $order_id);
	
} else {
	$sign = md5("$merchant_login:$total:$order_id:$currency:$password_1:Shp_item=$shp_item");

    echo <<<html
	<form id="form" action="https://auth.robokassa.ru/Merchant/Index.aspx" method="POST">
        <input type="hidden" name="MerchantLogin" value="$merchant_login">
        <input type="hidden" name="OutSum" value="$total">
        <input type="hidden" name="InvId" value="$order_id">
        <input type="hidden" name="Description" value="$description">
        <input type="hidden" name="SignatureValue" value="$sign">
        <input type="hidden" name="OutSumCurrency" value="$currency">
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