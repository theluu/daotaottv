<?php
/**
 * Single Template: Chi tiết khóa học (ols_course)
 * ✅ Video/tài liệu hiển thị NGAY SAU title tương ứng
 * ✅ 2 video đầu xem full miễn phí
 * ✅ Hỗ trợ Google Drive video
 */
get_header();

while (have_posts()) : the_post();
    global $wpdb;

    $course_id = get_the_ID();
    $user_id = get_current_user_id();

    // Meta cơ bản
    $price       = get_post_meta($course_id, '_ols_course_price', true);
    $price_old   = $price ? $price + 50000 : 350000;
    $price_formatted = $price ? number_format_i18n($price) . ' VNĐ' : 'Miễn phí';
    $price_old_formatted = $price ? number_format_i18n($price_old) . ' VNĐ' : '';

    $rating      = floatval(get_post_meta($course_id, '_ols_course_rating', true) ?: 5);
    $topics      = get_post_meta($course_id, '_ols_course_topics', true) ?: 0;
    $hours       = get_post_meta($course_id, '_ols_course_hours', true) ?: 0;

    // Danh mục
    $terms = get_the_terms($course_id, 'ols_course_category');
    $category_name = $terms && !is_wp_error($terms) ? $terms[0]->name : 'Uncategorized';
    $category_link = $terms ? get_term_link($terms[0]) : '#';

    // Instructor
    $author_id   = get_the_author_meta('ID');
    $author_name = get_the_author();
    $author_avatar = get_avatar_url($author_id);

    // Lấy toàn bộ nội dung khóa học
    $contents = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ols_course_content 
         WHERE course_id = %d 
         ORDER BY sort_order ASC",
        $course_id
    ), OBJECT);

    // User's wallet balance
    $user_balance = $user_id ? OLS_Wallet::get_balance($user_id) : 0;
    $user_balance_formatted = $user_balance ? number_format_i18n($user_balance) . ' VNĐ' : '0 VNĐ';

    // Kiểm tra user đã mua cả khóa học chưa
    $has_purchased_course = false;
    if ($user_id) {
        $has_purchased_course = $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}ols_user_access 
             WHERE user_id = %d 
             AND course_id = %d 
             AND content_id IS NULL
             AND (expires_at IS NULL OR expires_at > NOW())",
            $user_id, $course_id
        ));
    }

    // ✅ Đếm số video trong khóa học
    $video_count = 0;
    foreach ($contents as $item) {
        if ($item->content_type === 'video') {
            $video_count++;
        }
    }
?>

<!-- Banner -->
<section class="main_banner" style="background-image: url(<?php echo get_template_directory_uri(); ?>/assets/images/bg/banner-bg.jpg);">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center">
                <h2>Chi Tiết Khóa Học</h2>
                <p><a href="<?php echo home_url(); ?>">Trang chủ</a> <i class="ph ph-caret-right"></i> <a href="/danh-sach-khoa-hoc">Danh sách khoá học</a> <i class="ph ph-caret-right"></i> Chi Tiết Khóa Học</p>
            </div>
        </div>
    </div>
</section>

