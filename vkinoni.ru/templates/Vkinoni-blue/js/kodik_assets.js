var d = 0, kodikSliderSeason = 0, g = 70, kodikSliderOffset = 0;

!function(a, b) {
  h = {
    player: function(a, d) {
      b.getElementById("ks-video").innerHTML = "";
      var e = b.createElement("iframe");
      if (e.src = a,
        e.width = "100%",
        e.height = "100%",
        e.setAttribute("border", "0"),
        e.setAttribute("frameborder", "0"),
        e.setAttribute("scrolling", "no"),
        e.setAttribute("allowfullscreen", "true"),
        e.setAttribute("allow", "autoplay *; fullscreen *"),
        b.getElementById("ks-video").appendChild(e),
        b.getElementById("ks-episodes")) {
        c = b.getElementById("ks-episodes").getElementsByTagName("span");
        for (var f = 0; f < c.length; f++)
          c[f].removeAttribute("class")
      };
      if (d) {
        d.setAttribute("class", "active");
      }
    }, // work fine
    setseason: function(a, d) {

      $("#ks-seasons span").removeClass("active");
      $(d).addClass( "active" );

      $('#ks-translations span').hide();
      $('.translatedseason_' + a).show();

      $('.translatedseason_' + a).eq(0).click();
    },
    season: function(a, d, c) {

      $("#ks-translations span").removeClass("active");
      $(d).addClass( "active" );

      if (c) {
        $("#ks-episodes, .ks-prev-button, .ks-next-button").hide(), $('#ks-player-container').css("height", "460px"), $('#ks-video').css("bottom", "0px");
        this.player(c);
        return false;
      }

      $('#ks-episodes li').hide();

      $('#season' + a).css( "left", "0" ).show();
      $('#season' + a + ' span').eq(0).click();

      kodikSliderSeason = a;

      this.moveEpisode(1, 0);
    },
    show: function(a, c, z) {

      if(!a) return false;
      if(z) $("#ks-episodes, .ks-prev-button, .ks-next-button").hide(), $('#ks-player-container').css("height", "460px"), $('#ks-video').css("bottom", "0px");
      if(c) $("#ks-seasons").hide();

      $('#ks-seasons span').eq(0).click();

    },
    moveEpisode: function(a, toEpisode) {
      if (toEpisode === undefined) toEpisode = false;

      var episodes = document.getElementById("season" + kodikSliderSeason);
      var episodesElements = episodes.querySelectorAll("span");
      var episodesCount = episodesElements.length;

      var nextButton = document.querySelector(".ks-next-button");
      var prevButton = document.querySelector(".ks-prev-button");
      var visibleEpisodes = countVisibleEpisodes(kodikSliderOffset);
      var maxSlide = visibleEpisodes - 1;

      // Right
      if (a === 0) {
        var hiddenEpisodes = episodesCount - visibleEpisodes - kodikSliderOffset;

        if (hiddenEpisodes > 0) {
          var slideEpisodes = hiddenEpisodes > maxSlide ? maxSlide : hiddenEpisodes;
          kodikSliderOffset += slideEpisodes;

          if (toEpisode !== false) {
            var episodesAfter = episodesCount - (toEpisode + 1); // `toEpisode` is index

            // Not slide too far
            if (episodesAfter < (visibleEpisodes - 2)) {
              kodikSliderOffset = toEpisode - (visibleEpisodes - (episodesAfter + 2));
            } else {
              kodikSliderOffset = toEpisode;
            }
          }

          if (kodikSliderOffset < 0) kodikSliderOffset = 0;
          episodes.style.left = -(episodesElements[kodikSliderOffset].offsetLeft - 1) + "px";
        }

        updateButtonsState();
      }

      // Left
      if (a === 1) {
        if (kodikSliderOffset > 0) {
          var slideEpisodes = kodikSliderOffset > maxSlide ? maxSlide : kodikSliderOffset;
          kodikSliderOffset -= slideEpisodes;

          if (toEpisode !== false) kodikSliderOffset = toEpisode;
          if (kodikSliderOffset < 0) kodikSliderOffset = 0;
          episodes.style.left = -(episodesElements[kodikSliderOffset].offsetLeft - 1) + "px";
        }

        updateButtonsState();
      }

      function countVisibleEpisodes(offset) {
        var blockWidth = document.getElementById("ks-episodes").offsetWidth;
        var widthSum = 0;
        var lastButtonWidth = 0;
        var buttonsCount = 0;

        for (var i = offset; i < episodesCount; i++) {
          var buttonWidth = calculateButtonWidth(episodesElements[i]);
          if (widthSum + buttonWidth < blockWidth) {
            widthSum += buttonWidth;
            buttonsCount += 1;
          } else {
            break;
          }
        }

        // Count previous episodes if there are not enough episodes after
        if (blockWidth - widthSum > lastButtonWidth) {
          for (var i = (offset - 1); i >= 0; i--) {
            var buttonWidth = calculateButtonWidth(episodesElements[i]);
            if (widthSum + buttonWidth < blockWidth) {
              widthSum += buttonWidth;
              buttonsCount += 1;
            } else {
              break;
            }
          }
        }
        
        return buttonsCount;
      }

		function calculateButtonWidth(button) {
			if (!button) {
				return 0;
			}

			var buttonRect = button.getBoundingClientRect();
			var buttonStyle = button.currentStyle || window.getComputedStyle(button);
			return (buttonRect.right - buttonRect.left) + parseFloat(buttonStyle.marginLeft) + parseFloat(buttonStyle.marginRight);
		}

      function updateButtonsState() {
        visibleEpisodes = countVisibleEpisodes(kodikSliderOffset);
        if ((kodikSliderOffset + visibleEpisodes) >= episodesCount) $(nextButton).addClass("disabled");
        if ((kodikSliderOffset + visibleEpisodes) < episodesCount) $(nextButton).removeClass("disabled");

        if (kodikSliderOffset === 0) $(prevButton).addClass("disabled");
        if (kodikSliderOffset !== 0) $(prevButton).removeClass("disabled");
      }
    }
  },
  "undefined" != a.kodikSlider && (a.kodikSlider = h)
}(window, document);

