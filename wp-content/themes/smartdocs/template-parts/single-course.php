<?php
/**
 * File: template-parts/single-course.php
 * Single course page template
 * Copy file này vào theme của bạn hoặc dùng filter
 */

get_header();

global $wpdb;
$course_id = get_the_ID();
$user_id = get_current_user_id();

// Get course content
$content_table = $wpdb->prefix . 'ols_course_content';
$contents = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $content_table WHERE course_id = %d ORDER BY sort_order ASC",
    $course_id
));

// Get user's wallet balance
$balance = 0;
if ($user_id) {
    $balance = OLS_Wallet::get_balance($user_id);
}

// Count purchased content
$purchased_count = 0;
if ($user_id && !empty($contents)) {
    $content_ids = array_map(function($c) { return $c->id; }, $contents);
    $placeholders = implode(',', array_fill(0, count($content_ids), '%d'));
    
    $purchased_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}ols_user_access 
        WHERE user_id = %d AND content_id IN ($placeholders)",
        array_merge([$user_id], $content_ids)
    ));
}

?>

<div class="ols-single-course-container">
    <!-- Course Header -->
    <div class="ols-course-header-section">
        <div class="ols-course-header-content">
            <div class="ols-breadcrumb">
                <a href="<?php echo home_url(); ?>">Trang chủ</a> / 
                <a href="<?php echo home_url('/khoa-hoc'); ?>">Khóa học</a> / 
                <span><?php the_title(); ?></span>
            </div>
            
            <h1 class="ols-course-title"><?php the_title(); ?></h1>
            
            <div class="ols-course-meta">
                <span class="ols-meta-item">
                    <i class="dashicons dashicons-book"></i>
                    <?php echo count($contents); ?> bài học
                </span>
                
                <?php if ($user_id && $purchased_count > 0): ?>
                    <span class="ols-meta-item ols-purchased">
                        <i class="dashicons dashicons-yes-alt"></i>
                        Đã mua <?php echo $purchased_count; ?>/<?php echo count($contents); ?> bài
                    </span>
                <?php endif; ?>
                
                <span class="ols-meta-item">
                    <i class="dashicons dashicons-calendar"></i>
                    <?php echo get_the_date(); ?>
                </span>
            </div>
            
            <?php if (has_post_thumbnail()): ?>
                <div class="ols-course-thumbnail">
                    <?php the_post_thumbnail('large'); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Course Content -->
    <div class="ols-course-main-content">
        <div class="ols-course-sidebar">
            <!-- User Wallet Info -->
            <?php if ($user_id): ?>
                <div class="ols-sidebar-widget ols-wallet-widget">
                    <h3>💰 Ví của bạn</h3>
                    <div class="ols-wallet-balance">
                        <span class="ols-balance-label">Số dư:</span>
                        <span class="ols-balance-amount"><?php echo OLS_Wallet::format_currency($balance); ?></span>
                    </div>
                    <a href="<?php echo home_url('/vi-cua-toi'); ?>" class="ols-btn ols-btn-secondary ols-btn-small">
                        Nạp tiền
                    </a>
                </div>
            <?php else: ?>
                <div class="ols-sidebar-widget ols-login-widget">
                    <h3>🔐 Đăng nhập</h3>
                    <p>Đăng nhập để xem và mua khóa học</p>
                    <a href="<?php echo wp_login_url(get_permalink()); ?>" class="ols-btn ols-btn-primary ols-btn-block">
                        Đăng nhập ngay
                    </a>
                    <p style="text-align: center; margin-top: 10px;">
                        <small>Chưa có tài khoản? <a href="<?php echo home_url('/dang-ky'); ?>">Đăng ký</a></small>
                    </p>
                </div>
            <?php endif; ?>
            
            <!-- Course Stats -->
            <div class="ols-sidebar-widget ols-stats-widget">
                <h3>📊 Thống kê</h3>
                <ul class="ols-stats-list">
                    <li>
                        <span>Tổng bài học:</span>
                        <strong><?php echo count($contents); ?></strong>
                    </li>
                    <?php if ($user_id): ?>
                        <li>
                            <span>Đã học:</span>
                            <strong><?php echo $purchased_count; ?></strong>
                        </li>
                        <li>
                            <span>Còn lại:</span>
                            <strong><?php echo count($contents) - $purchased_count; ?></strong>
                        </li>
                    <?php endif; ?>
                    <?php
                    $total_price = 0;
                    foreach ($contents as $content) {
                        $total_price += floatval($content->price);
                    }
                    ?>
                    <li>
                        <span>Tổng giá trị:</span>
                        <strong><?php echo OLS_Wallet::format_currency($total_price); ?></strong>
                    </li>
                </ul>
            </div>
            
            <!-- Share Widget -->
            <div class="ols-sidebar-widget ols-share-widget">
                <h3>📤 Chia sẻ</h3>
                <div class="ols-share-buttons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(get_permalink()); ?>" 
                       target="_blank" class="ols-share-btn ols-share-facebook">
                        Facebook
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(get_permalink()); ?>&text=<?php echo urlencode(get_the_title()); ?>" 
                       target="_blank" class="ols-share-btn ols-share-twitter">
                        Twitter
                    </a>
                </div>
            </div>
        </div>
        
        <div class="ols-course-content-area">
            <!-- Course Description -->
            <div class="ols-course-description">
                <h2>📖 Giới thiệu khóa học</h2>
                <div class="ols-description-content">
                    <?php the_content(); ?>
                </div>
            </div>
            
            <!-- Course Curriculum -->
            <div class="ols-course-curriculum">
                <h2>📚 Nội dung khóa học</h2>
                
                <?php if (empty($contents)): ?>
                    <div class="ols-empty-state">
                        <p>Khóa học chưa có nội dung. Vui lòng quay lại sau!</p>
                    </div>
                <?php else: ?>
                    <div class="ols-curriculum-list">
                        <?php 
                        $lesson_number = 1;
                        foreach ($contents as $content): 
                            $has_access = false;
                            if ($user_id) {
                                $has_access = OLS_Content::check_user_access($user_id, $content->id);
                            }
                        ?>
                            <div class="ols-curriculum-item <?php echo $has_access ? 'has-access' : ''; ?>">
                                <div class="ols-curriculum-item-header">
                                    <div class="ols-curriculum-item-left">
                                        <span class="ols-lesson-number"><?php echo $lesson_number++; ?></span>
                                        <div class="ols-lesson-info">
                                            <h4 class="ols-lesson-title">
                                                <?php echo esc_html($content->title); ?>
                                                <?php if ($has_access): ?>
                                                    <span class="ols-access-badge">✓ Đã mua</span>
                                                <?php endif; ?>
                                            </h4>
                                            <div class="ols-lesson-meta">
                                                <span class="ols-lesson-type ols-type-<?php echo $content->content_type; ?>">
                                                    <?php 
                                                    $type_labels = array(
                                                        'video' => '🎥 Video',
                                                        'pdf' => '📄 PDF',
                                                        'word' => '📝 Word'
                                                    );
                                                    echo $type_labels[$content->content_type] ?? $content->content_type;
                                                    ?>
                                                </span>
                                                
                                                <?php if ($content->content_type == 'video' && !$has_access): ?>
                                                    <span class="ols-lesson-preview">
                                                        👁️ Preview: <?php echo $content->preview_duration; ?>s
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="ols-curriculum-item-right">
                                        <div class="ols-lesson-price">
                                            <?php echo OLS_Wallet::format_currency($content->price); ?>
                                        </div>
                                        
                                        <?php if ($user_id): ?>
                                            <?php if ($has_access): ?>
                                                <button class="ols-btn ols-btn-success ols-btn-small ols-view-content-btn" 
                                                        data-content-id="<?php echo $content->id; ?>"
                                                        data-content-type="<?php echo $content->content_type; ?>">
                                                    Xem ngay
                                                </button>
                                            <?php else: ?>
                                                <button class="ols-btn ols-btn-primary ols-btn-small ols-buy-content-btn" 
                                                        data-content-id="<?php echo $content->id; ?>"
                                                        data-price="<?php echo $content->price; ?>"
                                                        data-title="<?php echo esc_attr($content->title); ?>">
                                                    Mua ngay
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="<?php echo wp_login_url(get_permalink()); ?>" class="ols-btn ols-btn-secondary ols-btn-small">
                                                Đăng nhập
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Content Preview/Full (Initially hidden, shown when clicked) -->
                                <div class="ols-curriculum-item-content" id="content-<?php echo $content->id; ?>" style="display: none;">
                                    <div class="ols-content-loading">
                                        <span class="ols-loading"></span> Đang tải...
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.ols-single-course-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

