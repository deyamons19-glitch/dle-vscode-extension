// Функционал управления состоянием кнопок
kodikSlider.updateButtonsState = function(episodesList, nextBtn, prevBtn, episodes, totalCount) {
  var visibleCount = this.countVisibleEpisodes(episodes, kodikSliderOffset);
  var isLastVisible = (kodikSliderOffset + visibleCount) >= totalCount;

  $(nextBtn).toggleClass("disabled", isLastVisible);
  $(prevBtn).toggleClass("disabled", kodikSliderOffset === 0);
};