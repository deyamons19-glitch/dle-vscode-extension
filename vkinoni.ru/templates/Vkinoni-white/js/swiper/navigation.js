/**
 * Swiper Navigation Module
 * Управление навигацией: prev/next кнопки
 */

export const Navigation = {
  init(swiper) {
    this.swiper = swiper;
    this.params = swiper.params.navigation;
    
    if (this.params.nextEl) {
      this.nextEl = document.querySelector(this.params.nextEl);
      this.nextEl.addEventListener('click', () => {
        swiper.slideNext();
      });
    }
    
    if (this.params.prevEl) {
      this.prevEl = document.querySelector(this.params.prevEl);
      this.prevEl.addEventListener('click', () => {
        swiper.slidePrev();
      });
    }
    
    console.log('Navigation module initialized');
  },
  
  update() {
    // Обновление состояния кнопок
    if (this.swiper.isBeginning) {
      this.prevEl?.classList.add('disabled');
    } else {
      this.prevEl?.classList.remove('disabled');
    }
    
    if (this.swiper.isEnd) {
      this.nextEl?.classList.add('disabled');
    } else {
      this.nextEl?.classList.remove('disabled');
    }
  }
};