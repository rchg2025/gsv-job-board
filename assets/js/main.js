(function($) {
    'use strict';

    /**
     * Fetches and displays job listings via AJAX.
     * @param {number} page The page number to fetch.
     */
    function gsvFetchJobs(page) {
        var keyword = $('#gsv-keyword-search').val();
        var container = $('#gsv-job-listings-container');

        $.ajax({
            url: gsv_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'gsv_filter_jobs',
                nonce: gsv_ajax_obj.nonce,
                page: page,
                keyword: keyword
            },
            beforeSend: function() {
                container.html('<div class="gsv-loading-text">Đang tải việc làm...</div>');
            },
            success: function(response) {
                container.html(response);
            },
            error: function() {
                container.html('<p class="gsv-no-jobs-found">Đã có lỗi xảy ra. Vui lòng thử lại.</p>');
            }
        });
    }

    /**
     * Tracks user interactions (apply or call clicks).
     * @param {number} postId The ID of the job post.
     * @param {string} type The type of interaction ('apply_click' or 'call_click').
     */
    function trackInteraction(postId, type) {
        $.post(gsv_ajax_obj.ajax_url, {
            action: 'gsv_track_interaction',
            nonce: gsv_ajax_obj.track_nonce,
            post_id: postId,
            type: type
        });
    }

    // --- Document Ready ---
    $(document).ready(function() {

        // --- Job Listings and Filtering ---
        if ($('#gsv-job-listings-container').length) {
            gsvFetchJobs(1);
        }

        $('#gsv-job-search-form').on('submit', function(e) {
            e.preventDefault();
            gsvFetchJobs(1);
        });

        $(document).on('click', '.gsv-pagination a', function(e) {
            e.preventDefault();
            var pageUrl = $(this).attr('href');
            var page = 1;
            var pageMatch = pageUrl.match(/paged=(\d+)/);
            if(pageMatch) {
                page = parseInt(pageMatch[1]);
            }
            gsvFetchJobs(page);
        });

        // --- Application Modal & Form Handling ---
        var modal = $('#gsv-apply-modal');
        var form = $('#gsv-application-form');
        var messages = form.find('.gsv-form-messages');
        var submitButton = form.find('button[type="submit"]');

        $(document).on('click', '.apply-now-btn', function(e) {
            e.preventDefault();
            var postId = $(this).data('postId');
            var jobTitle = $(this).data('jobTitle');
            
            $('#gsv_job_id').val(postId);
            $('#gsv-modal-job-title').text(jobTitle);
            
            modal.fadeIn();
            trackInteraction(postId, 'apply_click');
        });

        $('.gsv-popup-close, .gsv-popup-overlay').on('click', function(e) {
            if ($(e.target).is('.gsv-popup-close') || $(e.target).is('.gsv-popup-overlay')) {
                modal.fadeOut();
                form[0].reset();
                messages.empty().hide();
            }
        });
        
        $('.gsv-popup-box').on('click', function(e) {
            e.stopPropagation();
        });

        form.on('submit', function(e) {
            e.preventDefault();
            
            // --- Improved Validation ---
            var name = $('#applicant_name').val().trim();
            var email = $('#applicant_email').val().trim();
            var phone = $('#applicant_phone').val().trim();
            var cvFile = $('#cv_file').val();
            var cvLink = $('#cv_link').val().trim();

            if (name === '' || email === '' || phone === '') {
                messages.html('<div class="gsv-error">' + gsv_ajax_obj.i18n.name_required + '</div>').show();
                return;
            }
            if (cvFile === '' && cvLink === '') {
                 messages.html('<div class="gsv-error">' + gsv_ajax_obj.i18n.cv_required + '</div>').show();
                return;
            }
            // --- End Improved Validation ---

            var formData = new FormData(this);
            formData.append('action', 'gsv_submit_application');
            formData.append('nonce', gsv_ajax_obj.apply_nonce);

            $.ajax({
                url: gsv_ajax_obj.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    submitButton.prop('disabled', true).find('.spinner').show();
                    submitButton.find('.button-text').text(gsv_ajax_obj.i18n.sending);
                    messages.empty().hide();
                },
                success: function(response) {
                    if (response.success) {
                        messages.html('<div class="gsv-success">' + response.data.message + '</div>').show();
                        form[0].reset();
                        setTimeout(function() {
                            modal.fadeOut();
                            messages.empty().hide();
                        }, 3000);
                    } else {
                        messages.html('<div class="gsv-error">' + response.data.message + '</div>').show();
                    }
                },
                error: function() {
                    messages.html('<div class="gsv-error">' + gsv_ajax_obj.i18n.error_occurred + '</div>').show();
                },
                complete: function() {
                    submitButton.prop('disabled', false).find('.spinner').hide();
                    submitButton.find('.button-text').text('Gửi hồ sơ');
                }
            });
        });
        
        $('.call-now-btn').on('click', function() {
            var postId = $(this).data('postId');
            trackInteraction(postId, 'call_click');
        });

        var successPopup = $('#gsv-success-popup');
        if (successPopup.length) {
            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('submission') && urlParams.get('submission') === 'success') {
                successPopup.fadeIn();
            }

            $('.gsv-popup-close, #gsv-success-popup .gsv-button').on('click', function(e) {
                e.preventDefault();
                successPopup.fadeOut();
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        }
    });

})(jQuery);

