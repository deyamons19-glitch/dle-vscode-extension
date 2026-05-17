/**
 * Swiper Slides Router
 * Роутер для модулей управления слайдами
 * Экспортирует все модули из папки slides
 */

// Импорт модулей из подпапки
import { slideClasses } from './slides/slide-classes.js';
import { slideNavigation } from './slides/slide-navigation.js';
import { slideManagement } from './slides/slide-management.js';

// Объединяем функциональность в один объект
export const Slides = {
  ...slideClasses,
  ...slideNavigation,
  ...slideManagement,
  
  // Инициализация модуля
  init() {
    this.initSlideClasses();
    this.initSlideNavigation();
    this.initSlideManagement();
    this.update();
  }
};