<!-- Course Details -->
<section class="courses-details section-padding">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-xl-8 wow fadeIn">
                <!-- Ảnh -->
                <div class="scourse_image position-relative">
                    <?php if (has_post_thumbnail()): ?>
                        <?php the_post_thumbnail('large', ['class' => 'img-fluid rounded', 'alt' => get_the_title()]); ?>
                    <?php else: ?>
                        <img src="https://via.placeholder.com/800x450" alt="<?php the_title(); ?>" class="img-fluid rounded">
                    <?php endif; ?>
                </div>

                <!-- Meta Info -->
                <div class="scourse_meta d-flex flex-wrap gap-4 my-4">
                    <div class="smeta d-flex align-items-center gap-3">
                        <img src="<?php echo esc_url($author_avatar); ?>" alt="author" width="50" class="rounded-circle">
                        <div class="smeta_text">
                            <span>Instructor:</span>
                            <p><a href="<?php echo get_author_posts_url($author_id); ?>"><?php echo esc_html($author_name); ?></a></p>
                        </div>
                    </div>

                    <div class="smeta">
                        <span>Category:</span>
                        <p><a href="<?php echo esc_url($category_link); ?>"><?php echo esc_html($category_name); ?></a></p>
                    </div>

                    <div class="smeta">
                        <span>Last Update:</span>
                        <p><?php echo get_the_modified_date('d F, Y'); ?></p>
                    </div>

                    <div class="smeta">
                        <span>Review:</span>
                        <p>
                            <span class="rev_icons">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bx bxs-star<?php echo $i > $rating ? ' text-muted' : ''; ?>"></i>
                                <?php endfor; ?>
                            </span>
                            <span class="rev_content">(<?php echo number_format($rating, 1); ?>)</span>
                        </p>
                    </div>
                </div>

                <h2 class="scourse-title mb-4"><?php the_title(); ?></h2>

                <!-- Tabs -->
                <nav class="cd_tab mb-4">
                    <div class="nav nav-tabs" id="nav-tab" role="tablist">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#nav-curriculum">Chi tiết khóa học</button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#nav-overview">Tổng quan</button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#nav-review">Nhận xét</button>
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#nav-instructor">Tác giả</button>
                    </div>
                </nav>

                <div class="tab-content">
                    <!-- Overview -->
                    <div class="tab-pane fade" id="nav-overview">
                        <h3 class="cdtitle">Mô tả khóa học</h3>
                        <?php the_content(); ?>

                        <div class="benefits mt-4">
                            <h3>Tại sao bạn nên học khóa này?</h3>
                            <ul>
                                <li>Học từ cơ bản đến nâng cao với thực hành thực tế</li>
                                <li>Hỗ trợ từ giảng viên và cộng đồng</li>
                                <li>Cập nhật kiến thức mới nhất năm 2025</li>
                                <li>Chứng chỉ hoàn thành khóa học</li>
                                <li>Truy cập trọn đời nội dung</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Curriculum -->
                    <div class="tab-pane fade show active" id="nav-curriculum">
                        <div class="ols-curriculum-inline">
                            <h3>Nội dung khóa học</h3>
                            
                            <?php if (!$user_id): ?>
                                <div class="alert alert-warning mb-4">
                                    <i class="ph ph-warning"></i>
                                    <strong>Khách vãng lai:</strong> Bạn có thể xem 2 video đầu tiên và tất cả tài liệu (trang 1).
                                    <a href="<?php echo wp_login_url(get_permalink()); ?>">Đăng nhập</a> để mua khóa học và xem full.
                                </div>
                            <?php elseif (!$has_purchased_course): ?>
                                <div class="alert alert-info mb-4">
                                    <i class="ph ph-info"></i>
                                    <strong>Truy cập giới hạn:</strong> Bạn có thể xem 2 video đầu tiên miễn phí. 
                                    Mua khóa học để xem toàn bộ <?php echo $video_count; ?> video.
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($contents): 
                                $current_video_index = 0;
                            ?>
                                <ul class="ols-content-list">
                                    <?php foreach ($contents as $index => $item): 
                                        $is_video = ($item->content_type === 'video');
                                        
                                        if ($is_video) {
                                            $current_video_index++;
                                        }
                                        
                                        $icon = $is_video ? 'bx bx-play-circle' : 'bx bx-file';
                                        
                                        $has_access = false;
                                        
                                        if ($user_id && $has_purchased_course) {
                                            $has_access = true;
                                        } elseif ($is_video && $current_video_index <= 2) {
                                            $has_access = true;
                                        } elseif (!$is_video) {
                                            $has_access = true;
                                        }
                                        
                                        $btn_text = $has_access ? 'Xem' : '<i class="ph ph-lock"></i> Khóa';
                                        $btn_class = $has_access ? 'cbtn-view' : 'cbtn-locked';
                                        
                                        $badge_html = '';
                                        if ($user_id && $has_purchased_course) {
                                            $badge_html = '<span class="badge bg-success ms-2">Đã mở khóa</span>';
                                        } elseif ($is_video && $current_video_index <= 2) {
                                            $badge_html = '<span class="badge bg-primary ms-2">Miễn phí</span>';
                                        } elseif ($is_video) {
                                            $badge_html = '<span class="badge bg-secondary ms-2">Cần mua khóa học</span>';
                                        }
                                        
                                        $is_first = ($index === 0);
                                    ?>
                                        <li data-content-id="<?php echo $item->id; ?>" 
                                            data-has-access="<?php echo $has_access ? '1' : '0'; ?>"
                                            data-is-video="<?php echo $is_video ? '1' : '0'; ?>"
                                            data-is-first="<?php echo $is_first ? '1' : '0'; ?>"
                                            class="ols-content-item <?php echo ($user_id && $has_purchased_course) ? 'purchased' : ''; ?>">
                                            
                                            <div class="ols-item-header">
                                                <span>
                                                    <a href="#" class="ols-toggle-content">
                                                        <i class="<?php echo $icon; ?>"></i> 
                                                        <?php echo esc_html($item->title); ?>
                                                        <?php echo $badge_html; ?>
                                                    </a>
                                                </span>
                                                <span class="cd_cur_right">
                                                    <a href="#" class="cbtn <?php echo $btn_class; ?> ols-toggle-content"><?php echo $btn_text; ?></a>
                                                </span>
                                            </div>
                                            
                                            <!-- ✅ Viewer INLINE ngay sau title -->
                                            <div class="ols-inline-viewer" style="display: none; margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                                <!-- Content loads here -->
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                
                            <?php else: ?>
                                <p>Chưa có nội dung chi tiết cho khóa học này.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Review -->
                    <div class="tab-pane fade" id="nav-review">
                        <div class="cd_rating">
                            <h3>Đánh giá từ học viên</h3>
                            <p>Chức năng đánh giá đang được phát triển...</p>
                        </div>
                    </div>

                    <!-- Instructor -->
                    <div class="tab-pane fade" id="nav-instructor">
                        <div class="cd_instructor d-flex gap-4">
                            <div class="cdin_image">
                                <img src="<?php echo esc_url($author_avatar); ?>" alt="<?php echo esc_attr($author_name); ?>">
                            </div>
                            <div class="cdin_content">
                                <h4><a href="<?php echo get_author_posts_url($author_id); ?>"><?php echo esc_html($author_name); ?></a></h4>
                                <span>Chuyên gia <?php echo esc_html($category_name); ?></span>
                                <p><?php echo get_the_author_meta('description') ?: 'Giảng viên giàu kinh nghiệm với nhiều năm trong lĩnh vực.'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-xl-4 wow fadeIn">
                <div class="course-sidebar">
                    <!-- User Wallet Info -->
                    <?php if ($user_id): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="mb-2">💰 Số dư ví của bạn</h6>
                                <h4 class="text-success mb-0" id="user-balance"><?php echo $user_balance_formatted; ?></h4>
                                <a href="<?php echo home_url('/vi-cua-toi'); ?>" class="btn btn-sm btn-outline-primary mt-2">
                                    Nạp tiền
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Giá khóa học -->
                    <div class="cd_price mb-4 text-center">
                        <?php if ($price > 0): ?>
                            <del class="text-muted d-block mb-2"><?php echo $price_old_formatted; ?></del>
                            <span class="h3 text-primary"><?php echo $price_formatted; ?></span>
                        <?php else: ?>
                            <span class="h3 text-success">Miễn phí</span>
                        <?php endif; ?>
                    </div>

                    <!-- NÚT MUA TOÀN BỘ KHÓA HỌC -->
                    <?php if ($user_id && $price > 0): ?>
                        <?php if ($has_purchased_course): ?>
                            <div class="alert alert-success text-center mb-4">
                                <i class="ph ph-check-circle"></i>
                                <strong>Bạn đã sở hữu toàn bộ khóa học!</strong>
                            </div>
                        <?php else: ?>
                            <div class="text-center mb-4">
                                <button id="ols-purchase-course-btn" 
                                        class="blue_btn py40 w-100 text-center d-block"
                                        data-course-id="<?php echo esc_attr($course_id); ?>"
                                        data-price="<?php echo esc_attr($price); ?>">
                                    <i class="ph ph-shopping-cart"></i> 
                                    Mua toàn bộ khóa học - <?php echo $price_formatted; ?>
                                </button>
                                <p class="text-muted small mt-2">
                                    ✅ Xem toàn bộ <?php echo $video_count; ?> video<br>
                                    ✅ Truy cập trong 30 ngày
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php elseif (!$user_id && $price > 0): ?>
                        <div class="text-center mb-4">
                            <a href="/dang-nhap" class="blue_btn py40 w-100 text-center d-block">
                                <i class="ph ph-sign-in"></i> Đăng nhập để mua khóa học
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Thông tin khóa học -->
                    <ul class="scourse_list">
                        <li><span class="cside-label"><i class="fa-regular fa-clock"></i> Duration</span> <span class="cside-value"><?php echo $hours; ?> Hours</span></li>
                        <li><span class="cside-label"><i class="fa-regular fa-file"></i> Lessons</span> <span class="cside-value"><?php echo count($contents); ?></span></li>
                        <li><span class="cside-label"><i class="bx bx-play-circle"></i> Videos</span> <span class="cside-value"><?php echo $video_count; ?> videos</span></li>
                        <li><span class="cside-label"><i class="fa-solid fa-graduation-cap"></i> Students</span> <span class="cside-value">150+</span></li>
                        <li><span class="cside-label"><i class="fa-solid fa-chart-line"></i> Skill Level</span> <span class="cside-value">All Levels</span></li>
                        <li><span class="cside-label"><i class="fa-solid fa-language"></i> Language</span> <span class="cside-value">Tiếng Việt</span></li>
                    </ul>

                    <div class="cd_social mt-4">
                        <span>Chia sẻ:</span>
                        <ul>
                            <li><a href="#"><i class="fa-brands fa-facebook-f"></i></a></li>
                            <li><a href="#"><i class="fa-brands fa-x-twitter"></i></a></li>
                            <li><a href="#"><i class="fa-brands fa-linkedin-in"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<div class="container pb-5">
    <?php echo do_shortcode('[ols_related_courses limit="3" title="Các khóa học tương tự"]'); ?>
