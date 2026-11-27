(function ($) {
    "use strict";

    $(".selectgroup-input").on('click', function () {
        var val = $(this).val();
        if (val == 'vCard') {
            if ($(this).is(":checked")) {
                $(".v-card-box").removeClass('d-none');
            } else {
                $(".v-card-box").addClass('d-none');
            }
        } else if (val == 'Blog') {
            $("#post_limit").slideToggle();
            if ($(this).is(":checked")) {
            } else {
                $('#post_limit').val(null);
            }
        } else if (val == 'Custom Page') {
            if ($(this).is(":checked")) {
                $(".custom-page-box").removeClass('d-none');
            } else {
                $(".custom-page-box").addClass('d-none');
            }
        } else if (val == 'AI Content & Image Generator') {
            if ($(this).is(":checked")) {
                $(".ai-feature-box").removeClass('d-none');
            } else {
                $(".ai-feature-box").addClass('d-none');
                $('#ai_engine').val('');
                $('#ai_token_limit').val(null);
                $('#ai_image_limit').val(null);
            }
        }
    });
})(jQuery); 
