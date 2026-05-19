"use strict";

const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

/**
 * Провайдер для поиска определений пользовательских полей DLE (XFields)
 * Позволяет переходить к определению xfgiven/xfvalue по нажатию F12
 */
class XFieldDefinitionProvider {
    constructor() {
        this.xfields = [];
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
                .map((line, index) => {
                    const parts = line.split('|');
                    return {
                        key: parts[0].trim(),
                        title: parts[1].trim(),
                        line: index + 1
                    };
                });
                
        } catch (error) {
            console.error('Ошибка при загрузке xfields.txt:', error);
        }
    }

    /**
     * Возвращает позицию определения для заданного тега
     */
    provideDefinition(document, position, token) {
        // Проверяем, что мы находимся в документе DLE
        if (document.languageId !== 'dle') {
            return null;
        }

        // Получаем слово под курсором
        const wordRange = document.getWordRangeAtPosition(position, /xfvalue\s+[a-zA-Z0-9_]+|xfgiven\s+[a-zA-Z0-9_]+|{[^}]+}/);
        if (!wordRange) {
            return null;
        }

        const word = document.getText(wordRange);
        
        // Извлекаем ключ поля из тега
        const match = word.match(/(?:xfvalue|xfgiven)\s+([a-zA-Z0-9_]+)/);
        if (!match) {
            return null;
        }

        const fieldKey = match[1];
        const field = this.xfields.find(f => f.key === fieldKey);
        if (!field) {
            return null;
        }

        // Определяем путь к xfields.txt
        const workspaceFolders = vscode.workspace.workspaceFolders;
        if (!workspaceFolders) {
            return null;
        }
        
        const xfieldsPath = path.join(workspaceFolders[0].uri.fsPath, 'vkinoni.ru', 'engine', 'data', 'xfields.txt');
        
        // Создаем ссылку на определение
        const uri = vscode.Uri.file(xfieldsPath);
        const positionInFile = new vscode.Position(field.line - 1, 0);
        const range = new vscode.Range(positionInFile, positionInFile);
        
        return new vscode.Location(uri, range);
    }
}

module.exports = XFieldDefinitionProvider;