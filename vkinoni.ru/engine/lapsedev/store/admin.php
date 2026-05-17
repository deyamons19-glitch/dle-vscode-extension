<?php
if (!defined('DATALIFEENGINE') or !defined('LOGGED_IN')) {
    header("HTTP/1.1 403 Forbidden");
    header('Location: ../../');
    die("Hacking attempt!");
}

include ('engine/api/api.class.php');

require_once dirname(__FILE__) . '/global.php';
require_once dirname(__FILE__) . '/config.php';

$module['version'] = '8.4'; // Версия модуля
$module += [
    'title' => "<h1 style='font-weight: bold;'>Store <span class='label label-info'>{$module['version']}</span></h1>",
    'info' => "<p>Модуль интернет магазина для DataLife Engine</p>
               <div class='text-muted text-size-small'>Возникли проблемы? Обратитесь в тех. поддержку: 
               <a href='https://moretheme.ru/'>MoreTheme</a></div>
			   <br><a href='https://moretheme.ru/update/35.html?ver={$module['version']}&site={$_SERVER['HTTP_HOST']}&ip={$_SERVER['REMOTE_ADDR']}&email={$member_id['email']}' class='btn bg-slate-600 btn-sm btn-raised legitRipple'><i class='fa fa-refresh position-left'></i> Проверить обновления</a>",
    'bar' => "<a href='?mod=$mod'>Store</a>"
];

// Главное меню
$nav_address = $st_config["address"] ? "<li><a href='?mod=store&p=city' class='tip legitRipple'><i class='fa fa-list-alt'></i> {$lang['st_rest']}</a></li>" : "";
$nav_cats = $st_config["cats"] ? "<li><a href='?mod=store&p=cats' class='tip legitRipple'><i class='fa fa-database'></i> {$lang['st_cat']}</a></li>" : "";

$navbar = <<<html
	<div class="navbar navbar-default navbar-component navbar-xs systemsettings">
		<ul class="nav navbar-nav visible-xs-block">
			<li class="full-width text-center"><a data-toggle="collapse" data-target="#navbar-filter" class="legitRipple"><i class="fa fa-bars"></i></a></li>
		</ul>
		<div class="navbar-collapse collapse" id="navbar-filter">
			<ul class="nav navbar-nav">
				<li><a href="?mod=store" class="tip legitRipple"><i class="fa fa-cog"></i> {$lang['st_sett']}</a></li>
				<li><a href="?mod=editnews&action=list&store" class="tip legitRipple"><i class="fa fa-list"></i> {$lang['st_tovar']}</a></li>
				<li><a href="?mod=store&p=order" class="tip legitRipple"><i class="fa fa-shopping-basket"></i> {$lang['st_zakaz']}</a></li>
				<li><a href="?mod=store&p=promo" class="tip legitRipple"><i class="fa fa-bar-chart"></i> {$lang['st_promo']}</a></li>
				$nav_cats
				$nav_address
				<li><a href="?mod=store&p=stats" class="tip legitRipple"><i class="fa fa-area-chart"></i> {$lang['st_stats']}</a></li>
			</ul>
		</div>
	</div>
html;

// Главная страница
if (empty($_GET['p']) && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_home']}</li>");
	echo $navbar;
	
	// Вывод групп для платного перехода
	$result = $db->query("SELECT * FROM " . PREFIX . "_usergroups");
	$groups_html = "";
	while ($group = $result->fetch_assoc()) {
		$groupId = $group['id'];
		$groupName = htmlspecialchars($group['group_name']);
		$periods = $st_config['groups'][$groupId] ?? '';
		$groups_html .= "
			<tr>
				<td class='col-xs-6 col-sm-6 col-md-7'>
					<h6 class='media-heading text-semibold'>[$groupId] {$groupName}</h6>
					<span class='text-muted text-size-small hidden-xs'>{$lang['st_group2']}</span>
				</td>
				<td class='col-xs-6 col-sm-6 col-md-5'>
					<input type='text' class='form-control' name='group_days[{$groupId}]' value='{$periods}' placeholder='дни:цена,дни:цена'>
				</td>
			</tr>
		";
	}
	
	$payments = "";
	$pays = array_diff(scandir('engine/lapsedev/store/payments/'), array('..', '.', 'payments.php'));
	$selectedPayments = isset($st_config["payments"]) ? explode(',', $st_config["payments"]) : [];
	foreach ($pays as $pay) {
		$pay_name = pathinfo($pay, PATHINFO_FILENAME);
		$cash = ($pay_name === "cash") ? "<b>({$lang['st_cash']})</b>" : "";
		$payments .= "<div class='checkbox'><label><input class='icheck' type='checkbox' name='payments[]' value='$pay_name'" . (in_array($pay_name, $selectedPayments) ? ' checked' : '') . ">$pay_name $cash</label></div>";
	}
	
	$ordercounts = $st_config["ordercounts"] ? 'checked' : '';
	$checkupd = $st_config["checkupd"] ? 'checked' : '';
	$cats = $st_config["cats"] ? 'checked' : '';
	$counts = $st_config["counts"] ? 'checked' : '';
	$address = $st_config["address"] ? 'checked' : '';
	$waitingorder = $st_config["waiting_order"] ? 'checked' : '';
	$emailnoti = $st_config["email-noti"] ? 'checked' : '';
	$telegramnoti = $st_config["telegram-noti"] ? 'checked' : '';

	echo <<<html
		<form method="post" action="" class="panel panel-default form-horizontal">
			<div class="panel-heading">
				<ul class="nav nav-tabs nav-tabs-solid">
					<li class="active"><a href="#home" data-toggle="tab">{$lang['st_sett1']}</a></li>
					<li class=""><a href="#groups" data-toggle="tab">{$lang['st_group1']}</a></li>
					<li class=""><a href="#delivery" data-toggle="tab">{$lang['st_deliv']}</a></li>
					<li class=""><a href="#noti" data-toggle="tab">{$lang['st_noti']}</a></li>
				</ul>
			</div>
			<div class="panel-tab-content tab-content form-horizontal table-responsive">
				<table width="100%" class="table table-striped tab-pane active" id="home">
					<tbody>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_cur']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_cur1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="currency" value="{$st_config['currency']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_page']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_page1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="page" value="{$st_config['page']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_price1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_price2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xprice" value="{$st_config['xprice']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_ids1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_ids2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xids" value="{$st_config['xids']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_ware1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_ware2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xware" value="{$st_config['xware']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_pattern1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_pattern2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xpattern" value="{$st_config['xpattern']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_pattern7']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_pattern8']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xday" value="{$st_config['xday']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_bonus1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_bonus2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="xbonus" value="{$st_config['xbonus']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_group3']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_group4']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="group" placeholder="ID:DAYS" value="{$st_config['group']}">
							</td>
						</tr>
						<tr class="success">
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_market']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_market1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="market" value="{$st_config['market']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_pay']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_pay1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">$payments</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_count']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_count1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="counts" $counts value="{$st_config['counts']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_wait1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_wait2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="waiting_order" $waitingorder value="{$st_config['waiting_order']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_ocount1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_ocount2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="ordercounts" $ordercounts value="{$st_config['ordercounts']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_cat']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_cat1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="cats" $cats value="{$st_config['cats']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
					</tbody>
				</table>
				<table width="100%" class="table table-striped tab-pane" id="groups">
					<tbody>$groups_html</tbody>
				</table>
				<table width="100%" class="table table-striped tab-pane" id="delivery">
					<tbody>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_adr1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_adr2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="address" $address value="{$st_config['address']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_adr9']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_adr10']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="delivery_status" value="{$st_config['delivery_status']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_delivfree']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_delivfree1']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="delivery_free" value="{$st_config['delivery_free']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_adr11']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_adr12']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="yandexapi" value="{$st_config['yandexapi']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_adr13']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_adr14']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="yandexapi2" value="{$st_config['yandexapi2']}">
							</td>
						</tr>
					</tbody>
				</table>
				<table width="100%" class="table table-striped tab-pane" id="noti">
					<tbody>
						$smartmod
						<tr class="success">
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti1']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti2']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="email-noti" $emailnoti value="{$st_config['email-noti']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti3']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti4']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="pm-subj" value="{$st_config['pm-subj']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti7']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti8']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="pm-login" value="{$st_config['pm-login']}">
							</td>
						</tr>
						<tr class="info">
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti9']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti10']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input class="switch" type="checkbox" name="telegram-noti" $telegramnoti value="{$st_config['telegram-noti']}" data-switchery="false" style="display: none;">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti11']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti12']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="telegram-token" value="{$st_config['telegram-token']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti13']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti14']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="telegram-id" value="{$st_config['telegram-id']}">
							</td>
						</tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_noti15']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_noti16']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="telegram-theme" value="{$st_config['telegram-theme']}">
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			
			<div class="panel-footer">
				<button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_save']}</button>
				<input type="hidden" name="action" value="setting">
			</div>
		</form>
