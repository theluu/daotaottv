<?php
/**
 * Template Part: Course Card
 * Sử dụng trong danh sách khóa học và related courses
 */

global $post;
$course_id = get_the_ID();

// Lấy meta
$price  = get_post_meta($course_id, '_ols_course_price', true);
$price_display = $price ? '$' . number_format_i18n($price) : 'Free';

$rating = floatval(get_post_meta($course_id, '_ols_course_rating', true) ?: 5);
$topics = get_post_meta($course_id, '_ols_course_topics', true) ?: 0;
$hours  = get_post_meta($course_id, '_ols_course_hours', true) ?: 0;

// Danh mục (badge)
$terms = get_the_terms($course_id, 'ols_course_category');
$category_name = '';
$category_link = '#';
if ($terms && !is_wp_error($terms)) {
    $first_term = $terms[0];
    $category_name = $first_term->name;
    $category_link = get_term_link($first_term);
}

// Thumbnail
$thumbnail = has_post_thumbnail() 
    ? get_the_post_thumbnail_url($course_id, 'medium') 
    : 'https://via.placeholder.com/400x300';
?>

<div class="col-xl-4 col-md-6 col-12 wow fadeInUp" data-wow-delay="0.3s">
    <div class="course_item">
        <!-- Ảnh + Badge Category -->
        <div class="course_img position-relative">
            <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
            <?php if ($category_name): ?>
                <a href="<?php echo esc_url($category_link); ?>" class="category">
                    <?php echo esc_html($category_name); ?>
                </a>
            <?php endif; ?>
        </div>

        <!-- Nội dung card -->
        <div class="course_content">
            <!-- Rating + Giá -->
            <div class="ctop_meta overflow-hidden mb-2">
                <span class="course_rating float-start">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fa-solid fa-star<?php echo ($i > $rating) ? ' text-muted' : ''; ?>"></i>
                    <?php endfor; ?>
                </span>

                <span class="course_price float-end">
                    <?php echo esc_html($price_display); ?>
                </span>
            </div>

            <!-- Tiêu đề -->
            <h2>
                <a href="<?php the_permalink(); ?>">
                    <?php the_title(); ?>
                </a>
            </h2>

            <!-- Topics + Hours -->
            <div class="cmeta overflow-hidden mt-1 mb-3">
                <span class="float-start">
                    <i class="ph ph-book"></i> 
                    <?php echo esc_html($topics); ?> Topics
                </span>
                <span class="float-end">
                    <i class="ph ph-clock"></i> 
                    <?php echo esc_html($hours); ?> Hours
                </span>
            </div>

            <!-- Nút Enroll -->
            <a href="<?php the_permalink(); ?>" class="border_btn">
                Enroll Now
            </a>
        </div>
    </div>
</div>