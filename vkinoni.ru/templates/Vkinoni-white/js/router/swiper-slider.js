// SWIPER SLIDE
var swiper = new Swiper(".keep-items_slider", {
    slidesPerView: 2,
    spaceBetween: 20,
    centeredSlides: false,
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