html;
	clear_cache();
}

// Обработка сохранения настроек
if (isset($_POST['action']) && $_POST['action'] === 'setting') {
    clear_cache();
    clear_all_caches();
	
	$configFile = ROOT_DIR . '/engine/lapsedev/store/config.php';
	$st_config = [];
	$st_pay = [];

	if (file_exists($configFile)) {
		include $configFile;
	}
	
	$st_config["market"] = $_POST['market'];
    $st_config["cats"] = isset($_POST["cats"]);
    $st_config["xprice"] = $_POST['xprice'];
	$st_config["xware"] = $_POST['xware'];
    $st_config["xpattern"] = $_POST['xpattern'];
	$st_config["xday"] = $_POST['xday'];
    $st_config["xbonus"] = $_POST['xbonus'];
	$st_config["xids"] = $_POST['xids'];
    $st_config["bonus"] = $_POST['bonus'];
	$st_config["group"] = $_POST['group'];
    $st_config["currency"] = $_POST["currency"]; 
    $st_config["delivery"] = $_POST["delivery"] ?? '';
    $st_config["delivery_status"] = $_POST["delivery_status"] ?? '';
	$st_config["delivery_free"] = $_POST["delivery_free"] ?? '';
    $st_config["yandexapi"] = $_POST["yandexapi"] ?? '';
    $st_config["yandexapi2"] = $_POST["yandexapi2"] ?? '';
    $st_config["page"] = $_POST["page"] ?? '';
    $st_config["payments"] = isset($_POST['payments']) ? implode(',', $_POST['payments']) : '';
    $st_config["counts"] = isset($_POST["counts"]);
    $st_config["address"] = isset($_POST["address"]);
    $st_config["waiting_order"] = isset($_POST["waiting_order"]);
    $st_config["ordercounts"] = isset($_POST["ordercounts"]);
    $st_config["email-noti"] = isset($_POST["email-noti"]);
    $st_config["telegram-noti"] = isset($_POST["telegram-noti"]);
    $st_config["pm-subj"] = $_POST["pm-subj"] ?? '';
    $st_config["pm-login"] = $_POST["pm-login"] ?? '';
    $st_config["telegram-id"] = $_POST["telegram-id"] ?? '';
    $st_config["telegram-token"] = $_POST["telegram-token"] ?? '';
    $st_config["telegram-theme"] = $_POST["telegram-theme"] ?? '';
	
	if (isset($_POST['group_days']) && is_array($_POST['group_days'])) {
		$groupsConfig = [];
		foreach ($_POST['group_days'] as $groupId => $value) {
			$value = trim($value);
			if ($value !== '') {
				$groupsConfig[$groupId] = $value;
			}
		}
		$st_config['groups'] = $groupsConfig;
	} else {
		$st_config['groups'] = [];
	}

    file_put_contents($configFile, '<?php' . PHP_EOL
		. '$st_config = ' . var_export($st_config, true) . ';' . PHP_EOL
		. '$st_pay = ' . var_export($st_pay, true) . ';' . PHP_EOL
	);
    msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod");
    exit;
}

// Страница заказов
if (isset($_GET['p']) && $_GET['p'] == 'order' && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_zakaz']}</li>");
	echo $navbar;
	include "admin/orderlist.php";
}

