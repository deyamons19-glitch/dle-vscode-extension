/**
 * Swiper Main Module (Router)
 * Основной модуль Swiper - роутер для всех модулей
 */

// Импорт модулей из подпапки swiper
import SwiperCore from './swiper/core.js';
import { init, initModules } from './swiper/init.js';
import { update } from './swiper/update.js';
import { destroy } from './swiper/destroy.js';

// Расширение основного класса Swiper методами модулей
Object.assign(SwiperCore.prototype, {
  init,
  initModules,
  update,
  destroy
});

// Экспорт основного класса Swiper
export default SwiperCore;

// Экспорт для совместимости с существующим кодом
export class Swiper extends SwiperCore {
  constructor(el, params = {}) {
    super();
    // Совместимость с существующим конструктором
    if (el) {
      this.el = typeof el === 'string' ? document.querySelector(el) : el;
      this.params = {
        direction: 'horizontal',
        loop: false,
        speed: 300,
        effect: 'slide',
        autoplay: { enabled: false, delay: 3000 },
        navigation: { nextEl: null, prevEl: null },
        pagination: { el: null },
        onInit: null,
        onDestroy: null,
        onSlideChange: null,
        ...params
      };
      
      this.activeIndex = 0;
      this.width = 0;
      this.height = 0;
      this.translate = 0;
      this.isHorizontal = () => this.params.direction === 'horizontal';
      
      this.isAndroid = /android/i.test(navigator.userAgent);
      this.isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
      
      this.initModules();
      this.init();
    }
  }
}