// HEADER FIXED
$(window).scroll(function() {
    var sticky = $('header'),
        scroll = $(window).scrollTop();

    if (scroll >= 150) {
        sticky.addClass('fixed');
    } else {
        sticky.removeClass('fixed');
    }
});

// HEADER SEARCH
$(".header-search_icon, .header-search .fa-xmark, .header-search_top").click(function () {
    $('.header-search, .header-search_top').toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".header-search").length) {
        $(".header-search, .header-search_top").removeClass("active");
    }
});

$(".header-search input").on("input click", function() {
    if ($(this).val()) {
        $('.header-search_top').removeClass("active");
    } else {
        $('.header-search_top').addClass("active");
    }
});

// HEADER USER
$('.header-user').on('click', function(e){
    e.stopPropagation();
    $('.header-user').toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".header-user").length) {
        $(".header-user").removeClass("active");
    }
});

// CATALOG MENU
$(".catalog-btn").on("click", function (e) {
    e.stopPropagation();
    $(".catalog, .catalog-btn").toggleClass("active");
});

$(".catalog-sub a").on("click", function () {
    $(this).toggleClass("active");
});

$(document).on("click", function (e) {
    if (!$(e.target).closest("header").length) {
        $(".catalog, .catalog-btn").removeClass("active");
    }
});