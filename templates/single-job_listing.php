<?php
/**
 * The Template for displaying all single job listings
 *
 * This template can be overridden by copying it to yourtheme/gsv-job-board/single-job_listing.php.
 *
 * @package GSV Job Board
 * @version 3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header(); ?>

<div class="gsv-single-job-page">
    <?php while ( have_posts() ) : the_post(); 
        $post_id = get_the_ID();

        // Lấy tất cả metadata
        $company_name = get_post_meta( $post_id, '_company_name', true );
        $company_logo_id = get_post_meta( $post_id, '_company_logo_id', true );
        $company_address = get_post_meta( $post_id, '_company_address', true );
        
        $salary_min = get_post_meta($post_id, '_salary_min', true);
        $salary_max = get_post_meta($post_id, '_salary_max', true);
        $salary_text = get_post_meta($post_id, '_salary_text', true);

        if (!empty($salary_text)) {
            $salary_display = esc_html($salary_text);
        } elseif (!empty($salary_min) && !empty($salary_max)) {
            $salary_display = number_format_i18n($salary_min) . ' - ' . number_format_i18n($salary_max) . ' đ';
        } elseif (!empty($salary_min)) {
            $salary_display = 'Từ ' . number_format_i18n($salary_min) . ' đ';
        } else {
            $salary_display = 'Thỏa thuận';
        }

        $deadline = get_post_meta( $post_id, '_application_deadline', true );
        $google_maps_embed = get_post_meta( $post_id, '_google_maps_embed', true );
        
        // Thông tin liên hệ
        $recruiter_email = get_post_meta($post_id, '_recruiter_email', true);
        $recruiter_phone = get_post_meta($post_id, '_recruiter_phone', true);
        
        // Thông tin chi tiết
        $quantity = get_post_meta($post_id, '_quantity', true);
        $job_level = get_post_meta($post_id, '_job_level', true);
        $job_experience = get_post_meta($post_id, '_job_experience', true);
        $education_level = get_post_meta($post_id, '_education_level', true);
        $gender_requirement = get_post_meta($post_id, '_gender_requirement', true);
        $payment_method = get_post_meta($post_id, '_payment_method', true);

    ?>
    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
        
        <header class="gsv-job-header-v2">
            <h1 class="entry-title"><?php the_title(); ?></h1>
            <div class="salary-apply-wrapper">
                <div class="header-salary"><?php echo $salary_display; ?></div>
                <div class="apply-actions">
                    <?php if ($recruiter_phone): ?>
                        <a href="tel:<?php echo esc_attr($recruiter_phone); ?>" class="gsv-button call-now-btn" data-post-id="<?php echo $post_id; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            Gọi điện thoại
                        </a>
                    <?php endif; ?>
                    <button type="button" class="gsv-button apply-now-btn" data-post-id="<?php echo $post_id; ?>" data-job-title="<?php echo esc_attr(get_the_title()); ?>">Nộp hồ sơ ngay</button>
                </div>
            </div>
             <div class="entry-meta-header-v2">
                <span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Đăng <?php echo human_time_diff( get_the_time('U'), current_time('timestamp') ); ?> trước
                </span>
                <?php if ($deadline): 
                    $deadline_timestamp = strtotime($deadline);
                    $current_timestamp = current_time('timestamp');
                ?>
                <span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <?php if ($deadline_timestamp < $current_timestamp): ?>
                        <span class="deadline-expired">Đã hết hạn nộp hồ sơ</span>
                    <?php else: ?>
                        Hạn nộp: <?php echo date_i18n('d/m/Y', $deadline_timestamp); ?>
                    <?php endif; ?>
                </span>
                <?php endif; ?>
            </div>
        </header>

        <div class="gsv-top-info-wrapper">
            <div class="gsv-top-info-main">
                 <div class="gsv-job-section" id="job-general-info">
                    <h3 class="gsv-section-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"></path></svg>
                        Thông tin chung
                    </h3>
                    <div class="gsv-job-info-grid-v2">
                        <?php if($quantity): ?><div class="info-item"><strong>Số lượng tuyển dụng:</strong> <span><?php echo esc_html($quantity); ?></span></div><?php endif; ?>
                        <?php if($job_level): ?><div class="info-item"><strong>Cấp bậc:</strong> <span><?php echo esc_html($job_level); ?></span></div><?php endif; ?>
                        <?php if($job_experience): ?><div class="info-item"><strong>Kinh nghiệm làm việc:</strong> <span><?php echo esc_html($job_experience); ?></span></div><?php endif; ?>
                        <?php if($education_level): ?><div class="info-item"><strong>Trình độ:</strong> <span><?php echo esc_html($education_level); ?></span></div><?php endif; ?>
                        <?php if($gender_requirement): ?><div class="info-item"><strong>Yêu cầu giới tính:</strong> <span><?php echo esc_html($gender_requirement); ?></span></div><?php endif; ?>
                        <?php if($payment_method): ?><div class="info-item"><strong>Hình thức trả lương:</strong> <span><?php echo esc_html($payment_method); ?></span></div><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="gsv-top-info-sidebar">
                <div class="gsv-sidebar-widget company-info-widget">
                    <div class="company-logo">
                        <?php if ( $company_logo_id && $logo_image = wp_get_attachment_image( $company_logo_id, 'thumbnail' ) ) : ?>
                            <?php echo $logo_image; ?>
                        <?php else : ?>
                            <span><?php echo esc_html( mb_substr( $company_name, 0, 1 ) ); ?></span>
                        <?php endif; ?>
                    </div>
                    <h4 class="company-name"><?php echo esc_html($company_name); ?></h4>
                    <?php if($company_address): ?>
                        <p class="company-address"><?php echo esc_html($company_address); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="gsv-full-width-sections">
            <div class="gsv-job-section" id="job-description">
                <h3 class="gsv-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Mô tả công việc
                </h3>
                <div class="gsv-section-content"><?php the_content(); ?></div>
            </div>

            <div class="gsv-job-section" id="job-requirements">
                <h3 class="gsv-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    Yêu cầu công việc
                </h3>
                <div class="gsv-section-content"><?php echo wpautop(get_post_meta($post_id, '_job_requirements', true)); ?></div>
            </div>

            <div class="gsv-job-section" id="job-benefits">
                <h3 class="gsv-section-title">
                     <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    Phúc lợi và Quyền lợi
                </h3>
                <div class="gsv-section-content"><?php echo wpautop(get_post_meta($post_id, '_job_benefits', true)); ?></div>
            </div>

            <div class="gsv-job-section" id="job-location">
                <h3 class="gsv-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    Địa điểm làm việc
                </h3>
                <div class="gsv-section-content">
                    <?php if($company_address): ?>
                        <p><strong>Địa chỉ:</strong> <?php echo esc_html($company_address); ?></p>
                    <?php endif; ?>
                    
                    <?php if ( $google_maps_embed ) : ?>
                        <div class="gsv-map-container">
                            <?php echo $google_maps_embed; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="gsv-job-section related-jobs-widget">
                 <h3 class="gsv-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                    Việc làm liên quan
                </h3>
                 <?php
                    $related_args = [
                        'post_type' => 'job_listing',
                        'posts_per_page' => 5,
                        'post_status' => 'publish',
                        'post__not_in' => [$post_id],
                        'tax_query' => [['taxonomy' => 'job_category', 'field' => 'term_id', 'terms' => wp_get_post_terms($post_id, 'job_category', ['fields' => 'ids'])]],
                    ];
                    $related_query = new WP_Query($related_args);
                    if ($related_query->have_posts()) {
                        echo '<div class="gsv-job-listings">';
                        while ($related_query->have_posts()) {
                            $related_query->the_post();
                             $job_card_template = GSV_JOB_BOARD_PATH . 'templates/job-card.php';
                             if ( file_exists( $job_card_template ) ) {
                                 include( $job_card_template );
                             }
                        }
                        echo '</div>';
                        wp_reset_postdata();
                    } else {
                        echo '<p>Không có việc làm liên quan.</p>';
                    }
                 ?>
            </div>
        </div>
        
    </article>
    <?php endwhile; ?>
</div>

<!-- Application Modal -->
<div id="gsv-apply-modal" class="gsv-popup-overlay">
    <div class="gsv-popup-box">
        <button class="gsv-popup-close">&times;</button>
        <h2>Nộp hồ sơ ứng tuyển</h2>
        <p id="gsv-modal-job-title"></p>
        <form id="gsv-application-form" enctype="multipart/form-data">
            <div class="gsv-form-messages"></div>
            <div class="form-row">
                <label for="applicant_name">Họ và tên <span class="required">*</span></label>
                <input type="text" id="applicant_name" name="applicant_name" required>
            </div>
            <div class="form-row">
                <label for="applicant_email">Email <span class="required">*</span></label>
                <input type="email" id="applicant_email" name="applicant_email" required>
            </div>
            <div class="form-row">
                <label for="applicant_phone">Số điện thoại <span class="required">*</span></label>
                <input type="tel" id="applicant_phone" name="applicant_phone" required>
            </div>
            <div class="form-row">
                <label for="cv_file">Tải lên CV (PDF, DOC, DOCX)</label>
                <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx">
            </div>
             <div class="form-row">
                <label for="cv_link">Hoặc dán liên kết CV (Google Drive, Dropbox...)</label>
                <input type="url" id="cv_link" name="cv_link" placeholder="https://">
            </div>
            <input type="hidden" id="gsv_job_id" name="job_id" value="">
            <div class="form-row">
                <button type="submit" class="gsv-button">
                    <span class="button-text">Gửi hồ sơ</span>
                    <span class="spinner" style="display: none;"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php get_footer();

