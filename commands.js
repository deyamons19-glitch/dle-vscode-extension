"use strict";

const vscode = require('vscode');
const { checkDleSyntax } = require('./check-syntax');

/**
 * Регистрирует команды расширения
 * @param {vscode.ExtensionContext} context
 */
function activateCommands(context) {
    // Команда для ручной проверки синтаксиса
    let checkSyntaxCommand = vscode.commands.registerCommand('dle.checkSyntax', () => {
        const editor = vscode.window.activeTextEditor;
        if (!editor) {
            vscode.window.showErrorMessage('Нет активного редактора');
            return;
        }
        
        if (editor.document.languageId === 'dle' || editor.document.fileName.endsWith('.tpl')) {
            checkDleSyntax(editor.document, vscode.languages.createDiagnosticCollection('dle'));
            vscode.window.showInformationMessage('Проверка синтаксиса DLE завершена');
        } else {
            vscode.window.showWarningMessage('Команда доступна только для файлов DLE шаблонов');
        }
    });
    
    // Команда для автоматического исправления ошибок
    let fixSyntaxCommand = vscode.commands.registerCommand('dle.fixSyntax', async () => {
        const editor = vscode.window.activeTextEditor;
        if (!editor) {
            vscode.window.showErrorMessage('Нет активного редактора');
            return;
        }
        
        const document = editor.document;
        if (document.languageId !== 'dle' && !document.fileName.endsWith('.tpl')) {
            vscode.window.showWarningMessage('Команда доступна только для файлов DLE шаблонов (.tpl)');
            return;
        }
        
        const text = document.getText();
        let fixedText = text;
        let fixesApplied = 0;
        
        // Регулярные выражения для поиска незакрытых тегов
        const openTags = [];
        const tagRegex = /\{([^\}/]+?)(?:\s[^\}]*)?\}(?![\s\S]*?\{\/\1\})/g;
        
        let match;
        while ((match = tagRegex.exec(text)) !== null) {
            const tagName = match[1];
            const tagEndIndex = match.index + match[0].length;
            
            // Проверяем, не является ли это специальным тегом, который не требует закрытия
            const selfClosingTags = ['php', 'include', 'custom', 'if', 'foreach', 'else'];
            if (selfClosingTags.includes(tagName)) {
                continue;
            }
            
            // Ищем конец блока для этого тега
            // Проверяем, есть ли другой тег с таким же именем
            const closingTag = `{/${tagName}}`;
            let insertPosition = -1;
            
            // Ищем следующий тег с тем же именем или закрывающий тег
            const remainingText = text.substring(tagEndIndex);
            const nextTagMatch = remainingText.match(/\{\/?(?:[^\}]+)\}/);
            
            if (nextTagMatch) {
                insertPosition = tagEndIndex + nextTagMatch.index;
            } else {
                // Если не найдено других тегов, вставляем в конец документа
                insertPosition = text.length;
            }
            
            // Вставляем закрывающий тег
            const insertText = `\{/${tagName}\}`;
            fixedText = fixedText.substring(0, insertPosition) + insertText + fixedText.substring(insertPosition);
            
            // Корректируем позиции для последующих вставок
            tagRegex.lastIndex += insertText.length;
            fixesApplied++;
        }
        
        if (fixesApplied > 0) {
            // Применяем исправления
            const edit = new vscode.WorkspaceEdit();
            edit.replace(
                document.uri,
                new vscode.Range(
                    document.positionAt(0),
                    document.positionAt(text.length)
                ),
                fixedText
            );
            
            await vscode.workspace.applyEdit(edit);
            vscode.window.showInformationMessage(`Исправлено ${fixesApplied} ошибок: добавлены закрывающие теги`);
        } else {
            vscode.window.showInformationMessage('Не найдено ошибок, требующих исправления');
        }
    });
    
    context.subscriptions.push(checkSyntaxCommand);
    context.subscriptions.push(fixSyntaxCommand);
}

module.exports = {
    activateCommands
};