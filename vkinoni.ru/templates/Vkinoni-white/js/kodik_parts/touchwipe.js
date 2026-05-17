// Touchwipe plugin
!function($) {
  $.fn.touchwipe = function(options) {
    var settings = {
      min_move_x: 20,
      min_move_y: 20,
      wipeLeft: function() {},
      wipeRight: function() {},
      wipeUp: function() {},
      wipeDown: function() {},
      preventDefaultEvents: true
    };

    $.extend(settings, options);

    return this.each(function() {
      var startX, startY, isMoving = false;

      function onTouchMove(e) {
        if (settings.preventDefaultEvents) e.preventDefault();
        if (!isMoving) return;

        var x = e.touches[0].pageX;
        var y = e.touches[0].pageY;
        var dx = startX - x;
        var dy = startY - y;

        if (Math.abs(dx) >= settings.min_move_x) {
          isMoving = false;
          this.removeEventListener("touchmove", onTouchMove);
          if (dx > 0) {
            settings.wipeLeft();
          } else {
            settings.wipeRight();
          }
        } else if (Math.abs(dy) >= settings.min_move_y) {
          isMoving = false;
          this.removeEventListener("touchmove", onTouchMove);
          if (dy > 0) {
            settings.wipeDown();
          } else {
            settings.wipeUp();
          }
        }
      }

      this.addEventListener("touchstart", function(e) {
        if (e.touches.length === 1) {
          startX = e.touches[0].pageX;
          startY = e.touches[0].pageY;
          isMoving = true;
          this.addEventListener("touchmove", onTouchMove, { passive: false });
        }
      }, { passive: true });
    });
  };
}(jQuery);