"use strict";

// Конфигурация по умолчанию для Content Protector
const ContentProtectorDefaults = {
    disableSelectAll: true,
    disableCopy: true,
    disableCut: true,
    disablePaste: true,
    disableSave: true,
    disableViewSource: true,
    disablePrintPage: true,
    disableDeveloperTool: true,
    disableReaderMode: true,
    disableRightClick: true,
    disableTextSelection: true,
    disableImageDragging: true,
    copyrightDialog: false
};

// Пользовательские опции могут быть определены в глобальной переменной
// const ContentProtectorOptions = {
//     copyrightDialog: true
// };

// Экспорт для использования в других модулях
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        ContentProtectorDefaults: ContentProtectorDefaults
    };
}