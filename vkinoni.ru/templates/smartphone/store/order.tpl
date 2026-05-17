<h1>Оформление заказа</h1>
<form action="" class="store-bask" method="POST" autocomplete="off">
	<div class="store-bask_detal">
        <div class="e-field">
            <label>Номер телефона</label>
            <input type="text" name="tel" placeholder="Номер телефон" value=""/>
        </div>
        <div class="e-field">
            <label>Email</label>
            <input type="text" name="email" placeholder="Ваш email" value="{email}"/>
        </div>
        <div class="e-field">
            <label>Telegram</label>
            <input type="text" name="fields[telegram][value]" placeholder="Ваш telegram">
            <input type="hidden" name="fields[telegram][label]" value="Telegram">
        </div>
        <div class="e-field">
            <label>Whatsapp</label>
            <input type="text" name="fields[whatsapp][value]" placeholder="Ваш Whatsapp">
            <input type="hidden" name="fields[whatsapp][label]" value="Whatsapp">
        </div>
        <div class="e-field">
            <label>Комментарий</label>
        	<textarea name="comment" rows="5" autocomplete="off"></textarea>
        </div>
        
        <div class="payment">
            <b>Способы оплаты</b>
            <div>{payment}</div>
        </div>
        
        [deliv]
        <div class="delivery">
            <b>Способ получения</b>
            <div><span id="store_deliveryt"></span><span id="store_deliverya"></span></div>
            <a href="#modal-deliv" name="modal" class="e-btn">Указать адрес доставки</a>
        </div>
        [/deliv]
    </div>
    <div class="store-bask_buy">
        <b>Ваш заказ</b>
        <div id="cart_lists" class="store-modal_lists"></div>
        <div class="store-bask_bonus">
            <div>
                <b>Потратить бонусы</b>
                <span>Накоплено: <span id="bonus_user">{bonus-user}</span></span>
            </div>
            <input type="checkbox" id="bonus" name="bonus">
        </div>
        <div class="store-bask_promo promo">
            <input type="text" name="promocode" id="promocode" placeholder="Введите промо-код">
            <a id="#applyPromo">Применить</a>
        </div>
        <div class="store-bask_sums">
            <div id="cart_bonusb" style="display: none;"><span>Бонусов:</span><span><span id="cart_bonus"></span> использовано</span></div>
            <div id="cart_promob" style="display: none;"><span>Скидка от промо-кода:</span><span><span id="cart_promo"></span>%</span></div>
            <div id="cart_devpriceb" style="display: none;"><span>Доставка:</span><span><span id="cart_devprice"></span></span> ₸</div>
            <div><span>Сумма:</span><span id="cart_sum"></span> ₸</div>
            <div><span>Итого:</span><span id="cart_sumof"></span> ₸</div>
        </div>
        <input type="hidden" id="store_cart" name="cart">
        <input type="hidden" id="store_address" name="address">
        <input type="hidden" id="store_devtype" name="devtype">
        <input type="hidden" name="action" value="order">
        <button name="submit" type="submit">Оплатить</button>
    </div>
</form>