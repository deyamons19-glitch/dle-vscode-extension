<div class="dle-addnews">
    <h1>Добавить пост</h1>
    <div class="e-grid2">
        <div class="e-float">
            <input type="text" id="title" name="title" value="{title}" maxlength="150" placeholder="Заголовок" required />
            <label>Заголовок</label>
        </div>
        <select name="catlist[]" id="category" onchange="onCategoryChange(this)" required>
            <option value="1">Модули DataLife Engine</option>
            <option value="2">Premier Pro</option>
            <option value="3">After Effects</option>
            <option value="5">Статьи</option>
        </select>
    </div>

    <div class="dle-form_flexno">
        <label for="short_story">Краткое описание</label>
        [not-wysywyg]
        <div class="bb-editor">
            {bbcode}
            <textarea name="short_story" id="short_story" onfocus="setFieldName(this.name)" rows="10" required spellcheck="true">{short-story}</textarea>
        </div>
        [/not-wysywyg] {shortarea}
    </div>

    <div class="dle-form_flexno">
        <label for="full_story">Полное описание</label>
        [not-wysywyg]
        <div class="bb-editor">
            {bbcode}
            <textarea name="full_story" id="full_story" onfocus="setFieldName(this.name)" rows="12" spellcheck="true">{full-story}</textarea>
        </div>
        [/not-wysywyg] {fullarea}
    </div>

    <div class="dle-form_flexno">
        <table style="width: 100%;">
            {xfields}
        </table>
    </div>

    <div class="dle-form_flexno">
        <label for="tags">Ключевые слова</label>
        <input placeholder="Вводите через запятую" type="text" name="tags" id="tags" value="{tags}" maxlength="150" autocomplete="off" />
    </div>

    <div class="dle-form_flexno">{admintag}</div>
    
    <div class="dle-form_vote e-none">
        <h2>Опрос</h2>
        <div class="dle-form_flexno">
            <label for="vote_title">Заголовок:</label>
            <input type="text" name="vote_title" value="{votetitle}" maxlength="150" placeholder="Заголовок опроса" />
        </div>
        <div class="dle-form_flexno">
            <label for="frage">Сам вопрос:</label>
            <input type="text" name="frage" value="{frage}" maxlength="150" placeholder="Сам вопрос" />
        </div>
        <div class="dle-form_flexno">
            <label for="vote_body">Варианты ответов (Каждая новая строка — новый вариант):</label>
            <textarea name="vote_body" rows="10" spellcheck="false">{votebody}</textarea>
        </div>
        <div class="dle-form_flexno checkbox">
            Разрешить выбор нескольких вариантов
            <input type="checkbox" name="allow_m_vote" value="1" {allowmvote} />
        </div>
    </div>

    [question]
    <div class="dle-form_flex">
        <label for="question_answer">{question}</label>
        <input type="text" name="question_answer" id="question_answer" placeholder="Впишите ответ на вопрос" required />
    </div>
    [/question] 

    [sec_code]
    <div class="dle-form_flex">
        {sec_code}
        <div class="dle-form_protec">
            <label for="sec_code">Введите код с картинки:</label>
            <input type="text" name="sec_code" id="sec_code" placeholder="Впишите код с картинки" maxlength="45" required autocomplete="off" />
        </div>
    </div>
    [/sec_code] 

    [recaptcha]
    <div class="dle-form_flex">
        <label>Защита от спама</label>
        {recaptcha}
    </div>
    [/recaptcha]

    <div class="dle-form_flex">
        <button type="submit" name="add">Отправить</button>
        <button class="e-btn" onclick="$('.dle-form_vote').slideToggle(200); return false;" style="background: var(--bg2);">
            Добавить опрос
        </button>
        <button onclick="preview()" type="button" name="nview">Предпросмотр</button>
    </div>
</div>