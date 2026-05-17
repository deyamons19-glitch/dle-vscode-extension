// SWIPER SLIDE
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

// MODAL v0.2
$(document).ready(function() { 
    $('a[name=modal]').click(function(e) {
        e.preventDefault();
        var modal = $(this).attr('href');
        $(modal).fadeIn(100);
        $('.e-overlay').fadeIn(100);
    });
    $('.modal > i, .modal-close').click(function (e) {
        e.preventDefault();
        $('.modal, .e-overlay').fadeOut(100);
    });
    $("a[href='#reg'], a[href='#lost']").click(function () {
        $("#login").fadeOut(100);
    });
});

// HEADER FIXED
$(window).scroll(function() {
  var sticky = $('header'),
    scroll = $(window).scrollTop();

  if (scroll >= 150) sticky.addClass('fixed');
  else sticky.removeClass('fixed');
});

// HEADER SEARCH
$(".header-search_icon, .header-search .fa-xmark, .header-search_top").click(function () {
    $('.header-search, .header-search_top').toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".header-search").length) {
        $(".header-search, .header-search_top").removeClass("active");
    }
    e.stopPropagation();
});

$(".header-search input").on("input click", function() {
    if ($(this).val()) {
        $('.header-search_top').removeClass("active");
    } else {
        $('.header-search_top').addClass("active");
    }
});

// HEADER USER
$('.header-user').on('click', function(){
	$('.header-user').toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".header-user").length) {
        $(".header-user").removeClass("active");
    }
    e.stopPropagation();
});

// CATALOG MENU
$("body").append('<div class="e-overlay hidden"></div>');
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
};

// COMMENT DET
$('.dle-comm_det').on('click', function(){
	$(this).toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".dle-comm_det").length) {
        $(".dle-comm_det.active").removeClass("active");
    }
    e.stopPropagation();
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