// Обновление статуса
if (isset($_POST['action']) && $_POST['action'] === 'status') {
	$orderId = $_POST['order_id'];
	$newStatus = $_POST['new_status'];
	
	if ($newStatus == 1) {
		updatestatus($db, $orderId);
		$result = true;
	} else {
		$result = $db->query("UPDATE " . PREFIX . "_st_order SET see = '$newStatus' WHERE id = '$orderId'");
	}
	
	if ($result) {
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=order&id=$orderId");
		exit;
	} else {
		msg("error", $lang['st_error'], $lang['st_error1'], "?mod=$mod&p=order");
		exit;
	}
}
	
// Обновление статуса доставки, комментария и офиса
if (isset($_POST['action']) && $_POST['action'] === 'dev_status') {
    $orderId = intval($_POST['order_id']);
    $status = $_POST['delivery_status'];
    $comment = $_POST['delivery_comm'];
    $devAddress = $_POST['delivery_office'] ?? '';
    $row = $db->super_query("SELECT delivery FROM " . PREFIX . "_st_order WHERE id = '$orderId'");
    if ($row) {
        $delivery = json_decode($row['delivery'], true);
        $delivery['status'] = $status;
        $delivery['comment'] = $comment;
        if ($devAddress) {
            $delivery['devaddress'] = $devAddress;
        }
        $deliveryJson = $db->safesql(json_encode($delivery, JSON_UNESCAPED_UNICODE));
        $result = $db->query("UPDATE " . PREFIX . "_st_order SET delivery = '$deliveryJson' WHERE id = '$orderId'");
        if ($result) {
            msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=order&id=$orderId");
            exit;
        }
    }
}
	
// Редактор заказа
if (isset($_POST['action']) && $_POST['action'] === 'orderedit') {
	$orderId = intval($_POST['order_id']);
	$time = strtotime($_POST['time']);
	$phone = $_POST['phone'];
	$address = $_POST['address'];
	$delivery = $_POST['delivery'];
	$delivery_price = $_POST['delivery_price'];
	$bonus = $_POST['bonus'];
	$total = $_POST['total'];
	$comment = $_POST['comment'];
	$goodsArray = json_decode($_POST['goods'], true);
	foreach ($goodsArray as &$item) {
		if (isset($item['title'])) {
			$item['title'] = $db->safesql($item['title']);
		}
	}
	unset($item);
	$goodsJson = json_encode($goodsArray, JSON_UNESCAPED_UNICODE);
	$result = $db->query("UPDATE " . PREFIX . "_st_order SET time = '$time', phone = '$phone', address = '$address', delivery = '$delivery', delivery_price = '$delivery_price', bonus = '$bonus', total = '$total', comment = '$comment', goods = '$goodsJson' WHERE id = '$orderId'");

	if ($result) {
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=order&id=$orderId");
		exit;
	} else {
		msg("error", $lang['st_error'], $lang['st_error1'], "?mod=$mod&p=order");
		exit;
	}
}
	
// Удаление заказа
if (isset($_POST['action']) && $_POST['action'] === 'deleteorder') {
    if (empty($_POST["massact_list"])) {
        msg("error", $lang['st_error'], $lang['st_error1'], "?mod=store&p=order");
        exit();
    } else {
        $selectedOrders = $_POST["massact_list"];
        $ids = implode(",", array_map('intval', $selectedOrders));
        $db->query("DELETE FROM " . PREFIX . "_st_cart WHERE oid IN ($ids)");
        $db->query("DELETE FROM " . PREFIX . "_st_order WHERE id IN ($ids)");
        msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=order");
        exit();
    }
}
	
// Создание заказа
if (isset($_POST['action']) && $_POST['action'] === 'orderadd') {
    $time = strtotime($_POST['time']);
    $see = (int)$_POST['see'];
    $name = $db->safesql($_POST['name']);
	$phone = $db->safesql($_POST['phone']);
	
    $email1 = trim($_POST['email']);
	if (is_numeric($email1)) {
		$user = $dle_api->take_user_by_id($email1, 'email');
		$email = $user['email'];
		$user_id = $email1;
	} else {
		$email = $email1;
		$user = $dle_api->take_user_by_email($email, 'user_id');
		$user_id = $user['user_id'];
	}
	
	$devcity = trim(explode(',', $_POST['delivery_address'])[0]);
	$delivery = [
		"type"      => $_POST['delivery_type'],
		"city"      => $devcity,
		"address"   => $_POST['delivery_address'],
		"phone"     => "",
		"entrance"  => $_POST['delivery_entrance'],
		"floor"     => $_POST['delivery_floor'],
		"apartment" => $_POST['delivery_apartment'],
		"type1"     => "",
		"price"     => $_POST['delivery_price'],
		"status"    => "Подтвержден",
		"devaddress" => $_POST['delivery_office'],
		"comment"   => $_POST['delivery_comm']
	];
	$delivery1 = $db->safesql(json_encode($delivery, JSON_UNESCAPED_UNICODE));
	
    $bonus = floatval($_POST['bonus']);
    $comment = $db->safesql($_POST['comment']);
    
    $payments = 'cash';
    $promocode = '';
    $promosale = 0;
	
	$goods = isset($_POST['goods']) ? $_POST['goods'] : [];
	
	$total = 0;
	foreach ($goods as $item) {
		$quantity = !empty($item['quantity']) && (int)$item['quantity'] > 0 ? (int)$item['quantity'] : 1;
		$price = isset($item['price']) ? (float)$item['price'] : 0.0;
		$total += $price * $quantity;
	}

    $db->query("INSERT INTO " . PREFIX . "_st_order (user_id, email, phone, payments, promocode, delivery, bonus, total, time, see, comment) VALUES ('{$user_id}', '{$email}', '{$phone}', '{$payments}', '{$promocode}', '{$delivery1}', '{$bonus}', '{$total}', '{$time}', '{$see}', '{$comment}')");

    $order_id = $db->insert_id();

    if ($order_id && !empty($goods)) {
        foreach ($goods as $item) {
            $pid = (int)$item['id'];
			$title = $item['title'];
            $image = $db->safesql($item['img']);
            $type = (int)$item['type'];
            $pattern = $db->safesql($item['pattern']);
            $quantity = (int)$item['quantity'];
            $price = floatval($item['price']);
            $db->query("INSERT INTO " . PREFIX . "_st_cart (oid, pid, title, image, type, pattern, quantity, price) VALUES ('{$order_id}', '{$pid}', '{$title}', '{$image}', '{$type}', '{$pattern}', '{$quantity}', '{$price}')");
        }
    }

    if ($order_id) {
        msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=order");
    } else {
        msg("error", $lang['st_error'], $lang['st_error1']);
    }
}

