// SWIPER SLIDE
var swiper3 = new Swiper(".keep-big_two", {
    slidesPerView: 2,
    spaceBetween: 5,
});
var swiper2 = new Swiper(".keep-big_one", {
    spaceBetween: 20,
    navigation: {
        nextEl: ".keep-big .fa-chevron-right",
        prevEl: ".keep-big .fa-chevron-left",
    },
    thumbs: {
        swiper: swiper3,
    },
});

swiper3.on('slideChange', function() {
    swiper2.slideTo(swiper3.activeIndex);
});

swiper2.on('slideChange', function() {
    swiper3.slideTo(swiper2.activeIndex);
});

var swiper = new Swiper(".keep-items_slider", {
    slidesPerView: 2.2,
    spaceBetween: 20,
    navigation: {
        nextEl: ".keep-items_nav .fa-chevron-right",
        prevEl: ".keep-items_nav .fa-chevron-left",
    },
    breakpoints: {
        860: {
            slidesPerView: 6,
        },
    },
});

var swiper = new Swiper('.keep-home', {
    modules: [EffectMaterial],
    effect: 'material',
    materialEffect: {
        slideSplitRatio: 0.65,
    },
    grabCursor: true,
    centeredSlides: true,
    slidesPerView: 1,
    spaceBetween: 16,
    speed: 600,
    loop: true,
    pagination: {
        el: ".swiper-pagination",
        dynamicBullets: true,
        clickable: true,
    },
    breakpoints: {
        860: {
            slidesPerView: 2,
        },
    },
});

// MODAL 09.08.24
$(document).ready(function() {
    $('a[name="modal"]').on('click', function(event) {
        event.preventDefault();
        var modalId = $(this).attr('href');
        $(modalId).after('<div class="e-overlay active"></div>');
        $('body').css('overflow', 'hidden');
        $('.modal').not(modalId).hide();
        $(modalId + '').show();
    });
    $('.modal .fa-xmark, .modal .fa-times').on('click', function() {
        $(this).closest('.modal').hide();
        $('body').css('overflow', 'auto');
        $('.e-overlay').remove();
    });
});

// HEADER FIXED 09.08.24
var lastScrollTop = 0, header = $('header'), headerHeight = header.outerHeight();
$(window).on('scroll', function() {
    var st = $(this).scrollTop();
    if (st > headerHeight) {
        header.toggleClass('fixed', st <= lastScrollTop).css('top', st > lastScrollTop ? '-' + headerHeight + 'px' : '0').css('transition', 'top 0.3s');
    } else {
        header.removeClass('fixed').css({'top': '0', 'transition': 'none'});
    }
    lastScrollTop = st;
});

// HEADER SEARCH
$(document).on('click', function(e) {
    if ($(e.target).closest('.header-search_btn, .header-search .fa-xmark, .header-search_top, .header-search_icon').length) {
        $('.header-search, .header-search_top, .header-search_icon').toggleClass('active');
    } else if (!$(e.target).closest('.header-search').length) {
        $('.header-search, .header-search_top').removeClass('active');
    }
    $('.header-search').hasClass('active') ? $('.header-search').after('<div class="e-overlay active"></div>') : $('.e-overlay').remove();
});

$(".header-search input").on("input click", function() {
    if ($(this).val()) {
        $('.header-search_top').removeClass("active");
    } else {
        $('.header-search_top').addClass("active");
    }
});

// HEADER USER
$(document).on('click', function(e) {
    if ($(e.target).closest('.header-user').length) {
        $('.header-user').toggleClass('active');
    } else if (!$(e.target).closest('.header-user').length) {
        $('.header-user').removeClass('active');
    }
});

// CATALOG MENU
$(".catalog-btn").on("click", function () {
    $(".catalog, .catalog-btn").toggleClass("active");
});
$(".catalog-sub a").on("click", function () {
    $(this).toggleClass("active");
});
$(document).on("click", function (e) {
    if (!$(e.target).closest("header").length) {
        $(".catalog, .catalog-btn").removeClass("active");
    }
    e.stopPropagation();
});

// TABS
$('[data-tab]').on('click', function() {
	const tab = $(this).data('tab');
	$('.tab-content iframe').each(function() {
		this.src = this.src;
	});
	$('[data-tab]').removeClass('active');
	$(this).addClass('active');
	$('.tab-content').removeClass('active');
	$('#' + tab).addClass('active');
});

// CHANGE THEME
$(document).on('click', function(e) {
    if ($(e.target).closest('.footer-theme').length) {
        $('.footer-theme').toggleClass('active');
    } else if (!$(e.target).closest('.header-user').length) {
        $('.footer-theme').removeClass('active');
    }
});
function skinChange(a) {
    $.ajax({
        type: "POST",
        url: "/index.php",
        data: {'action_skin_change': 'yes', 'skin_name': a},
        beforeSend: function() { ShowLoading(''); },
        success: function() { window.location = window.location.href.split("#")[0]; }
    });
}

// COMMENT DET
$(document).on('click', function(e) {
    var $commentDet = $(e.target).closest('.dle-comm_det');
    if ($commentDet.length) {
        $commentDet.toggleClass('active');
    } else {
        $('.dle-comm_det').removeClass('active');
    }
});

// RATING COLOR
$(".rating-color").each(function () {
    var tr = $(this),
        trc = parseInt(tr.text(), 10);
    if (trc < 4) {
        tr.addClass("low");
    } else if (trc < 7) {
        tr.addClass("middle");
    }
});

// UPD DATE
$(document).ready(function() {
    var newsContainer = $('.keep-upd_items');
    var today = new Date();
    var yesterday = new Date(today);
    yesterday.setDate(today.getDate() - 1);
    var newsList = $('.keep-upd_item').map(function() {
        return {
            date: $(this).attr('date'),
            item: $(this).clone()
        };
    }).get();
    var groupedNews = {};
    $.each(newsList, function(index, news) {
        if (!groupedNews[news.date]) {
            groupedNews[news.date] = [];
        }
        groupedNews[news.date].push(news.item);
    });
    function formatDate(dateString) {
        var dateParts = dateString.split('-');
        var day = parseInt(dateParts[0]);
        var month = parseInt(dateParts[1]);
        var year = parseInt(dateParts[2]);
        var months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
        return day + ' ' + months[month - 1] + ' ' + year;
    }
    function checkDate(dateString) {
        var dateParts = dateString.split('-');
        var newsDate = new Date(parseInt(dateParts[2]), parseInt(dateParts[1]) - 1, parseInt(dateParts[0]));
        
        if (today.toDateString() === newsDate.toDateString()) {
            return 'сегодня';
        } else if (yesterday.toDateString() === newsDate.toDateString()) {
            return 'вчера';
        } else {
            return formatDate(dateString);
        }
    }
    var html = '';
    $.each(groupedNews, function(date, newsItems) {
        var formattedDate = checkDate(date);
        html += '<div class="keep-upd_date">' + formattedDate + '</div>';
        $.each(newsItems, function(index, item) {
            html += '<div class="keep-upd_item">' + item.html() + '</div>';
        });
    });
    newsContainer.html(html);
});