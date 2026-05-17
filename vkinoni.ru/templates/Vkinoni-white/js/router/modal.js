// MODAL 17.08.24
$(document).ready(function() {
    $(document).on('click', 'a[name="modal"]', function(event) {
        event.preventDefault();
        var modalId = $(this).attr('href');
        if ($(modalId).length) {
            $('.modal').hide();
            $(modalId).show();
            $('body').css('overflow', 'hidden');
            $('.e-overlay').remove();
            $(modalId).after('<div class="e-overlay active"></div>');
        }
    });

    $(document).on('click', '.modal .fa-xmark, .modal .fa-times, .e-overlay', function() {
        $('.modal').hide();
        $('body').css('overflow', 'auto');
        $('.header-ref, .smart-modal, .mobmenu, .mobmenu_btn').removeClass("active");
        $('.e-overlay').remove();
    });
});