// Cтраница промокодов
if (isset($_GET['p']) && $_GET['p'] == 'promo' && empty($_GET['id']) && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_promo']}</li>");
	echo $navbar;
	
    $result = $db->query("SELECT * FROM " . PREFIX . "_st_promo");
    if ($result->num_rows > 0) {
        $list = "";
        while ($row = $result->fetch_assoc()) {
            $date = date('d.m.Y H:i', $row['term']);
            $status = orderstatus($row['status']); 

			switch ($row['type']) {
				case 0:
					$type = $lang['st_news'];
					break;
				case 1:
					$type = $lang['st_cats'];
					break;
				case 2:
					$type = $lang['st_group'];
					break;
				case 3:
					$type = $lang['st_invoice'];
					break;
				default:
					$type = '';
					break;
			}		
        
            $list .= <<<html
                <tr style="background: {$status['bg']}; border-left: 5px solid {$status['color']};">
                    <td><div class="promocode label bg-white">{$row['code']}<i style="margin-left: 10px;" class="fa fa-copy"></i></div></td>
                    <td>{$row['ids']}</td>
					<td>$type</td>
                    <td>{$row['sale']}</td>
                    <td>{$date}</td>
                    <td>{$row['views']}</td>
                    <td>{$row['comment']}</td>
                    <td><a href="?mod=store&p=promo&id={$row['id']}"><i class="fa fa-pencil-square-o"></i></a></td>
                    <td style="width: 40px"><input name="massact_list[]" value="{$row['id']}" class="icheck" type="checkbox"></td>
                </tr>
html;
        }
    }
    
    echo <<<html
        <div class="panel panel-default">
            <div class="panel-heading">
                <ul class="nav nav-tabs nav-tabs-solid">
                    <li class="active"><a href="#main" data-toggle="tab" class="legitRipple">{$lang['st_promo']}</a></li>
                    <li><a href="#add" data-toggle="tab" class="legitRipple">{$lang['st_add']}</a></li>
                </ul>
            </div>
        
            <div class="panel-content">
                <div class="tab-content">
                    <div class="tab-pane active" id="main">
                        <form action="" enctype="multipart/form-data" method="post" class="table-responsive" id="order">
                            <table class="table table-striped table-xs table-hover">
                                <thead>
                                    <tr>
                                        <th>{$lang['st_promocod']}</th>
                                        <th>{$lang['st_promo3']}</th>
										<th>{$lang['st_promo9']}</th>
                                        <th>{$lang['st_sale1']}</th>
                                        <th>{$lang['st_promo11']}</th>
										<th>{$lang['st_promo17']}</th>
										<th>{$lang['st_comm']}</th>
										<th></th>
                                        <th style="width: 40px"><input class="icheck" type="checkbox" value="" name="massact_list[]" onclick="checkAll(this);$.uniform.update();"></th>
                                    </tr>
                                </thead>                            
                                <tbody>$list</tbody>
                            </table>
                            <div class="panel-footer">
                                <div class="pull-right"><button class="btn bg-danger btn-sm btn-raised legitRipple"><i class="fa fa-trash-o position-left"></i>{$lang['st_del']}</button></div>
                                <input type="hidden" name="action" value="deletepromo">
                            </div>
                        </form>
                    </div>
            
                    <div class="tab-pane" id="add">
                        <form method="post" action="?mod=store&p=promo&add" class="panel-default form-horizontal">
                            <table width="100%" class="table table-striped">
                                <tbody>
                                    <tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_promocod']}</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo12']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5">
                                            <input dir="auto" type="text" class="form-control" name="code" value="" autocomplete="off">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_promo3']}</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo4']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5 news-select">
                                            <input dir="auto" type="text" class="form-control" name="ids" value="{$row['ids']}">
                                        </td>
                                    </tr>
									<tr>
										<td class="col-xs-6 col-sm-6 col-md-7">
											<h6 class="media-heading text-semibold">{$lang['st_promo9']}</h6>
											<span class="text-muted text-size-small hidden-xs">{$lang['st_promo10']}</span>
										</td>
										<td class="col-xs-6 col-sm-6 col-md-5">
											<select class="uniform" name="type">
												<option value="0">{$lang['st_news']}</option>
												<option value="1">{$lang['st_cats']}</option>
												<option value="2">{$lang['st_group']}</option>
												<option value="3">{$lang['st_invoice']}</option>
											</select>
										</td>
									</tr>
                                    <tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_promo5']}</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo6']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5">
                                            <input dir="auto" type="text" data-rel="calendar" class="form-control" name="term" value="" autocomplete="off">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_sale1']}</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo7']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5">
                                            <input dir="auto" type="text" class="form-control" name="sale" value="" autocomplete="off">
                                        </td>
                                    </tr>
									<tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_promo17']}</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo18']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5">
                                            <input dir="auto" type="text" class="form-control" name="limit" value="" autocomplete="off">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="col-xs-6 col-sm-6 col-md-7">
                                            <h6 class="media-heading text-semibold">{$lang['st_comm']}:</h6>
                                            <span class="text-muted text-size-small hidden-xs">{$lang['st_promo8']}</span>
                                        </td>
                                        <td class="col-xs-6 col-sm-6 col-md-5">
                                            <input dir="auto" type="text" class="form-control" name="comment" value="" autocomplete="off">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="panel-footer">
                                <button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_save']}</button>
                                <input type="hidden" name="action" value="promoadd">
                            </div>
                        </form>
                    </div>
                    
                </div>
            </div>
        </div>    
        <script>
        $('body').on('click', '.promocode', function() {
            var label = $(this).closest('.label');
            var text = label.clone().children().remove().end().text().trim();
            navigator.clipboard.writeText(text).then(function() {
                label.removeClass('bg-white').addClass('bg-success');
                label.after('<div class="text-muted text-size-small hidden-xs">{$lang['st_copy']}</div>');
            });
        });
        </script>
html;
}

