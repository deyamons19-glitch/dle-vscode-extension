[group=5]
<a href="#modal-login" name="modal">Войти</a>
<div id="modal-login" class="modal modal-login e-none">
    <form action="" method="post">
        <i class="modal-close fa-regular fa-xmark"></i>
        <div class="modal-login_bg e-cover e-desktop"><img src="{THEME}/images/header.jpg"/></div>
        <div class="modal-login_content">
            <h2>Вход в аккаунт</h2>
            <div class="e-float" data-clue="{THEME}/images/clue/clue-textemail.mp4">
                <input type="text" name="login_name" placeholder="{login-method}" required/>
                <label>{login-method}</label>
            </div>
            <div class="e-float" data-clue="{THEME}/images/clue/clue-textparol.mp4">
                <a href="{lostpassword-link}">Забыли пароль?</a>
                <input type="password" name="login_password" id="login_password" placeholder="Пароль" required/>
                <label>Пароль</label>
            </div>
            <div class="modal-login_btn">
                <button onclick="submit();" type="submit">Войти</button>
                <a class="e-btn" data-clue="{THEME}/images/clue/clue-peg.mp4" href="{registration-link}">Регистрация</a>
            </div>
            <div class="modal-login_soc" data-clue="{THEME}/images/clue/clue-loginsoc.mp4">
                <span>Войти с помощью</span>
                <div>
                    [google]<a href="{google_url}"><img src="{THEME}/dleimages/soc/google.svg"/></a>[/google]
                    [yandex]<a href="{yandex_url}"><img src="{THEME}/dleimages/soc/yandex.svg"/></a>[/yandex]
                </div>
            </div>
            <input name="login" type="hidden" id="login" value="submit">
        </div>
    </form>
</div>
[/group]

[not-group=5]
<div class="header-user">
    <a><i class="fa-light fa-user"></i></a>
    <div>
        <a href="{profile-link}" class="header-user_top">
            <img src="{foto}" alt="{login}"/>
            <div><b>{login}</b><span>Перейти в профиль</span>
            </div>
        </a>
        {*<div class="header-user_balance">
            <span>{include file="engine/modules/billing/widgets/balance.php"} ₸</span>
            <span>Накоплено <b style="color: green;">бонусов</b></span>
        </div>*}
        [admin-link]<a href="{admin-link}"><i class="fa-regular fa-screwdriver-wrench"></i>Админпанель</a>[/admin-link]
        {*<a href="/pm/"><i class="fa-regular fa-comments-question-check"></i>Тех. поддержка</a>*}
        <a href="{logout-link}"><i class="fa-regular fa-arrow-right-from-bracket"></i>Выйти</a>
    </div>
</div>
[/not-group]