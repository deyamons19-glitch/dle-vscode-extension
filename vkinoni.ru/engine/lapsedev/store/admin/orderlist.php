<?php
if ($_GET['p'] == 'order' && empty($_GET['id']) && !isset($_GET['add']) && !isset($_GET['invoice'])) {
	// Удаление заказов со статусом "Ожидание" если больше 30 мин
	if ($st_config["waiting_order"]) {
		$db->query("DELETE FROM " . PREFIX . "_st_order WHERE see = 0 AND (UNIX_TIMESTAMP(NOW()) - time) > 1800 AND payments != 'cash'");
	}
	
	// Статистика
	$result = $db->query("SELECT 
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 YEAR)) THEN 1 ELSE 0 END) AS purchases_last_year,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 YEAR)) THEN total ELSE 0 END) AS total_last_year,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 MONTH)) THEN 1 ELSE 0 END) AS purchases_last_month,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 MONTH)) THEN total ELSE 0 END) AS total_last_month,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 WEEK)) THEN 1 ELSE 0 END) AS purchases_last_week,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 1 WEEK)) THEN total ELSE 0 END) AS total_last_week,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(CURDATE()) THEN 1 ELSE 0 END) AS purchases_today,
        SUM(CASE WHEN time >= UNIX_TIMESTAMP(CURDATE()) THEN total ELSE 0 END) AS total_today
    FROM " . PREFIX . "_st_order WHERE see = 1;");
	$stat = $result->fetch_assoc();
	$stat['total_last_year'] = number_format($stat['total_last_year'], 0, ',', ' ');
	$stat['total_last_month'] = number_format($stat['total_last_month'], 0, ',', ' ');
	$stat['total_last_week'] = number_format($stat['total_last_week'], 0, ',', ' ');
	$stat['total_today'] = number_format($stat['total_today'], 0, ',', ' ');
	
	// Поиск по заказам
	if (isset($_GET['search'])) {
		$searchtext = $db->safesql($_GET['search']);
		$search = "SELECT o.* FROM " . PREFIX . "_st_order o LEFT JOIN " . PREFIX . "_users u ON o.user_id = u.user_id LEFT JOIN " . PREFIX . "_st_cart c ON o.id = c.oid WHERE u.name LIKE '%$searchtext%' OR u.email LIKE '%$searchtext%' OR c.title LIKE '%$searchtext%' OR o.id LIKE '%$searchtext%' GROUP BY o.id ORDER BY o.id DESC";
		$url = "?mod=store&p=order&search=$searchtext";
	} else {
		$search = "SELECT * FROM " . PREFIX . "_st_order ORDER BY id DESC";
		$url = "?mod=store&p=order";
	}
	
	// Пагинация
	$pag = pagination("st_order", "$search", $_GET['page'], "$url", $st_config["page"]);

    echo <<<html
        <div class="panel panel-default">
            <div class="panel-heading">
                {$lang['st_zakaz']}
                <div class="heading-elements" style="display: block;">
                    <div class="form-group has-feedback" style="width:250px;">
                        <input id="search_order" name="search" dir="auto" type="text" class="form-control" placeholder="{$lang['st_search1']}" value="$searchtext" 
                            onkeydown="if (event.key === 'Enter') window.location.href = '?mod=store&p=order&search=' + encodeURIComponent(this.value);">
                    </div>
                </div>
            </div>
            <div class="">
                <div class="col-md-3" style="display: flex;align-items: center;justify-content: space-between;background: linear-gradient(45deg, #748afd, #8054fa);color: #fff;padding: 20px;">
                    <b>{$lang['st_stat1']}</b>
                    <span class="label label-info">{$stat['purchases_last_year']}</span>
                    <span>{$stat['total_last_year']} {$st_config['currency']}</span>
                </div>
                <div class="col-md-3" style="display: flex;align-items: center;justify-content: space-between;background: linear-gradient(45deg, #4caa7c, #71e0cd);color: #fff;padding: 20px;">
                    <b>{$lang['st_stat2']}</b>
                    <span class="label label-info">{$stat['purchases_last_month']}</span>
                    <span>{$stat['total_last_month']} {$st_config['currency']}</span>
                </div>
                <div class="col-md-3" style="display: flex;align-items: center;justify-content: space-between;background: linear-gradient(45deg, #f2af4c, #e5c19e);color: #fff;padding: 20px;">
                    <b>{$lang['st_stat3']}</b>
                    <span class="label label-info">{$stat['purchases_last_week']}</span>
                    <span>{$stat['total_last_week']} {$st_config['currency']}</span>
                </div>
                <div class="col-md-3" style="display: flex;align-items: center;justify-content: space-between;background: linear-gradient(45deg, #eb5769, #fa54bc);color: #fff;padding: 20px;">
                    <b>{$lang['st_stat4']}</b>
                    <span class="label label-info">{$stat['purchases_today']}</span>
                    <span>{$stat['total_today']} {$st_config['currency']}</span>
                </div>
            </div>
            <form action="" enctype="multipart/form-data" method="post" class="table-responsive" id="order">
                <table class="table table-xs table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{$lang['st_login']}</th>
                            <th>{$lang['st_email']}</th>
							<th>{$lang['st_phone']}</th>
                            <th>{$lang['st_payment']}</th>
                            <th>{$lang['st_date']}</th>
                            <th>{$lang['st_total']}</th>
                            <th style="width: 40px"><input class="icheck" type="checkbox" value="" name="massact_list[]" onclick="checkAll(this);$.uniform.update();"></th>
                        </tr>
                    </thead>
                    <tbody>