// Обработка добавление промокода
if (isset($_POST['action']) && $_POST['action'] === 'promoadd') {
	$code = $_POST['code'];
	$code = genPromo($code);
	$ids = $_POST['ids'];
	$type = $_POST['type'];
	$term = strtotime($_POST['term']);
	$sale = $_POST['sale'];
	$limit = $_POST['limit'];
	$comment = $_POST['comment'];

	$result = $db->query("INSERT INTO " . PREFIX . "_st_promo (code, ids, term, type, sale, views, comment, status) VALUES ('$code', '$ids', '$term', '$type', '$sale', '$limit', '$comment', 1)");

	if ($result) {
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=promo");
	} else {
		msg("error", $lang['st_error'], $lang['st_error1']);
	}	
}

// Редактирование промокода
if (isset($_GET['p']) && $_GET['p'] == 'promo' && isset($_GET['id']) && !empty($_GET['id']) && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_promo']}</li>");
	echo $navbar;
	
    $promoId = intval($_GET['id']);
    $result = $db->query("SELECT * FROM " . PREFIX . "_st_promo WHERE id = '{$promoId}'");

    if ($row = $result->fetch_assoc()) {
        $date = date('Y-m-d H:i', $row['term']);
		
		$type = "
			<option value='0'" . ($row['type'] == 0 ? ' selected' : '') . ">{$lang['st_news']}</option>
			<option value='1'" . ($row['type'] == 1 ? ' selected' : '') . ">{$lang['st_cats']}</option>
			<option value='2'" . ($row['type'] == 2 ? ' selected' : '') . ">{$lang['st_group']}</option>
			<option value='3'" . ($row['type'] == 3 ? ' selected' : '') . ">{$lang['st_invoice']}</option>
		";
        
        echo <<<html
        <div class="panel panel-default">
            <div class="panel-heading">{$lang['st_promo1']}: <b>{$row['code']}</b></div>
            <form method="post" action="">
                <table width="100%" class="table table-striped">
                    <tbody>
                        <tr>
                            <td class="col-xs-6 col-sm-6 col-md-7">
                                <h6 class="media-heading text-semibold">{$lang['st_promocod']}:</h6>
                                <span class="text-muted text-size-small hidden-xs">{$lang['st_promo2']}</span>
                            </td>
                            <td class="col-xs-6 col-sm-6 col-md-5">
                                <input dir="auto" type="text" class="form-control" name="code" value="{$row['code']}">
                            </td>
                        </tr>
                        <tr>
                            <td class="col-xs-6 col-sm-6 col-md-7">
                                <h6 class="media-heading text-semibold">{$lang['st_promo3']}:</h6>
                                <span class="text-muted text-size-small hidden-xs">{$lang['st_promo4']}</span>
                            </td>
                            <td class="col-xs-6 col-sm-6 col-md-5 news-select">
                                <input dir="auto" type="text" class="form-control" name="ids" value="{$row['ids']}">
                            </td>
                        </tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_promo9']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_promo10']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<select class="uniform" name="type">$type</select>
							</td>
						</tr>
                        <tr>
                            <td class="col-xs-6 col-sm-6 col-md-7">
                                <h6 class="media-heading text-semibold">{$lang['st_promo5']}:</h6>
                                <span class="text-muted text-size-small hidden-xs">{$lang['st_promo6']}</span>
                            </td>
                            <td class="col-xs-6 col-sm-6 col-md-5">
                                <input dir="auto" type="text" data-rel="calendar" class="form-control" name="term" value="{$date}">
                            </td>
                        </tr>
                        <tr>
                            <td class="col-xs-6 col-sm-6 col-md-7">
                                <h6 class="media-heading text-semibold">{$lang['st_sale1']}:</h6>
                                <span class="text-muted text-size-small hidden-xs">{$lang['st_promo7']}</span>
                            </td>
                            <td class="col-xs-6 col-sm-6 col-md-5">
                                <input dir="auto" type="text" class="form-control" name="sale" value="{$row['sale']}">
                            </td>
                        </tr>
						<tr>
							<td class="col-xs-6 col-sm-6 col-md-7">
								<h6 class="media-heading text-semibold">{$lang['st_promo17']}</h6>
								<span class="text-muted text-size-small hidden-xs">{$lang['st_promo18']}</span>
							</td>
							<td class="col-xs-6 col-sm-6 col-md-5">
								<input dir="auto" type="text" class="form-control" name="limit" value="{$row['views']}" autocomplete="off">
							</td>
						</tr>
                        <tr>
                            <td class="col-xs-6 col-sm-6 col-md-7">
                                <h6 class="media-heading text-semibold">{$lang['st_comm']}:</h6>
                                <span class="text-muted text-size-small hidden-xs">{$lang['st_promo8']}</span>
                            </td>
                            <td class="col-xs-6 col-sm-6 col-md-5">
                                <input dir="auto" type="text" class="form-control" name="comment" value="{$row['comment']}">
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="panel-footer">
                    <button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple"><i class="fa fa-floppy-o position-left"></i>{$lang['st_save']}</button>
                    <input type="hidden" name="action" value="promoedit">
                </div>
            </form>
        </div>
html;
    } else {
        header('Location: ?mod=store&p=promo');
        exit();
    }
}
	
// Обработка редактирование промокода
if (isset($_POST['action']) && $_POST['action'] === 'promoedit') {
	$promoId = intval($_REQUEST['id']);
	$code = $_POST['code'];
	$ids = $_POST['ids'];
	$type = $_POST['type'];
	$term = strtotime($_POST['term']);
	$sale = $_POST['sale'];
	$limit = $_POST['limit'];
	$comment = $_POST['comment'];

	$result = $db->query("UPDATE " . PREFIX . "_st_promo SET code = '$code', ids = '$ids', type = '$type', term = '$term', sale = '$sale', comment = '$comment', views = '$limit' WHERE id = $promoId");

	if ($result) {
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=promo");
	} else {
		msg("error", $lang['st_error'], $lang['st_error1']);
	}
}
	
// Обработка удаление промокода
if (isset($_POST['action']) && $_POST['action'] === 'deletepromo') {
	if (empty($_POST["massact_list"])) {
		msg("error", $lang['st_error'], $lang['st_error2'], "?mod=$mod&p=promo");
	exit();
	} else {
		$selectedOrders = $_POST["massact_list"];
		$ids = implode(",", array_map('intval', $selectedOrders));
		$db->query("DELETE FROM " . PREFIX . "_st_promo WHERE id IN ($ids)");

		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=promo");
		exit();
	}
}

