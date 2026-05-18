/**
 * Реализация пользовательских команд для расширения DLE.
 */

const vscode = require('vscode');
const fs = require('fs');
const path = require('path');

/**
 * Активирует команды расширения.
 * @param {vscode.ExtensionContext} context
 */
function activateCommands(context) {
  // Команда для генерации сниппетов XFields
  let generateSnippetsCommand = vscode.commands.registerCommand('dle.generateXFieldSnippets', async () => {
    const statusBarItem = vscode.window.createStatusBarItem(vscode.StatusBarAlignment.Left, 100);
    statusBarItem.text = "$(sync~spin) Генерация сниппетов XFields...";
    statusBarItem.show();

    try {
      // Путь к файлу xfields.txt
      const xfieldsPath = path.join(vscode.workspace.rootPath, 'vkinoni.ru', 'engine', 'data', 'xfields.txt');
      
      // Проверяем существование файла
      if (!fs.existsSync(xfieldsPath)) {
        vscode.window.showErrorMessage(`Файл xfields.txt не найден по пути: ${xfieldsPath}`);
        return;
      }

      // Читаем и парсим xfields.txt
      const content = fs.readFileSync(xfieldsPath, 'utf8');
      const lines = content.split('\r\n');
      const snippets = {};

      // Базовые сниппеты
      snippets['DLE XField Given'] = {
        prefix: 'xfgiven',
        body: '{xfgiven $1}',
        description: 'Проверка наличия пользовательского поля'
      };

      snippets['DLE XField Value'] = {
        prefix: 'xfvalue',
        body: '{xfvalue $1}',
        description: 'Значение пользовательского поля'
      };

      // Генерируем сниппеты для каждого поля
      lines.forEach(line => {
        if (!line.trim()) return;
        const parts = line.split('|');
        const key = parts[0].trim();
        const title = parts[1].trim();

        // Упрощаем префикс
        const prefix = key.replace(/_id|_count|_type|_plus|_collaps|_videoseed|_world_art|_imdb|_kp|_tmdb|_cvh|_rating|_vote/g, '').split('_').pop();
        
        // Создаем сниппет
        snippets[`DLE XField ${key}`] = {
          prefix: prefix,
          body: `{xfgiven ${key}}{xfvalue ${key}}{/xfgiven}`,
          description: `Поле: ${title}`
        };
      });

      // Сохраняем в файл
      const outputDir = path.join(context.extensionPath, 'snippets');
      const outputPath = path.join(outputDir, 'xfields.json');
      
      // Создаем директорию, если её нет
      if (!fs.existsSync(outputDir)) {
        fs.mkdirSync(outputDir, { recursive: true });
      }

      fs.writeFileSync(outputPath, JSON.stringify(snippets, null, 2), 'utf8');
      
      // Обновляем расширение
      vscode.workspace.fs.readFile(vscode.Uri.file(outputPath)).then(() => {
        vscode.window.showInformationMessage(`Сниппеты XFields успешно сгенерированы: ${outputPath}`);
      });

    } catch (error) {
      vscode.window.showErrorMessage(`Ошибка при генерации сниппетов: ${error.message}`);
    } finally {
      statusBarItem.dispose();
    }
  });

  context.subscriptions.push(generateSnippetsCommand);
}

exports.activateCommands = activateCommands;