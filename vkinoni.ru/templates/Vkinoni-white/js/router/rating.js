// RATING COLOR
$(".rating-color").each(function () {
    var $this = $(this);
    var rating = parseFloat($this.text());
    if (!isNaN(rating)) {
        if (rating < 4) {
            $this.addClass("low");
        } else if (rating < 7) {
            $this.addClass("middle");
        }
    }
});