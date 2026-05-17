<header class="[available=main|showfull]active[/available]">
    <div class="container">
        <a href="/" class="header-logo">VKИНОНИ</a>
        
        <a class="catalog-btn"><i class="fa-solid fa-grid-2"></i><span>Жанры</span></a>
        <div class="catalog">
            <a href="/main/">Новости </a>
            <a href="/anonce/">Анонс</a>
            <a href="/film/">Фильмы</a>
            <a href="/season/">Сериалы</a>
            <a href="/tv_show/">TV ШОУ</a>
            <a href="/docfilm/">Документальные фильмы</a>
            <a href="/docseason/">Документальные сериалы</a>
            <a href="/multf/">Мультфильмы</a>
            <a href="/mults/">Мультсериалы</a>
            <a href="/anime/">Аниме</a>
            <a href="/xxxl/">Фильмы для взрослых 18+</a>
        </div>
        
        <div class="header-search">
            <i class="header-search_icon e-mobile fa-regular fa-magnifying-glass"></i>
            <form method="post" id="search">
            	<i class="fa-regular fa-magnifying-glass"></i>
            	<input type="hidden" name="do" value="search">
				<input type="hidden" name="subaction" value="search">
            	<input id="story" name="story" placeholder="Поиск по сайту...">
            	<i class="fas fa-microphone"></i>
            	<i class="fa-regular fa-xmark"></i> 
        	</form>
            <div class="header-search_top">
                <span>Входит в топ 10 за месяц</span>
                {custom category="1-90" template="fastsearchresult" limit="3" order="date"}
            </div>
        </div>
        
        <div class="header-fast">
            <a href="/" class="active"><i class="fa-light fa-house"></i><span>Главная</span></a>
            <a href="/main/"><i class="fa-light fa-bag-shopping"></i><span>Новости</span></a>
            <a href="/anonce/"><i class="fa-light fa-bag-shopping"></i><span>Анонс</span></a>
            <a href="/?do=feedback"><i class="fa-light fa-messages-question"></i><span>Помощь</span></a>
            <a href="/pravoobladateljam.html"><i class="fa-light fa-messages-question"></i><span>Правообладателям</span></a>
        </div>
        {login}
    </div>
</header>

<div class="header-fast">
    <a href="/"><i class="fa-light fa-house"></i><span>Главная</span></a>
    <a href="/main/"><i class="fa-light fa-face-awesome"></i><span>Новости</span></a>
    <a href="/anonce/"><i class="fa-light fa-sportsball"></i><span>Анонс</span></a>
    <a href="/?do=feedback"><i class="fa-light fa-messages-question"></i><span>Помощь</span></a>
    <a href="/pravoobladateljam.html"><i class="fa-light fa-messages-question"></i><span>Правообладателям</span></a>
</div>