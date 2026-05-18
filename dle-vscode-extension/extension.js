const vscode = require('vscode');
// Импортируем модуль команд
const { activateCommands } = require('./commands');

/**
 * Активирует расширение при его запуске.
 * @param {vscode.ExtensionContext} context Контекст расширения.
 */
function activate(context) {
  console.log('Расширение DLE Template Support активировано.');

  // Активируем пользовательские команды
  activateCommands(context);
}

/**
 * Деактивирует расширение.
 */
function deactivate() {
  console.log('Расширение DLE Template Support деактивировано.');
}

// Экспортируем функции активации и деактивации
module.exports = {
  activate,
  deactivate
};