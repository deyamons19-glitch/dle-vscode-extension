<div class="dle-use">
    <div class="dle-use_bg e-cover">
        <span>{status}</span>
        <img src="{THEME}/images/header.jpg"/>
    </div>
    <div class="dle-use_content e-flex">
        <div class="dle-use_avatar e-cover"><img src="{foto}"/></div>
        <div class="dle-use_title"><h2>{usertitle}</h2><span>{editmail}</span></div>
        [not-logged]
        <div class="dle-use_links e-flex">
    		<a href="#settings">Настройки</a>
		</div>
       [/not-logged]
    </div>   
</div>
<ul class="dle-use_info section">
    <li><span>Регистрация:</span> {registration}</li>
    <li><span>Заходил(а):</span> {lastdate}</li>
    [news-num]<li>{news}</li>[/news-num]
    [comm-num]<li>{comments}</li>[/comm-num]
</ul>

[not-logged]
<div id="settings" class="dle-use_setting">
    <h2>Общие настройки</h2>
    <div class="upload-avatar">
        <label class="e-btn" for="image">
            <input type="file" name="image" id="image">
            <i class="fa-regular fa-upload"></i>Загрузить аватар
        </label>
        <img src="" id="uploadedPhoto">
    	<i class="fa-regular fa-trash e-none"></i>
    </div>
    
    <div class="e-grid2">
        <div class="e-float">
        	<input type="text" name="fullname" value="{fullname}" placeholder="Ваше Имя"/>
        	<label>Ваше имя:</label>
    	</div>
        <div class="e-float">
        	<input type="text" name="email" value="{editmail}" placeholder="Ваш E-Mail: {editmail}" />
        	<label>Ваш E-Mail:</label>
    	</div>
        <div class="e-float">
        	<input type="text" name="land" value="{land}" placeholder="Место жительства" />
            <label>Место жительства:</label>
    	</div>
    	<div class="e-float">
        	{timezones}
    	</div>
    </div>
    <br><h2>Сменить пароль аккаунта</h2>
    <div class="e-grid3">
        <div class="e-float">
        	<input type="password" name="altpass" placeholder="Старый пароль" />
            <label>Старый пароль:</label>
    	</div>
    	<div class="e-float">
        	<input type="password" name="password1" placeholder="Новый пароль" />
            <label>Новый пароль:</label>
    	</div>
    	<div class="e-float">
        	<input type="password" name="password2" placeholder="Повторите Новый пароль" />
            <label>Повторите пароль:</label>
    	</div>
    </div>
    <br><h2>Дополнительные опции</h2>
    {xfields}
    <div class="dle-form_checkbox">
        <div class="checkbox">{hidemail}</div>
        <div class="checkbox"><input type="checkbox" id="subscribe" name="subscribe" value="1" /> <label for="subscribe">Отписаться от подписанных новостей</label></div>
        <div class="checkbox">{twofactor-auth}</div>
        <div class="checkbox">{comments-reply-subscribe}</div>
        <div class="checkbox">{unsubscribe}</div>
    </div>
    <br><br><button name="submit" type="submit">Отправить</button>
    <br><br><input name="submit" type="hidden" id="submit" value="submit"/>
</div>
[/not-logged]

<script>
document.addEventListener('DOMContentLoaded', function () {
    const uploadAvatar = document.querySelector('.upload-avatar');
    const fileInput = uploadAvatar.querySelector('input[type="file"]');
    const customFileInput = uploadAvatar.querySelector('label');
    const uploadedPhoto = uploadAvatar.querySelector('#uploadedPhoto');
    const removePhoto = uploadAvatar.querySelector('.fa-trash');
    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            uploadedPhoto.src = e.target.result;
            uploadedPhoto.style.display = 'block';
            removePhoto.style.display = 'inline-block';
        };
        reader.readAsDataURL(file);
    });
    removePhoto.addEventListener('click', () => {fileInput.value = '';uploadedPhoto.src = '';uploadedPhoto.style.display = 'none';removePhoto.style.display = 'none';});
});
</script>