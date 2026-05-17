/**
 * slide-navigation.js
 * Модуль навигации между слайдами
 */

export const slideNavigation = {
  
  next() {
    if (this.isEnd) return;
    
    this.activeIndex++;
    
    if (this.params.loop) {
      // Реализация циклической навигации
      if (this.activeIndex >= this.slides.length) {
        this.activeIndex = 0;
      }
    }
    
    this.update();
    this.emit('slideNext');
  },
  
  prev() {
    if (this.isBeginning) return;
    
    this.activeIndex--;
    
    if (this.params.loop) {
      // Реализация циклической навигации
      if (this.activeIndex < 0) {
        this.activeIndex = this.slides.length - 1;
      }
    }
    
    this.update();
    this.emit('slidePrev');
  },
  
  slideTo(index) {
    // Ограничиваем индекс допустимыми значениями
    const safeIndex = Math.max(0, Math.min(index, this.slides.length - 1));
    
    if (this.activeIndex === safeIndex) return;
    
    this.activeIndex = safeIndex;
    this.update();
    this.emit('slideChange', safeIndex);
  },
  
  slideToLoop(index) {
    if (!this.params.loop) {
      this.slideTo(index);
      return;
    }
    
    // В циклическом режиме нужно учитывать дубликаты слайдов
    const realIndex = index % (this.slides.length - 2);
    this.slideTo(realIndex);
  }
};