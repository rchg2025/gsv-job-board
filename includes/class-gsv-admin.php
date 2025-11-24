<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Admin {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_enqueue_scripts']);
    }

    /**
     * Adds submenu pages under the main 'job_listing' post type menu.
     */
    public static function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=job_listing',
            'Thống kê',
            'Thống kê',
            'manage_options',
            'gsv-job-board-dashboard',
            ['GSV_Dashboard', 'display_dashboard_page']
        );
        add_submenu_page(
            'edit.php?post_type=job_listing',
            'Danh sách ứng viên',
            'Danh sách ứng viên',
            'manage_options',
            'gsv-job-applications',
            ['GSV_Applications', 'display_applications_page']
        );
        add_submenu_page(
            'edit.php?post_type=job_listing',
            'Import / Export',
            'Import / Export',
            'manage_options',
            'gsv-job-board-tools',
            ['GSV_Tools', 'display_tools_page']
        );
    }

    /**
     * Enqueues scripts and styles for the admin area.
     */
    public static function admin_enqueue_scripts($hook) {
        // Enqueue scripts only on our custom dashboard page
        if ( 'job_listing_page_gsv-job-board-dashboard' === $hook ) {
            wp_enqueue_style('gsv-admin-style', GSV_JOB_BOARD_URL . 'assets/css/admin-style.css', [], GSV_JOB_BOARD_VERSION);
            
            // Enqueue Chart.js from a CDN
            wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', [], '3.7.0', true);
            
            // Enqueue our custom admin script, dependent on Chart.js
            wp_enqueue_script('gsv-admin-js', GSV_JOB_BOARD_URL . 'assets/js/admin.js', ['jquery', 'chart-js'], GSV_JOB_BOARD_VERSION, true);

            // Get data from the dashboard class and pass it to our script
            if (class_exists('GSV_Dashboard')) {
                $chart_data = GSV_Dashboard::get_chart_data();
                wp_localize_script('gsv-admin-js', 'gsvChartData', $chart_data);
            }
        }
    }
}
GSV_Admin::init();

