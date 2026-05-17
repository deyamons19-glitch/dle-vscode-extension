// Kodik Slider Module - Router
// Этот файл служит в качестве роутера/загрузчика для всех компонентов слайдера
// Все функции разделены на отдельные файлы в папке slider_parts

// Загрузка модулей слайдера в правильном порядке
(function() {
  // Путь к папке с модулями
  var basePath = '/templates/Vkinoni-white/js/kodik_parts/slider_parts/';
  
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

  // Инициализация объекта kodikSlider если он еще не существует
  window.kodikSlider = window.kodikSlider || {};

  // Загрузка модулей в правильном порядке
  // 1. Расчет ширины кнопок
  loadScript(basePath + 'width.js', function() {
    // 2. Подсчет видимых эпизодов
    loadScript(basePath + 'visibility.js', function() {
      // 3. Управление состоянием кнопок
      loadScript(basePath + 'buttons.js', function() {
        // 4. Перемещение по эпизодам
        loadScript(basePath + 'move.js', function() {
          // Все модули загружены
          console.log('Kodik Slider modules loaded successfully');
        });
      });
    });
  });
})();