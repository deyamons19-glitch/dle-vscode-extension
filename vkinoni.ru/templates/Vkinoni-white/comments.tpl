<div class="dle-comm_item">
    <div class="dle-comm_meta e-flex">
        <div class="dle-comm_user">
            <img src="{foto}" alt="{login}" title="{login}" loading="lazy">
            <div>
                [not-group=5]{author}[/not-group]
                [group=5]<a href="{author_url}" target="_blank" rel="noopener">{login}</a>[/group]
                <span><time datetime="{date}" title="{date}">{date}</time></span>
            </div>
        </div>
        [reply]<button type="button" class="reply-btn">Ответить</button>[/reply]
        [not-group=5]
        <div class="dle-comm_det">
            <i class="fa-regular fa-ellipsis" aria-hidden="true"></i>
            <div class="comm-actions">
                [com-edit]<button type="button" class="edit-btn">Редактировать</button>[/com-edit]
                [com-del]<button type="button" class="del-btn">Удалить</button>[/com-del]
            </div>
        </div>
        [/not-group]
    </div>
    <div class="dle-comm_text">{comment}</div>
</div>