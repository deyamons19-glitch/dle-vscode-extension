// Роутер скриптов для шаблона Vkinoni-white
// Все модули подключаются через этот центральный файл.

// Функция для динамической загрузки скрипта
function loadScript(src) {
    return new Promise((resolve, reject) => {
        if (document.querySelector(`script[src="${src}"]`)) {
            resolve();
            return;
        }
        const script = document.createElement('script');
        script.src = src;
        script.async = false; // Гарантирует порядок выполнения
        script.onload = resolve;
        script.onerror = reject;
        document.head.appendChild(script);
    });
}

// Список модулей для загрузки
const modules = [
    "js/router/swiper-slider.js",
    "js/router/modal.js",
    "js/router/header.js",
    "js/router/theme-switcher.js",
    "js/router/rating.js",
    "js/router/tabs.js",
    "js/router/comments.js",
    "js/router/update-date.js"
];

// Загрузка модулей по порядку
(async () => {
    for (const module of modules) {
        try {
            await loadScript(module);
        } catch (error) {
            console.error(`Ошибка загрузки модуля: ${module}`, error);
        }
    }
})();