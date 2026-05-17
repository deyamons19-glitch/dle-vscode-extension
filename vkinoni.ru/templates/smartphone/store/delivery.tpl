<div id="modal-deliv" class="store-deliv1 modal">
    <i class="fa-regular fa-xmark"></i>
    <div id="map" style="width:100%; height:100%;"><div id="center-marker"></div></div>
    <div class="store-deliv1_tabs">
        <span data-tab="devaddr" class="active">Доставка</span>
        <span data-tab="devfilial">Самовызов</span>
    </div>
    <form action="" method="post" id="devaddr" class="tab-content store-deliv1_content active" autocomplete="off">
    	<div class="store-deliv1_head">
            <b>Мои адреса</b>
            <span data-tab="devadd">Добавить новый адрес</span>
        </div>
        <div class="store-deliv1_list">
            [addr]
            <label>
                <input type="radio" name="filial" value="{addr-id}">
                <div>{addr-address} <i id="del" class="fa-regular fa-trash"></i><span>Подьезд: {addr-entrance}, Этаж: {addr-floor}, Квартира: {addr-apartment}</span></div>
            </label>
            [/addr]
        </div>
        <button type="submit">Заказать сюда</button>
	</form>
    <form action="" method="post" id="devadd" class="tab-content store-deliv1_content" autocomplete="off">
        <div class="store-deliv1_head">
            <b>Передвиньте метку или укажите ваш адрес</b>
            <span data-tab="devaddr">Отмена</span>
        </div>
        <div class="e-float">
            <input type="text" id="address" name="address" placeholder="Город, улица и дом" required />
            <label>Город, улица и дом</label>
        </div>
        <div class="e-float">
            <input type="text" name="entrance" placeholder="Подъезд"/>
            <label>Подъезд</label>
        </div>
        <div class="e-float">
            <input type="text" name="floor" placeholder="Этаж"/>
            <label>Этаж</label>
        </div>
        <div class="e-float">
            <input type="text" name="apartment" placeholder="Квартира"/>
            <label>Квартира</label>
        </div>
        <button type="submit">Заказать сюда</button>
    </form>
    <form action="" method="post" id="devfilial" class="tab-content store-deliv1_content" autocomplete="off">
        <div class="store-deliv1_head">
            <b>Выберите офис</b>
        </div>
        <div class="store-deliv1_list">
            [filial]
            <label>
                <input type="radio" name="filial" value="{filial-id}">
                <div>{filial-city}, {filial-addr} <span>{filial-phone}</span></div>
            </label>
            [/filial]
        </div>
        <button type="submit">Заказать сюда</button>
    </form>
</div>