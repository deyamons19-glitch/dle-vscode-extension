"use strict";

const vscode = require('vscode');

/**
 * Проверяет синтаксис DLE-тегов в документе
 * @param {vscode.TextDocument} document
 * @param {vscode.DiagnosticCollection} diagnostics
 */
function checkDleSyntax(document, diagnostics) {
    const dleTags = [
        'title', 'full-link', 'short-story', 'full-story', 'news-id', 'comments', 
        'comments-num', 'addcomments', 'date', 'category', 'rating', 'vote-num',
        'author', 'avatar', 'news-num', 'views', 'tags', 'editdate', 'editor',
        'ip', 'fast-search', 'ban-info', 'pm-link', 'login-link', 'logout-link',
        'reg-link', 'forgot-link', 'static', 'pages', 'navi', 'banner', 'related_news'
    ];
    
    const diagnosticsList = [];
    const text = document.getText();
    
    // Регулярные выражения для проверки различных типов тегов
    // Специальные теги, которые не требуют закрытия
    const selfClosingTags = ['php', 'include', 'custom', 'if', 'foreach', 'else'];
    
    // Специальные блоки с квадратными скобками
    const conditionalBlocks = [
        'xfgiven_', 'not-xfvalue_', 'catlist=', 'not-catlist=',
        'add-favorites', 'del-favorites', 'user-group=', 'not-user-group='
    ];
    
    const patterns = [
        {
            // Проверка незакрытых тегов
            regex: /\{([^\}]+)\}(?!.*\{\/\1\})/g,
            message: (match) => `Незакрытый тег: ${match}`
        },
        {
            // Проверка непарных тегов (открывающий без закрывающего)
            regex: /\{([^\}/]+)\}(?![\s\S]*?\{\/\1\})/g,
            message: (match) => `Открывающий тег ${match} не имеет закрывающего тега`
        },
        {
            // Проверка закрывающих тегов без открывающих
            regex: /\{\/(\w+)\}/g,
            message: (match) => {
                const openingTag = `{${match}}`;
                if (!text.includes(openingTag)) {
                    return `Закрывающий тег ${match} не имеет открывающего тега`;
                }
                return null;
            }
        },
        {
            // Проверка некорректных имен тегов
            regex: /\{([^\}/]+?)\}/g,
            message: (match) => {
                // Удаляем параметры из тега (например, date="d.m.Y")
                const tagName = match.split('=')[0];
                
                // Проверяем, не является ли это специальным тегом
                if (selfClosingTags.includes(tagName)) {
                    return null;
                }
                
                // Проверяем, не является ли это условным блоком
                if (conditionalBlocks.some(block => tagName.startsWith(block) || tagName.includes(block))) {
                    return null;
                }
                
                // Проверяем, не является ли это пользовательским полем
                if (tagName.startsWith('xfvalue_') || tagName.startsWith('xfgiven_')) {
                    return null;
                }
                
                // Проверяем, существует ли такой тег
                if (!dleTags.includes(tagName) && !tagName.match(/^\d+$/)) {
                    return `Неизвестный тег: ${tagName}`;
                }
                
                return null;
            }
        },
        {
            // Проверка некорректного использования квадратных скобок
            regex: /\[[^\]]*$/g,
            message: () => 'Незакрытый квадратный блок'
        },
        {
            // Проверка закрывающих квадратных скобок без открывающих
            regex: /\][^\]]*$/g,
            message: () => 'Закрывающая квадратная скобка без открывающей'
        },
        {
            // Проверка некорректного синтаксиса xfgiven/xfvalue
            regex: /\[xfgiven_([^\]]+)\][\s\S]*?\[\/xfvalue_\1\]/g,
            message: (match) => `Несоответствие между xfgiven и xfvalue: ${match}`
        }
    ];
    
    patterns.forEach(pattern => {
        let match;
        while ((match = pattern.regex.exec(text)) !== null) {
            const message = pattern.message(match[1]);
            if (message) {
                const startPos = document.positionAt(match.index);
                const endPos = document.positionAt(match.index + match[0].length);
                const range = new vscode.Range(startPos, endPos);
                
                diagnosticsList.push(
                    new vscode.Diagnostic(
                        range,
                        message,
                        vscode.DiagnosticSeverity.Error
                    )
                );
            }
        }
    });
    
    // Дополнительные проверки
    // Проверка вложенных {php} тегов
    const phpBlocks = [];
    let phpMatch;
    const phpRegex = /\{php\}|\{\/php\}/g;
    while ((phpMatch = phpRegex.exec(text)) !== null) {
        phpBlocks.push({
            index: phpMatch.index,
            type: phpMatch[0] === '{php}' ? 'open' : 'close'
        });
    }
    
    // Проверяем правильность вложенности {php} тегов
    let phpDepth = 0;
    for (const block of phpBlocks) {
        if (block.type === 'open') {
            phpDepth++;
            if (phpDepth > 1) {
                const startPos = document.positionAt(block.index);
                const endPos = document.positionAt(block.index + 5);
                const range = new vscode.Range(startPos, endPos);
                
                diagnosticsList.push(
                    new vscode.Diagnostic(
                        range,
                        'Вложенные {php} блоки не поддерживаются',
                        vscode.DiagnosticSeverity.Error
                    )
                );
            }
        } else {
            phpDepth--;
            if (phpDepth < 0) {
                const startPos = document.positionAt(block.index);
                const endPos = document.positionAt(block.index + 6);
                const range = new vscode.Range(startPos, endPos);
                
                diagnosticsList.push(
                    new vscode.Diagnostic(
                        range,
                        'Лишний закрывающий тег {/php}',
                        vscode.DiagnosticSeverity.Error
                    )
                );
            }
        }
    }
    
    if (phpDepth > 0) {
        diagnosticsList.push(
            new vscode.Diagnostic(
                new vscode.Range(document.lineCount - 1, 0, document.lineCount - 1, 0),
                'Открывающий тег {php} не закрыт',
                vscode.DiagnosticSeverity.Error
            )
        );
    }
    
    diagnostics.set(document.uri, diagnosticsList);
}

/**
 * Активирует проверку синтаксиса
 * @param {vscode.ExtensionContext} context
 * @param {vscode.DiagnosticCollection} diagnostics
 */
function activateSyntaxChecking(context, diagnostics) {
    // Проверяем текущий документ при открытии
    if (vscode.window.activeTextEditor) {
        const editor = vscode.window.activeTextEditor;
        if (editor.document.languageId === 'dle') {
            checkDleSyntax(editor.document, diagnostics);
        }
    }
    
    // Проверяем при изменении текста
    vscode.workspace.onDidChangeTextDocument(e => {
        if (e.document.languageId === 'dle') {
            checkDleSyntax(e.document, diagnostics);
        }
    });
    
    // Проверяем при открытии документа
    vscode.workspace.onDidOpenTextDocument(e => {
        if (e.languageId === 'dle') {
            checkDleSyntax(e, diagnostics);
        }
    });
    
    // Проверяем при активации редактора
    vscode.window.onDidChangeActiveTextEditor(e => {
        if (e && e.document.languageId === 'dle') {
            checkDleSyntax(e.document, diagnostics);
        }
    });
}

module.exports = {
    activateSyntaxChecking,
    checkDleSyntax
};