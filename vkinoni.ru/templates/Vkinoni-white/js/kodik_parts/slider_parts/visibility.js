// Функционал подсчета видимых эпизодов
kodikSlider.countVisibleEpisodes = function(episodes, offset) {
  var containerWidth = document.getElementById("ks-episodes").offsetWidth;
  var totalWidth = 0;
  var buttonsShown = 0;
  var count = episodes.length;

  // Вперёд от offset
  for (var i = offset; i < count; i++) {
    var width = this.calculateButtonWidth(episodes[i]);
    if (totalWidth + width < containerWidth) {
      totalWidth += width;
      buttonsShown++;
    } else {
      break;
    }
  }

  // Назад, если места осталось
  if (containerWidth - totalWidth > 0 && offset > 0) {
    for (var i = offset - 1; i >= 0; i--) {
      var width = this.calculateButtonWidth(episodes[i]);
      if (totalWidth + width < containerWidth) {
        totalWidth += width;
        buttonsShown++;
      } else {
        break;
      }
    }
  }

  return buttonsShown;
};