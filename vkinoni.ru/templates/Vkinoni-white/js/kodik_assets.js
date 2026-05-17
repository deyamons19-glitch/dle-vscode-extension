// Kodik Player Assets - Main Entry Point (Router)
// Этот файл служит в качестве роутера/загрузчика для всех модулей Kodik плеера
// Все основные функции разделены на отдельные файлы в папке kodik_parts

// Загрузка модулей Kodik плеера в правильном порядке
(function() {
  // Путь к папке с модулями
  var basePath = '/templates/Vkinoni-white/js/kodik_parts/';
  
  // Функция для динамической загрузки скриптов
  function loadScript(src, callback) {
    var script = document.createElement('script');
    script.type = 'text/javascript';
    script.src = src;
    script.onload = callback;
    script.onerror = function() {
      console.error('Failed to load script: ' + src);
      if (callback) callback();
    };
    document.head.appendChild(script);
  }

  // Загрузка модулей в правильном порядке
  // 1. Глобальные переменные
  loadScript(basePath + 'variables.js', function() {
    // 2. Основной функционал плеера
    loadScript(basePath + 'player.js', function() {
      // 3. Слайдер эпизодов
      loadScript(basePath + 'slider.js', function() {
        // 4. Touchwipe плагин для свайпов
        loadScript(basePath + 'touchwipe.js', function() {
          // 5. Функции сохранения состояния
          loadScript(basePath + 'storage.js', function() {
            // 6. Инициализация
            loadScript(basePath + 'init.js', function() {
              // Все модули загружены
              console.log('Kodik Player modules loaded successfully');
            });
          });
        });
      });
    });
  });
})();