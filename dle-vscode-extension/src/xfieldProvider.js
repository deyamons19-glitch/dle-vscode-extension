"use strict";

const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

/**
 * Провайдер автозавершения для пользовательских полей DLE (XFields)
 */
class XFieldCompletionProvider {
    constructor() {
        this.xfields = [];
        this.xfieldKeys = new Set();
        this.loadXFields();
    }

    /**
     * Загружает список пользовательских полей из файла xfields.txt
     */
    loadXFields() {
        try {
            // Определяем путь к проекту DLE
            const workspaceFolders = vscode.workspace.workspaceFolders;
            if (!workspaceFolders) {
                return;
            }
            
            const dlePath = path.join(workspaceFolders[0].uri.fsPath, 'vkinoni.ru');
            const xfieldsPath = path.join(dlePath, 'engine', 'data', 'xfields.txt');
            
            if (!fs.existsSync(xfieldsPath)) {
                console.warn('Файл xfields.txt не найден:', xfieldsPath);
                return;
            }
            
            const content = fs.readFileSync(xfieldsPath, 'utf8');
            const lines = content.split('\n');
            
            this.xfields = lines
                .filter(line => line.trim())
                .map(line => {
                    const parts = line.split('|');
                    return {
                        key: parts[0].trim(),
                        title: parts[1].trim(),
                        type: parts[3].trim() || 'text'
                    };
                });
            
            // Создаем Set для быстрой проверки существования ключей
            this.xfieldKeys = new Set(this.xfields.map(field => field.key));
                
        } catch (error) {
            console.error('Ошибка при загрузке xfields.txt:', error);
        }
    }

    /**
     * Возвращает список предложений для автозавершения
     */
    provideCompletionItems(document, position, token, context) {
        // Проверяем, что мы находимся в документе DLE
        if (document.languageId !== 'dle') {
            return [];
        }

        // Получаем текст строки до текущей позиции
        const linePrefix = document.lineAt(position).text.substr(0, position.character);
        
        // Проверяем, находится ли курсор внутри тега {xfvalue ...} или {xfgiven ...}
        if (!linePrefix.endsWith('{xfvalue ') && 
            !linePrefix.endsWith('{xfgiven ') && 
            !linePrefix.includes('{xfvalue ') && 
            !linePrefix.includes('{xfgiven ')) {
            return [];
        }

        // Создаем массив предложений
        const completionItems = this.xfields.map(field => {
            const item = new vscode.CompletionItem(
                field.key,
                vscode.CompletionItemKind.Property
            );
            
            item.detail = field.title;
            item.documentation = new vscode.MarkdownString(`Пользовательское поле DLE: **${field.title}**\n\nТип: ${field.type}`);
            
            // Для сниппетов
            if (linePrefix.endsWith('{xfvalue ') || linePrefix.endsWith('{xfgiven ')) {
                item.insertText = field.key;
            } else {
                // Если уже начали вводить, фильтруем
                const lastPart = linePrefix.split(' ').pop();
                if (field.key.includes(lastPart)) {
                    item.insertText = field.key;
                } else {
                    return null;
                }
            }
            
            return item;
        }).filter(item => item !== null);

        return completionItems;
    }
}

module.exports = XFieldCompletionProvider;