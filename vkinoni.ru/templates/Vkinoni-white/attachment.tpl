[allow-download]
<div class="attachment attachment--allowed e-flex">
    <div class="attachment-info">
        <strong class="attachment-name">{name}</strong>
        <span class="attachment-meta">{date} • {size}[count] • <span class="attachment-extension">{extension}</span>[/count]</span>
    </div>

    [count]
    <div class="attachment-downloads">
        <span class="attachment-count-label">Скачиваний:</span>
        <span class="attachment-count">{count}</span>
    </div>
    [/count]

    <a href="{link}" class="attachment-link" title="Скачать файл: {name}" target="_blank" rel="nofollow">
        Скачать
    </a>
</div>
[/allow-download]

[not-allow-download]
<div class="attachment attachment--denied">
    <span class="attachment-denied-message">У вас нет доступа к скачиванию файлов с нашего сервера</span>
</div>
[/not-allow-download]