"use strict";
// The module 'vscode' contains the VS Code extensibility API
// Import the module and reference it with the alias vscode in your code below
const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

// Импортируем модуль проверки синтаксиса и команд
const { activateSyntaxChecking, checkDleSyntax } = require('./check-syntax');
const { activateCommands } = require('./commands');
// Импортируем провайдер автозавершения, провайдер определений и провайдер диагностики XFields
const XFieldCompletionProvider = require('./src/xfieldProvider');
const XFieldDefinitionProvider = require('./src/definitionProvider');
const DiagnosticsProvider = require('./src/diagnosticsProvider');

// Диагностика для ошибок синтаксиса
let dleDiagnostics;

// This method is called when your extension is activated
// Your extension is activated the very first time the command is executed
/**
 * @param {vscode.ExtensionContext} context
 */
async function activate(context) {
    // Автоматическая настройка среды при активации расширения
    const workspaceFolders = vscode.workspace.workspaceFolders;
    if (workspaceFolders) {
        for (const folder of workspaceFolders) {
            // Проверяем наличие tpl-файлов в рабочей папке
            const tplFiles = await vscode.workspace.findFiles(new vscode.RelativePattern(folder, "**/*.tpl"), null, 1);
            
            if (tplFiles.length > 0) {
                // Автоматически создаем launch.json и tasks.json, если их нет
                const vscodeDir = path.join(folder.uri.fsPath, '.vscode');
                if (!fs.existsSync(vscodeDir)) {
                    fs.mkdirSync(vscodeDir, { recursive: true });
                }
                
                // Создаем launch.json, если его нет
                const launchJsonPath = path.join(vscodeDir, 'launch.json');
                if (!fs.existsSync(launchJsonPath)) {
                    createLaunchJson(launchJsonPath);
                    vscode.window.showInformationMessage('Автоматически создан файл .vscode/launch.json для отладки PHP');
                }
                
                // Создаем tasks.json, если его нет
                const tasksJsonPath = path.join(vscodeDir, 'tasks.json');
                if (!fs.existsSync(tasksJsonPath)) {
                    createTasksJson(tasksJsonPath);
                    vscode.window.showInformationMessage('Автоматически создан файл .vscode/tasks.json для задач DLE');
                }
                
                break; // Настройку достаточно выполнить для одной папки с tpl-файлами
            }
        }
    }
    // Создаем коллекцию диагностики
    dleDiagnostics = vscode.languages.createDiagnosticCollection('dle');
    context.subscriptions.push(dleDiagnostics);
    
    // Активируем проверку синтаксиса
    activateSyntaxChecking(context, dleDiagnostics);
    
    // Настраиваем автоматическую проверку при сохранении
    vscode.workspace.onDidSaveTextDocument(document => {
        if (document.languageId === 'dle') {
            checkDleSyntax(document, dleDiagnostics);
            vscode.window.showInformationMessage('Проверка синтаксиса DLE завершена');
        }
    });
    
    // Активируем команды
    activateCommands(context);
    
    // Активируем провайдер автозавершения XFields
    const xfieldProvider = new XFieldCompletionProvider();
    const xfieldProviderDisposable = vscode.languages.registerCompletionItemProvider(
        'dle',
        xfieldProvider,
        '{' // Trigger символ для активации автозавершения
    );
    context.subscriptions.push(xfieldProviderDisposable);
    
    // Активируем провайдер определений XFields
    const xfieldDefinitionProvider = new XFieldDefinitionProvider();
    const definitionProviderDisposable = vscode.languages.registerDefinitionProvider(
        'dle',
        xfieldDefinitionProvider
    );
    context.subscriptions.push(definitionProviderDisposable);
    
    // Активируем провайдер диагностики для проверки xfields
    const diagnosticsProvider = new DiagnosticsProvider(dleDiagnostics);
    context.subscriptions.push(diagnosticsProvider);
    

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
define('ROOT_DIR', dirname(__DIR__));
define('ENGINE_DIR', ROOT_DIR . '/engine');

// Подключаем необходимые файлы DLE
if (file_exists(ENGINE_DIR . '/classes/mysql.php')) {
    require_once ENGINE_DIR . '/classes/mysql.php';
}
if (file_exists(ENGINE_DIR . '/data/dbconfig.php')) {
    require_once ENGINE_DIR . '/data/dbconfig.php';
}
if (file_exists(ENGINE_DIR . '/classes/parse.class.php')) {
    require_once ENGINE_DIR . '/classes/parse.class.php';
}

// Создаем основные объекты
if (!isset($db)) {
    $db = new db();
}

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
            const workspaceFolder = vscode.workspace.getWorkspaceFolder(tempPhpUri);
            const success = await vscode.debug.startDebugging(
                workspaceFolder,
                "Отладка DLE PHP"
            );
            
            if (!success) {
                // Если конфигурация не найдена, создаем её автоматически
                await createDebugConfiguration(workspaceFolder, tempPhpUri.fsPath, path.dirname(document.fileName));
                // Повторяем попытку запуска отладки
                await vscode.debug.startDebugging(workspaceFolder, "Отладка DLE PHP");
            }
            
            if (success) {
                vscode.window.showInformationMessage('Запущена отладка PHP кода из шаблона DLE');
            } else {
                vscode.window.showErrorMessage('Не удалось запустить отладку PHP кода');
            }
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
                    "stopOnEntry": true,
                    "pathMappings": {
                        "/var/www/html": "${workspaceFolder}"
                    },
                    "xdebugSettings": {
                        "max_children": 100,
                        "max_data": 1024,
                        "max_depth": 5
                    },
                    "env": {
                        "DLE_DEBUG": "1"
                    }
                }
            ]
        };
        
        fs.writeFileSync(launchJsonPath, JSON.stringify(launchConfig, null, 4));
        vscode.window.showInformationMessage('Создан файл .vscode/launch.json для отладки PHP');
    }
    
    // Создаем конфигурацию отладки программно
    async function createDebugConfiguration(workspaceFolder, programPath, cwdPath) {
        if (!workspaceFolder) {
            vscode.window.showWarningMessage('Рабочая папка не найдена');
            return;
        }
        
        // Создаем launch.json с конфигурацией
        const launchJsonPath = path.join(workspaceFolder.uri.fsPath, '.vscode', 'launch.json');
        createLaunchJson(launchJsonPath);
        
        // Загружаем конфигурацию
        const config = vscode.workspace.getConfiguration('launch', workspaceFolder.uri);
        const configurations = config.get('configurations', []);
        
        // Проверяем, существует ли уже конфигурация с таким именем
        const existingConfig = configurations.find(c => c.name === "Отладка DLE PHP");
        if (!existingConfig) {
            // Добавляем новую конфигурацию
            configurations.push({
                "name": "Отладка DLE PHP",
                "type": "php",
                "request": "launch",
                "program": programPath,
                "cwd": cwdPath,
                "port": 9003,
                "stopOnEntry": true,
                "pathMappings": {
                    "/var/www/html": "${workspaceFolder}"
                },
                "xdebugSettings": {
                    "max_children": 100,
                    "max_data": 1024,
                    "max_depth": 5
                },
                "env": {
                    "DLE_DEBUG": "1"
                }
            });
            
            // Сохраняем конфигурацию
            await config.update('configurations', configurations, vscode.ConfigurationTarget.WorkspaceFolder);
        }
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

// Создаем tasks.json для задач сборки и проверки
function createTasksJson(tasksJsonPath) {
    const tasksDir = path.dirname(tasksJsonPath);
    if (!fs.existsSync(tasksDir)) {
        fs.mkdirSync(tasksDir, { recursive: true });
    }
    
    const tasksConfig = {
        "version": "2.0.0",
        "tasks": [
            {
                "label": "Проверить синтаксис DLE",
                "type": "shell",
                "command": "node",
                "args": [
                    "${workspaceFolder}/dle-vscode-extension/check-syntax.js",
                    "${file}"
                ],
                "group": "build",
                "presentation": {
                    "echo": true,
                    "reveal": "always",
                    "focus": false,
                    "panel": "shared"
                },
                "problemMatcher": "$dle"
            },
            {
                "label": "Собрать шаблон DLE",
                "type": "shell",
                "command": "zip",
                "args": [
                    "-r",
                    "${workspaceFolder}/build/${fileBasenameNoExtension}.zip",
                    "${fileDirname}"
                ],
                "group": "build",
                "presentation": {
                    "echo": true,
                    "reveal": "always",
                    "focus": false,
                    "panel": "shared"
                },
                "options": {
                    "cwd": "${workspaceFolder}"
                },
                "problemMatcher": []
            },
            {
                "label": "Проверить все tpl-файлы",
                "type": "shell",
                "command": "find",
                "args": [
                    "${workspaceFolder}",
                    "-name",
                    ""*.tpl"",
                    "-exec",
                    "node",
                    "${workspaceFolder}/dle-vscode-extension/check-syntax.js",
                    "{}", ";"
                ],
                "group": "test",
                "presentation": {
                    "echo": true,
                    "reveal": "always",
                    "focus": "true",
                    "panel": "new"
                },
                "problemMatcher": "$dle"
            }
        ]
    };
    
    fs.writeFileSync(tasksJsonPath, JSON.stringify(tasksConfig, null, 4));
    vscode.window.showInformationMessage('Создан файл .vscode/tasks.json для задач DLE');
}

// Создаем конфигурацию задач программно
async function createTasksConfiguration(workspaceFolder) {
    if (!workspaceFolder) {
        vscode.window.showWarningMessage('Рабочая папка не найдена');
        return;
    }
    
    // Создаем tasks.json с конфигурацией
    const tasksJsonPath = path.join(workspaceFolder.uri.fsPath, '.vscode', 'tasks.json');
    createTasksJson(tasksJsonPath);
}

module.exports = {
    activate,
    deactivate
};