</div>
<style>
/* ✅ Inline mode styles */
.ols-curriculum-inline .ols-content-item {
    margin-bottom: 10px;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.2s ease;
}

.ols-curriculum-inline .ols-content-item:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.ols-curriculum-inline .ols-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: white;
}

.ols-curriculum-inline .ols-content-item.active .ols-item-header {
    background: #f0f4ff;
    border-bottom: 2px solid #667eea;
}

.ols-curriculum-inline .ols-inline-viewer {
    border-top: 1px solid #e9ecef;
}

/* Tìm đoạn CSS cũ này và thay thế/sửa đổi */
.pdf-preview-container {
    position: relative;
    overflow: hidden;
    border-radius: 8px;
    /* Thêm background để khi che đi nhìn mượt hơn */
    background: #525659; 
}

.pdf-preview-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    /* SỬA: Thay vì height 60%, ta để cố định khoảng 1000px cuối cùng để che trang thứ 11 trở đi */
    height: 1200px; 
    /* SỬA: Gradient gắt hơn ở phần cuối */
    background: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.4) 30%, rgba(0, 0, 0, 0.95) 80%);
    display: flex;
    align-items: flex-end; /* Đẩy nội dung thông báo xuống dưới */
    justify-content: center;
    pointer-events: none; /* Cho phép cuộn chuột ở phần trên */
    padding-bottom: 300px; /* Căn chỉnh text thông báo */
    z-index: 10;
}

