<?php
/**
 * File: templates/archive-course.php
 * Archive page for courses
 */

get_header();

global $wpdb;
?>

<div class="ols-archive-container">
    <!-- Archive Header -->
    <div class="ols-archive-header">
        <h1 class="ols-archive-title">📚 Tất cả khóa học</h1>
        <p class="ols-archive-description">Khám phá các khóa học chất lượng cao với giá hợp lý</p>
    </div>
    
    <!-- Filter & Search -->
    <div class="ols-archive-filter">
        <form method="get" class="ols-filter-form">
            <div class="ols-filter-group">
                <input type="text" 
                       name="s" 
                       placeholder="Tìm kiếm khóa học..." 
                       value="<?php echo get_search_query(); ?>"
                       class="ols-search-input">
                
                <select name="orderby" class="ols-sort-select">
                    <option value="date" <?php selected($_GET['orderby'] ?? 'date', 'date'); ?>>Mới nhất</option>
                    <option value="title" <?php selected($_GET['orderby'] ?? '', 'title'); ?>>Tên A-Z</option>
                    <option value="popular" <?php selected($_GET['orderby'] ?? '', 'popular'); ?>>Phổ biến nhất</option>
                </select>
                
                <button type="submit" class="ols-btn ols-btn-primary">
                    <i class="dashicons dashicons-search"></i> Tìm
                </button>
            </div>
        </form>
    </div>
    
    <?php
    // Modify query based on filters
    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
    $orderby = $_GET['orderby'] ?? 'date';
    
    $args = array(
        'post_type' => 'ols_course',
        'posts_per_page' => 12,
        'paged' => $paged,
        's' => get_search_query()
    );
    
    switch ($orderby) {
        case 'title':
            $args['orderby'] = 'title';
            $args['order'] = 'ASC';
            break;
        case 'popular':
            $args['orderby'] = 'comment_count';
            $args['order'] = 'DESC';
            break;
        default:
            $args['orderby'] = 'date';
            $args['order'] = 'DESC';
    }
    
    $courses_query = new WP_Query($args);
    
    if ($courses_query->have_posts()):
    ?>
        <!-- Courses Grid -->
        <div class="ols-courses-grid">
            <?php while ($courses_query->have_posts()): $courses_query->the_post(); 
                $course_id = get_the_ID();
                
                // Get course stats
                $content_count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}ols_course_content WHERE course_id = %d",
                    $course_id
                ));
                
                $total_price = $wpdb->get_var($wpdb->prepare(
                    "SELECT SUM(price) FROM {$wpdb->prefix}ols_course_content WHERE course_id = %d",
                    $course_id
                ));
            ?>
                <div class="ols-course-card">
                    <?php if (has_post_thumbnail()): ?>
                        <div class="ols-course-card-thumbnail">
                            <a href="<?php the_permalink(); ?>">
                                <?php the_post_thumbnail('medium'); ?>
                            </a>
                            
                            <?php if ($content_count > 0): ?>
                                <div class="ols-course-badge">
                                    <?php echo $content_count; ?> bài học
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="ols-course-card-body">
                        <h3 class="ols-course-card-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        
                        <div class="ols-course-card-excerpt">
                            <?php echo wp_trim_words(get_the_excerpt(), 20); ?>
                        </div>
                        
                        <div class="ols-course-card-meta">
                            <div class="ols-course-price">
                                <?php if ($total_price > 0): ?>
                                    <span class="ols-price-label">Giá từ:</span>
                                    <span class="ols-price-amount"><?php echo OLS_Wallet::format_currency($total_price); ?></span>
                                <?php else: ?>
                                    <span class="ols-price-free">Miễn phí</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="ols-course-date">
                                <i class="dashicons dashicons-calendar"></i>
                                <?php echo human_time_diff(get_the_time('U'), current_time('timestamp')) . ' trước'; ?>
                            </div>
                        </div>
                        
                        <div class="ols-course-card-footer">
                            <a href="<?php the_permalink(); ?>" class="ols-btn ols-btn-primary ols-btn-block">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($courses_query->max_num_pages > 1): ?>
            <div class="ols-pagination">
                <?php
                echo paginate_links(array(
                    'total' => $courses_query->max_num_pages,
                    'current' => $paged,
                    'prev_text' => '« Trước',
                    'next_text' => 'Sau »'
                ));
                ?>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <!-- No courses found -->
        <div class="ols-no-results">
            <div class="ols-no-results-icon">📚</div>
            <h2>Không tìm thấy khóa học nào</h2>
            <p>Thử tìm kiếm với từ khóa khác hoặc quay lại trang chủ.</p>
            <a href="<?php echo home_url(); ?>" class="ols-btn ols-btn-primary">
                Về trang chủ
            </a>
        </div>
    <?php endif; wp_reset_postdata(); ?>