html;

	// Перебираем результаты запроса
	while ($row = $pag['sql']->fetch_assoc()) {
		$user = $dle_api->take_user_by_id($row['user_id']);
		if ($row['user_id']) {
			$user = $dle_api->take_user_by_id($row['user_id']);
		} else {
			$user = [
				'name' => $lang['st_guest'],
				'email' => $row['email'],
				'fullname' => $lang['st_guest']
			];
		}
		
		$row['payments'] = ($row['payments'] == "cash") ? $lang['st_cash'] : $row['payments'];
		$status = orderstatus($row['see']);
		$date = date('d.m.Y H:i', $row['time']);

		echo <<<html
		<tr style="background: {$status['bg']}; border-left: 5px solid {$status['color']};">
			<td><a href="?mod=store&p=order&id={$row['id']}">№{$row['id']}</a></td>
			<td>{$user['name']}</td>
			<td>{$user['email']}</td>
			<td>{$row['phone']}</td>
			<td>{$row['payments']}</td>
			<td>{$date}</td>
			<td>{$row['total']} {$st_config['currency']}</td>
			<td style="width: 40px"><input name="massact_list[]" value="{$row['id']}" class="icheck" type="checkbox"></td>
		</tr>
html;
        }

        echo <<<html
        </tbody></table>
        <div class="panel-footer">
            <a href="?mod=$mod&p=order&invoice" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_invoice']}</a>
			<a href="?mod=logs&start_from=0&searchword=%5Bstore%5D" class="btn bg-brown btn-sm btn-raised position-left legitRipple">{$lang['st_logs']}</a>
            <a href="?mod=$mod&p=order&add" class="btn bg-slate-600 btn-sm btn-raised legitRipple">{$lang['st_ordadd']}</a>
            <a class="btn bg-danger btn-sm btn-raised legitRipple pull-right" onclick="DLEconfirm('{$lang['st_ord3']}', '{$lang['st_ord4']}', function () {document.getElementById('order').submit();});">{$lang['st_del1']}</a>
            <input type="hidden" name="action" value="deleteorder">
        </div>
        </form>
        </div>
        <style>
        #order tr:hover {
            background: #c5d0dc!important;
        }
        </style>
html;

	echo $pag['pag'];
}