</style>

<script>
// Biến AJAX
var olsAjax = {
    ajaxurl: '<?php echo admin_url('admin-ajax.php'); ?>',
    nonce: '<?php echo wp_create_nonce('ols_nonce'); ?>'
};

jQuery(function($) {
    // Format currency
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND',
            minimumFractionDigits: 0
        }).format(amount);
    }
    
    // ✅ LOAD INLINE CONTENT
    $(document).on('click', '.ols-toggle-content', function(e) {
        e.preventDefault();
        e.stopPropagation(); // Ngăn bubble
        
        const $li = $(this).closest('.ols-content-item');
        const $viewer = $li.find('.ols-inline-viewer');
        const contentId = $li.data('content-id');
        const hasAccess = $li.data('has-access') === 1;
        
        if (!hasAccess) {
            alert('⚠️ Bạn không có quyền xem nội dung này. Vui lòng mua khóa học.');
            return false;
        }
        
        // Toggle: nếu đang mở thì đóng
        if ($viewer.is(':visible')) {
            $viewer.slideUp(300);
            $li.removeClass('active');
            return false;
        }
        
        // Đóng tất cả viewer khác
        $('.ols-inline-viewer').slideUp(300);
        $('.ols-content-item').removeClass('active');
        
        // Mở viewer này
        $li.addClass('active');
        $viewer.html('<div class="text-center py-4"><div class="ols-loading-spinner"></div><p class="mt-2 mb-0">Đang tải...</p></div>').slideDown(300);
        
        // AJAX load
        $.post(olsAjax.ajaxurl, {
            action: 'ols_render_inline_content',
            content_id: contentId,
            nonce: olsAjax.nonce
        })
        .done(function(response) {
            if (response.success && response.data.html) {
                $viewer.html(response.data.html);
            } else {
                $viewer.html('<div class="alert alert-danger m-3">Không thể tải nội dung</div>');
            }
        })
        .fail(function() {
            $viewer.html('<div class="alert alert-danger m-3">Lỗi kết nối</div>');
        });
        
        return false;
    });
    
    // ✅ AUTO LOAD ITEM ĐẦU TIÊN
    setTimeout(function() {
        const $firstItem = $('.ols-content-item[data-is-first="1"]');
        if ($firstItem.length && $firstItem.data('has-access') === 1) {
            $firstItem.find('.ols-toggle-content').first().trigger('click');
        }
    }, 500);
    
    // ✅ MUA KHÓA HỌC
    $(document).on('click', '#ols-purchase-course-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const courseId = $btn.data('course-id');
        const price = $btn.data('price');
        
        if (!courseId || $btn.prop('disabled')) return;
        
        if (!confirm('Xác nhận mua khóa học với giá ' + formatCurrency(price) + '?\nBạn được truy cập trong 30 ngày.')) {
            return;
        }
        
        $btn.prop('disabled', true).html('<i class="ph ph-spinner ph-spin"></i> Đang xử lý...');
        
        $.post(olsAjax.ajaxurl, {
            action: 'ols_purchase_course',
            course_id: courseId,
            nonce: olsAjax.nonce
        })
        .done(function(response) {
            let res = response;
            if (typeof response === 'string') {
                const jsonMatch = response.match(/\{"success".*\}$/);
                if (jsonMatch) {
                    try {
                        res = JSON.parse(jsonMatch[0]);
                    } catch(e) {
                        console.error('Parse error:', e);
                    }
                }
            }
            
            if (res.success) {
                alert('🎉 ' + res.data.message);
                if (res.data.new_balance !== undefined) {
                    $('#user-balance').text(formatCurrency(res.data.new_balance));
                }
                setTimeout(() => location.reload(true), 1000);
            } else {
                alert('❌ ' + (res.data?.message || 'Lỗi không xác định'));
                $btn.prop('disabled', false).html('<i class="ph ph-shopping-cart"></i> Mua toàn bộ khóa học - ' + formatCurrency(price));
            }
        })
        .fail(function(xhr, status, error) {
            console.error('Error:', {status, error});
            
            if (xhr.responseText.includes('"success":true') && xhr.status === 200) {
                alert('✅ Giao dịch thành công!');
                setTimeout(() => location.reload(true), 1000);
                return;
            }
            
            alert('❌ Lỗi kết nối server');
            $btn.prop('disabled', false).html('<i class="ph ph-shopping-cart"></i> Mua toàn bộ khóa học - ' + formatCurrency(price));
        });
    });
    
    // ✅ CSS cho loading spinner
    if (!$('#ols-inline-styles').length) {
        $('<style id="ols-inline-styles">').text(`
            .ols-loading-spinner {
                display: inline-block;
                width: 30px;
                height: 30px;
                border: 3px solid rgba(102, 126, 234, 0.3);
                border-top-color: #667eea;
                border-radius: 50%;
                animation: ols-spin 0.8s linear infinite;
            }
            @keyframes ols-spin {
                to { transform: rotate(360deg); }
            }
        `).appendTo('head');
    }
});
</script>

<?php endwhile; get_footer(); ?>