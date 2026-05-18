"use strict";
// The module 'vscode' contains the VS Code extensibility API
// Import the module and reference it with the alias vscode in your code below
const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

// Импортируем модуль проверки синтаксиса и команд
const { activateSyntaxChecking } = require('./check-syntax');
const { activateCommands } = require('./commands');

// Диагностика для ошибок синтаксиса
let dleDiagnostics;

// This method is called when your extension is activated
// Your extension is activated the very first time the command is executed
/**
 * @param {vscode.ExtensionContext} context
 */
function activate(context) {
    // Создаем коллекцию диагностики
    dleDiagnostics = vscode.languages.createDiagnosticCollection('dle');
    context.subscriptions.push(dleDiagnostics);
    
    // Активируем проверку синтаксиса
    activateSyntaxChecking(context, dleDiagnostics);
    
    // Активируем команды
    activateCommands(context);
    

    // Создаем временный PHP файл для отладки
    function createDebugPhpFile(dleCode, filePath) {
        const tempDir = path.join(context.extensionPath, 'temp');
        if (!fs.existsSync(tempDir)) {
            fs.mkdirSync(tempDir);
        }
        
        // Извлекаем PHP код из {php}...{/php} блоков
        const phpMatch = dleCode.match(/\{php\}([\s\S]*?)\{\/php\}/i);
        if (!phpMatch) {
            vscode.window.showWarningMessage('Не найден PHP код для отладки в {php}...{/php} блоках');
            return null;
        }
        
        const phpCode = phpMatch[1];
        const fileName = path.basename(filePath, '.tpl') + '_debug.php';
        const tempFilePath = path.join(tempDir, fileName);
        
        // Добавляем код для подключения окружения DLE
        const debugCode = `<?php
// Автоматически сгенерированный файл для отладки DLE шаблонов
// Источник: ${filePath}

define('DATALIFEENGINE', true);
// Здесь можно добавить подключение к конфигурации DLE при необходимости

${phpCode}
?>`;
        
        fs.writeFileSync(tempFilePath, debugCode);
        return vscode.Uri.file(tempFilePath);
    }

    // Команда для отладки PHP кода в шаблонах DLE
    let debugCommand = vscode.commands.registerCommand('dle.debugPhpInTemplate', async () => {
        const editor = vscode.window.activeTextEditor;
        if (!editor) {
            vscode.window.showErrorMessage('Нет активного редактора');
            return;
        }
        
        const document = editor.document;
        if (document.languageId !== 'dle' && !document.fileName.endsWith('.tpl')) {
            vscode.window.showErrorMessage('Команда доступна только для файлов DLE шаблонов (.tpl)');
            return;
        }
        
        const dleCode = document.getText();
        const tempPhpUri = createDebugPhpFile(dleCode, document.fileName);
        
        if (tempPhpUri) {
            // Открываем временный PHP файл
            const doc = await vscode.workspace.openTextDocument(tempPhpUri);
            await vscode.window.showTextDocument(doc, { preview: false });
            
            // Проверяем наличие launch.json
            const workspaceFolders = vscode.workspace.workspaceFolders;
            if (!workspaceFolders) {
                vscode.window.showWarningMessage('Откройте рабочую папку для настройки отладки');
                return;
            }
            
            const launchJsonPath = path.join(workspaceFolders[0].uri.fsPath, '.vscode', 'launch.json');
            if (!fs.existsSync(launchJsonPath)) {
                const create = await vscode.window.showInformationMessage(
                    'Файл launch.json не найден. Создать его?',
                    'Да', 'Нет'
                );
                
                if (create === 'Да') {
                    createLaunchJson(launchJsonPath);
                }
            }
            
            // Запускаем отладку
            vscode.debug.startDebugging(
                vscode.workspace.getWorkspaceFolder(tempPhpUri),
                {
                    "type": "php",
                    "request": "launch",
                    "name": "Отладка DLE PHP",
                    "program": tempPhpUri.fsPath,
                    "cwd": path.dirname(document.fileName),
                    "port": 9003
                }
            );
        }
    });

    // Создаем launch.json для отладки PHP
    function createLaunchJson(launchJsonPath) {
        const launchDir = path.dirname(launchJsonPath);
        if (!fs.existsSync(launchDir)) {
            fs.mkdirSync(launchDir, { recursive: true });
        }
        
        const launchConfig = {
            "version": "0.2.0",
            "configurations": [
                {
                    "name": "Отладка DLE PHP",
                    "type": "php",
                    "request": "launch",
                    "program": "${file}",
                    "cwd": "${fileDirname}",
                    "port": 9003,
                    "pathMappings": {
                        "/var/www/html": "${workspaceFolder}"
                    },
                    "xdebugSettings": {
                        "max_children": 100,
                        "max_data": 1024,
                        "max_depth": 5
                    }
                }
            ]
        };
        
        fs.writeFileSync(launchJsonPath, JSON.stringify(launchConfig, null, 4));
        vscode.window.showInformationMessage('Создан файл .vscode/launch.json для отладки PHP');
    }

    context.subscriptions.push(debugCommand);
}

// This method is called when your extension is deactivated
function deactivate() {
    // Очистка временных файлов при деактивации
    const tempDir = path.join(__dirname, 'temp');
    if (fs.existsSync(tempDir)) {
        fs.readdirSync(tempDir).forEach(file => {
            fs.unlinkSync(path.join(tempDir, file));
        });
        fs.rmdirSync(tempDir);
    }
    
    // Очистка диагностики
    if (dleDiagnostics) {
        dleDiagnostics.clear();
        dleDiagnostics.dispose();
    }
}

module.exports = {
    activate,
    deactivate
};