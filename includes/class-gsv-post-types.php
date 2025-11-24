<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Post_Types {

    public static function init() {
        add_action( 'init', [ __CLASS__, 'register_post_types' ], 5 );
        add_action( 'init', [ __CLASS__, 'register_taxonomies' ], 5 );
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_boxes' ] );
        add_action( 'save_post_job_listing', [ __CLASS__, 'save_meta_boxes' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'admin_enqueue_scripts' ] );
    }

    public static function register_post_types() {
        $labels = [
            'name'                  => _x( 'Việc làm', 'Post Type General Name', 'gsv-job-board' ),
            'singular_name'         => _x( 'Việc làm', 'Post Type Singular Name', 'gsv-job-board' ),
            'menu_name'             => __( 'Việc làm', 'gsv-job-board' ),
            'name_admin_bar'        => __( 'Việc làm', 'gsv-job-board' ),
            'all_items'             => __( 'Tất cả Việc làm', 'gsv-job-board' ),
            'add_new_item'          => __( 'Thêm Việc làm mới', 'gsv-job-board' ),
            'add_new'               => __( 'Thêm mới', 'gsv-job-board' ),
            'edit_item'             => __( 'Sửa Việc làm', 'gsv-job-board' ),
            'view_item'             => __( 'Xem Việc làm', 'gsv-job-board' ),
            'search_items'          => __( 'Tìm kiếm Việc làm', 'gsv-job-board' ),
            'not_found'             => __( 'Không tìm thấy', 'gsv-job-board' ),
            'not_found_in_trash'    => __( 'Không tìm thấy trong thùng rác', 'gsv-job-board' ),
        ];
        $args = [
            'label'                 => __( 'Việc làm', 'gsv-job-board' ),
            'labels'                => $labels,
            'supports'              => [ 'title', 'editor', 'thumbnail' ],
            'taxonomies'            => [ 'job_category', 'job_type', 'job_location' ],
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 5,
            'menu_icon'             => 'dashicons-businessman',
            'can_export'            => true,
            'has_archive'           => true,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'rewrite'               => ['slug' => 'viec-lam'],
        ];
        register_post_type( 'job_listing', $args );
    }

    public static function register_taxonomies() {
        $taxonomies = [
            'job_category' => ['labels' => ['name' => 'Ngành nghề', 'singular_name' => 'Ngành nghề'], 'rewrite' => ['slug' => 'nganh-nghe']],
            'job_type' => ['labels' => ['name' => 'Loại hình công việc', 'singular_name' => 'Loại hình'], 'rewrite' => ['slug' => 'loai-hinh']],
            'job_location' => ['labels' => ['name' => 'Khu vực', 'singular_name' => 'Khu vực'], 'rewrite' => ['slug' => 'khu-vuc']]
        ];

        foreach ($taxonomies as $slug => $config) {
            register_taxonomy($slug, 'job_listing', [
                'hierarchical' => true, 'labels' => $config['labels'], 'show_ui' => true,
                'show_admin_column' => true, 'query_var' => true, 'rewrite' => $config['rewrite'],
            ]);
        }
    }

    public static function add_meta_boxes() {
        add_meta_box('gsv_job_details_meta_box', 'Chi tiết công việc', [__CLASS__, 'render_job_details_meta_box'], 'job_listing', 'normal', 'high');
        add_meta_box('gsv_company_details_meta_box', 'Thông tin công ty và liên hệ', [__CLASS__, 'render_company_details_meta_box'], 'job_listing', 'normal', 'default');
    }

    public static function render_job_details_meta_box($post) {
        wp_nonce_field('gsv_save_meta_boxes', 'gsv_meta_box_nonce');
        $fields = [
            '_salary_min' => ['label' => 'Lương tối thiểu (số)', 'type' => 'number'],
            '_salary_max' => ['label' => 'Lương tối đa (số)', 'type' => 'number'],
            '_salary_text' => ['label' => 'Hoặc nhập dạng chữ (VD: Thỏa thuận)', 'type' => 'text'],
            '_application_deadline' => ['label' => 'Hạn nộp hồ sơ', 'type' => 'date'],
            '_quantity' => ['label' => 'Số lượng tuyển dụng', 'type' => 'text'],
            '_job_level' => ['label' => 'Cấp bậc', 'type' => 'text'],
            '_job_experience' => ['label' => 'Kinh nghiệm làm việc', 'type' => 'text'],
            '_education_level' => ['label' => 'Trình độ', 'type' => 'text'],
            '_gender_requirement' => ['label' => 'Yêu cầu giới tính', 'type' => 'text'],
            '_payment_method' => ['label' => 'Hình thức trả lương', 'type' => 'text'],
            '_job_requirements' => ['label' => 'Yêu cầu công việc', 'type' => 'wp_editor'],
            '_job_benefits' => ['label' => 'Phúc lợi & Quyền lợi', 'type' => 'wp_editor'],
            '_job_featured' => ['label' => 'Việc làm nổi bật?', 'type' => 'checkbox'],
        ];

        echo '<table class="form-table"><tbody>';
        foreach ($fields as $key => $field) {
            $value = get_post_meta($post->ID, $key, true);
            echo '<tr><th><label for="' . esc_attr($key) . '">' . esc_html($field['label']) . '</label></th><td>';
            switch ($field['type']) {
                case 'number': case 'text': case 'date':
                    echo '<input type="' . esc_attr($field['type']) . '" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" class="widefat">';
                    break;
                case 'checkbox':
                    echo '<input type="checkbox" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="1" ' . checked(1, $value, false) . '>';
                    break;
                case 'wp_editor':
                     wp_editor(htmlspecialchars_decode($value), $key, ['textarea_name' => $key, 'media_buttons' => false, 'textarea_rows' => 5]);
                     break;
            }
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    public static function render_company_details_meta_box($post) {
        $fields = [
            '_company_name' => ['label' => 'Tên công ty', 'type' => 'text'],
            '_company_address' => ['label' => 'Địa chỉ chi tiết', 'type' => 'text'],
            '_google_maps_embed' => ['label' => 'Mã nhúng Google Maps', 'type' => 'textarea'],
            '_recruiter_email' => ['label' => 'Email nhà tuyển dụng', 'type' => 'email'],
            '_recruiter_phone' => ['label' => 'SĐT nhà tuyển dụng', 'type' => 'tel'],
        ];
        echo '<table class="form-table"><tbody>';
        foreach ($fields as $key => $field) {
            $value = get_post_meta($post->ID, $key, true);
            echo '<tr><th><label for="' . esc_attr($key) . '">' . esc_html($field['label']) . '</label></th><td>';
            if ($field['type'] === 'textarea') {
                echo '<textarea id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" class="widefat" rows="4">' . esc_textarea($value) . '</textarea>';
            } else {
                echo '<input type="' . esc_attr($field['type']) . '" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" class="widefat">';
            }
            echo '</td></tr>';
        }
        // Logo uploader
        $company_logo_id = get_post_meta($post->ID, '_company_logo_id', true);
        echo '<tr><th><label>Logo công ty</label></th><td><div class="company-logo-preview">';
        if($company_logo_id) { echo wp_get_attachment_image($company_logo_id, 'thumbnail'); }
        echo '</div><input type="hidden" name="_company_logo_id" id="_company_logo_id" value="' . esc_attr($company_logo_id) . '"><button type="button" class="button" id="upload_logo_button">Tải lên/Chọn Logo</button> <button type="button" class="button" id="remove_logo_button" style="' . ($company_logo_id ? '' : 'display:none;') . '">Xóa Logo</button></td></tr>';
        echo '</tbody></table>';
    }

    public static function save_meta_boxes($post_id) {
        if (!isset($_POST['gsv_meta_box_nonce']) || !wp_verify_nonce($_POST['gsv_meta_box_nonce'], 'gsv_save_meta_boxes')) {
            return;
        }
        $fields_to_save = [
            '_salary_min', '_salary_max', '_salary_text', '_application_deadline', '_quantity',
            '_job_level', '_job_experience', '_education_level', '_gender_requirement', '_payment_method',
            '_job_requirements', '_job_benefits', '_company_name', '_company_address',
            '_google_maps_embed', '_recruiter_email', '_recruiter_phone', '_company_logo_id'
        ];
        foreach ($fields_to_save as $key) {
            if (isset($_POST[$key])) {
                if ($key === '_google_maps_embed' || $key === '_job_requirements' || $key === '_job_benefits') {
                    update_post_meta($post_id, $key, $_POST[$key]); // Allow unsafe HTML
                } else {
                    update_post_meta($post_id, $key, sanitize_text_field($_POST[$key]));
                }
            }
        }
        update_post_meta($post_id, '_job_featured', isset($_POST['_job_featured']) ? '1' : '0');
    }
    
    public static function admin_enqueue_scripts($hook) {
        global $post_type;
        if (('post.php' == $hook || 'post-new.php' == $hook) && 'job_listing' == $post_type) {
            wp_enqueue_media();
            wp_add_inline_script('jquery-core', 'jQuery(document).ready(function($){var mediaUploader;$("#upload_logo_button").click(function(e){e.preventDefault();if(mediaUploader){mediaUploader.open();return;}mediaUploader=wp.media({title:"Chọn Logo công ty",button:{text:"Chọn Logo"},multiple:false});mediaUploader.on("select",function(){var attachment=mediaUploader.state().get("selection").first().toJSON();$("#_company_logo_id").val(attachment.id);$(".company-logo-preview").html(\'<img src="\'+attachment.sizes.thumbnail.url+\'">\');$("#remove_logo_button").show()});mediaUploader.open()});$("#remove_logo_button").click(function(e){e.preventDefault();$("#_company_logo_id").val("");$(".company-logo-preview").html("");$(this).hide()})});');
        }
    }
    
    public static function activate() {
        self::register_post_types();
        self::register_taxonomies();
    }
}
GSV_Post_Types::init();

