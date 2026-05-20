# Валидация шаблонов DLE

## Проверка HTML

Используйте [HTMLValidate](https://html-validate.org/) для проверки корректности HTML в tpl-файлах.

### Установка

```bash
npm install -g html-validate
```

### Запуск

```bash
html-validate templates/**/*.tpl
```

## Правила

- Запрещены дублирующиеся `id`.
- Все теги должны быть закрыты.
- Атрибуты в двойных кавычках.

---
*Файл создан автоматически.*