<?php
/**
 * Import/Export Tools for GSV Job Board
 *
 * @package GSV_Job_Board/Classes
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Tools {

    public static function init() {
        add_action('admin_init', [__CLASS__, 'handle_import_file']);
        add_action('admin_init', [__CLASS__, 'handle_export_request']);
    }

    public static function create_tools_page() {
        ?>
        <div class="wrap gsv-admin-wrap">
            <h1>Import & Export Việc làm</h1>
            <?php
            if (isset($_GET['gsv_import_status']) && $_GET['gsv_import_status'] == 'success') {
                echo '<div class="notice notice-success is-dismissible"><p>Import thành công! ' . esc_html((int)$_GET['imported_count']) . ' tin tuyển dụng đã được thêm.</p></div>';
            }
            if (isset($_GET['gsv_import_status']) && $_GET['gsv_import_status'] == 'error') {
                 echo '<div class="notice notice-error is-dismissible"><p>Đã xảy ra lỗi: ' . esc_html(urldecode($_GET['error_message'])) . '</p></div>';
            }
            ?>
            <div class="gsv-tools-container">
                <div class="gsv-tool-column">
                    <h2><span class="dashicons dashicons-upload"></span> Import từ CSV/Excel</h2>
                    <div class="gsv-import-instructions">
                        <p>Tải lên một tệp CSV với các cột sau để import hàng loạt việc làm. Dòng đầu tiên của tệp phải là tiêu đề cột.</p>
                        <p><strong>Các cột bắt buộc:</strong> <code>post_title</code>, <code>company_name</code>.</p>
                        <p><strong>Các cột tùy chọn:</strong> <code>post_content</code>, <code>job_description</code>, <code>job_requirements</code>, <code>job_benefits</code>, <code>contact_info</code>, <code>salary_min</code>, <code>salary_max</code>, <code>address</code>, <code>google_maps_embed</code>, <code>experience_required</code>, <code>education_level</code>, <code>age_range</code>, <code>quantity</code>, <code>rank</code>, <code>gender_requirement</code>, <code>application_deadline</code>, <code>is_hot</code> (nhập 1 nếu là tin HOT), <code>job_category</code> (tên ngành nghề), <code>job_location</code> (tên khu vực), <code>job_type</code> (tên loại hình).</p>
                        <p><strong>Lưu ý:</strong> Các giá trị cho Ngành nghề, Khu vực, Loại hình phải tồn tại sẵn trên website. Ngày tháng phải có định dạng <code>Y-m-d</code> (ví dụ: 2025-12-31).</p>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <?php wp_nonce_field('gsv_import_nonce_action', 'gsv_import_nonce'); ?>
                        <p>
                            <label for="gsv_import_file">Chọn tệp CSV:</label>
                            <input type="file" id="gsv_import_file" name="gsv_import_file" accept=".csv" required>
                        </p>
                        <p class="submit">
                            <input type="submit" name="gsv_import_submit" class="button button-primary" value="Bắt đầu Import">
                        </p>
                    </form>
                </div>
                <div class="gsv-tool-column">
                    <h2><span class="dashicons dashicons-download"></span> Export ra CSV</h2>
                    <div class="gsv-export-instructions">
                        <p>Nhấn vào nút dưới đây để xuất tất cả các tin tuyển dụng hiện có ra một tệp CSV duy nhất.</p>
                        <p>Tệp này sẽ bao gồm tất cả các thông tin chi tiết của tin tuyển dụng và có thể được dùng để sao lưu hoặc di chuyển dữ liệu.</p>
                    </div>
                    <form method="post">
                         <?php wp_nonce_field('gsv_export_nonce_action', 'gsv_export_nonce'); ?>
                        <p class="submit">
                           <input type="submit" name="gsv_export_submit" class="button button-primary" value="Bắt đầu Export">
                        </p>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    public static function handle_import_file() {
        if (!isset($_POST['gsv_import_submit']) || !isset($_POST['gsv_import_nonce'])) {
            return;
        }
        if (!wp_verify_nonce($_POST['gsv_import_nonce'], 'gsv_import_nonce_action')) {
            wp_die('Nonce verification failed!');
        }
        if (!current_user_can('manage_options')) {
            wp_die('Bạn không có quyền thực hiện hành động này.');
        }
        if (empty($_FILES['gsv_import_file']['tmp_name'])) {
            self::redirect_with_error('Vui lòng chọn một tệp để tải lên.');
        }

        $file = $_FILES['gsv_import_file']['tmp_name'];
        $handle = fopen($file, "r");

        if ($handle === FALSE) {
            self::redirect_with_error('Không thể mở tệp CSV.');
        }

        $header = fgetcsv($handle, 1000, ",");
        $imported_count = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($header) != count($data)) continue; // Skip malformed rows
            $row = array_combine($header, $data);

            if (empty($row['post_title']) || empty($row['company_name'])) {
                continue; 
            }

            $post_id = wp_insert_post([
                'post_title'   => sanitize_text_field($row['post_title']),
                'post_content' => isset($row['post_content']) ? wp_kses_post($row['post_content']) : '',
                'post_status'  => 'publish',
                'post_type'    => 'job_listing',
            ]);

            if ($post_id && !is_wp_error($post_id)) {
                $meta_fields = [
                    '_company_name', '_job_description', '_job_requirements', '_job_benefits',
                    '_contact_info', '_salary_min', '_salary_max', '_address', '_google_maps_embed',
                    '_experience_required', '_education_level', '_age_range', '_quantity', '_rank',
                    '_gender_requirement', '_application_deadline', '_is_hot'
                ];
                
                foreach ($meta_fields as $field) {
                    $key = ltrim($field, '_');
                    if (isset($row[$key])) {
                        update_post_meta($post_id, $field, sanitize_text_field($row[$key]));
                    }
                }
                
                $taxonomies = ['job_category', 'job_location', 'job_type'];
                foreach ($taxonomies as $tax) {
                    if (!empty($row[$tax])) {
                        $term = get_term_by('name', $row[$tax], $tax);
                        if ($term) {
                            wp_set_object_terms($post_id, $term->term_id, $tax);
                        }
                    }
                }
                $imported_count++;
            }
        }

        fclose($handle);
        wp_redirect(admin_url('edit.php?post_type=job_listing&page=gsv-tools&gsv_import_status=success&imported_count=' . $imported_count));
        exit;
    }

    private static function redirect_with_error($message) {
        wp_redirect(admin_url('edit.php?post_type=job_listing&page=gsv-tools&gsv_import_status=error&error_message=' . urlencode($message)));
        exit;
    }
    
    public static function handle_export_request() {
         if (!isset($_POST['gsv_export_submit']) || !isset($_POST['gsv_export_nonce'])) {
            return;
        }

        if (!wp_verify_nonce($_POST['gsv_export_nonce'], 'gsv_export_nonce_action')) {
            wp_die('Nonce verification failed!');
        }

        if (!current_user_can('manage_options')) {
            wp_die('Bạn không có quyền thực hiện hành động này.');
        }
        
        $args = [ 'post_type' => 'job_listing', 'posts_per_page' => -1, 'post_status' => 'publish' ];
        $jobs = get_posts($args);

        if (empty($jobs)) return;

        $filename = "job-listings-export-" . date("Y-m-d") . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fputs($output, $bom =( chr(0xEF) . chr(0xBB) . chr(0xBF) ));

        $headers = [
            'post_title', 'post_content', 'company_name', 'job_description', 'job_requirements', 'job_benefits', 
            'contact_info', 'salary_min', 'salary_max', 'address', 'google_maps_embed', 'experience_required', 
            'education_level', 'age_range', 'quantity', 'rank', 'gender_requirement', 'application_deadline', 
            'is_hot', 'job_category', 'job_location', 'job_type'
        ];
        fputcsv($output, $headers);

        foreach ($jobs as $job) {
            $row = [];
            $all_meta = get_post_meta($job->ID);
            
            $row['post_title'] = $job->post_title;
            $row['post_content'] = $job->post_content;
            
            $meta_keys = [
                'company_name', 'job_description', 'job_requirements', 'job_benefits', 'contact_info',
                'salary_min', 'salary_max', 'address', 'google_maps_embed', 'experience_required',
                'education_level', 'age_range', 'quantity', 'rank', 'gender_requirement', 
                'application_deadline', 'is_hot'
            ];
            foreach ($meta_keys as $key) {
                 $row[$key] = isset($all_meta['_' . $key][0]) ? $all_meta['_' . $key][0] : '';
            }

            $tax_keys = ['job_category', 'job_location', 'job_type'];
             foreach ($tax_keys as $tax) {
                $terms = get_the_terms($job->ID, $tax);
                $row[$tax] = !empty($terms) && !is_wp_error($terms) ? $terms[0]->name : '';
            }
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
}
GSV_Tools::init();
