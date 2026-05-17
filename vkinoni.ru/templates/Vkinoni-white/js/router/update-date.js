// UPD DATE
$(document).ready(function() {
    var newsContainer = $('.keep-upd_items');
    var today = new Date();
    var yesterday = new Date(today);
    yesterday.setDate(today.getDate() - 1);

    var newsList = $('.keep-upd_item').map(function() {
        return {
            date: $(this).data('date') || $(this).attr('date'), // поддержка data-date
            item: $(this).clone()
        };
    }).get();

    var groupedNews = {};
    $.each(newsList, function(index, news) {
        if (news.date) {
            if (!groupedNews[news.date]) {
                groupedNews[news.date] = [];
            }
            groupedNews[news.date].push(news.item);
        }
    });

    function formatDate(dateString) {
        var parts = dateString.split('-');
        var day = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var year = parseInt(parts[2], 10);
        var months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
                      'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
        return day + ' ' + months[month] + ' ' + year;
    }

    function checkDate(dateString) {
        var parts = dateString.split('-');
        var newsDate = new Date(parseInt(parts[2], 10), parseInt(parts[1], 10) - 1, parseInt(parts[0], 10));

        if (today.toDateString() === newsDate.toDateString()) {
            return 'сегодня';
        } else if (yesterday.toDateString() === newsDate.toDateString()) {
            return 'вчера';
        } else {
            return formatDate(dateString);
        }
    }

    // Сортировка дат: новые сверху
    var sortedDates = Object.keys(groupedNews).sort(function(a, b) {
        var [d1, m1, y1] = a.split('-').map(Number);
        var [d2, m2, y2] = b.split('-').map(Number);
        return new Date(y2, m2 - 1, d2) - new Date(y1, m1 - 1, d1); // по убыванию
    });

    var html = '';
    $.each(sortedDates, function(index, date) {
        var formattedDate = checkDate(date);
        html += '<div class="keep-upd_date">' + formattedDate + '</div>';
        $.each(groupedNews[date], function(i, item) {
            html += '<div class="keep-upd_item">' + item.html() + '</div>';
        });
    });

    newsContainer.html(html);
});