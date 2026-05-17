<div class="keep-full1">
    <div class="keep-full1_bg e-cover">[xfvalue_posterbg]</div>
    <div class="keep-full1_content">
    	[xfvalue_posterlogo]
        <div class="keep-full1_meta">
			<span class="rating-color">KP : [xfvalue_rating_kp]</span><span class="rating-color">IMDB : [xfvalue_rating_imdb]</span>
            <span>[xfvalue_year]</span>
            <span>[xfvalue_genres]</span>
    	</div>
        <div class="keep-full1_subtitle e-clamp2">{short-story}</div>
        <div class="keep-full_link">
            <a href="#">Трейлер</a>
            [add-favorites]<i class="fa-regular fa-heart"></i>[/add-favorites]
            [del-favorites]<i class="fa-solid fa-heart"></i>[/del-favorites]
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
    	</div>
    	<ul>
        	<br><br>
        	<h2>Информация</h2>
            <li><span>Страна</span><span>[xfvalue_country]</span></li>
        	<li><span>Год выпуска</span><span>[xfvalue_year]</span></li>
        	<li><span>Жанр</span><span>[xfvalue_genres]</span></li>
        	<li><span>Рейтинг</span><span>[xfvalue_rating]</span></li>
        	<li><span>Режиссер</span><span>[xfvalue_directors]</span></li>
        	<li><span>Актеры</span><span>[xfvalue_actors]</span></li>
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
        <div class="swiper-wrapper">{custom category="1-100" template="shortstory" limit="10" order="date"}</div>
    </div>
</div>

<div class="section container">
    <div class="dle-comm" style="max-width: 600px;">
    	<h2>Отзывы ({comments-num})</h2>
    	{addcomments}<br><br>{comments}{navigation}
	</div>
</div>