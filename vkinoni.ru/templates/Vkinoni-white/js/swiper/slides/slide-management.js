/**
 * slide-management.js
 * Модуль управления слайдами (добавление, удаление)
 */

export const slideManagement = {
  appendSlide(slide) {
    if (typeof slide === 'string') {
      const div = document.createElement('div');
      div.classList.add('swiper-slide');
      div.innerHTML = slide;
      slide = div;
    }

    this.el.querySelector('.swiper-wrapper').appendChild(slide);
    this.slides.push(slide);
    this.update();
  },

  removeSlide(index) {
    if (index >= 0 && index < this.slides.length) {
      this.slides[index].remove();
      this.slides.splice(index, 1);

      if (this.activeIndex >= this.slides.length) {
        this.activeIndex = this.slides.length - 1;
      }

      this.update();
    }
  }
};