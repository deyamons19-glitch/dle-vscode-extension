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
        beforeSend: function() {
            // ShowLoading(''); — раскомментировать, если функция определена
        },
        success: function() {
            window.location = window.location.href.split("#")[0];
        }
    });
}