!function(t) {
  t.fn.touchwipe = function(e) {
    var s = {
      min_move_x: 20,
      min_move_y: 20,
      wipeLeft: function() {},
      wipeRight: function() {},
      wipeUp: function() {},
      wipeDown: function() {},
      preventDefaultEvents: !0
    };
    return e && t.extend(s, e),
      this.each(function() {
        var u, c, h = !1;
        function a() {
          this.removeEventListener("touchmove", t),
            u = null,
            h = !1
        }
        function t(e) {
          if (s.preventDefaultEvents && e.preventDefault(),
            h) {
            var t = e.touches[0].pageX
              , n = e.touches[0].pageY
              , i = u - t
              , o = c - n;
            Math.abs(i) >= s.min_move_x ? (a(),
              0 < i ? s.wipeLeft() : s.wipeRight()) : Math.abs(o) >= s.min_move_y && (a(),
              0 < o ? s.wipeDown() : s.wipeUp())
          }
        }
        "ontouchstart"in document.documentElement && this.addEventListener("touchstart", function(e) {
          1 == e.touches.length && (u = e.touches[0].pageX,
            c = e.touches[0].pageY,
            h = !0,
            this.addEventListener("touchmove", t, !1))
        }, !1)
      }),
      this
  }
}(jQuery);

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

  if (window.kodikserials_ready !== undefined && window.kodikserials_noseasons !== undefined && window.kodikserials_noepisodes !== undefined) {
    kodikSlider.show(kodikserials_ready, kodikserials_noseasons, kodikserials_noepisodes);
    ksloadsettings();
    var laststatesaver = setInterval(kssavesettings, 10000);
  }
});

var postitem = "kodikserials_post_" + kodikserials_newsid;
function kssavesettings() {
  if (!ksIsLocalStorageSupported()) return;
	var temp_ksarr = [];
	
	temp_ksarr.push({
		'saved_season': $("#ks-seasons").find("span.active").index(),
		'saved_translation': $("#ks-translations").find("span.active").index(),
		'saved_episodes': $("#ks-episodes").find("span.active").index(),
		'saved_episodes_subhelper': $("#ks-episodes").find("span.active").parent('li').index(),
	});
	
	localStorage.setItem(postitem, JSON.stringify(temp_ksarr));
}

function ksloadsettings() {
  if (!ksIsLocalStorageSupported()) return;
	if (localStorage.getItem(postitem)) {
		var storedkodik = JSON.parse(localStorage.getItem(postitem));
		
		$("#ks-seasons span").eq(storedkodik[0]['saved_season']).click();
		$("#ks-translations span").eq(storedkodik[0]['saved_translation']).click();
		
		if (storedkodik[0]['saved_episodes_subhelper'] >= 0) {
			$("#ks-episodes li").eq(storedkodik[0]['saved_episodes_subhelper']).css('left: 0px; display: list-item;');
			$("#" + $("#ks-episodes li").eq(storedkodik[0]['saved_episodes_subhelper']).attr('id') + " span").eq(storedkodik[0]['saved_episodes']).click();
		}

    var episodes = document.getElementById("season" + kodikSliderSeason);
    if (episodes) kodikSlider.moveEpisode(0, storedkodik[0]['saved_episodes']);
  }
}

function ksIsLocalStorageSupported() {
  try {
    let key = "test_local_storage_9E9kxc6aDSd";
    window.localStorage.setItem(key, key);
    window.localStorage.removeItem(key);
    return true;
  } catch (e) {
    return false;
  }
}