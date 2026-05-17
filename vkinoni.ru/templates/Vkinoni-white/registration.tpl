<div class="dle-form">
    <h1>[registration]Регистрация[/registration][validation]Продолжение регистрации[/validation]</h1>
    [registration]
    <p>Регистрация на нашем сайте позволит Вам быть его полноценным участником.</p>
    [/registration]
    [validation]
    <p>Ваш аккаунт был зарегистрирован на нашем сайте,
    однако информация о Вас является неполной, поэтому ОБЯЗАТЕЛЬНО заполните дополнительные поля в Вашем профиле.<br>
    </p>
    [/validation]<br>
    
    [registration]
    <div class="dle-form_flexno">
        <label>Логин</label>
        <input type="text" name="name" id="name" placeholder="Логин" required>
    </div>
    
    <div class="dle-form_flexno">
        <label>Пароль</label>
        <input type="password" name="password1" id="password1" placeholder="Пароль" required>
    </div>
    
    <div class="dle-form_flexno">
        <label>Повторите пароль</label>
        <input type="password" name="password2" id="password2" placeholder="Повторите пароль" required>
    </div>
    
    <div class="dle-form_flexno">
        <label>E-mail</label>
        <input type="email" name="email" id="email" placeholder="E-mail" required>
    </div>
    
    [question]
    <div class="dle-form_flex">
        <label id="dle-question" for="question_answer">{question}</label>
        <input placeholder="Введите ответ" type="text" name="question_answer" id="question_answer" required>
    </div>
    [/question] 
    [sec_code]
    <div class="dle-form_flex">
        {reg_code}
        <div class="dle-form_protec">
            <label for="sec_code">Введите код с картинки:</label>
            <input placeholder="Повторите код" title="Введите код указанный на картинке" type="text" name="sec_code" id="sec_code" required>
        </div>
    </div>
    [/sec_code]
    [recaptcha]
    <div class="dle-form_flex">
        <label for="">Защита от спама</label>
        {recaptcha}
    </div>
    [/recaptcha]
    [/registration]
    
    [validation]
    <div class="e-float">
        <input type="text" id="fullname" name="fullname">
        <label>Ваше имя</label>
    </div>
    
    <div class="e-float">
        <textarea id="info" name="info" rows="5"></textarea>
        <label>О себе</label>
    </div>
    
    <div class="dle-form_flexno">
        <label for="image">Загрузите аватар</label>
        <input type="file" name="image" id="image" class="wide">
    </div>

    <div class="dle-form_flexno">
        <table class="xfields">{xfields}</table>
    </div>
    [/validation]
    
    <button name="submit" type="submit">Зарегистрироваться</button>
</div>