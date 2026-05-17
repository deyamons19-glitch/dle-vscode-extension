/**
 * Swiper Effect Module
 * Модуль для управления эффектами анимации
 */

export const Effect = {
  init() {
    this.effect = this.params.effect || 'slide';
    this.effects = {
      'slide': this.slideEffect,
      'fade': this.fadeEffect,
      'cube': this.cubeEffect,
      'coverflow': this.coverflowEffect,
      'flip': this.flipEffect
    };
    
    if (this.effects[this.effect]) {
      this.effects[this.effect].call(this);
    }
  },
  
  slideEffect() {
    // Эффект слайда (по умолчанию)
    this.setTransition(this.params.speed);
    this.setTranslate(this.translate);
  },
  
  fadeEffect() {
    // Эффект затухания
    this.slides.forEach((slide, index) => {
      const opacity = index === this.activeIndex ? 1 : 0;
      slide.style.opacity = opacity;
    });
  },
  
  cubeEffect() {
    // Эффект куба
    console.log('Cube effect');
  },
  
  coverflowEffect() {
    // Эффект coverflow
    console.log('Coverflow effect');
  },
  
  flipEffect() {
    // Эффект переворота
    console.log('Flip effect');
  },
  
  update() {
    if (this.effects[this.effect] && typeof this.effects[this.effect].update === 'function') {
      this.effects[this.effect].update.call(this);
    }
  }
};