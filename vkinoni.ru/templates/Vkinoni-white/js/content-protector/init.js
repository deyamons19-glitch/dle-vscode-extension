"use strict";

function showCopyrightDialog() {
    if (MicroModal) {
        MicroModal.show("t42-content-protector-copyright-dialog", {});
    }
}

function initContentProtector(options) {
    const defaults = {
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
    
    const settings = Object.assign(defaults, options);
    
    if (settings.disableSelectAll) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 65);
    }
    
    if (settings.disableCopy) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 67);
    }
    
    if (settings.disableCut) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 88);
    }
    
    if (settings.disablePaste) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 86);
    }
    
    if (settings.disableSave) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 83);
    }
    
    if (settings.disableViewSource) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 85);
    }
    
    if (settings.disablePrintPage) {
        ContentProtector.blockShortcuts(showCopyrightDialog, 80);
    }
    
    if (settings.disableDeveloperTool) {
        ContentProtector.disableDevTools(showCopyrightDialog);
    }
    
    if (settings.disableReaderMode && navigator.userAgent.toLowerCase().includes("safari") && !navigator.userAgent.toLowerCase().includes("chrome")) {
        ContentProtector.disableReaderMode(showCopyrightDialog);
    }
    
    if (settings.disableRightClick) {
        ContentProtector.disableRightClick(showCopyrightDialog);
    }
    
    if (settings.disableTextSelection) {
        ContentProtector.disableTextSelection(showCopyrightDialog);
    }
    
    if (settings.disableImageDragging) {
        ContentProtector.disableImageDragging(showCopyrightDialog);
    }
}

// Инициализация при загрузке DOM
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        let userOptions = {};
        if (typeof ContentProtectorOptions !== 'undefined') {
            userOptions = ContentProtectorOptions;
        }
        initContentProtector(userOptions);
    });
} else {
    let userOptions = {};
    if (typeof ContentProtectorOptions !== 'undefined') {
        userOptions = ContentProtectorOptions;
    }
    initContentProtector(userOptions);
}