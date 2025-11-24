<?php
/**
 * Shortcodes for GSV Job Board
 *
 * @package GSV_Job_Board/Classes
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Shortcodes {

    public static function init() {
        add_shortcode('gsv_job_listings', [__CLASS__, 'job_listings']);
        add_shortcode('gsv_submit_job_form', [__CLASS__, 'submit_job_form']);
    }

    public static function job_listings($atts) {
        ob_start();
        ?>
        <div class="gsv-job-board-wrapper">
             <form id="gsv-job-search-form" class="gsv-filters gsv-search-form" action="" method="get">
                <div class="filter-item search-item">
                    <input type="text" id="gsv-keyword-search" name="keyword" placeholder="Tìm kiếm việc làm, công ty, kỹ năng...">
                </div>
                <div class="filter-item button-item">
                    <button type="submit" id="gsv-search-submit" class="gsv-button">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <span>Tìm kiếm</span>
                    </button>
                </div>
            </form>

            <div id="gsv-job-listings-container">
                <div class="gsv-loading-text">Đang tải việc làm...</div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Displays the loop of job listings.
     */
    public static function display_job_listings_loop($query = null) {
        if (is_null($query)) {
            $paged = get_query_var('paged') ? get_query_var('paged') : 1;
            $args = [
                'post_type'      => 'job_listing',
                'post_status'    => 'publish',
                'posts_per_page' => 10,
                'paged'          => $paged
            ];
            $query = new WP_Query($args);
        }

        if ($query->have_posts()) {
            echo '<div class="gsv-job-listings">';
            while ($query->have_posts()) {
                $query->the_post();
                 $job_card_template = GSV_JOB_BOARD_PATH . 'templates/job-card.php';
                 if ( file_exists( $job_card_template ) ) {
                     include( $job_card_template );
                 }
            }
            echo '</div>';
            self::pagination($query);
            wp_reset_postdata();
        } else {
            echo '<p class="gsv-no-jobs-found">Không tìm thấy việc làm nào phù hợp.</p>';
        }
    }

    private static function pagination($query) {
        $big = 999999999;
        $paged = $query->get('paged') ? $query->get('paged') : 1;
        
        $pages = paginate_links([
            'base' => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
            'format' => '?paged=%#%',
            'current' => $paged,
            'total' => $query->max_num_pages,
            'prev_next' => true,
            'prev_text' => __('&laquo; Trước'),
            'next_text' => __('Sau &raquo;'),
            'type' => 'array'
        ]);

        if (is_array($pages)) {
            echo '<div class="gsv-pagination">';
            foreach ($pages as $page) {
                $page = str_replace('href=', 'data-page="' . $paged . '" href=', $page);
                echo $page;
            }
            echo '</div>';
        }
    }

    /**
     * Helper function to render taxonomy dropdowns consistently.
     */
    private static function render_taxonomy_dropdown($taxonomy_slug, $show_option_none, $required = false) {
        $taxonomy = get_taxonomy($taxonomy_slug);
        if (!$taxonomy) {
            return;
        }
        $terms = get_terms([
            'taxonomy'   => $taxonomy_slug,
            'hide_empty' => false,
        ]);

        echo '<p>';
        echo '<label for="' . esc_attr($taxonomy_slug) . '">' . esc_html($taxonomy->labels->name) . '</label>';
        echo '<select name="' . esc_attr($taxonomy_slug) . '" id="' . esc_attr($taxonomy_slug) . '" ' . ($required ? 'required' : '') . '>';
        echo '<option value="">' . esc_html($show_option_none) . '</option>';
        
        if (!is_wp_error($terms) && !empty($terms)) {
            foreach ($terms as $term) {
                echo '<option value="' . esc_attr($term->term_id) . '">' . esc_html($term->name) . '</option>';
            }
        }
        
        echo '</select>';
        echo '</p>';
    }

    public static function submit_job_form($atts) {
        if (!current_user_can('manage_options')) {
            return '<p>Bạn không có quyền truy cập trang này.</p>';
        }

        ob_start();
        
        if ( $message = get_transient( 'gsv_form_submission_message' ) ) {
            echo '<div class="gsv-message gsv-success">' . esc_html( $message ) . '</div>';
            delete_transient( 'gsv_form_submission_message' );
        }

        ?>
        <form id="gsv-submit-job-form" class="gsv-form" method="post" enctype="multipart/form-data">
             <?php wp_nonce_field('gsv_submit_job', 'gsv_submit_job_nonce'); ?>
             
             <fieldset>
                <legend>Thông tin cơ bản</legend>
                 <p><label for="job_title">Vị trí tuyển dụng</label><input type="text" name="job_title" id="job_title" required></p>
                 <p><label for="job_description">Mô tả công việc</label><?php wp_editor('', 'job_description', ['textarea_name' => 'job_description']); ?></p>
                 <p><label for="job_requirements">Yêu cầu công việc</label><?php wp_editor('', 'job_requirements', ['textarea_name' => 'job_requirements']); ?></p>
                 <p><label for="job_benefits">Phúc lợi & Quyền lợi</label><?php wp_editor('', 'job_benefits', ['textarea_name' => 'job_benefits']); ?></p>
            </fieldset>

            <fieldset>
                <legend>Chi tiết công việc</legend>
                 <?php 
                    self::render_taxonomy_dropdown('job_category', 'Chọn ngành nghề', true);
                    self::render_taxonomy_dropdown('job_type', 'Chọn loại hình');
                    self::render_taxonomy_dropdown('job_location', 'Chọn khu vực');
                 ?>
                 <p><label for="application_deadline">Hạn nộp hồ sơ</label><input type="date" name="application_deadline" id="application_deadline"></p>
                 <p><label for="job_featured">Việc làm nổi bật?</label><input type="checkbox" name="job_featured" id="job_featured" value="1"></p>
            </fieldset>

            <fieldset>
                 <legend>Mức lương</legend>
                 <p><label for="salary_min">Lương tối thiểu (số)</label><input type="number" name="salary_min" id="salary_min"></p>
                 <p><label for="salary_max">Lương tối đa (số)</label><input type="number" name="salary_max" id="salary_max"></p>
                 <p><label for="salary_text">Hoặc nhập dạng chữ (VD: Thỏa thuận)</label><input type="text" name="salary_text" id="salary_text"></p>
            </fieldset>
            
             <fieldset>
                <legend>Thông tin chi tiết khác</legend>
                <p><label for="quantity">Số lượng tuyển dụng</label><input type="text" name="quantity" id="quantity"></p>
                <p><label for="job_level">Cấp bậc</label><input type="text" name="job_level" id="job_level"></p>
                <p><label for="job_experience">Kinh nghiệm làm việc</label><input type="text" name="job_experience" id="job_experience"></p>
                <p><label for="education_level">Trình độ</label><input type="text" name="education_level" id="education_level"></p>
                <p><label for="gender_requirement">Yêu cầu giới tính</label><input type="text" name="gender_requirement" id="gender_requirement"></p>
                <p><label for="payment_method">Hình thức trả lương</label><input type="text" name="payment_method" id="payment_method"></p>
            </fieldset>

            <fieldset>
                <legend>Thông tin công ty và liên hệ</legend>
                <p><label for="company_name">Tên công ty</label><input type="text" name="company_name" id="company_name" required></p>
                <p><label for="company_logo">Logo công ty</label><input type="file" name="company_logo" id="company_logo"></p>
                <p><label for="company_address">Địa chỉ chi tiết</label><input type="text" name="company_address" id="company_address"></p>
                <p><label for="google_maps_embed">Mã nhúng Google Maps</label><textarea name="google_maps_embed" id="google_maps_embed"></textarea></p>
                <p><label for="recruiter_email">Email nhà tuyển dụng</label><input type="email" name="recruiter_email" id="recruiter_email"></p>
                <p><label for="recruiter_phone">SĐT nhà tuyển dụng</label><input type="text" name="recruiter_phone" id="recruiter_phone"></p>
            </fieldset>
            
            <p><input type="submit" name="gsv_submit_job" value="Đăng tin"></p>
        </form>
        <?php
        return ob_get_clean();
    }
}
GSV_Shortcodes::init();

