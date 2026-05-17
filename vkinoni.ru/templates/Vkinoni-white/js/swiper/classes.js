/**
 * Swiper Classes Module
 * Модуль для управления классами компонента
 */

export const Classes = {
  init() {
    this.classes = {
      container: 'swiper-container',
      wrapper: 'swiper-wrapper',
      slide: 'swiper-slide',
      initialized: 'swiper-initialized',
      horizontal: 'swiper-horizontal',
      vertical: 'swiper-vertical',
      rtl: 'swiper-rtl',
      android: 'swiper-android',
      ios: 'swiper-ios'
    };
    
    this.addClasses();
  },
  
  addClasses() {
    // Добавляем основные классы
    this.el.classList.add(this.classes.container);
    
    // Направление
    if (this.params.direction === 'horizontal') {
      this.el.classList.add(this.classes.horizontal);
    } else {
      this.el.classList.add(this.classes.vertical);
    }
    
    // RTL
    if (this.params.rtl) {
      this.el.classList.add(this.classes.rtl);
    }
    
    // Платформа
    if (this.isAndroid) {
      this.el.classList.add(this.classes.android);
    } else if (this.isIOS) {
      this.el.classList.add(this.classes.ios);
    }
    
    // Инициализирован
    this.el.classList.add(this.classes.initialized);
    
    // Добавляем классы из параметров
    if (this.params.containerClass) {
      this.el.classList.add(this.params.containerClass);
    }
    
    this.emit('addClasses');
  },
  
  removeClasses() {
    // Удаляем основные классы
    Object.values(this.classes).forEach(className => {
      this.el.classList.remove(className);
    });
    
    // Удаляем пользовательские классы
    if (this.params.containerClass) {
      this.el.classList.remove(this.params.containerClass);
    }
    
    this.emit('removeClasses');
  },
  
  updateClasses() {
    // Обновляем классы при изменении состояния
    this.slides.forEach((slide, index) => {
      slide.classList.remove('swiper-slide-active');
      slide.classList.remove('swiper-slide-next');
      slide.classList.remove('swiper-slide-prev');
      
      if (index === this.activeIndex) {
        slide.classList.add('swiper-slide-active');
      } else if (index === this.activeIndex + 1) {
        slide.classList.add('swiper-slide-next');
      } else if (index === this.activeIndex - 1) {
        slide.classList.add('swiper-slide-prev');
      }
    });
    
    this.emit('updateClasses');
  }
};