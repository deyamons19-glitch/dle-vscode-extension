/**
 * slide-classes.js
 * Модуль управления классами слайдов
 */

export const slideClasses = {
  init() {
    this.slides = Array.from(this.el.querySelectorAll('.swiper-slide'));
    this.slidesClasses = {
      active: 'swiper-slide-active',
      next: 'swiper-slide-next',
      prev: 'swiper-slide-prev',
      duplicate: 'swiper-slide-duplicate'
    };
    
    this.update();
  },
  
  update() {
    // Сбрасываем классы
    this.slides.forEach(slide => {
      Object.values(this.slidesClasses).forEach(className => {
        slide.classList.remove(className);
      });
    });
    
    // Устанавливаем классы для текущего слайда
    if (this.slides[this.activeIndex]) {
      this.slides[this.activeIndex].classList.add(this.slidesClasses.active);
    }
    
    // Устанавливаем классы для следующего и предыдущего слайдов
    if (this.slides[this.activeIndex + 1]) {
      this.slides[this.activeIndex + 1].classList.add(this.slidesClasses.next);
    }
    
    if (this.slides[this.activeIndex - 1]) {
      this.slides[this.activeIndex - 1].classList.add(this.slidesClasses.prev);
    }
    
    // Обновляем индикаторы пагинации
    if (this.pagination) {
      this.pagination.update();
    }
    
    // Обновляем навигацию
    if (this.navigation) {
      this.navigation.update();
    }
    
    this.emit('slideChange');
  }
};