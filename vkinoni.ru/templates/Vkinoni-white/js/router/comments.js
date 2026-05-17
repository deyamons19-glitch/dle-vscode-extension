// COMMENT DET
$('.dle-comm_det').on('click', function(e){
    e.stopPropagation();
    $(this).toggleClass('active');
});

$(document).on("click", function (e) {
    if (!$(e.target).closest(".dle-comm_det").length) {
        $(".dle-comm_det.active").removeClass("active");
    }
});