// Сохранение состояния
var postitem = "kodikserials_post_" + (window.kodikserials_newsid || 'unknown');

function kssavesettings() {
  if (!ksIsLocalStorageSupported()) return;

  var data = [{
    saved_season: $("#ks-seasons span.active").index(),
    saved_translation: $("#ks-translations span.active").index(),
    saved_episodes: $("#ks-episodes span.active").index(),
    saved_episodes_subhelper: $("#ks-episodes span.active").parent('li').index()
  }];

  try {
    localStorage.setItem(postitem, JSON.stringify(data));
  } catch (e) {
    console.warn("Failed to save to localStorage", e);
  }
}

function ksloadsettings() {
  if (!ksIsLocalStorageSupported()) return;

  var stored = localStorage.getItem(postitem);
  if (!stored) return;

  var data;
  try {
    data = JSON.parse(stored);
  } catch (e) {
    console.error("Failed to parse saved settings", e);
    return;
  }

  if (!data || !data[0]) return;

  var saved = data[0];

  // Восстановить сезон
  if (saved.saved_season >= 0) {
    var $seasonBtn = $("#ks-seasons span").eq(saved.saved_season);
    if ($seasonBtn.length) {
      $seasonBtn.click();
      kodikSliderSeason = saved.saved_season; // Критично!
    }
  }

  // Восстановить озвучку
  if (saved.saved_translation >= 0) {
    var $transBtn = $("#ks-translations span").eq(saved.saved_translation);
    if ($transBtn.length) {
      $transBtn.click();
    }
  }

  // Восстановить эпизод
  if (saved.saved_episodes_subhelper >= 0) {
    var $episodeLi = $("#ks-episodes li").eq(saved.saved_episodes_subhelper);
    if ($episodeLi.length) {
      $episodeLi.css({ 'left': '0px', 'display': 'list-item' });
      var $epSpan = $episodeLi.find("span").eq(saved.saved_episodes);
      if ($epSpan.length) {
        $epSpan.click();
      }
    }
  }

  // Подвинуть слайдер к сохранённому эпизоду
  var episodeList = document.getElementById("season" + kodikSliderSeason);
  if (episodeList && saved.saved_episodes !== undefined) {
    kodikSlider.moveEpisode(0, saved.saved_episodes);
  }
}

function ksIsLocalStorageSupported() {
  try {
    var test = 'test_local_storage_9E9kxc6aDSd';
    localStorage.setItem(test, test);
    localStorage.removeItem(test);
    return true;
  } catch (e) {
    return false;
  }
}

// Очистка интервала при уходе со страницы
window.addEventListener('beforeunload', function() {
  if (window.laststatesaver) {
    clearInterval(window.laststatesaver);
  }
});