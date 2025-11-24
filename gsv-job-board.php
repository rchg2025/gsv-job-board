<?php
/**
 * Plugin Name:       GSV Job Board
 * Plugin URI:        https://google.com
 * Description:       Một plugin để đăng và quản lý việc làm, bao gồm hệ thống nộp hồ sơ và thống kê.
 * Version:           3.3.0
 * Author:            Google
 * Author URI:        https://google.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       gsv-job-board
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Define constants
define( 'GSV_JOB_BOARD_VERSION', '3.3.0' );
define( 'GSV_JOB_BOARD_PATH', plugin_dir_path( __FILE__ ) );
define( 'GSV_JOB_BOARD_URL', plugin_dir_url( __FILE__ ) );

final class GSV_Job_Board {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        $this->includes();
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_filter( 'template_include', [ $this, 'load_job_listing_template' ], 99 );
    }

    private function includes() {
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-post-types.php';
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-shortcodes.php';
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-ajax.php';
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-form-handler.php';
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-applications.php';
        
        if ( is_admin() ) {
            require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-admin.php';
            require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-dashboard.php';
            require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-tools.php';
        }
    }

    public function enqueue_scripts() {
        wp_enqueue_style( 'gsv-job-board-style', GSV_JOB_BOARD_URL . 'assets/css/style.css', [], GSV_JOB_BOARD_VERSION );
        wp_enqueue_script( 'gsv-job-board-main', GSV_JOB_BOARD_URL . 'assets/js/main.js', [ 'jquery' ], GSV_JOB_BOARD_VERSION, true );
        
        wp_localize_script( 'gsv-job-board-main', 'gsv_ajax_obj', [
            'ajax_url'    => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'gsv_job_filter_nonce' ),
            'apply_nonce' => wp_create_nonce('gsv_submit_application_nonce'),
            'track_nonce' => wp_create_nonce('gsv_track_interaction_nonce'),
            'i18n'        => [
                'sending'        => __('Đang gửi...', 'gsv-job-board'),
                'name_required'  => __('Vui lòng nhập đầy đủ thông tin bắt buộc.', 'gsv-job-board'),
                'cv_required'    => __('Vui lòng tải lên CV hoặc cung cấp liên kết.', 'gsv-job-board'),
                'error_occurred' => __('Đã có lỗi xảy ra. Vui lòng thử lại.', 'gsv-job-board'),
            ]
        ] );
    }
    
    public function load_job_listing_template( $template ) {
        if ( is_singular('job_listing') ) {
            $plugin_template = GSV_JOB_BOARD_PATH . 'templates/single-job_listing.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        return $template;
    }

    public static function activate() {
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-post-types.php';
        require_once GSV_JOB_BOARD_PATH . 'includes/class-gsv-applications.php';
        GSV_Post_Types::register_post_types();
        GSV_Post_Types::register_taxonomies();
        GSV_Applications::create_table();
        flush_rewrite_rules();
    }
}

function gsv_job_board() {
    return GSV_Job_Board::instance();
}
gsv_job_board();

register_activation_hook( __FILE__, [ 'GSV_Job_Board', 'activate' ] );