// Страница списков филиалов
if (isset($_GET['p']) && $_GET['p'] == 'city') {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_rest']}</li>");
	echo $navbar;
	
	$filePath = "engine/lapsedev/store/admin/citylist.json";
	$cityList = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];
	
	
	// Удаление ресторана
	if (isset($_GET['del'])) {
		$index = (int)$_GET['del'];
		if ($index >= 0 && $index < count($cityList)) {
			unset($cityList[$index]);
			$cityList = array_values($cityList);
			file_put_contents($filePath, json_encode($cityList, JSON_UNESCAPED_UNICODE));
			header("Location: ?mod=$mod&p=city");
			exit();
		}
	}
	
	$list = "";
	foreach ($cityList as $index => $city) {
		$list .= <<<html
			<tr id="{$index}">
				<td>{$index}</td>
				<td>{$city['city']}</td>
				<td>{$city['address']}</td>
				<td>{$city['phone']}</td>
				<td>{$city['dev']}</td>
				<td>
					<a data-index="$index"><i class="fa fa-pencil-square-o"></i></a>
					<a href="?mod=store&p=city&del=$index" style="color: red;"><i class="fa fa-trash-o text-danger"></i></a>
				</td>
			</tr>
html;
    }
	
	echo <<<html
		<div class="panel panel-default">
			<div class="panel-heading">{$lang['st_rest']}</div>
			<div class="table-responsive">
				<table class="table table-xs table-hover" id="cityTable">
					<thead>
						<tr>
							<th>№</th>
							<th>{$lang['st_city']}</th>
							<th>{$lang['st_office']}</th>
							<th>{$lang['st_phone']}</th>
							<th>{$lang['st_adr3']}</th>
							<th></th>
						</tr>
					</thead>
					<tbody>$list</tbody>
				</table>
			</div>
			<div class="panel-footer">
				<button name="btn-new" id="btn-new" type="button" class="btn bg-teal btn-sm btn-raised legitRipple">
					<i class="fa fa-plus-circle position-left"></i>{$lang['st_add']}
				</button>
			</div>
		</div>
		
		<form id="modal-add" action="" method="post" title="{$lang['st_cat12']}" style="display:none;">
			<div class="form-group">
				<label>{$lang['st_city']}</label>
				<input type="text" class="form-control" name="newcity" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_office']}</label>
				<input type="text" class="form-control" name="newaddr" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_phone']}</label>
				<input type="text" class="form-control" name="newphone" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_office2']}</label>
				<br><span class="text-muted text-size-small hidden-xs">{$lang['st_adr4']}</span>
				<input type="text" class="form-control" name="newdev" required>
			</div>
			<input type="hidden" name="action" value="cityadd">
		</form>

		<form id="modal-edit" action="" method="post" title="{$lang['st_cat12']}" style="display:none;">
			<div class="form-group">
				<label>{$lang['st_city']}</label>
				<input type="text" class="form-control" id="editcity" name="editcity" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_office']}</label>
				<input type="text" class="form-control" id="editaddr" name="editaddr" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_phone']}</label>
				<input type="text" class="form-control" id="editphone" name="editphone" required>
			</div>
			<div class="form-group">
				<label>{$lang['st_office2']}</label>
				<br><span class="text-muted text-size-small hidden-xs">{$lang['st_adr4']}</span>
				<input type="text" class="form-control" id="editdev" name="editdev" required>
			</div>
			<input type="hidden" id="index" name="index">
			<input type="hidden" name="action" value="cityedit">
		</form>
		
		<script>
			$(function() {
				$('#btn-new').click(function(){
					$('#modal-add').dialog({
						autoOpen: true,
						width: 450,
						resizable: false,
						modal: true,
						buttons: {
							'{$lang['st_close']}': function() {
								$(this).dialog('close');
							},
							'{$lang['st_save']}': function() {
								$('#modal-add').submit();
								$(this).dialog('close');
							}
						}
					});
				});

				$('table').on('click', '[data-index]', function(e) {
					e.preventDefault();
					var id = $(this).data('index');
					var row = $(this).closest('tr');
					var city = row.find('td').eq(1).text();
					var addr = row.find('td').eq(2).text();		
					var phone = row.find('td').eq(3).text();
					var dev = row.find('td').eq(4).text();

					$('#editaddr').val(addr);
					$('#editcity').val(city);
					$('#editphone').val(phone);
					$('#editdev').val(dev);
					$('#index').val(id);

					$('#modal-edit').dialog({
						autoOpen: true,
						width: 450,
						resizable: false,
						modal: true,
						buttons: {
							'{$lang['st_close']}': function() {
								$(this).dialog('close');
							},
							'{$lang['st_save']}': function() {
								$(this).submit();
								$(this).dialog('close');
							}
						}
					});
				});
			});
		</script>
html;
}

// Обработка добавление филиала
if (isset($_POST['action']) && $_POST['action'] === 'cityadd') {
	$addr = $_POST['newaddr'];
	$city = $_POST['newcity'];
	$phone = $_POST['newphone'];
	$dev = $_POST['newdev'];
	
	$filePath = "engine/lapsedev/store/admin/citylist.json";
	$cityList = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

	$cityList[] = ['address' => $addr, 'city' => $city, 'phone' => $phone, 'dev' => $dev];
	file_put_contents($filePath, json_encode($cityList, JSON_UNESCAPED_UNICODE));
	header("Location: ?mod=$mod&p=city");
	exit();
}
	
// Обработка редактирование филиала
if (isset($_POST['action']) && $_POST['action'] === 'cityedit') {
	$index = (int)$_POST['index'];
	$addr = $_POST['editaddr'];
	$city = $_POST['editcity'];
	$phone = $_POST['editphone'];
	$dev = $_POST['editdev'];
	
	$filePath = "engine/lapsedev/store/admin/citylist.json";
	$cityList = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];
	
	$cityList[$index] = ['address' => $addr, 'city' => $city, 'phone' => $phone, 'dev' => $dev];
	file_put_contents($filePath, json_encode($cityList, JSON_UNESCAPED_UNICODE));
	header("Location: ?mod=$mod&p=city");
	exit();
}

