# DLE Template Support for Visual Studio Code

Расширение для полноценной поддержки шаблонов DataLife Engine (DLE) в Visual Studio Code.

## Особенности

- **Синтаксис**: Цветовая подсветка для тегов DLE (`{include}`, `{custom}`, `{if}` и др.) и пользовательских полей (`{xfgiven}`, `{xfvalue}`).
- **Сниппеты**: Автоматизация ввода часто используемых конструкций шаблонов и пользовательских полей (XFields).
- **Emmet**: Поддержка Emmet-сокращений внутри шаблонов DLE.
- **Конфигурация**: Полная настройка языка, включая правила автозавершения и отступов.

## Установка

1. Убедитесь, что у вас установлен [Visual Studio Code](https://code.visualstudio.com/).
2. Перейдите на страницу расширения в Marketplace или установите его вручную.
3. Расширение будет автоматически активировано для всех файлов с расширением `.tpl`.

## Использование

Расширение предоставляет следующие команды:

- **DLE: Generate XField Snippets**: Сканирует ваш проект DLE, находит файл `xfields.txt` и генерирует персонализированные сниппеты для всех ваших пользовательских полей.

## Структура проекта

```
dle-vscode-extension/
├── images/
│   └── icon.png
├── snippets/
│   ├── dle.json
│   ├── xfields.json
│   ├── common-structures.code-snippets
│   ├── html.code-snippets
│   ├── new-tpl.code-snippets
│   ├── templates.json
│   ├── tpl.code-snippets
│   └── plugins/
│       ├── kodik.json
│       ├── share.json
│       └── store.json
├── syntaxes/
│   └── dle.tmLanguage.json
├── language-configuration.json
├── package.json
├── extension.js
└── commands.js
```

## Лицензия

[MIT](LICENSE)
