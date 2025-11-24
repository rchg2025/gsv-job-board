<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Applications {
    
    const TABLE_NAME = 'gsv_job_applications';

    public static function init() {
        add_action('admin_init', [__CLASS__, 'handle_export_request']);
        add_action('admin_init', [__CLASS__, 'handle_delete_request']);
    }

    /**
     * Creates the custom database table for applications.
     */
    public static function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            job_id bigint(20) UNSIGNED NOT NULL,
            applicant_name varchar(255) NOT NULL,
            applicant_email varchar(100) NOT NULL,
            applicant_phone varchar(20) DEFAULT '' NOT NULL,
            cv_file_path text,
            cv_link text,
            application_date datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            PRIMARY KEY  (id),
            KEY job_id (job_id)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }

    /**
     * Displays the main page for applications in the admin area.
     */
    public static function display_applications_page() {
        $list_table = new GSV_Applications_List_Table();
        $list_table->prepare_items();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Danh sách ứng viên</h1>
            <?php
            $export_url = admin_url('edit.php?post_type=job_listing&page=gsv-job-applications&action=export_applications');
            if ( ! empty( $_GET['filter_month'] ) ) {
                $export_url = add_query_arg( 'filter_month', sanitize_text_field($_GET['filter_month']), $export_url );
            }
            $export_url = wp_nonce_url( $export_url, 'gsv_export_nonce' );
            ?>
            <a href="<?php echo esc_url($export_url); ?>" class="page-title-action">Xuất ra CSV</a>
            <p>Tất cả hồ sơ ứng viên nộp qua form trên website sẽ được lưu trữ tại đây.</p>
            
            <form method="get">
                <input type="hidden" name="post_type" value="job_listing">
                <input type="hidden" name="page" value="gsv-job-applications">
                <?php $list_table->display(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Checks for and handles the CSV export request.
     */
    public static function handle_export_request() {
        if (isset($_GET['action']) && $_GET['action'] === 'export_applications') {
            if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'gsv_export_nonce')) {
                wp_die('Hành động không hợp lệ');
            }
            $month_filter = isset($_GET['filter_month']) ? sanitize_text_field($_GET['filter_month']) : '';
            self::export_to_csv($month_filter);
        }
    }

    /**
     * Handles the request to delete an application.
     */
    public static function handle_delete_request() {
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['application'])) {
            if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'gsv_delete_application_nonce')) {
                wp_die('Hành động không hợp lệ');
            }

            global $wpdb;
            $table_name = $wpdb->prefix . self::TABLE_NAME;
            $application_id = intval($_GET['application']);

            $wpdb->delete($table_name, ['id' => $application_id], ['%d']);

            wp_redirect(admin_url('edit.php?post_type=job_listing&page=gsv-job-applications'));
            exit;
        }
    }

    private static function export_to_csv($month_filter = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        
        $where_clause = '';
        if ( ! empty( $month_filter ) ) {
            $where_clause = $wpdb->prepare( " WHERE DATE_FORMAT(application_date, '%%Y-%%m') = %s", $month_filter );
        }

        $data = $wpdb->get_results("SELECT * FROM $table_name $where_clause ORDER BY application_date DESC", ARRAY_A);

        if (empty($data)) {
            wp_die('Không có dữ liệu để xuất cho tháng đã chọn.');
            return;
        }

        $filename = 'danh_sach_ung_vien_' . ( ! empty($month_filter) ? str_replace('-', '_', $month_filter) . '_' : '' ) . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($output, ['ID', 'Vị trí ứng tuyển', 'Tên ứng viên', 'Email', 'Số điện thoại', 'CV File', 'CV Link', 'Ngày nộp']);

        foreach ($data as $row) {
            $job_title = get_the_title($row['job_id']);
            $cv_file_url = !empty($row['cv_file_path']) ? content_url('uploads/gsv-cvs/' . basename($row['cv_file_path'])) : '';
            fputcsv($output, [$row['id'], $job_title, $row['applicant_name'], $row['applicant_email'], $row['applicant_phone'], $cv_file_url, $row['cv_link'], $row['application_date']]);
        }

        fclose($output);
        exit;
    }

    public static function get_application_months() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        return $wpdb->get_results(
            "SELECT DISTINCT DATE_FORMAT(application_date, '%Y-%m') AS month FROM $table_name WHERE application_date IS NOT NULL AND application_date > '0000-00-00 00:00:00' ORDER BY month DESC",
            ARRAY_A
        );
    }
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

class GSV_Applications_List_Table extends WP_List_Table {
    