// Платные категории
if (isset($_GET['p']) && $_GET['p'] === 'cats' && empty($_GET['edit']) && empty($_GET['del']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echoheader($module['title'] . $module['info'], $module['bar'] . "<li class='active'>{$lang['st_cat']}</li>");
    echo $navbar;

    $filePath = 'engine/lapsedev/store/admin/cats.json';
    $categories = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

    $queries = [
        'categories' => "SELECT id, name FROM " . PREFIX . "_category",
        'news' => "SELECT id, title FROM " . PREFIX . "_post",
        'groups' => "SELECT id, group_name FROM " . PREFIX . "_usergroups"
    ];

    $data = [];
    foreach ($queries as $key => $query) {
        $result = $db->query($query);
        $data[$key] = [];
        while ($row = $result->fetch_assoc()) {
            $data[$key][$row['id']] = $row[$key === 'categories' ? 'name' : ($key === 'news' ? 'title' : 'group_name')];
        }
    }

    $rows = '';
    foreach ($categories as $index => $cat) {
        $categoryName = $data['categories'][$cat['cat']] ?? '-';
        $newsTitles = implode(', ', array_map(fn($id) => $data['news'][$id] ?? '-', explode(',', $cat['news'])));
        $groupNames = implode(', ', array_map(fn($id) => $data['groups'][$id] ?? '-', explode(',', $cat['groups'])));

        $rows .= <<<html
            <tr>
                <td>{$cat['cat']}</td>
                <td>{$categoryName}</td>
                <td>{$cat['price']}</td>
                <td>{$newsTitles}</td>
                <td>{$groupNames}</td>
                <td>
                    <a href="?mod=$mod&p=cats&edit={$cat['cat']}"><i class="fa fa-pencil-square-o"></i></a>
					<a href="?mod=$mod&p=cats&del={$cat['cat']}" style="color: red;"><i class="fa fa-trash-o text-danger"></i></a>
                </td>
            </tr>
html;
    }

    echo <<<html
        <div class="panel panel-default">
            <div class="panel-heading">{$lang['st_cat2']}</div>
            <div class="table-responsive">
                <table class="table table-xs table-hover" id="cityTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{$lang['st_cat3']}</th>
                            <th>{$lang['st_price']}</th>
                            <th>{$lang['st_cat4']}</th>
                            <th>{$lang['st_cat5']}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>$rows</tbody>
                </table>
            </div>
            <div class="panel-footer">
                <a href="?mod=store&p=catsadd" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_add']}</a>
            </div>
        </div>
html;
}

// Удаление категории
if (isset($_GET['p']) && $_GET['p'] === 'cats' && isset($_GET['del']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
	$id = intval($_GET['del']);
	$filePath = 'engine/lapsedev/store/admin/cats.json';

	$categories = json_decode(file_get_contents($filePath), true);
	$updatedCategories = array_filter($categories, fn($cat) => $cat['cat'] != $id);
	if (count($updatedCategories) < count($categories)) {
		file_put_contents($filePath, json_encode($updatedCategories, JSON_PRETTY_PRINT));
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=cats");
	} else {
		msg("error", $lang['st_error'], $lang['st_error1'], "?mod=$mod&p=cats");
	}
}

// Добавление новой категории
if (isset($_GET['p']) && $_GET['p'] === 'catsadd' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_cat6']}</li>");
    echo $navbar;
    
    // Выбор категории
    $categoryOptions = '';
    $result = $db->query("SELECT id, name FROM " . PREFIX . "_category");
    while ($row = $result->fetch_assoc()) {
        $categoryOptions .= "<option value='{$row['id']}'>{$row['name']}</option>";
    }

    // Разрешенные группы
    $grouptap = explode(",", $row['groups']);
    $group = '';
    $sql1 = $db->query("SELECT id, group_name FROM " . PREFIX . "_usergroups");
    while ($row2 = $sql1->fetch_assoc()) {
        $group .= "<option value='{$row2['id']}'>{$row2['group_name']}</option>";
    }
    
    echo <<<html
        <form method="post" action="" class="form-horizontal" autocomplete="off">
            <div class="panel panel-default">
                <div class="panel-heading">{$lang['st_cat6']}</div>
                <div class="panel-body">
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat7']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="cat" id="category-select" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px">
                                <option value="">{$lang['st_cat8']}</option>
                                $categoryOptions
                            </select>
                        </div>
                    </div>    
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_price']}:<div class="text-muted text-size-small">{$lang['st_cat9']}<div>{$lang['st_cat10']}</div></div></label>
                        <div class="col-md-10 col-sm-9">
                            <input type="text" name="price" class="form-control width-400" value="">
                        </div>
                    </div>
                    <div class="form-group news-select">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat4']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="news[]" id="news-select" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px" multiple="multiple"></select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat5']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="groups[]" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px" multiple="multiple">
                                {$group}
                            </select>
                        </div>
                    </div>                
                </div>
                
                <div class="panel-footer">
                    <button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple"><i class="fa fa-floppy-o position-left"></i>{$lang['st_save']}</button>
                </div>
            </div>
            <input type="hidden" name="action" value="catsadd">
        </form>
		

        <script>
        $('#category-select').on('change', function() {
            var catId = $(this).val();
            $.ajax({
                url: '/index.php?controller=ajax&mod=store',
                type: 'POST',
                data: { action: "catsnews", id: catId},
                dataType: 'html',
                success: function(data) {
                    $('#news-select').html(data);
                    $('.uniform').selectpicker('refresh');
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.log("AJAX Error:", textStatus, errorThrown);
                }
            });
        });
        </script>
html;
}

// Редактирование категории
if (isset($_GET['p']) && $_GET['p'] === 'cats' && isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $categoryId = intval($_GET['edit']);
    
    echoheader($module['title'] . $module['info'], $module['bar'] . "<li class='active'>{$lang['st_cat11']}</li>");
    echo $navbar;

    $filePath = 'engine/lapsedev/store/admin/cats.json';
    $categories = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];
    $currentCategory = array_filter($categories, fn($cat) => $cat['cat'] == $categoryId);
    $currentCategory = reset($currentCategory); 

    $catQuery = "SELECT id, name FROM " . PREFIX . "_category";
    $catResult = $db->query($catQuery);
    $categoryOptions = '';
    while ($row = $catResult->fetch_assoc()) {
        $selected = $row['id'] == $currentCategory['cat'] ? 'selected' : '';
        $categoryOptions .= "<option value='{$row['id']}' $selected>{$row['name']}</option>";
    }

    $newsQuery = "SELECT id, title FROM " . PREFIX . "_post";
    $newsResult = $db->query($newsQuery);
    $newsOptions = '';
    $selectedNews = explode(',', $currentCategory['news']);
    while ($row = $newsResult->fetch_assoc()) {
        $selected = in_array($row['id'], $selectedNews) ? 'selected' : '';
        $newsOptions .= "<option value='{$row['id']}' $selected>{$row['title']}</option>";
    }

    $groupQuery = "SELECT id, group_name FROM " . PREFIX . "_usergroups";
    $groupResult = $db->query($groupQuery);
    $groupOptions = '';
    $selectedGroups = explode(',', $currentCategory['groups']);
    while ($row = $groupResult->fetch_assoc()) {
        $selected = in_array($row['id'], $selectedGroups) ? 'selected' : '';
        $groupOptions .= "<option value='{$row['id']}' $selected>{$row['group_name']}</option>";
    }

    echo <<<html
        <form method="post" action="" class="form-horizontal" autocomplete="off">
            <div class="panel panel-default">
                <div class="panel-heading">{$lang['st_cat11']}</div>
                <div class="panel-body">
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat7']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="cat" id="category-select" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px">
                                <option value="">{$lang['st_cat8']}</option>
                                $categoryOptions
                            </select>
                        </div>
                    </div>    
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_price']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <input type="text" name="price" class="form-control width-400" value="{$currentCategory['price']}">
                        </div>
                    </div>
                    <div class="form-group news-select">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat4']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="news[]" id="news-select" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px" multiple="multiple">{$newsOptions}</select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3">{$lang['st_cat5']}:</label>
                        <div class="col-md-10 col-sm-9">
                            <select name="groups[]" class="uniform" data-live-search="true" data-none-results-text="{$lang['st_none']}" data-width="400px" multiple="multiple">
                                {$groupOptions}
                            </select>
                        </div>
                    </div>                
                </div>
                
                <div class="panel-footer">
                    <button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple"><i class="fa fa-floppy-o position-left"></i>{$lang['st_save']}</button>
                </div>
            </div>
            <input type="hidden" name="action" value="catsedit">
            <input type="hidden" name="id" value="{$categoryId}">
        </form>

        <script>
        $('#category-select').on('change', function() {
            var catId = $(this).val();
            $.ajax({
                url: '/index.php?controller=ajax&mod=store',
                type: 'POST',
                data: { action: "catsnews", id: catId },
                dataType: 'html',
                success: function(data) {
                    $('#news-select').html(data);
                    $('.uniform').selectpicker('refresh');
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.log("AJAX Error:", textStatus, errorThrown);
                }
            });
        });
        </script>
html;
}