/* Course Header */
.ols-course-header-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 60px 40px;
    border-radius: 12px;
    margin-bottom: 40px;
}

.ols-breadcrumb {
    margin-bottom: 20px;
    font-size: 14px;
    opacity: 0.9;
}

.ols-breadcrumb a {
    color: white;
    text-decoration: none;
}

.ols-breadcrumb a:hover {
    text-decoration: underline;
}

.ols-course-title {
    font-size: 42px;
    margin: 0 0 20px 0;
}

.ols-course-meta {
    display: flex;
    gap: 30px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.ols-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 16px;
}

.ols-meta-item.ols-purchased {
    background: rgba(255,255,255,0.2);
    padding: 5px 15px;
    border-radius: 20px;
}

.ols-course-thumbnail {
    max-width: 800px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.ols-course-thumbnail img {
    width: 100%;
    height: auto;
    display: block;
}

/* Main Content Layout */
.ols-course-main-content {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 40px;
    align-items: start;
}

@media (max-width: 1024px) {
    .ols-course-main-content {
        grid-template-columns: 1fr;
    }
    
    .ols-course-sidebar {
        order: 2;
    }
    
    .ols-course-content-area {
        order: 1;
    }
}

/* Sidebar */
.ols-sidebar-widget {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.ols-sidebar-widget h3 {
    margin: 0 0 20px 0;
    font-size: 18px;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 10px;
}

.ols-wallet-balance {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.ols-balance-amount {
    font-size: 24px;
    font-weight: bold;
    color: #28a745;
}

.ols-stats-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.ols-stats-list li {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.ols-stats-list li:last-child {
    border-bottom: none;
}

.ols-share-buttons {
    display: flex;
    gap: 10px;
}

.ols-share-btn {
    flex: 1;
    padding: 10px;
    text-align: center;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    font-weight: 600;
}

.ols-share-facebook {
    background: #3b5998;
}

.ols-share-twitter {
    background: #1da1f2;
}

/* Course Description */
.ols-course-description {
    background: white;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.ols-course-description h2 {
    margin-top: 0;
    font-size: 28px;
    border-bottom: 3px solid #667eea;
    padding-bottom: 15px;
    margin-bottom: 25px;
}

/* Curriculum */
.ols-course-curriculum {
    background: white;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.ols-course-curriculum h2 {
    margin-top: 0;
    font-size: 28px;
    border-bottom: 3px solid #667eea;
    padding-bottom: 15px;
    margin-bottom: 25px;
}

.ols-curriculum-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.ols-curriculum-item {
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s;
}

.ols-curriculum-item:hover {
    border-color: #667eea;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
}

.ols-curriculum-item.has-access {
    border-color: #28a745;
    background: #f8fff8;
}

.ols-curriculum-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    gap: 20px;
}

.ols-curriculum-item-left {
    display: flex;
    gap: 20px;
    align-items: center;
    flex: 1;
}

.ols-lesson-number {
    background: #667eea;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}

.ols-curriculum-item.has-access .ols-lesson-number {
    background: #28a745;
}

.ols-lesson-info {
    flex: 1;
}

.ols-lesson-title {
    margin: 0 0 8px 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.ols-access-badge {
    background: #28a745;
    color: white;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: normal;
}

.ols-lesson-meta {
    display: flex;
    gap: 15px;
    font-size: 14px;
    color: #666;
}

.ols-lesson-type {
    font-weight: 600;
}

.ols-curriculum-item-right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.ols-lesson-price {
    font-size: 20px;
    font-weight: bold;
    color: #d63031;
}

.ols-btn-small {
    padding: 8px 16px;
    font-size: 14px;
}

.ols-btn-block {
    width: 100%;
    display: block;
    text-align: center;
}

.ols-curriculum-item-content {
    padding: 20px;
    background: #f8f9fa;
    border-top: 2px solid #e0e0e0;
}

.ols-content-loading {
    text-align: center;
    padding: 40px;
    color: #666;
}

@media (max-width: 768px) {
    .ols-course-header-section {
        padding: 30px 20px;
    }
    
    .ols-course-title {
        font-size: 28px;
    }
    
    .ols-curriculum-item-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .ols-curriculum-item-right {
        width: 100%;
        justify-content: space-between;
    }
}
</style>

<?php
get_footer();