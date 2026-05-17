<div class="keep-big container section">
    <div class="keep-big_one">
        <div class="swiper-wrapper">
        	{custom category="1-90" template="shortstory-big" limit="20" order="reads"}
    	</div>
    </div>
    <div class="keep-big_two">
        <div class="swiper-wrapper">
        	{custom category="1-90" template="shortstory-big_two" limit="20" order="reads"}
    	</div>
        <div class="keep-items_nav">
            <i class="fa-regular fa-chevron-left"></i>
            <i class="fa-regular fa-chevron-right"></i>
        </div>
    </div>
</div>

{*<div class="keep-home container section">
    <div class="swiper-wrapper">
        {custom category="1-90" template="shortstory-home" limit="10" order="date"}
    </div>
    <div class="swiper-pagination"></div>
</div>*}

<div class="keep-items_slider container section">
    <div class="keep-items_head">
        <h2>Жанры</h2>
        <div class="keep-items_nav">
            <i class="fa-regular fa-chevron-left"></i>
            <i class="fa-regular fa-chevron-right"></i>
        </div>
    </div><br>
    <div class="swiper-wrapper">{include file="shortstory-cat.tpl"}</div>
</div>

<div class="keep-items section">
    <div class="keep-items_slider container">
        <div class="keep-items_head">
            <h2>Новости</h2>
            <div class="keep-items_nav">
        		<i class="fa-regular fa-chevron-left"></i>
    			<i class="fa-regular fa-chevron-right"></i>
    		</div>
        </div>
        <div class="swiper-wrapper">{custom category="91" template="shortstory" limit="10" order="date"}</div>
    </div>
</div>

<div class="keep-items section">
    <div class="keep-items_slider container">
        <div class="keep-items_head">
            <h2>Анонс</h2>
            <div class="keep-items_nav">
        		<i class="fa-regular fa-chevron-left"></i>
    			<i class="fa-regular fa-chevron-right"></i>
    		</div>
        </div>
        <div class="swiper-wrapper">{custom category="92" template="shortstory" limit="20" order="date"}</div>
    </div>
</div>

<div class="keep-items section">
    <div class="keep-items_slider container">
        <div class="keep-items_head">
            <h2>Сейчас смотрят</h2>
            <div class="keep-items_nav">
        		<i class="fa-regular fa-chevron-left"></i>
    			<i class="fa-regular fa-chevron-right"></i>
    		</div>
        </div>
        <div class="swiper-wrapper">{custom category="1-90" template="shortstory" limit="10" order="date"}</div>
    </div>
</div>

<div class="keep-best container section">
    <div class="keep-best_items">
        <h2>Добавленно в VKИНОНИ</h2>
        <div class="e-grid2">{custom category="1-90" template="shortstory-best" limit="12" navigation="yes" order="date"}</div>
    </div>
    <div class="keep-upd">
        <h2>Обновления сериалов</h2>
        <div class="keep-upd_items">{custom category="37-70,75-78,83-86,89" template="shortstory-upd" limit="20" order="date"}</div>
    </div>
</div>