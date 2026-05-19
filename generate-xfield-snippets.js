const fs = require('fs');
const path = require('path');

// Прочитаем xfields.txt
const xfieldsPath = path.join(process.cwd(), '..', 'vkinoni.ru', 'engine', 'data', 'xfields.txt');
const content = fs.readFileSync(xfieldsPath, 'utf8');
const lines = content.split('\n');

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

// Для каждого поля
lines.forEach(line => {
  if (!line.trim()) return;
  const parts = line.split('|');
  const key = parts[0].trim();
  const title = parts[1].trim();

  // Сниппет: {xfgiven key}{xfvalue key}{/xfgiven}
  const name = `DLE XField ${key}`;
  const prefix = key.replace(/_id|_count|_type|_plus|_collaps|_videoseed|_world_art|_imdb|_kp|_tmdb|_cvh/g, '').split('_').pop();
  snippets[name] = {
    prefix: prefix,
    body: `{xfgiven ${key}}{xfvalue ${key}}{/xfgiven}`,
    description: `Поле: ${title}`
  };
});

// Сохраним
const outputPath = path.join(process.cwd(), 'snippets', 'xfields.json');
fs.writeFileSync(outputPath, JSON.stringify(snippets, null, 2), 'utf8');
console.log('Сниппеты XFields сгенерированы:', outputPath);