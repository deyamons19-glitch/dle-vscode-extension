// TABS
$('[data-tab]').on('click', function() {
    const tabId = $(this).data('tab');
    $('#' + tabId).find('iframe').each(function() {
        this.src = this.src;
    });
    $('[data-tab]').removeClass('active');
    $(this).addClass('active');
    $('.tab-content').removeClass('active');
    $('#' + tabId).addClass('active');
});