// Обработка добавления категории платной
if (isset($_POST['action']) && $_POST['action'] === 'catsadd') {
	$newData = [
		'cat' => $_POST['cat'] ?? '',
		'price' => $_POST['price'] ?? '',
		'news' => implode(',', $_POST['news'] ?? []),
		'groups' => implode(',', $_POST['groups'] ?? [])
	];
	
	$filePath = 'engine/lapsedev/store/admin/cats.json';
	$currentData = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];
	$currentData = is_array($currentData) ? $currentData : [];
	$currentData[] = $newData;
	
	if (file_put_contents($filePath, json_encode($currentData, JSON_PRETTY_PRINT)) !== false) {
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=cats");
	} else {
		msg("error", $lang['st_error'], $lang['st_error1'], "?mod=$mod&p=cats");
	}
}
	
// Обработка редактирование категории
if (isset($_POST['action']) && $_POST['action'] === 'catsedit') {
	$categoryId = intval($_POST['id']);
	$catId = intval($_POST['cat']);
	$price = $_POST['price'];
	$news = isset($_POST['news']) ? implode(',', $_POST['news']) : '';
	$groups = isset($_POST['groups']) ? implode(',', $_POST['groups']) : '';

	$filePath = 'engine/lapsedev/store/admin/cats.json';
	$categories = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

	$updated = false;
	foreach ($categories as &$category) {
		if ($category['cat'] == $categoryId) {
			$category['cat'] = $catId;
			$category['price'] = $price;
			$category['news'] = $news;
			$category['groups'] = $groups;
			$updated = true;
			break;
		}
	}

	if ($updated) {
		file_put_contents($filePath, json_encode($categories, JSON_PRETTY_PRINT));
		msg("success", $lang['st_success'], $lang['st_success1'], "?mod=$mod&p=cats");
	} else {
		msg("error", $lang['st_error'], $lang['st_error1'], "?mod=$mod&p=cats");
	}
}

// Документация
if (isset($_GET['p']) && $_GET['p'] == 'readme') {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_doc']}</li>");
	echo $navbar;
	include "admin/readme.php";
}

// Статистика
if (isset($_GET['p']) && $_GET['p'] == 'stats') {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>Статистика</li>");
	echo $navbar;
	echo "Скоро!";
}

// Домены
if (isset($_GET['p']) && $_GET['p'] == 'domain') {
	echoheader($module['title'] . $module['info'], $module['bar'] ."<li class='active'>{$lang['st_domen']}</li>");
	echo $navbar;
	include "admin/domain.php";
}
?>

<script>
$(function() {
    function toggleCheckboxes(isChecked) {
        $('#order .table tbody').find('input[type="checkbox"]').prop('checked', isChecked)
            .closest('tr').toggleClass('info', isChecked);
        $.uniform.update();
    }
    $('#order .table').on('change', 'th input[type=checkbox]', function() {
        toggleCheckboxes(this.checked);
    });
    $('#order .table tbody').on('change', 'tr > td:last-child input[type=checkbox]', function() {
        $(this).closest('tr').toggleClass('info', this.checked);
    });
    window.checkAll = function(checkbox) {
        toggleCheckboxes(checkbox.checked);
    };
});
</script>