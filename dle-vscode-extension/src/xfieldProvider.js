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
            
            // Проверяем специальные поля для сериалов
            if ((field.key.startsWith('episode_type_') || field.key.startsWith('season_type_')) && linePrefix.includes('{xfvalue ')) {
                // Создаем отдельные предложения для каждого формата
                const formats = [];
                
                if (field.key === 'episode_type_1') {
                    formats.push({ label: '1 серия', insertText: 'episode_type_1', description: 'Формат: 1 серия, 2 серия, 3 серия' });
                    formats.push({ label: '1-2 серия', insertText: 'episode_type_2', description: 'Формат: 1-2 серия, 1-3 серия' });
                    formats.push({ label: '1,2 серия', insertText: 'episode_type_3', description: 'Формат: 1,2 серия, 1,2,3 серия' });
                    formats.push({ label: '1,2 серия +1', insertText: 'episode_type_4', description: 'Формат: 1,2 серия, 1,2,3 серия, 1-5,6,7 серия' });
                    formats.push({ label: '1,2,3 серия +1', insertText: 'episode_type_5', description: 'Формат: 1,2,3 серия, 1-5,6,7 серия' });
                } else if (field.key === 'season_type_1') {
                    formats.push({ label: '1 сезон', insertText: 'season_type_1', description: 'Формат: 1 сезон, 2 сезон, 3 сезон' });
                    formats.push({ label: '1-2 сезон', insertText: 'season_type_2', description: 'Формат: 1-2 сезон, 1-3 сезон' });
                    formats.push({ label: '1,2 сезон', insertText: 'season_type_3', description: 'Формат: 1,2 сезон, 1,2,3 сезон' });
                    formats.push({ label: '1,2 сезон +1', insertText: 'season_type_4', description: 'Формат: 1,2 сезон, 1,2,3 сезон, 1-5,6,7 сезон' });
                    formats.push({ label: '1,2,3 сезон +1', insertText: 'season_type_5', description: 'Формат: 1,2,3 сезон, 1-5,6,7 сезон' });
                }
                
                if (formats.length > 0) {
                    // Заменяем основное предложение на несколько специализированных
                    return formats.map(format => {
                        const formatItem = new vscode.CompletionItem(
                            format.label,
                            vscode.CompletionItemKind.Property
                        );
                        formatItem.insertText = format.insertText;
                        formatItem.detail = `${field.title} - ${format.description}`;
                        formatItem.documentation = new vscode.MarkdownString(`**${field.title}**\n\n${format.description}\n\nТип: ${field.type}`);
                        return formatItem;
                    });
                }
            }
            
            // Для остальных полей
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
        }).flat().filter(item => item !== null);

        return completionItems;
    }
}

module.exports = XFieldCompletionProvider;