// Вывод информации о конкретном заказе
if ($_GET['p'] === 'order' && !empty($_GET['id'])) {
    $orderId = intval($_GET['id']);
    $result = $db->query("SELECT * FROM " . PREFIX . "_st_order WHERE id = '$orderId'");
     
    if ($result) {
        $row = $result->fetch_assoc();
        $date = date('d.m.Y H:i', $row['time']);
		$date1 = date('Y-m-d H:i', $row['time']);
		
		$delivery = [];
		if ($row['delivery']) {
			$delivery = json_decode($row['delivery'], true);
		}
	
		$deliv = "";
		if ($delivery['address']) {
			$deliv = <<<html
				<div class="panel panel-default">
					<div class="panel-heading">{$lang['st_deliv']}</div>
					<div class="panel-body bg-info"><b>{$delivery['devaddress']}</b><i style="font-size: 12px;margin: 0 20px;" class="fa fa-chevron-right"></i><b>{$delivery['address']}, {$lang['st_entrance']} {$delivery['entrance']}, {$lang['st_floor']} {$delivery['floor']}, {$lang['st_apartment']} {$delivery['apartment']}</b></div>
					<div class="panel-body">{$lang['st_status1']}: 
						<span class="label bg-indigo-300">{$delivery['status']}</span><br><br>
						<button id="delivery-btn" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_status9']}</button>
						<br><br>{$lang['st_comm1']}: <b>{$delivery['comment']}</b>
						<br><br>Тип: <b>{$delivery['type1']}</b>
						<br><br>{$lang['st_office']}: <b>{$delivery['devaddress']}</b>
						<br><br>{$lang['st_office2']} <b>{$delivery['price']} {$st_config['currency']}</b>
					</div>	
				</div>
			html;
		}
		
        $row['payments'] = ($row['payments'] == "cash") ? $lang['st_cash'] : $row['payments'];	
		if ($row['user_id']) {
			$user = $dle_api->take_user_by_id($row['user_id']);
		} else {
			$user = [
				'name' => $lang['st_guest'],
				'email' => $row['email'],
				'fullname' => $lang['st_guest']
			];
		}
		
		$status = orderstatus($row['see']);
		
		// Товары
		$sql = $db->query("SELECT * FROM " . PREFIX . "_st_cart WHERE oid = '{$row['id']}'");
		$order = "";

		while ($product = $sql->fetch_assoc()) {
			if (is_array($product) && isset($product['bonus'])) {
				$bonus = $product['bonus'] !== '' ? floatval($product['bonus']) : 0;
				$totalBonus += $bonus;
			} else {
				$totalBonus = 0;
			}
			
			$goodstype = goodstype($product['type']);
			$pattern5 = '';
			$xday = 0;
			$expiry_status = '';
			$colors = ['bg-primary', 'bg-success', 'bg-warning'];
			foreach (explode('||', $product['pattern']) as $i => $entry) {
				$parts = array_map('trim', explode('|', $entry));
				if (count($parts) >= 2) {
					[$name, $value, $price] = array_pad($parts, 3, '');
					
					if ($name === $st_config['xday']) {
						$xday = (int)$value;
						$expiry_status = (time() <= ($expiry_date = $row['time'] + intval($xday) * 86400)) ? "<span style='opacity:.8'>{$lang['st_orddo']}: </span>" . date('d.m.Y H:i', $expiry_date) : $lang['st_ordpros'];
					}

					$priceText = ($price !== '' && $price > 0) ? " ({$price} {$st_config['currency']})" : '';
					$class = $colors[$i % count($colors)];
					$pattern5 .= "<span class='badge {$class}'><span style='opacity:.8'>{$name}:</span> {$value}{$priceText}</span> ";
				}
			}
			
			// Новости
			if ($product['type'] == 0) {
				$order .= <<<html
					<tr>
						<td style="display: flex;flex-wrap: wrap;align-items: center;grid-gap: 15px;">
							<img width="40" height="40" class="img-circle img-responsive" src="{$product['image']}"/>
							<div>
								<a href="/index.php?newsid={$product['pid']}">[{$product['pid']}] - </a><b>{$product['title']} - ({$product['quantity']} {$lang['st_ordst']})</b><br>
								$goodstype
							</div>
						</td>
						<td>
							$pattern5<br>
							<span class="badge bg-primary">{$product['price']} {$st_config['currency']}</span>
							<span class="badge bg-success">{$product['bonus']} б</span>
							<span class="badge bg-teal-800">$expiry_status</span>
						</td>
					</tr>
				html;   
			}
			
			// Категории
			if ($product['type'] == 1) {
				$cat = $db->super_query("SELECT alt_name, name  FROM " . PREFIX . "_category WHERE id = '{$product['pid']}'");

				$url = "/index.php?do=cat&category={$cat['alt_name']}";
				$order .= <<<html
					<tr>
						<td style="display: flex;flex-wrap: wrap;align-items: center;grid-gap: 15px;">
							<img width="40" height="40" class="img-circle img-responsive" src="{$product['image']}"/>
							<div>
								<a href="$url">[{$product['pid']}] - </a><b>{$cat['name']} - ({$product['quantity']} {$lang['st_ordst']})</b><br>
								$goodstype
							</div>
						</td>
						<td>
							$pattern5<br>
							<span class="badge bg-primary">{$product['price']} {$st_config['currency']}</span>
							<span class="badge bg-success">{$product['bonus']} б</span>
							<span class="badge bg-teal-800">$expiry_status</span>
						</td>
					</tr>
				html;
			}
			
			// Переход в группу
			if ($product['type'] == 2) {
				$order .= <<<html
					<tr>
						<td>
							<b>[{$product['pid']}] {$product['title']}</b><br>
							$goodstype
						</td>
						<td>
							$pattern5<br>
							<span class="badge bg-primary">{$product['price']} {$st_config['currency']}</span>
							<span class="badge bg-success">{$product['bonus']} б</span>
							<span class="badge bg-teal-800">$expiry_status</span>
						</td>
					</tr>
				html;  
			}
			
			// Счета
			if ($product['type'] == 3) {
				$order .= <<<html
					<tr>
						<td>
							<b>{$product['title']}</b><br>
							$goodstype
						</td>
						<td></td>
						<td>
							<span class="badge bg-primary">{$product['price']} {$st_config['currency']}</span>
							<span class="badge bg-success">{$product['bonus']} б</span>
						</td>
					</tr>
				html;   
			}
		}
		
		$dev_status = explode(', ', $st_config['delivery_status']);
		$dev_statuses = "";
		foreach ($dev_status as $status1) {
			$dev_statuses .= "<option value='$status1'>$status1</option>";
		}
		
		// Доп. поля
		$fields = '';
		if ($row['xfields']) {
			$entries = explode('||', $row['xfields']);
			foreach ($entries as $entry) {
				if (empty($entry)) continue;
				list($finame, $filabel, $fivalue) = explode('|', $entry);
				$fields .= "<div class='panel-body'>$filabel: <b>{$fivalue}</b></div>";
			}
		}
		
		$parts = explode('||', $row['promocode']);
		
		// Вывод информации о заказе
		echo <<<html
			<div class="row">
				<div class="col-md-5">
					<div class="panel panel-default">
						<div class="panel-heading">{$lang['st_infoord']} {$row['id']} <span style="margin-left: 10px;" class="label {$status['class']}">{$status['text']}</span></div>
						<div class="panel-body">
							{$lang['st_login']}: <a href="?mod=editusers&action=edituser&id={$user['user_id']}">{$user['name']}</a>
							<br><br>{$lang['st_email']}: <b>{$user['email']}</b></div>
						<div class="panel-body">{$lang['st_namesite']}: <b>{$user['fullname']}</b></div>
						$fields
						<div class="panel-body">
							{$lang['st_payment']}: <b>{$row['payments']}</b>
						</div>
						<div class="panel-body">{$lang['st_phone']}: <a href="tel:{$row['phone']}">{$row['phone']}</a></div>
						<div class="panel-body">{$lang['st_date']}: <b>{$date}</b></div>
						<div class="panel-body">{$lang['st_promocod']}: <b>{$parts[0]} {$parts[1]}%</b></div>
						<div class="panel-body">
							{$lang['st_bonusp']}: <b style="color: #4caf50;">{$totalBonus}</b><br>
							{$lang['st_bonusm']}: <b style="color: red;">{$row['bonus']}</b>
						</div>
						<div class="panel-body bg-success">{$lang['st_total']}: <b>{$row['total']} {$st_config['currency']}</b></div>
						<div class="panel-body">{$lang['st_comm']}: <b>{$row['comment']}</b></div>
					</div>
				</div>
				<div class="col-md-7">
					<div class="panel panel-default">
						<div class="panel-heading">{$lang['st_zakaz1']}</div>
						<table width="100%" class="table table-striped">
							<tbody>$order</tbody>
						</table>
						<div class="panel-footer">
							<button id="status-btn" class="btn {$status['class']} btn-sm btn-raised position-left legitRipple">{$lang['st_status10']}</button>
							<a href="/?do=cart&print={$row['id']}" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_print']}</a>
						</div>
					</div>
					$deliv
				</div>
			</div>

			<script>
			$('#status-btn').click(function(){
				$('body').append('<form id="status-modal" action="" method="post" title="{$lang['st_status1']}" style="display:none;"><p>{$lang['st_status']}: <span class="badge {$status['color']}">{$status['label']}</span></p><select name="new_status" class="form-control"><option>{$lang['st_ord30']}</option><option value="0">{$lang['st_status3']}</option><option value="1">{$lang['st_status4']}</option><option value="2">{$lang['st_status5']}</option></select><input type="hidden" name="action" value="status"><input type="hidden" name="order_id" value="{$row['id']}"></form>');
				$('#status-modal').dialog({
					autoOpen: true,
					width: 450,
					resizable: false,
					modal: true,
					buttons: {
						'{$lang['st_status10']}': function() {
							$(this).submit();
						},
					}
				});
			});

			$('#delivery-btn').click(function() {
				$('body').append(`
					<form id="delivery-modal" action="" method="post" title="{$lang['st_status1']}" style="display:none;">
						<div class="form-group">
							<label>{$lang['st_status1']}: <span class="badge bg-indigo-300">{$delivery['status']}</span></label>
							<select class="form-control" name="delivery_status">$dev_statuses</select>
						</div>
						<div class="form-group">
							<label>{$lang['st_office']}:</label>
							<select class="form-control" name="delivery_office" id="delivery-office-select"></select>
						</div>
						<div class="form-group">
							<label>{$lang['st_ord10']}:</label>
							<textarea name="delivery_comm" rows="4" class="form-control">{$delivery['comment']}</textarea>
						</div>
						<input type="hidden" name="action" value="dev_status">
						<input type="hidden" name="order_id" value="{$row['id']}">
					</form>
				`);
				$.ajax({
					url: '/index.php?controller=ajax&mod=store',
					type: 'POST',
					dataType: 'json',
					data: { action: 'offices' },
					success: function(offices) {
						let options = '<option value=""></option>';
						if (Array.isArray(offices)) {
							offices.forEach(function(office, index) {
								options += `<option value="\${office.city}, \${office.address}">\${office.city}, \${office.address}</option>`;
							});
						}
						$('#delivery-office-select').html(options);
					},
				});
				$('#delivery-modal').dialog({
					autoOpen: true,
					width: 450,
					resizable: false,
					modal: true,
					buttons: {
						'{$lang['st_status9']}': function() {
							$(this).submit();
						}
					}
				});
			});
			</script>
html;
    }
}

