// formatter.js - Улучшенное форматирование для DLE .tpl
const fs = require('fs');

function formatFile(filePath) {
  let lines = fs.readFileSync(filePath, 'utf8').split('\n');
  let result = [];
  let indentLevel = 0;
  const indent = '  '; // 2 пробела

  lines.forEach(line => {
    let trimmed = line.trim();

    // Уменьшаем отступ перед {/if}, {/foreach}, {endif}, {endforeach}
    if (trimmed.startsWith('{/if}') || trimmed.startsWith('{/foreach}') || trimmed.startsWith('{endif}') || trimmed.startsWith('{endforeach}')) {
      indentLevel = Math.max(0, indentLevel - 1);
    }

    // Добавляем текущую строку с отступом
    if (trimmed) { // не пустая
      result.push(indent.repeat(indentLevel) + trimmed);
    } else {
      result.push(''); // сохраняем пустые строки
    }

    // Увеличиваем отступ после {if}, {foreach}, {if:}, {custom}, {include}
    if (trimmed.startsWith('{if') || trimmed.startsWith('{foreach') || trimmed.startsWith('{if:') || trimmed.startsWith('{custom') || trimmed.startsWith('{include')) {
      indentLevel++;
    }
  });

  // Убираем лишние пустые строки
  let final = result.join('\n').replace(/\n\n\n+/g, '\n\n');

  fs.writeFileSync(filePath, final, 'utf8');
  console.log(`Файл отформатирован: ${filePath}`);
}

const file = process.argv[2];
if (file) {
  formatFile(file);
} else {
  console.log('Укажите файл: node formatter.js <file>');
}