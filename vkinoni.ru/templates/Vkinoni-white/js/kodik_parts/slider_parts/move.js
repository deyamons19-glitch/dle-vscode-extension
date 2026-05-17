// Функционал перемещения по эпизодам
kodikSlider.moveEpisode = function(direction, toEpisode) {
  if (toEpisode === undefined) toEpisode = false;

  var episodesList = document.getElementById("season" + kodikSliderSeason);
  if (!episodesList) return;

  var episodes = episodesList.querySelectorAll("span");
  var count = episodes.length;
  var nextBtn = document.querySelector(".ks-next-button");
  var prevBtn = document.querySelector(".ks-prev-button");

  if (count === 0) return;

  var visibleCount = this.countVisibleEpisodes(episodes, kodikSliderOffset);
  var maxSlide = visibleCount - 1;

  // Вправо
  if (direction === 0) {
    var hiddenAfter = count - visibleCount - kodikSliderOffset;
    if (hiddenAfter > 0) {
      var slideBy = hiddenAfter > maxSlide ? maxSlide : hiddenAfter;
      kodikSliderOffset += slideBy;

      if (toEpisode !== false) {
        var afterTarget = count - (toEpisode + 1);
        if (afterTarget < (visibleCount - 2)) {
          kodikSliderOffset = toEpisode - (visibleCount - (afterTarget + 2));
        } else {
          kodikSliderOffset = toEpisode;
        }
      }

      if (kodikSliderOffset < 0) kodikSliderOffset = 0;
      episodesList.style.left = -(episodes[kodikSliderOffset].offsetLeft - 1) + "px";
    }
  }

  // Влево
  if (direction === 1) {
    if (kodikSliderOffset > 0) {
      var slideBy = kodikSliderOffset > maxSlide ? maxSlide : kodikSliderOffset;
      kodikSliderOffset -= slideBy;

      if (toEpisode !== false) {
        kodikSliderOffset = toEpisode;
      }
      if (kodikSliderOffset < 0) kodikSliderOffset = 0;
      episodesList.style.left = -(episodes[kodikSliderOffset].offsetLeft - 1) + "px";
    }
  }

  this.updateButtonsState(episodesList, nextBtn, prevBtn, episodes, count);
};