// Функционал расчета ширины кнопок
kodikSlider.calculateButtonWidth = function(button) {
  if (!button) return 0;
  var style = window.getComputedStyle(button);
  return button.offsetWidth +
         parseFloat(style.marginLeft || 0) +
         parseFloat(style.marginRight || 0);
};