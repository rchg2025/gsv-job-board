<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Dashboard {

    /**
     * Displays the main dashboard page content.
     */
    public static function display_dashboard_page() {
        $stats = self::get_general_stats();
        ?>
        <div class="wrap gsv-dashboard-wrap">
            <h1>Thống kê việc làm</h1>
            
            <div class="gsv-stat-boxes">
                <div class="stat-box">
                    <div class="stat-icon"><span class="dashicons dashicons-businessman"></span></div>
                    <div class="stat-content">
                        <h3>Tổng số việc làm</h3>
                        <p><?php echo esc_html($stats['total_jobs']); ?></p>
                    </div>
                </div>
                <div class="stat-box">
                     <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
                    <div class="stat-content">
                        <h3>Việc làm đang hoạt động</h3>
                        <p><?php echo esc_html($stats['active_jobs']); ?></p>
                    </div>
                </div>
                 <div class="stat-box">
                    <div class="stat-icon"><span class="dashicons dashicons-archive"></span></div>
                    <div class="stat-content">
                        <h3>Việc làm hết hạn</h3>
                        <p><?php echo esc_html($stats['expired_jobs']); ?></p>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon"><span class="dashicons dashicons-star-filled"></span></div>
                    <div class="stat-content">
                        <h3>Việc làm nổi bật</h3>
                        <p><?php echo esc_html($stats['featured_jobs']); ?></p>
                    </div>
                </div>
                 <div class="stat-box">
                    <div class="stat-icon"><span class="dashicons dashicons-format-aside"></span></div>
                    <div class="stat-content">
                        <h3>Lượt nộp hồ sơ</h3>
                        <p><?php echo esc_html($stats['total_applications']); ?></p>
                    </div>
                </div>
                 <div class="stat-box">
                    <div class="stat-icon"><span class="dashicons dashicons-phone"></span></div>
                    <div class="stat-content">
                        <h3>Lượt gọi điện thoại</h3>
                        <p><?php echo esc_html($stats['total_calls']); ?></p>
                    </div>
                </div>
            </div>

            <div class="gsv-charts-container">
                <div class="chart-box">
                    <h2>Việc làm theo Ngành nghề</h2>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                        <p class="no-chart-data" style="display:none;">Không có dữ liệu để hiển thị.</p>
                    </div>
                </div>
                <div class="chart-box">
                    <h2>Việc làm theo Khu vực</h2>
                    <div class="chart-container">
                        <canvas id="locationChart"></canvas>
                         <p class="no-chart-data" style="display:none;">Không có dữ liệu để hiển thị.</p>
                    </div>
                </div>
            </div>

            <div class="gsv-dashboard-columns">
                 <div class="dashboard-column">
                    <h2>Việc làm theo Ngành nghề</h2>
                    <?php self::display_taxonomy_table('job_category'); ?>
                </div>
                 <div class="dashboard-column">
                    <h2>Việc làm theo Khu vực</h2>
                    <?php self::display_taxonomy_table('job_location'); ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Gathers all general statistics for the dashboard boxes.
     */
    private static function get_general_stats() {
        $total_jobs = wp_count_posts('job_listing')->publish;
        
        $active_jobs_query = new WP_Query([
            'post_type' => 'job_listing', 'post_status' => 'publish', 'posts_per_page' => -1,
            'meta_query' => [ 'relation' => 'OR',
                ['key' => '_application_deadline', 'value' => date('Y-m-d'), 'compare' => '>='],
                ['key' => '_application_deadline', 'compare' => 'NOT EXISTS']
            ]
        ]);
        
        $featured_jobs_query = new WP_Query([
            'post_type' => 'job_listing', 'post_status' => 'publish', 'posts_per_page' => -1,
            'meta_query' => [['key' => '_job_featured', 'value' => '1']]
        ]);

        global $wpdb;
        $interaction_table = $wpdb->prefix . 'gsv_job_interactions';
        $total_applications = $wpdb->get_var("SELECT SUM(meta_value) FROM $wpdb->postmeta WHERE meta_key = '_apply_click_count'");
        $total_calls = $wpdb->get_var("SELECT SUM(meta_value) FROM $wpdb->postmeta WHERE meta_key = '_call_click_count'");

        return [
            'total_jobs' => $total_jobs,
            'active_jobs' => $active_jobs_query->post_count,
            'expired_jobs' => $total_jobs - $active_jobs_query->post_count,
            'featured_jobs' => $featured_jobs_query->post_count,
            'total_applications' => (int) $total_applications,
            'total_calls' => (int) $total_calls,
        ];
    }
    
    /**
     * Renders a sortable table for a given taxonomy.
     */
    private static function display_taxonomy_table($taxonomy) {
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
        if (is_wp_error($terms) || empty($terms)) {
            echo '<p>Không có dữ liệu.</p>';
            return;
        }
        ?>
        <table class="wp-list-table widefat striped">
            <thead>
                <tr>
                    <th>Tên</th>
                    <th style="width: 100px;">Số lượng</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($terms as $term): ?>
                <tr>
                    <td>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=job_listing&' . $taxonomy . '=' . $term->slug)); ?>">
                            <?php echo esc_html($term->name); ?>
                        </a>
                    </td>
                    <td><?php echo esc_html($term->count); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Prepares and returns data formatted for Chart.js.
     */
    public static function get_chart_data() {
        $data = [
            'categoryLabels' => [], 'categoryValues' => [],
            'locationLabels' => [], 'locationValues' => [],
        ];

        $category_terms = get_terms(['taxonomy' => 'job_category', 'hide_empty' => true]);
        if (!is_wp_error($category_terms) && !empty($category_terms)) {
            foreach ($category_terms as $term) {
                $data['categoryLabels'][] = $term->name;
                $data['categoryValues'][] = $term->count;
            }
        }

        $location_terms = get_terms(['taxonomy' => 'job_location', 'hide_empty' => true]);
        if (!is_wp_error($location_terms) && !empty($location_terms)) {
            foreach ($location_terms as $term) {
                $data['locationLabels'][] = $term->name;
                $data['locationValues'][] = $term->count;
            }
        }
        
        return $data;
    }
}

