# Content Protector

Модуль защиты контента для сайта Vkinoni

## Структура

- `core.js` - Основные функции защиты
- `init.js` - Инициализация и настройка защиты
- `config.js` - Конфигурационные параметры по умолчанию

## Функции

### Основные функции защиты

- Блокировка правой кнопки мыши
- Отключение выделения текста
- Блокировка горячих клавиш (Ctrl+A, Ctrl+C, Ctrl+V и др.)
- Обнаружение и блокировка DevTools
- Защита от перетаскивания изображений
- Блокировка режима чтения в Safari

## Использование

```html
<!-- Подключите сначала core.js -->
<script src="/templates/Vkinoni-white/js/content-protector/core.js"></script>

<!-- Затем config.js (опционально, если нужно переопределить настройки) -->
<script src="/templates/Vkinoni-white/js/content-protector/config.js"></script>

<!-- Инициализация защиты -->
<script src="/templates/Vkinoni-white/js/content-protector/init.js"></script>
```

## Настройка

Вы можете переопределить настройки по умолчанию, определив глобальную переменную `ContentProtectorOptions` перед подключением `init.js`:

```html
<script>
const ContentProtectorOptions = {
    copyrightDialog: true,
    disableRightClick: true,
    disableTextSelection: true
};
</script>
<script src="/templates/Vkinoni-white/js/content-protector/init.js"></script>
```
