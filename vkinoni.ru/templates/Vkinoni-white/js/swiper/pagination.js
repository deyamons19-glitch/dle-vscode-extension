/**
 * Swiper Pagination Module
 * Модуль пагинации (точки-индикаторы)
 */

export const Pagination = {
  init() {
    this.slides = this.el.querySelectorAll('.swiper-slide');
    this.paginationEl = this.el.querySelector(this.params.pagination.el);
    
    if (!this.paginationEl) return;
    
    this.render();
    this.update();
    
    // Добавляем обработчики событий
    this.slides.forEach((slide, index) => {
      slide.addEventListener('click', () => {
        this.slideTo(index);
      });
    });
  },
  
  render() {
    if (!this.paginationEl) return;
    
    this.paginationEl.innerHTML = '';
    this.slides.forEach((_, index) => {
      const bullet = document.createElement('div');
      bullet.classList.add('swiper-pagination-bullet');
      if (index === 0) {
        bullet.classList.add('swiper-pagination-bullet-active');
      }
      this.paginationEl.appendChild(bullet);
    });
  },
  
  update() {
    if (!this.paginationEl) return;
    
    const bullets = this.paginationEl.querySelectorAll('.swiper-pagination-bullet');
    bullets.forEach((bullet, index) => {
      bullet.classList.remove('swiper-pagination-bullet-active');
      if (index === this.activeIndex) {
        bullet.classList.add('swiper-pagination-bullet-active');
      }
    });
  },
  
  slideTo(index) {
    this.activeIndex = index;
    this.setTranslate(-index * this.width);
    this.update();
    
    if (this.params.onSlideChange) {
      this.params.onSlideChange(index);
    }
  }
};