    public function extra_tablenav($which) {
        if ($which == 'top') {
            $months = GSV_Applications::get_application_months();
            if (empty($months)) {
                return;
            }
            $current_filter = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';
            ?>
            <div class="alignleft actions">
                <select name="filter_month">
                    <option value="">Tất cả các tháng</option>
                    <?php
                    foreach ($months as $month) {
                        $month_val = $month['month'];
                        $date_obj = DateTime::createFromFormat('Y-m', $month_val);
                        $display_text = 'Tháng ' . $date_obj->format('m, Y');
                        echo '<option value="' . esc_attr($month_val) . '"' . selected($current_filter, $month_val, false) . '>' . esc_html($display_text) . '</option>';
                    }
                    ?>
                </select>
                <?php submit_button('Lọc', 'button', 'filter_action', false, ['id' => 'post-query-submit']); ?>
            </div>
            <?php
        }
    }
    
    public function get_columns() {
        return [
            'applicant_name' => 'Tên ứng viên',
            'job_title'      => 'Vị trí ứng tuyển',
            'applicant_email'=> 'Email',
            'applicant_phone'=> 'Số điện thoại',
            'cv'             => 'CV',
            'application_date' => 'Ngày nộp'
        ];
    }
    
    public function get_sortable_columns() {
        return [
            'applicant_name'   => ['applicant_name', false],
            'job_title'        => ['job_id', false],
            'application_date' => ['application_date', true]
        ];
    }
    
    public function column_default($item, $column_name) {
        return isset($item[$column_name]) ? esc_html($item[$column_name]) : '';
    }
    
    public function column_job_title($item) {
        $job_title = get_the_title($item['job_id']);
        if (!$job_title) return '<em>(Việc làm đã bị xóa)</em>';
        $edit_link = get_edit_post_link($item['job_id']);
        return '<a href="' . esc_url($edit_link) . '"><strong>' . esc_html($job_title) . '</strong></a>';
    }
    
    public function column_cv($item) {
        $output = '';
        if (!empty($item['cv_file_path'])) {
            $file_url = content_url('uploads/gsv-cvs/' . basename($item['cv_file_path']));
            $output .= '<a href="' . esc_url($file_url) . '" target="_blank" class="button button-small">Tải CV</a>';
        }
        if (!empty($item['cv_link'])) {
            if (!empty($output)) $output .= '<br>';
            $output .= '<a href="' . esc_url($item['cv_link']) . '" target="_blank" class="button button-small">Xem CV Online</a>';
        }
        return $output ? $output : '—';
    }

    public function column_applicant_name($item) {
        $delete_nonce = wp_create_nonce('gsv_delete_application_nonce');
        $delete_url = sprintf('?post_type=job_listing&page=%s&action=%s&application=%s&_wpnonce=%s', 
            esc_attr($_REQUEST['page']), 'delete', absint($item['id']), $delete_nonce
        );
        $actions = [
            'delete' => '<a href="' . esc_url($delete_url) . '">Xóa</a>'
        ];
        return sprintf('%1$s %2$s', '<strong>' . esc_html($item['applicant_name']) . '</strong>', $this->row_actions($actions) );
    }

    public function prepare_items() {
        global $wpdb;
        $table_name = $wpdb->prefix . GSV_Applications::TABLE_NAME;

        $per_page = 20;
        $current_page = $this->get_pagenum();
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns()];
        
        $orderby = isset($_GET['orderby']) && array_key_exists($_GET['orderby'], $this->get_sortable_columns()) ? sanitize_key($_GET['orderby']) : 'application_date';
        $order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? sanitize_key($_GET['order']) : 'desc';

        // Build query parts
        $sql = "SELECT * FROM $table_name";
        $sql_count = "SELECT COUNT(id) FROM $table_name";
        $params = [];
        $where_params = [];

        // Add month filter
        $month_filter = isset($_GET['filter_month']) ? sanitize_text_field($_GET['filter_month']) : '';
        if ( ! empty( $month_filter ) ) {
            $sql .= " WHERE DATE_FORMAT(application_date, '%%Y-%%m') = %s";
            $sql_count .= " WHERE DATE_FORMAT(application_date, '%%Y-%%m') = %s";
            $where_params[] = $month_filter;
        }

        // Get total items
        $total_items = $wpdb->get_var($wpdb->prepare($sql_count, $where_params));
        
        // Add ordering and pagination to the main query
        $sql .= " ORDER BY $orderby $order";
        $sql .= " LIMIT %d OFFSET %d";
        
        // Combine all parameters
        $params = array_merge($where_params, [$per_page, ($current_page - 1) * $per_page]);

        // Execute the final query
        $this->items = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);

        $this->set_pagination_args(['total_items' => $total_items, 'per_page' => $per_page]);
    }
}
GSV_Applications::init();

