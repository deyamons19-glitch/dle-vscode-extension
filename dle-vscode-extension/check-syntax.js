// Простой синтакс-чекер для DLE .tpl
const fs = require('fs');
const path = require('path');

function checkFile(filePath) {
  const content = fs.readFileSync(filePath, 'utf8');
  const lines = content.split('\n');
  let ifStack = [];
  let foreachStack = [];

  lines.forEach((line, i) => {
    const lineNo = i + 1;
    // Проверка {if}
    const ifMatches = line.match(/\{if\s+([^}]+)\}/g);
    if (ifMatches) {
      ifMatches.forEach(() => ifStack.push(lineNo));
    }
    // Проверка {endif}
    const endifMatches = line.match(/\{endif\}/g);
    if (endifMatches) {
      endifMatches.forEach(() => {
        if (ifStack.length === 0) {
          console.log(`${filePath}:${lineNo}: error: лишний {endif}`);
        } else {
          ifStack.pop();
        }
      });
    }

    // Проверка {foreach}
    const foreachMatches = line.match(/\{foreach\s+from=\$[^\s]+\s+item=\$[^\s]+\}/g);
    if (foreachMatches) {
      foreachMatches.forEach(() => foreachStack.push(lineNo));
    }
    // Проверка {endforeach}
    const endforeachMatches = line.match(/\{endforeach\}/g);
    if (endforeachMatches) {
      endforeachMatches.forEach(() => {
        if (foreachStack.length === 0) {
          console.log(`${filePath}:${lineNo}: error: лишний {endforeach}`);
        } else {
          foreachStack.pop();
        }
      });
    }

    // Проверка {include file="..."}
    const includeMatches = line.match(/\{include file="([^"]+)"\}/g);
    if (includeMatches) {
      includeMatches.forEach(match => {
        const filePathInTemplate = match.match(/"([^"]+)"/)[1];
        const fullPath = path.join('d:/vkinoniGrup/vkinoni.ru/templates/Vkinoni-white', filePathInTemplate);
        if (!fs.existsSync(fullPath)) {
          console.log(`${filePath}:${lineNo}: error: файл не найден в include: ${filePathInTemplate}`);
        }
      });
    }
  });

  if (ifStack.length > 0) {
    console.log(`${filePath}: error: не закрытый {if} на строке: ${ifStack.join(', ')}`);
  }
  if (foreachStack.length > 0) {
    console.log(`${filePath}: error: не закрытый {foreach} на строке: ${foreachStack.join(', ')}`);
  }
}

// Пример: node check-syntax.js file.tpl
const file = process.argv[2];
if (file) {
  checkFile(file);
} else {
  console.log('Укажите файл: node check-syntax.js <file>');
}