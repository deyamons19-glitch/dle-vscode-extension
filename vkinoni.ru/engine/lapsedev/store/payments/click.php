<?php
$merchantID = '15680'; // ID магазина
$merchantUserID = '25004'; // ID Юзера
$serviceID = '25440'; // ID Сервиса
$secretKey = 'NKxroheDLsP'; // Секретный ключ
$returnURL = ''; // URL для возврата после оплаты


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clickTransID = $_POST['click_trans_id'];
    $serviceID = $_POST['service_id'];
    $clickPaydocID = $_POST['click_paydoc_id'];
    $merchantTransID = $_POST['merchant_trans_id'];
    $amount = $_POST['amount'];
    $action = $_POST['action'];
    $signTime = $_POST['sign_time'];
    $signString = $_POST['sign_string'];
	
	// Prepare
    if ($action == 0) { 
        $serverSignString = md5($clickTransID . $serviceID . $secretKey . $merchantTransID . $amount . $action . $signTime);

        if ($serverSignString === $signString) {
            $merchantPrepareID = $clickTransID; // Используем clickTransID как prepare ID
            echo json_encode([
                'click_trans_id' => $clickTransID,
                'merchant_trans_id' => $merchantTransID,
                'merchant_prepare_id' => $merchantPrepareID,
                'error' => 0,
                'error_note' => 'Success'
            ]);
        } else {
            echo json_encode([
                'click_trans_id' => $clickTransID,
                'merchant_trans_id' => $merchantTransID,
                'merchant_prepare_id' => null,
                'error' => -1,
                'error_note' => 'Invalid signature'
            ]);
        }
		
	// Complete
    } elseif ($action == 1) { 
        $merchantPrepareID = $_POST['merchant_prepare_id'];
        $serverSignString = md5($clickTransID . $serviceID . $secretKey . $merchantTransID . $merchantPrepareID . $amount . $action . $signTime);

        if ($serverSignString === $signString) {
            updateStatus($db, $merchantTransID);
            echo json_encode([
                'click_trans_id' => $clickTransID,
                'merchant_trans_id' => $merchantTransID,
                'merchant_confirm_id' => $clickTransID, // Используем clickTransID как confirm ID
                'error' => 0,
                'error_note' => 'Success'
            ]);
        } else {
            echo json_encode([
                'click_trans_id' => $clickTransID,
                'merchant_trans_id' => $merchantTransID,
                'merchant_confirm_id' => null,
                'error' => -1,
                'error_note' => 'Invalid signature'
            ]);
        }
    } else {
        echo json_encode([
            'error' => -1,
            'error_note' => 'Invalid action'
        ]);
    }
} else {
    echo <<<HTML
    <form id="click-pay-form" action="https://my.click.uz/services/pay" method="GET">
        <input type="hidden" name="amount" value="$total" />
        <input type="hidden" name="merchant_id" value="$merchantID"/>
        <input type="hidden" name="merchant_user_id" value="$merchantUserID"/>
        <input type="hidden" name="service_id" value="$serviceID"/>
        <input type="hidden" name="transaction_param" value="$order_id"/>
        <input type="hidden" name="return_url" value="$returnURL"/>
        <button type="submit" class="click_logo"><i></i>Оплатить через CLICK</button>
    </form>
    <script>
        window.onload = function() {
            document.getElementById('click-pay-form').submit();
        };
    </script>
HTML;
}
?>