var kodikPlayer = {
  player: function(src, activeElement) {
    var videoContainer = document.getElementById("ks-video");
    if (!videoContainer) return;

    // Очистка iframe
    videoContainer.innerHTML = "";
    var iframe = document.createElement("iframe");
    iframe.src = src;
    iframe.width = "100%";
    iframe.height = "100%";
    iframe.setAttribute("border", "0");
    iframe.setAttribute("frameborder", "0");
    iframe.setAttribute("scrolling", "no");
    iframe.setAttribute("allowfullscreen", "true");
    iframe.setAttribute("allow", "autoplay *; fullscreen *");
    videoContainer.appendChild(iframe);

    // Сброс активных эпизодов
    var episodesSpans = document.getElementById("ks-episodes");
    if (episodesSpans) {
      var spans = episodesSpans.getElementsByTagName("span");
      for (var i = 0; i < spans.length; i++) {
        spans[i].removeAttribute("class");
      }
    }

    if (activeElement) {
      activeElement.setAttribute("class", "active");
    }
  },

  setseason: function(seasonId, el) {
    $("#ks-seasons span").removeClass("active");
    $(el).addClass("active");

    $('#ks-translations span').hide();
    $('.translatedseason_' + seasonId).show();

    $('.translatedseason_' + seasonId).eq(0).click();
  },

  season: function(seasonId, el, directLink) {
    $("#ks-translations span").removeClass("active");
    $(el).addClass("active");

    if (directLink) {
      $("#ks-episodes, .ks-prev-button, .ks-next-button").hide();
      $('#ks-player-container').css("height", "460px");
      $('#ks-video').css("bottom", "0px");
      this.player(directLink);
      return false;
    }

    $('#ks-episodes li').hide();
    $('#season' + seasonId).css("left", "0").show();
    $('#season' + seasonId + ' span').eq(0).click();

    kodikSliderSeason = seasonId;
    kodikSlider.moveEpisode(1, 0);
  },

  show: function(isReady, hideSeasons, hideEpisodes) {
    if (!isReady) return false;

    if (hideEpisodes) {
      $("#ks-episodes, .ks-prev-button, .ks-next-button").hide();
      $('#ks-player-container').css("height", "460px");
      $('#ks-video').css("bottom", "0px");
    }
    if (hideSeasons) {
      $("#ks-seasons").hide();
    }

    $('#ks-seasons span').eq(0).click();
  }
};