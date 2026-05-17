/**
 * Swiper Autoplay Module
 * Модуль автопрокрутки слайдов
 */

export const Autoplay = {
  init() {
    this.autoplay = {
      enabled: this.params.autoplay.enabled,
      delay: this.params.autoplay.delay,
      running: false,
      timeoutId: null
    };
    
    if (this.autoplay.enabled) {
      this.startAutoplay();
    }
  },
  
  startAutoplay() {
    if (!this.autoplay.enabled || this.autoplay.running) return;
    
    this.autoplay.running = true;
    this.autoplay.timeoutId = setTimeout(() => {
      this.slideNext();
      this.startAutoplay();
    }, this.autoplay.delay);
  },
  
  stopAutoplay() {
    if (this.autoplay.timeoutId) {
      clearTimeout(this.autoplay.timeoutId);
      this.autoplay.timeoutId = null;
    }
    this.autoplay.running = false;
  },
  
  toggleAutoplay() {
    if (this.autoplay.running) {
      this.stopAutoplay();
    } else {
      this.startAutoplay();
    }
  },
  
  destroy() {
    this.stopAutoplay();
  }
};