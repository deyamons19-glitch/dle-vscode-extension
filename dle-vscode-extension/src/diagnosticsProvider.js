"use strict";

const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

/**
 * Провайдер диагностики для проверки tpl-файлов на наличие ошибок
 * Проверяет использование несуществующих пользовательских полей (xfields)
 */
class DiagnosticsProvider {
    /**
     * @param {vscode.DiagnosticCollection} diagnosticCollection 
     */
    constructor(diagnosticCollection) {
        this.diagnosticCollection = diagnosticCollection;
        this.xfields = new Set();
        this.loadXFields();
        this.disposable = vscode.Disposable.from(
            vscode.workspace.onDidChangeTextDocument(e => this.validate(e.document)),
            vscode.workspace.onDidOpenTextDocument(document => this.validate(document))
        );
    }

    /**
     * Загружает список существующих пользовательских полей из xfields.txt
     */
    loadXFields() {
        try {
            const workspaceFolders = vscode.workspace.workspaceFolders;
            if (!workspaceFolders) {
                return;
            }
            
            const xfieldsPath = path.join(workspaceFolders[0].uri.fsPath, 'vkinoni.ru', 'engine', 'data', 'xfields.txt');
            
            if (!fs.existsSync(xfieldsPath)) {
                console.warn('Файл xfields.txt не найден:', xfieldsPath);
                return;
            }
            
            const content = fs.readFileSync(xfieldsPath, 'utf8');
            const lines = content.split('\n');
            
            // Очищаем предыдущий список и заполняем новый
            this.xfields.clear();
            lines
                .filter(line => line.trim())
                .forEach(line => {
                    const key = line.split('|')[0].trim();
                    if (key) {
                        this.xfields.add(key);
                    }
                });
                
        } catch (error) {
            console.error('Ошибка при загрузке xfields.txt:', error);
        }
    }

    /**
     * Выполняет валидацию документа и устанавливает диагностики
     */
    validate(textDocument) {
        // Проверяем, что документ является tpl-файлом DLE
        if (textDocument.languageId !== 'dle' || !textDocument.fileName.endsWith('.tpl')) {
            return;
        }

        let diagnostics = [];

        // Проверяем каждую строку документа
        for (let i = 0; i < textDocument.lineCount; i++) {
            const line = textDocument.lineAt(i);
            const lineText = line.text;

            // Ищем все вхождения {xfvalue } и {xfgiven }
            const regex = /\{(xfvalue|xfgiven)\s+([a-zA-Z0-9_]+)\}/g;
            let match;
            
            while ((match = regex.exec(lineText))) {
                const fieldKey = match[2];
                
                // Если поле не найдено в xfields.txt, добавляем ошибку
                if (!this.xfields.has(fieldKey)) {
                    const diagnostic = new vscode.Diagnostic(
                        new vscode.Range(i, match.index, i, match.index + match[0].length),
                        `Пользовательское поле '${fieldKey}' не найдено в xfields.txt. Возможно опечатка или поле было удалено.`,
                        vscode.DiagnosticSeverity.Error
                    );
                    diagnostics.push(diagnostic);
                }
            }
        }

        // Устанавливаем диагностики для документа
        this.diagnosticCollection.set(textDocument.uri, diagnostics);
    }

    /**
     * Обновляет список xfields (например, после изменения xfields.txt)
     */
    refresh() {
        this.loadXFields();
        // Повторно валидируем все открытые документы
        vscode.workspace.textDocuments.forEach(document => this.validate(document));
    }

    /**
     * Освобождает ресурсы
     */
    dispose() {
        this.disposable.dispose();
    }
}

module.exports = DiagnosticsProvider;