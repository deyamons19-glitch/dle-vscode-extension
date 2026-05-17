<div class="store-order">
    <h2>Мои заказы ({order-count})</h2>
    <ul class="store-order_items">
        [order]
        <li>
            <div class="store-order_head">
                <span>#{id}</span>
                <span>Заказ от {date}</span>
            </div>
            [list]
            <a href="/index.php?newsid={item-id}" class="store-order_item">
                <b>{item-title}</b>
                <span>{item-price} {currency}<span>({item-quantity} шт.)</span></span>
            </a>
            [/list]
            <div class="store-order_price">{price} {currency}</div>
            <div class="store-order_meta">
                <a href="/?do=cart&amp;print={id}">Чек об оплате</a>
                <div class="status">Статус оплаты <span>{status}</span></div>
            </div>
            <div class="store-order_comm">Шаблон доступен для скачивания на странице самого товара</div>
        </li>
        [/order]
    </ul>
</div><br><br>