// Выставить счет
if ($_GET['p'] == 'order' && empty($_GET['id']) && isset($_GET['invoice'])) {
    echo <<<html
    <div class="panel panel-default form-horizontal">
        <div class="panel-heading">{$lang['st_inv1']}</div>
        <div class="panel-body">
            <div class="form-group">
                <label class="control-label col-md-2 col-sm-3">{$lang['st_inv2']}:</label>
                <div class="col-md-10 col-sm-9">
                    <input class="form-control width-350" type="text" dir="auto" id="productName">
                </div>
            </div>
            <div class="form-group">
                <label class="control-label col-md-2 col-sm-3">{$lang['st_price']}:</label>
                <div class="col-md-10 col-sm-9">
                    <input class="form-control width-350" type="text" dir="auto" id="productPrice">
                </div>
            </div>
        </div>
        <div class="panel-body">
            <label class="control-label col-sm-2">{$lang['st_inv3']}:</label>
            <div class="col-sm-10">
                <input type="text" dir="auto" class="form-control width-550 position-left" id="title">
                <a href="#" id="copyButton" class="btn bg-info-800 btn-sm btn-raised legitRipple">{$lang['st_copy1']}</a>
            </div>
        </div>  
    </div>
	
	<script>
	$(document).ready(function() {
		$('#productName, #productPrice').on('input', function() {
			var productName = $('#productName').val(), productPrice = $('#productPrice').val();
			if (productName && productPrice) {
				var encodedStr = btoa(unescape(encodeURIComponent(productName + '|' + productPrice))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
				$('#title').val(window.location.origin + '/?do=cart&add=' + encodedStr);
			}
		});
		$('#copyButton').click(function() {
			$('#title').select();
			document.execCommand('copy');
		});
	});
	</script>
html;
}

// Создание заказа
if ($_GET['p'] == 'order' && empty($_GET['id']) && isset($_GET['add'])) {
    if ($st_config["address"]) {
        $dev_status = explode(', ', $st_config['delivery_status']);
        $dev_statuses = "";
        foreach ($dev_status as $status1) {
            $dev_statuses .= "<option value='$status1'>$status1</option>";
        }

        $deliv = <<<html
		<div class="alert alert-success">
            <div class="form-group">
				<label class="control-label col-md-2 col-sm-3">{$lang['st_office1']}:</label>
				<div class="col-md-10 col-sm-9 row">
					<div class="col-md-4">
						<input class="form-control width-350" type="text" name="delivery_address" placeholder="{$lang['st_office1']}">
					</div>
					<div class="col-md-2">
						<input class="form-control" type="text" name="delivery_entrance" placeholder="{$lang['st_entrance']}">
					</div>
					<div class="col-md-2">
						<input class="form-control" type="text" name="delivery_floor" placeholder="{$lang['st_floor']}">
					</div>
					<div class="col-md-2">
						<input class="form-control" type="text" name="delivery_apartment" placeholder="{$lang['st_apartment']}">
					</div>
				</div>
			</div>
			<div class="form-group">
				<label class="control-label col-md-2 col-sm-3">{$lang['st_dvtip']}:</label>
				<div class="col-md-10 col-sm-9">
					<select class="uniform" name="delivery_type">
						<option value="0">{$lang['st_dvtip1']}</option>
						<option value="1">{$lang['st_dvtip2']}</option>
					</select>
				</div>
			</div>
            <div class="form-group">
                <label class="control-label col-md-2 col-sm-3">{$lang['st_office2']}:</label>
                <div class="col-md-10 col-sm-9">
                    <input class="form-control width-350" type="text" name="delivery_price">
                </div>
            </div>
            <div class="form-group">
                <label class="control-label col-md-2 col-sm-3">{$lang['st_status8']}</label>
                <div class="col-md-10 col-sm-9">
                    <select class='uniform' name='delivery_status'>$dev_statuses</select>
                </div>
            </div>
            <div class="form-group">
                <label class="control-label col-md-2 col-sm-3">{$lang['st_comm1']}</label>
                <div class="col-md-10 col-sm-9">
                    <textarea name="delivery_comm" rows="4" class="form-control width-350"></textarea>
                </div>
            </div>
		</div>
html;
    } else {
        $deliv = "";
    }
    echo <<<html
    <form id="orderForm" method="post" action="" autocomplete="off">
        <div class="panel panel-default form-horizontal">
            <div class="panel-heading">{$lang['st_ordadd']}</div>
            <div class="panel-body">
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_date']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input dir="auto" type="text" data-rel="calendar" class="form-control width-350" name="time" value"">
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_email']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input class="form-control width-350" type="text" name="email" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_name']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input class="form-control width-350" type="text" name="name">
                    </div>
                </div>
				<div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_phone']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input class="form-control width-350" type="text" name="phone">
                    </div>
                </div> 				
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_bonusm']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input class="form-control width-350" type="number" name="bonus" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_comm']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <input class="form-control width-350" type="text" name="comment">
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label col-md-2 col-sm-3">{$lang['st_status1']}:</label>
                    <div class="col-md-10 col-sm-9">
                        <select class="uniform" name="see">
                            <option value="0">{$lang['st_status3']}</option>
                            <option value="1">{$lang['st_status4']}</option>
                            <option value="2">{$lang['st_status5']}</option>
                        </select>
                    </div>
                </div>
                $deliv
                <div id="itemsContainer"></div>
                <button type="button" id="addItemButton" class="btn bg-slate-600 btn-sm btn-raised legitRipple">{$lang['st_cr2']}</button>
            </div>
            <div class="panel-footer">
                <button type="submit" class="btn bg-teal btn-sm btn-raised position-left legitRipple">{$lang['st_ordadd']}</button>
                <input type="hidden" name="action" value="orderadd">
            </div>
        </div>
    </form>

    <script>
        $(document).ready(function() {
            function initSearch(counter) {
                const searchInput = `#search-input-\${counter}`;
                const suggestionsBox = `#suggestions-\${counter}`;
                const idInput = `#id-input-\${counter}`;
                const categorySelect = `#category-select-\${counter}`;
                
                $(searchInput).on('input', function() {
                    const query = $(this).val();
                    if (query.length < 2) return $(suggestionsBox).hide();

                    $.post('/index.php?controller=ajax&mod=store', {
                        action: "ordertype_search", 
                        type: $(categorySelect).val(), 
                        query 
                    }, function(data) {
                        const suggestions = data.length 
                            ? data.map(item => `<li><a data-id="\${item.id}|\${item.pattern}|\${item.price}|\${item.prices}">\${item.name}</a></li>`).join('') 
                            : '<li><a>{$lang['st_none']}</a></li>';
                        $(suggestionsBox).html(suggestions).show();
                    }, 'json');
                });
                $(categorySelect).on('change', function() {
                    $(searchInput).val('');
                    $(idInput).val('');
                    $(`#pattern-\${itemCounter}`).val('');
                    $(`#price-\${itemCounter}`).val('');
                    $(suggestionsBox).hide();
                });
                $(suggestionsBox).on('click', 'a[data-id]', function() {
                    const dataId = $(this).data('id');
                    const [id, pattern, price, prices] = dataId.split('|');
                    $(idInput).val(id);
                    $(searchInput).val($(this).text()); 
                    $(`#pattern-\${itemCounter}`).val(pattern);
                    $(`#price-\${itemCounter}`).val(price);
                    $(`#prices-\${itemCounter}`).text(prices);
                    $(suggestionsBox).hide();
                });
                $(document).on('click', function(e) {
                    if (!$(e.target).closest(searchInput).length) {
                        $(suggestionsBox).hide();
                    }
                });
            }
        
            let itemCounter = 0;
            $('#addItemButton').click(function() {
                itemCounter++;
                $('#itemsContainer').append(`
                    <div class="alert alert-success" id="item-\${itemCounter}">
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_type']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <select id="category-select-\${itemCounter}" class="form-control width-350" name="goods[\${itemCounter}][type]" required>
                                    <option value="0">{$lang['st_news']}</option>
                                    <option value="1">{$lang['st_cats']}</option>
									<option value="2">{$lang['st_invoice']}</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_names']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350 search-input" type="text" name="goods[\${itemCounter}][title]" id="search-input-\${itemCounter}" placeholder="{$lang['st_names1']}">
                                <input class="form-control width-350" type="text" id="id-input-\${itemCounter}" name="goods[\${itemCounter}][id]" readonly>
                                <ul id="suggestions-\${itemCounter}" class="dropdown-menu text-left"></ul>
                                <div id="prices-\${itemCounter}" class="text-muted text-size-small"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_har']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350" type="text" id="pattern-\${itemCounter}" name="goods[\${itemCounter}][pattern]" placeholder="{$lang['st_har1']}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_img']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350" type="text" name="goods[\${itemCounter}][img]">
                            </div>
                        </div>
						<div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_ordst1']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350" type="text" id="quantity-\${itemCounter}" name="goods[\${itemCounter}][quantity]" placeholder="">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_price']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350" type="number" id="price-\${itemCounter}" name="goods[\${itemCounter}][price]" step="0.01" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-md-2 col-sm-3">{$lang['st_bonusm']}:</label>
                            <div class="col-md-10 col-sm-9">
                                <input class="form-control width-350" type="text" name="goods[\${itemCounter}][bonus]">
                            </div>
                        </div>
                        <br><button type="button" class="btn bg-danger btn-sm btn-raised legitRipple" onclick="$('#item-\${itemCounter}').remove()"><i class="fa fa-trash-o" aria-hidden="true"></i></button>
                    </div>
                `);
                initSearch(itemCounter);
            });	
        });
    </script>
html;
}
?>