</div>

<style>
.ols-archive-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 40px 20px;
}

.ols-archive-header {
    text-align: center;
    margin-bottom: 40px;
}

.ols-archive-title {
    font-size: 42px;
    margin: 0 0 15px 0;
    color: #333;
}

.ols-archive-description {
    font-size: 18px;
    color: #666;
    margin: 0;
}

.ols-archive-filter {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.ols-filter-form {
    display: flex;
    justify-content: center;
}

.ols-filter-group {
    display: flex;
    gap: 15px;
    max-width: 800px;
    width: 100%;
}

.ols-search-input,
.ols-sort-select {
    padding: 12px 20px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.ols-search-input {
    flex: 1;
}

.ols-search-input:focus,
.ols-sort-select:focus {
    outline: none;
    border-color: #667eea;
}

.ols-sort-select {
    min-width: 150px;
}

.ols-courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.ols-course-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
}

.ols-course-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
}

.ols-course-card-thumbnail {
    position: relative;
    width: 100%;
    height: 220px;
    overflow: hidden;
    background: #f0f0f0;
}

.ols-course-card-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.ols-course-card:hover .ols-course-card-thumbnail img {
    transform: scale(1.1);
}

.ols-course-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(102, 126, 234, 0.9);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}

.ols-course-card-body {
    padding: 25px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.ols-course-card-title {
    margin: 0 0 15px 0;
    font-size: 20px;
}

.ols-course-card-title a {
    color: #333;
    text-decoration: none;
}

.ols-course-card-title a:hover {
    color: #667eea;
}

.ols-course-card-excerpt {
    color: #666;
    line-height: 1.6;
    margin-bottom: 20px;
    flex: 1;
}

.ols-course-card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #f0f0f0;
    margin-bottom: 20px;
}

.ols-course-price {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.ols-price-label {
    font-size: 12px;
    color: #999;
}

.ols-price-amount {
    font-size: 20px;
    font-weight: bold;
    color: #d63031;
}

.ols-price-free {
    font-size: 18px;
    font-weight: bold;
    color: #28a745;
}

.ols-course-date {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 14px;
    color: #666;
}

.ols-course-card-footer {
    margin-top: auto;
}

.ols-pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 40px;
}

.ols-pagination a,
.ols-pagination span {
    padding: 10px 16px;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 6px;
    text-decoration: none;
    color: #333;
    transition: all 0.3s;
}

.ols-pagination a:hover {
    border-color: #667eea;
    color: #667eea;
}

.ols-pagination .current {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

.ols-no-results {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.ols-no-results-icon {
    font-size: 80px;
    margin-bottom: 20px;
}

.ols-no-results h2 {
    margin: 0 0 15px 0;
    color: #333;
}

.ols-no-results p {
    color: #666;
    margin-bottom: 25px;
}

@media (max-width: 768px) {
    .ols-filter-group {
        flex-direction: column;
    }
    
    .ols-courses-grid {
        grid-template-columns: 1fr;
    }
    
    .ols-archive-title {
        font-size: 32px;
    }
}
</style>

<?php
get_footer();