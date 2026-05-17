<div id="store-basket" class="store-modal modal e-none">
    <div>
        <div class="store-modal_header">
            <i class="fa-regular fa-xmark"></i>
            <b>Корзина</b>
            <span id="cart_dels">Очистить</span>
        </div>
        <div id="cart_lists" class="store-modal_lists"> </div>
        <div class="store-modal_sums">
            <div id="cart_devpriceb" style="display: none;"><span>Доставка:</span><span><span id="cart_devprice"></span></span> ₸</div>
            <div><span>Сумма:</span><span id="cart_sum"></span> ₸</div>
            <div><span>Итого:</span><span id="cart_sumof"></span> ₸</div>
        </div>
        <a href="/?do=cart">Заказать</a> 
    </div>
</div>

<div id="store-basketadd" class="storeadd-modal modal e-none">
  <div>
    <i class="fa-regular fa-xmark"></i>
    <img src="{THEME}/store/check.svg">
    <div class="storeadd-modal_title">Вы добавили товар в корзину</div>
    <div class="storeadd-modal_link">
      <a href="/?do=cart">Перейти в корзину</a> 
      <a class="modal-close">Продолжить покупки</a>
    </div>
  </div>
</div>

[check=1]
<div class="store-check">
	<img src="{THEME}/store/check.svg">
	<h2>Оплата успешно прошла</h2>
	<p>Спасибо за покупку</p>
	<a href="/" class="e-btn">На главную</a>
</div>
[/check=1]
[check=2]
<div class="store-check">
	<img src="{THEME}/store/checkno.svg">
	<h2>Ошибки при оплате</h2>
	<p>[not-text]Попробуйте снова через некоторое время[/not-text][text]{text}[/text]</p>
	<a href="/" class="e-btn">На главную</a>
</div>
[/check=2]
[check=3]
<div class="store-check">
	<img src="{THEME}/store/check.svg">
	<h2>Ваша заявка на оплату наличными успешно оставлена</h2>
	<p>В ближайшее время ваш платеж будет обработан. <br> Если у вас возникнут вопросы, пожалуйста, свяжитесь с нашей службой поддержки.</p>
	<a href="/" class="e-btn">На главную</a>
</div>
[/check=3]