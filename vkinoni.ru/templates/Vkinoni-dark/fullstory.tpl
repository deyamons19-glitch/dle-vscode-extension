<div class="keep-full">
    <div class="keep-full_bg e-cover">
        <div data-vbg="[xfvalue_trailer]" data-vbg-mobile="true" data-vbg-start-at="5" data-vbg-mute-button="true" data-vbg-load-background="false"></div>
        [xfvalue_poster]
    </div>
    <div class="container">
        <div class="keep-full_left">
        	<div class="keep-full_poster">[xfvalue_poster][xfvalue_poster]</div>
    	</div>
    	<div class="keep-full_center">
        	<div class="keep-full_title">{title}</div>
            <div class="keep-full_meta">
            	<span class="rating-color">KP : [xfvalue_rating_kp]</span><span class="rating-color">IMDB : [xfvalue_rating_imdb]</span>
            	<span>[xfvalue_year]</span>
            	<span>[xfvalue_genres]</span>
    		</div>
        	<div class="keep-full_subtitle e-clamp2">{short-story}</div>
        	<div class="keep-full_link">
                [catlist=94]<a href="#" data-store='{"id": "{news-id}", "type": "0", "title": "{title}", "img": "[xfvalue_image_url_poster]", "price": "[xfvalue_price]", "origprice": "[xfvalue_price]", "pattern": ""}'>В корзину</a>[/catlist]
               [not-catlist=1-94] <a href="#" data-store='{"id": "{news-id}", "type": "0", "title": "{title}", "img": "[xfvalue_image_url_poster]", "price": "[xfvalue_price]", "origprice": "[xfvalue_price]", "pattern": ""}'>В корзину</a>[/not-catlist]
                <a data-src="[xfvalue_trailer]" data-highslide=""  data-type="iframe" data-preload="false"><i class="fa-regular fa-play"></i>Трейлер</a>
                <style>.fancybox__content {padding: 0 !important;}</style>
                [add-favorites]<i class="fa-regular fa-heart"></i>[/add-favorites]
            	[del-favorites]<i class="fa-solid fa-heart"></i>[/del-favorites]
            </div>
    	</div>
    </div>
</div>

<div class="keep-detal">
    <div class="container">
        <div>
        	<br><br>
        	<h2>Сюжет</h2>
        	<div class="keep-detal_text dle-text">{full-story}</div>
        	<br><br>
            <div class="keep-player">
                [catlist=1-90,93]
                
                <div class="keep-player_link">
                    [xfgiven_cvh]<span data-tab="video1" class="active">Смотреть онлайн</span>[/xfgiven_cvh]
                    [xfgiven_video_player]<span data-tab="video2">Смотреть</span>[/xfgiven_video_player]
                    [xfgiven_iframe_turbo]<span data-tab="video3">Плеер TB</span>[/xfgiven_iframe_turbo]
                    [xfgiven_iframe_videoseed]<span data-tab="video4">Плеер VD</span>[/xfgiven_iframe_videoseed]
                    [xfgiven_iframe_collaps]<span data-tab="video5">Плеер CL</span>[/xfgiven_iframe_collaps]
                    [xfgiven_iframe_url]<span data-tab="video6">Плеер AL</span>[/xfgiven_iframe_url]
                </div>
                [xfgiven_cvh]<div id="video1" class="keep-player_content tab-content active">
                {include file="pleicss.tpl"}
                  </div>[/xfgiven_cvh]
                [xfgiven_video_player]<div id="video2" class="keep-player_content tab-content ">
                <iframe width="853" height="480" src="[xfvalue_video_player]" frameborder="0" allow="*" allowfullscreen></iframe>
                </div>[/xfgiven_video_player]
                [xfgiven_iframe_turbo]<div id="video3" class="keep-player_content tab-content">
					<iframe width="853" height="480" src="[xfvalue_iframe_turbo]" frameborder="0" allowfullscreen></iframe>
				</div>[/xfgiven_iframe_turbo]
                [xfgiven_iframe_videoseed]<div id="video4" class="keep-player_content tab-content">
					<iframe width="853" height="480" src="[xfvalue_iframe_videoseed]" frameborder="0" allowfullscreen></iframe>
				</div>[/xfgiven_iframe_videoseed]
                [xfgiven_iframe_collaps]<div id="video5" class="keep-player_content tab-content">
					<iframe width="853" height="480" src="[xfvalue_iframe_collaps]" frameborder="0" allowfullscreen></iframe>
				</div>[/xfgiven_iframe_collaps]
				[xfgiven_iframe_url]<div id="video6" class="keep-player_content tab-content">
					<iframe width="853" height="480" src="[xfvalue_iframe_url]" frameborder="0" allowfullscreen></iframe>
				</div>[/xfgiven_iframe_url]
                [/catlist]
                <script src="https://yastatic.net/share2/share.js"></script>
<div class="ya-share2" data-curtain data-size="l" data-shape="round" data-color-scheme="blackwhite" data-limit="3" data-services="messenger,vkontakte,odnoklassniki,telegram,twitter,viber,whatsapp,moimir,skype,tumblr,evernote,linkedin,lj,blogger,delicious,digg,reddit,pocket,qzone,renren,sinaWeibo,surfingbird,tencentWeibo"></div>
            </div>
    	</div>
    	<ul>
        	<br><br>
        	<h2>Информация</h2>
            [xfgiven_title_en]<li><span>Оригинальное название</span><span>[xfvalue_title_en]</span></li>[/xfgiven_title_en]
            [xfgiven_title_alt]<li><span>Альтернативное название</span><span>[xfvalue_title_alt]</span></li>[/xfgiven_title_alt]
            [xfgiven_slogan]<li><span>Оригинальное название</span><span>[xfvalue_slogan]</span></li>[/xfgiven_slogan]
            <li><span>Возрастное ограничение</span><span>[xfvalue_age]</span></li>
            [xfgiven_time]<li><span>Продолжительность</span><span>[xfvalue_time]</span></li>[/xfgiven_time]
            <li><span>Страна</span><span>[xfvalue_countries]</span></li>
        	<li><span>Год выпуска</span><span>[xfvalue_year]</span></li>
        	<li><span>Жанр</span><span>[xfvalue_genres]</span></li>
        	<li><span>Рейтинг</span><span>KP : [xfvalue_rating_kp]  IMDB : [xfvalue_rating_imdb]</span></li>
        	<li><span>Режиссер</span><span>[xfvalue_directors]</span></li>
        	[xfgiven_actors]<li><span>Актеры</span><span>[xfvalue_actors]</span></li>[/xfgiven_actors]
            [xfgiven_producers]<li><span>Продюссеры</span><span>[xfvalue_producers]</span></li>[/xfgiven_producers]
            [xfgiven_mirovaja-premera]<li><span>Мировая премьера</span><span>[xfvalue_mirovaja-premera]</span></li>[/xfgiven_mirovaja-premera]
            [xfgiven_premera-v-rf]<li><span>Премьера в РФ</span><span>[xfvalue_premera-v-rf]</span></li>[/xfgiven_premera-v-rf]
        	<br><br>
    	</ul>
    </div>
</div>

<div class="keep-related section">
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

<div class="section container">
    <div class="dle-comm" style="max-width: 600px;">
    	<h2>Отзывы ({comments-num})</h2>
    	{addcomments}<br><br>{comments}{navigation}
	</div>
</div>