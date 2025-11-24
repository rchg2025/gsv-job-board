<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GSV_Form_Handler {

    public static function init() {
        add_action( 'init', [ __CLASS__, 'handle_submit_job_form' ] );
    }

    public static function handle_submit_job_form() {
        if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['gsv_submit_job_nonce'] ) || ! wp_verify_nonce( $_POST['gsv_submit_job_nonce'], 'gsv_submit_job' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $title = sanitize_text_field( $_POST['job_title'] );
        $description = wp_kses_post( $_POST['job_description'] );
        $requirements = wp_kses_post( $_POST['job_requirements'] );
        $benefits = wp_kses_post( $_POST['job_benefits'] );
        
        $post_data = [
            'post_title'   => $title,
            'post_content' => $description,
            'post_status'  => 'publish',
            'post_type'    => 'job_listing',
        ];
        $post_id = wp_insert_post( $post_data );

        if ( is_wp_error( $post_id ) ) {
            // Handle error if needed, maybe with a different query arg
            wp_safe_redirect( wp_get_referer() );
            exit;
        }

        $meta_fields = [
            '_company_name'         => sanitize_text_field($_POST['company_name']),
            '_company_address'      => sanitize_text_field($_POST['company_address']),
            '_google_maps_embed'    => $_POST['google_maps_embed'],
            '_salary_min'           => sanitize_text_field($_POST['salary_min']),
            '_salary_max'           => sanitize_text_field($_POST['salary_max']),
            '_salary_text'          => sanitize_text_field($_POST['salary_text']),
            '_application_deadline' => sanitize_text_field($_POST['application_deadline']),
            '_quantity'             => sanitize_text_field($_POST['quantity']),
            '_job_level'            => sanitize_text_field($_POST['job_level']),
            '_job_experience'       => sanitize_text_field($_POST['job_experience']),
            '_education_level'      => sanitize_text_field($_POST['education_level']),
            '_gender_requirement'   => sanitize_text_field($_POST['gender_requirement']),
            '_payment_method'       => sanitize_text_field($_POST['payment_method']),
            '_job_requirements'     => $requirements,
            '_job_benefits'         => $benefits,
            '_recruiter_email'      => sanitize_email($_POST['recruiter_email']),
            '_recruiter_phone'      => sanitize_text_field($_POST['recruiter_phone']),
            '_job_featured'         => isset( $_POST['job_featured'] ) ? '1' : '0',
        ];

        foreach ( $meta_fields as $key => $value ) {
            update_post_meta( $post_id, $key, $value );
        }

        $taxonomies = ['job_category', 'job_type', 'job_location'];
        foreach ($taxonomies as $tax) {
            if ( ! empty( $_POST[$tax] ) ) {
                wp_set_post_terms( $post_id, [ intval( $_POST[$tax] ) ], $tax );
            }
        }

        if ( ! empty( $_FILES['company_logo']['name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            $attachment_id = media_handle_upload( 'company_logo', $post_id );
            if ( ! is_wp_error( $attachment_id ) ) {
                update_post_meta( $post_id, '_company_logo_id', $attachment_id );
            }
        }

        // Redirect with a success flag
        $redirect_url = add_query_arg( 'submission_success', 'true', wp_get_referer() );
        wp_safe_redirect( $redirect_url );
        exit;
    }
}
GSV_Form_Handler::init();

