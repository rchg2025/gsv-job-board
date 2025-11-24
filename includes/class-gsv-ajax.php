<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Ajax {

    public static function init() {
        // Job filtering
        add_action('wp_ajax_gsv_filter_jobs', [__CLASS__, 'gsv_filter_jobs']);
        add_action('wp_ajax_nopriv_gsv_filter_jobs', [__CLASS__, 'gsv_filter_jobs']);

        // Application submission
        add_action('wp_ajax_gsv_submit_application', [__CLASS__, 'gsv_submit_application']);
        add_action('wp_ajax_nopriv_gsv_submit_application', [__CLASS__, 'gsv_submit_application']);

        // Interaction tracking
        add_action('wp_ajax_gsv_track_interaction', [__CLASS__, 'gsv_track_interaction']);
        add_action('wp_ajax_nopriv_gsv_track_interaction', [__CLASS__, 'gsv_track_interaction']);
    }

    public static function gsv_filter_jobs() {
        check_ajax_referer('gsv_job_filter_nonce', 'nonce');
        // ... (existing filter code remains the same)
        $paged = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $keyword = isset($_POST['keyword']) ? sanitize_text_field($_POST['keyword']) : '';

        $args = [
            'post_type'      => 'job_listing',
            'post_status'    => 'publish',
            'posts_per_page' => 4,
            'paged'          => $paged,
            'gsv_job_sort'   => true, 
            'gsv_smart_search' => $keyword,
        ];
 
        add_filter( 'posts_clauses', [ __CLASS__, 'smart_search_clauses' ], 10, 2 );
        add_filter( 'posts_clauses', [ __CLASS__, 'custom_job_sorting' ], 10, 2 );

        $the_query = new WP_Query($args);

        remove_filter( 'posts_clauses', [ __CLASS__, 'smart_search_clauses' ], 10, 2 );
        remove_filter( 'posts_clauses', [ __CLASS__, 'custom_job_sorting' ], 10, 2 );

        if (class_exists('GSV_Shortcodes')) {
            GSV_Shortcodes::display_job_listings_loop($the_query);
        }

        wp_die();
    }

    public static function gsv_track_interaction() {
        check_ajax_referer('gsv_track_interaction_nonce', 'nonce');
        // ... (existing tracking code remains the same)
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';

        if ($post_id > 0 && ($type === 'apply_click' || $type === 'call_click')) {
            $meta_key = '_' . $type . '_count';
            $count = (int) get_post_meta($post_id, $meta_key, true);
            update_post_meta($post_id, $meta_key, $count + 1);
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    public static function gsv_submit_application() {
        check_ajax_referer('gsv_submit_application_nonce', 'nonce');

        // Sanitize and validate input
        $job_id = isset($_POST['job_id']) ? intval($_POST['job_id']) : 0;
        $name = isset($_POST['applicant_name']) ? sanitize_text_field($_POST['applicant_name']) : '';
        $email = isset($_POST['applicant_email']) ? sanitize_email($_POST['applicant_email']) : '';
        $phone = isset($_POST['applicant_phone']) ? sanitize_text_field($_POST['applicant_phone']) : '';
        $cv_link = isset($_POST['cv_link']) ? esc_url_raw($_POST['cv_link']) : '';

        if (empty($job_id) || empty($name) || !is_email($email) || empty($phone)) {
            wp_send_json_error(['message' => 'Vui lòng điền đầy đủ các trường bắt buộc.']);
        }
        if (empty($_FILES['cv_file']['name']) && empty($cv_link)) {
            wp_send_json_error(['message' => 'Vui lòng cung cấp CV (tải tệp hoặc dán liên kết).']);
        }

        global $wpdb;
        $table_name = $wpdb->prefix . GSV_Applications::TABLE_NAME;
        $file_path = '';
        $file_attachment = [];

        // Handle file upload
        if (!empty($_FILES['cv_file']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $upload_overrides = ['test_form' => false];
            $upload_dir = wp_upload_dir();
            $cv_dir = $upload_dir['basedir'] . '/gsv-cvs';
            if (!file_exists($cv_dir)) {
                wp_mkdir_p($cv_dir);
            }
            add_filter('upload_dir', function($dirs) use ($cv_dir) {
                $dirs['path'] = $cv_dir;
                $dirs['url'] = $dirs['baseurl'] . '/gsv-cvs';
                return $dirs;
            });
            $movefile = wp_handle_upload($_FILES['cv_file'], $upload_overrides);
            remove_all_filters('upload_dir');

            if ($movefile && !isset($movefile['error'])) {
                $file_path = $movefile['file'];
                $file_attachment[] = $file_path; // Prepare for email attachment
            } else {
                wp_send_json_error(['message' => 'Lỗi tải tệp CV: ' . $movefile['error']]);
            }
        }
        
        // Save application to the database
        $result = $wpdb->insert(
            $table_name,
            [
                'job_id' => $job_id, 'applicant_name' => $name, 'applicant_email' => $email,
                'applicant_phone' => $phone, 'cv_file_path' => $file_path, 'cv_link' => $cv_link,
                'application_date' => current_time('mysql'),
            ],
            ['%d', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        if ($result === false) {
            wp_send_json_error(['message' => 'Không thể lưu hồ sơ vào CSDL. Vui lòng thử lại.']);
        }
        
        // --- Send Email Notification to Recruiter ---
        $recruiter_email = get_post_meta($job_id, '_recruiter_email', true);
        $job_title = get_the_title($job_id);

        if ($recruiter_email && is_email($recruiter_email)) {
            $subject = "Hồ sơ ứng tuyển cho vị trí: " . $job_title;
            
            $body  = "<h3>Thông tin ứng viên:</h3>";
            $body .= "<ul>";
            $body .= "<li><strong>Họ tên:</strong> " . esc_html($name) . "</li>";
            $body .= "<li><strong>Email:</strong> " . esc_html($email) . "</li>";
            $body .= "<li><strong>Số điện thoại:</strong> " . esc_html($phone) . "</li>";
            if ($cv_link) {
                $body .= "<li><strong>CV Online:</strong> <a href='" . esc_url($cv_link) . "'>" . esc_url($cv_link) . "</a></li>";
            }
            $body .= "</ul>";
            $body .= "<hr>";
            $body .= "<p><em>Thư này được giới thiệu từ: <a href='" . get_permalink($job_id) . "'>" . get_permalink($job_id) . "</a></em></p>";

            $headers = [
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . get_bloginfo('name') . ' <no-reply@' . preg_replace('/^www\./', '', $_SERVER['SERVER_NAME']) . '>',
                'Reply-To: ' . $name . ' <' . $email . '>'
            ];

            wp_mail($recruiter_email, $subject, $body, $headers, $file_attachment);
        }

        // Track successful application
        update_post_meta($job_id, '_apply_click_count', (int)get_post_meta($job_id, '_apply_click_count', true) + 1);

        wp_send_json_success(['message' => 'Hồ sơ của bạn đã được gửi thành công!']);
    }

    public static function smart_search_clauses( $clauses, $query ) {
        // ... (existing code)
        return $clauses;
    }

    public static function custom_job_sorting( $clauses, $query ) {
        // ... (existing code)
        return $clauses;
    }
}
GSV_Ajax::init();

