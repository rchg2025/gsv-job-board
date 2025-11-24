<?php
/**
 * The template for displaying a single job card.
 *
 * @package GSV Job Board
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$post_id = get_the_ID();
$company_name = get_post_meta( $post_id, '_company_name', true );
$is_featured = get_post_meta( $post_id, '_job_featured', true );
$deadline = get_post_meta( $post_id, '_application_deadline', true );

// Logic hiển thị lương
$salary_text = get_post_meta($post_id, '_salary_text', true);
if (!empty($salary_text)) {
    $salary_display = esc_html($salary_text);
} else {
    $salary_min = get_post_meta($post_id, '_salary_min', true);
    $salary_max = get_post_meta($post_id, '_salary_max', true);
    if (!empty($salary_min) && is_numeric($salary_min) && !empty($salary_max) && is_numeric($salary_max)) {
        $salary_display = number_format_i18n($salary_min) . ' - ' . number_format_i18n($salary_max) . ' đ';
    } elseif (!empty($salary_min) && is_numeric($salary_min)) {
        $salary_display = 'Từ ' . number_format_i18n($salary_min) . ' đ';
    } else {
        $salary_display = 'Thỏa thuận';
    }
}

// Lấy thông tin danh mục
$locations = get_the_terms( $post_id, 'job_location' );
$location_display = !is_wp_error($locations) && !empty($locations) ? $locations[0]->name : '';
$types = get_the_terms( $post_id, 'job_type' );
$type_display = !is_wp_error($types) && !empty($types) ? $types[0]->name : '';
$experience = get_post_meta($post_id, '_job_experience', true);
?>

<div class="gsv-job-card <?php echo $is_featured ? 'is-featured' : ''; ?>">
    <div class="job-card-header">
        <h4 class="job-title">
            <a href="<?php the_permalink(); ?>">
                <?php if($is_featured) : ?><span class="featured-tag">HOT</span><?php endif; ?>
                <?php the_title(); ?>
            </a>
        </h4>
        <p class="job-salary"><?php echo $salary_display; ?></p>
    </div>
    
    <div class="job-card-meta">
        <?php if ($location_display): ?>
            <span class="meta-item">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                <?php echo esc_html($location_display); ?>
            </span>
        <?php endif; ?>
        <?php if ($type_display): ?>
             <span class="meta-item">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                <?php echo esc_html($type_display); ?>
            </span>
        <?php endif; ?>
         <?php if ($experience): ?>
            <span class="meta-item">
                 <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                <?php echo esc_html($experience); ?>
            </span>
        <?php endif; ?>
    </div>
    
    <div class="job-card-footer-info">
         <span class="company-name">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            <?php echo esc_html( $company_name ); ?>
        </span>
         <span class="post-date">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            Đăng <?php echo human_time_diff( get_the_time('U'), current_time('timestamp') ) . ' trước'; ?>
        </span>
        <?php if ($deadline): 
            $deadline_timestamp = strtotime($deadline);
            $current_timestamp = current_time('timestamp');
            $is_expired = $deadline_timestamp < $current_timestamp;
            ?>
            <span class="deadline <?php if ($is_expired) echo 'deadline-expired'; ?>">
                <?php if ($is_expired) : ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    Đã hết hạn
                <?php else : ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    Hạn nộp: <?php echo date_i18n('d/m/Y', $deadline_timestamp); ?>
                <?php endif; ?>
            </span>
        <?php endif; ?>
    </div>

    <div class="job-card-actions">
        <a href="<?php the_permalink(); ?>" class="gsv-button">Xem chi tiết</a>
    </div>
</div>

