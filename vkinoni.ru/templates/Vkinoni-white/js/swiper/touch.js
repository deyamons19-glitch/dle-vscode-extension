/**
 * Swiper Touch Module
 * Модуль для обработки сенсорных и мышиных событий
 */

export const Touch = {
  init() {
    this.touches = {
      startX: 0,
      startY: 0,
      currentX: 0,
      currentY: 0,
      diff: 0,
      isTouched: false,
      allowTouchCallbacks: false
    };
    
    this.listeners = {
      start: this.onTouchStart.bind(this),
      move: this.onTouchMove.bind(this),
      end: this.onTouchEnd.bind(this)
    };
    
    this.el.addEventListener('touchstart', this.listeners.start);
    this.el.addEventListener('touchmove', this.listeners.move, { passive: false });
    this.el.addEventListener('touchend', this.listeners.end);
    
    // Поддержка мыши
    if (!this.params.onlyInTouch) {
      this.el.addEventListener('mousedown', this.listeners.start);
      document.addEventListener('mousemove', this.listeners.move, { passive: false });
      document.addEventListener('mouseup', this.listeners.end);
    }
    
    console.log('Touch module initialized');
  },
  
  onTouchStart(e) {
    const touch = e.touches ? e.touches[0] : e;
    this.touches.startX = touch.clientX;
    this.touches.startY = touch.clientY;
    this.touches.currentX = touch.clientX;
    this.touches.currentY = touch.clientY;
    this.touches.isTouched = true;
    this.touches.allowTouchCallbacks = true;
  },
  
  onTouchMove(e) {
    if (!this.touches.isTouched) return;
    
    const touch = e.touches ? e.touches[0] : e;
    this.touches.currentX = touch.clientX;
    this.touches.currentY = touch.clientY;
    
    const diffX = this.touches.currentX - this.touches.startX;
    const diffY = this.touches.currentY - this.touches.startY;
    
    this.touches.diff = this.isHorizontal() ? diffX : diffY;
    
    if (!this.touches.allowTouchCallbacks) return;
    
    if (this.isHorizontal() ? diffX > 0 : diffY > 0) {
      // Свайп вправо/вниз
      if (this.isBeginning && !this.params.loop) return;
      this.setTranslate(this.translate + this.touches.diff);
    } else {
      // Свайп влево/вверх
      if (this.isEnd && !this.params.loop) return;
      this.setTranslate(this.translate + this.touches.diff);
    }
    
    this.emit('touchMove', e);
  },
  
  onTouchEnd() {
    if (!this.touches.isTouched) return;
    
    this.touches.isTouched = false;
    
    if (Math.abs(this.touches.diff) > 50) {
      if (this.touches.diff > 0) {
        this.slidePrev();
      } else {
        this.slideNext();
      }
    } else {
      // Небольшой свайп - возвращаемся
      this.setTranslate(this.translate);
    }
    
    this.touches.diff = 0;
  },
  
  destroy() {
    this.el.removeEventListener('touchstart', this.listeners.start);
    this.el.removeEventListener('touchmove', this.listeners.move);
    this.el.removeEventListener('touchend', this.listeners.end);
    
    if (!this.params.onlyInTouch) {
      this.el.removeEventListener('mousedown', this.listeners.start);
      document.removeEventListener('mousemove', this.listeners.move);
      document.removeEventListener('mouseup', this.listeners.end);
    }
  }
};