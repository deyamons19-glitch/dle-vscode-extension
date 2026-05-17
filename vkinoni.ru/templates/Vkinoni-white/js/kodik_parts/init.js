// Инициализация
jQuery(document).ready(function($) {
  $("#ks-episodes").touchwipe({
    wipeLeft: function() {
      kodikSlider.moveEpisode(0);
    },
    wipeRight: function() {
      kodikSlider.moveEpisode(1);
    },
    min_move_x: 20,
    min_move_y: 20,
    preventDefaultEvents: true
  });

  if (typeof window.kodikserials_ready !== 'undefined' &&
      typeof window.kodikserials_noseasons !== 'undefined' &&
      typeof window.kodikserials_noepisodes !== 'undefined') {

    kodikPlayer.show(kodikserials_ready, kodikserials_noseasons, kodikserials_noepisodes);
    ksloadsettings();

    window.laststatesaver = setInterval(kssavesettings, 10000);
  }
});