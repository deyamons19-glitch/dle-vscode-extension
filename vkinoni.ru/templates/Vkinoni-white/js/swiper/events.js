/**
 * Swiper Events Module
 * Модуль для управления событиями
 */

export const Events = {
  init() {
    this.events = {};
    
    // Инициализация встроенных событий
    this.on('init', this.onInit.bind(this));
    this.on('destroy', this.onDestroy.bind(this));
  },
  
  on(event, handler) {
    if (!this.events[event]) {
      this.events[event] = [];
    }
    
    this.events[event].push(handler);
  },
  
  off(event, handler) {
    if (!this.events[event]) return;
    
    if (handler) {
      const index = this.events[event].indexOf(handler);
      if (index > -1) {
        this.events[event].splice(index, 1);
      }
    } else {
      delete this.events[event];
    }
  },
  
  emit(event, ...args) {
    if (this.events[event]) {
      this.events[event].forEach(handler => {
        handler.apply(this, args);
      });
    }
    
    // Вызов обработчика из параметров, если он определен
    const paramName = `on${event.charAt(0).toUpperCase() + event.slice(1)}`;
    if (this.params[paramName]) {
      this.params[paramName].apply(this, args);
    }
  },
  
  once(event, handler) {
    const onceHandler = (...args) => {
      handler.apply(this, args);
      this.off(event, onceHandler);
    };
    
    this.on(event, onceHandler);
  },
  
  onInit() {
    console.log('Swiper initialized');
  },
  
  onDestroy() {
    console.log('Swiper destroyed');
  }
};