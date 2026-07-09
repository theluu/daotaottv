<?php
/**
 * File: includes/class-ols-shortcodes.php
 * Shortcodes management class
 */

class OLS_Shortcodes {
    
    public static function init() {
        add_shortcode('ols_wallet', array(__CLASS__, 'wallet_shortcode'));
        add_shortcode('ols_courses', array(__CLASS__, 'courses_shortcode'));
        add_shortcode('ols_transactions', array(__CLASS__, 'transactions_shortcode'));
        add_shortcode('ols_popular_courses', array(__CLASS__, 'popular_courses_shortcode'));
        add_shortcode('ols_related_courses', array(__CLASS__, 'render_related_courses'));
    }
    
    /**
     * Hiển thị ví của user hiện tại
     */
    public static function wallet_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<div class="ols-alert ols-alert-warning">Vui lòng đăng nhập để xem ví của bạn.</div>';
        }
        
        $user_id = get_current_user_id();
        $balance = OLS_Wallet::get_balance($user_id);
        $transactions = OLS_Database::get_transactions($user_id, 10);
        
        ob_start();
        ?>
        <div class="ols-wallet-container">
            <div class="ols-wallet-header">
                <h3>Ví của tôi</h3>
                <div class="ols-balance">
                    <span class="ols-balance-label">Số dư hiện tại:</span>
                    <span class="ols-balance-amount"><?php echo OLS_Wallet::format_currency($balance); ?></span>
                </div>
            </div>
            
            <div class="ols-wallet-info">
                <p><i class="dashicons dashicons-info"></i> Chuyển khoản cho Admin để nạp tiền vào ví. Admin sẽ cập nhật số dư cho bạn.</p>
            </div>
            
            <?php if (!empty($transactions)): ?>
                <div class="ols-transactions-recent">
                    <h4>Giao dịch gần đây</h4>
                    <table class="ols-transactions-table">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Mô tả</th>
                                <th>Số tiền</th>
                                <th>Số dư</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $trans): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($trans->created_at)); ?></td>
                                    <td><?php echo esc_html($trans->description); ?></td>
                                    <td class="ols-amount <?php echo $trans->type == 'deposit' ? 'positive' : 'negative'; ?>">
                                        <?php echo ($trans->type == 'deposit' ? '+' : '-') . 
                                                   OLS_Wallet::format_currency(abs($trans->amount)); ?>
                                    </td>
                                    <td><?php echo OLS_Wallet::format_currency($trans->balance_after); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode hiển thị danh sách khóa học có SIDEBAR LEFT
     */
    public static function courses_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 12,
            'orderby'        => 'menu_order title',
            'order'          => 'ASC'
        ), $atts);

        $paged = get_query_var('paged') ? get_query_var('paged') : 1;
        
        $search_query = '';
        if (isset($_GET['ols_search'])) {
            $search_query = sanitize_text_field(wp_unslash($_GET['ols_search']));
        } elseif (isset($_GET['s_search'])) {
            $search_query = sanitize_text_field(wp_unslash($_GET['s_search']));
        }

        $args = array(
            'post_type'      => 'ols_course',
            'posts_per_page' => $atts['posts_per_page'],
            'orderby'        => $atts['orderby'],
            'order'          => $atts['order'],
            'paged'          => $paged,
            'post_status'    => 'publish'
        );

        // Logic lọc Category
        $current_slug = '';
        if (is_tax('ols_course_category')) {
            $current_slug = get_queried_object()->slug;
        } elseif (get_query_var('ols_course_category')) {
            $current_slug = get_query_var('ols_course_category');
        } else {
            $path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
            $segments = explode('/', $path);
            $key = array_search('course-category', $segments);
            if ($key !== false && isset($segments[$key + 1])) {
                $current_slug = $segments[$key + 1];
            }
        }

        if (!empty($current_slug)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'ols_course_category',
                    'field'    => 'slug',
                    'terms'    => $current_slug,
                ),
            );
        }

        if (!empty($search_query)) {
            $search_ids = array();

            global $wpdb;
            $exact_title_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                 WHERE post_type = %s
                 AND post_status = 'publish'
                 AND post_title LIKE %s
                 ORDER BY menu_order ASC, post_title ASC",
                'ols_course',
                '%' . $wpdb->esc_like($search_query) . '%'
            ));
            $search_ids = array_merge($search_ids, array_map('intval', $exact_title_ids));

            $title_query = new WP_Query(array(
                'post_type' => 'ols_course',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'fields' => 'ids',
                's' => $search_query,
                'no_found_rows' => true,
            ));
            $search_ids = array_merge($search_ids, $title_query->posts);

            $matching_terms = get_terms(array(
                'taxonomy' => 'ols_course_category',
                'hide_empty' => false,
                'fields' => 'ids',
                'search' => $search_query,
            ));

            if (!empty($matching_terms) && !is_wp_error($matching_terms)) {
                $term_query = new WP_Query(array(
                    'post_type' => 'ols_course',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'no_found_rows' => true,
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'ols_course_category',
                            'field' => 'term_id',
                            'terms' => $matching_terms,
                        ),
                    ),
                ));
                $search_ids = array_merge($search_ids, $term_query->posts);
            }

            $search_ids = array_values(array_unique(array_map('intval', $search_ids)));
            $args['post__in'] = !empty($search_ids) ? $search_ids : array(0);
            $args['orderby'] = 'post__in';
            $args['order'] = 'ASC';
        }

        $ols_title_only_search = function( $search, $wp_query ) use ( $search_query ) {
            if ( empty( $search_query ) ) { return $search; }
            global $wpdb;
            $ols_like = '%' . $wpdb->esc_like( $search_query ) . '%';
            return $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s) ", $ols_like );
        };
        if ( ! empty( $search_query ) ) {
            add_filter( 'posts_search', $ols_title_only_search, 10, 2 );
        }
        $query = new WP_Query($args);
        remove_filter( 'posts_search', $ols_title_only_search, 10 );

        ob_start();
        ?>

        <section class="courses section-padding">
            <div class="container">
                <div class="row">
                    <div class="col-lg-3 col-md-4 col-12 mb-5">
                        <div class="course_sidebar p-4 bg-white shadow-sm rounded">
                            <h4 class="sidebar_title mb-4 pb-2 border-bottom" style="font-weight: 700;">Danh mục</h4>
                            <ul class="ols_cat_list list-unstyled">
                                <?php
                                $categories = get_terms(array(
                                    'taxonomy' => 'ols_course_category',
                                    'hide_empty' => false,
                                    'orderby' => 'name',
                                    'order' => 'ASC',
                                ));
                                if (!empty($categories) && !is_wp_error($categories)) :
                                    foreach ($categories as $cat) :
                                        $is_active = ($current_slug == $cat->slug) ? 'active' : '';
                                        ?>
                                        <li class="mb-2">
                                            <a href="<?php echo esc_url(get_term_link($cat)); ?>" 
                                               class="d-flex justify-content-between align-items-center p-2 rounded text-decoration-none <?php echo $is_active; ?>"
                                               style="<?php echo $is_active ? 'background:#2b4eff;color:#fff;' : 'color:#555;'; ?>">
                                                <span><i class="ph ph-folder-open me-2"></i><?php echo esc_html($cat->name); ?></span>
                                                <small class="badge bg-light text-dark rounded-pill"><?php echo $cat->count; ?></small>
                                            </a>
                                        </li>
                                    <?php endforeach; 
                                endif; ?>
                                <li class="mt-3 pt-2 border-top">
                                    <a href="<?php echo home_url('/danh-sach-khoa-hoc/'); ?>" class="text-decoration-none text-muted">
                                        <i class="ph ph-list-bullets me-2"></i>Tất cả khoá học
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-9 col-md-8 col-12">
                        <div class="row align-items-center course_top mb-4">
                            <div class="col-md-6">
                                <p class="ccount_result mb-md-0">
                                    <?php if ($search_query): ?>
                                        Tìm thấy <strong><?php echo esc_html($query->found_posts); ?></strong> kết quả cho: "<strong><?php echo esc_html($search_query); ?></strong>"
                                    <?php else: ?>
                                        Tìm thấy <strong><?php echo $query->found_posts; ?></strong> khoá học
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="csearch_form">
                                    <form action="<?php echo esc_url(strtok($_SERVER["REQUEST_URI"], '?')); ?>" method="get" class="ols-course-search-form">
                                        <input type="text" name="ols_search" class="csearch_input form-control" placeholder="Tìm tên khoá học..." value="<?php echo esc_attr($search_query); ?>">
                                        <button type="submit" class="ols-course-search-button">Tìm kiếm</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="row gy-4">
                            <?php if ($query->have_posts()): ?>
                                <?php while ($query->have_posts()): $query->the_post(); 
                                    // Logic Meta
                                    $price  = get_post_meta(get_the_ID(), '_ols_course_price', true);
                                    $price_text  = $price ? number_format($price, 0, '.', ',') . ' VNĐ' : 'Free';
                                    $rating = floatval(get_post_meta(get_the_ID(), '_ols_course_rating', true) ?: 5);
                                    $topics = get_post_meta(get_the_ID(), '_ols_course_topics', true);
                                    $hours  = get_post_meta(get_the_ID(), '_ols_course_hours', true);
                                    $terms = get_the_terms(get_the_ID(), 'ols_course_category');
                                    $cat_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : '';
                                    $cat_link = ($terms && !is_wp_error($terms)) ? get_term_link($terms[0]) : '#';
                                    $thumbnail = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'large') : 'https://via.placeholder.com/400x300';
                                ?>
                                    <div class="col-xl-6 col-lg-6 col-md-12 col-12">
                                        <div class="course_item">
                                            <div class="course_img">
                                                <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                                                <?php if ($cat_name): ?>
                                                    <a href="<?php echo esc_url($cat_link); ?>" class="category"><?php echo esc_html($cat_name); ?></a>
                                                <?php endif; ?>
                                            </div>
                                            <div class="course_content">
                                                <div class="ctop_meta overflow-hidden mb-2">
                                                    <span class="course_rating float-start">
                                                        <?php for ($i = 1; $i <= 5; $i++) echo ($i <= $rating) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>'; ?>
                                                    </span>
                                                    <span class="course_price float-end"><?php echo esc_html($price_text); ?></span>
                                                </div>
                                                <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                                <div class="cmeta overflow-hidden mt-1 mb-3">
                                                    <span class="float-start"><i class="ph ph-book"></i> <?php echo $topics ? esc_html($topics) . ' Topics' : '—'; ?></span>
                                                    <span class="float-end"><i class="ph ph-clock"></i> <?php echo $hours ? esc_html($hours) . ' Hours' : '—'; ?></span>
                                                </div>
                                                <a href="<?php the_permalink(); ?>" class="border_btn">Đăng ký</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-5">
                                    <p>Không tìm thấy khoá học nào phù hợp với từ khóa "<?php echo esc_html($search_query); ?>".</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($query->max_num_pages > 1): ?>
                            <div class="row mt-5">
                                <div class="col-12 text-center">
                                    <?php echo paginate_links(array(
                                        'total'   => $query->max_num_pages,
                                        'current' => $paged,
                                        'prev_text' => '&laquo;',
                                        'next_text' => '&raquo;',
                                        'add_args'  => $search_query ? array('ols_search' => $search_query) : false
                                    )); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }
    
    /**
     * Hiển thị lịch sử giao dịch của user
     */
    public static function transactions_shortcode($atts) {
        if (!is_user_logged_in()) return '<div class="ols-alert ols-alert-warning">Vui lòng đăng nhập.</div>';
        $atts = shortcode_atts(array('limit' => 20), $atts);
        $user_id = get_current_user_id();
        $transactions = OLS_Database::get_transactions($user_id, intval($atts['limit']));
        if (empty($transactions)) return '<p>Bạn chưa có giao dịch nào.</p>';
        ob_start();
        ?>
        <div class="ols-transactions-full">
            <h3>Lịch sử giao dịch</h3>
            <table class="ols-transactions-table">
                <thead><tr><th>ID</th><th>Thời gian</th><th>Loại</th><th>Mô tả</th><th>Số tiền</th><th>Số dư sau GD</th></tr></thead>
                <tbody>
                    <?php foreach ($transactions as $trans): ?>
                        <tr>
                            <td>#<?php echo $trans->id; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($trans->created_at)); ?></td>
                            <td><span class="ols-badge ols-badge-<?php echo $trans->type == 'deposit' ? 'success' : 'warning'; ?>"><?php echo $trans->type == 'deposit' ? 'Nạp tiền' : 'Thanh toán'; ?></span></td>
                            <td><?php echo esc_html($trans->description); ?></td>
                            <td class="ols-amount <?php echo $trans->type == 'deposit' ? 'positive' : 'negative'; ?>"><?php echo ($trans->type == 'deposit' ? '+' : '-') . OLS_Wallet::format_currency(abs($trans->amount)); ?></td>
                            <td><?php echo OLS_Wallet::format_currency($trans->balance_after); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode hiển thị khóa học phổ biến có SIDEBAR LEFT
     * [ols_popular_courses posts_per_page="9"]
     */
    public static function popular_courses_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 9
        ), $atts);

        $query = new WP_Query(array(
            'post_type'      => 'ols_course',
            'posts_per_page' => $atts['posts_per_page'],
            'meta_key'       => '_ols_course_rating',
            'orderby'        => 'meta_value_num',
            'order'          => 'DESC'
        ));

        if (!$query->have_posts()) {
            return '<p class="text-center">Chưa có khóa học nào.</p>';
        }

        ob_start();
        ?>
        <section class="courses section-padding gray-bg">
            <div class="container">
                <!-- <div class="row mb-5">
                    <div class="col-lg-8">
                        <div class="section-title text-start">
                            <span class="bg-white">Courses</span>
                            <h2>Popular Courses</h2>
                            <img src="<?php //echo get_template_directory_uri(); ?>/assets/images/shapes/title.svg" alt="">
                        </div>
                    </div>
                </div> -->

                <div class="row">
                    <div class="col-lg-3 col-md-4 col-12 mb-5">
                        <div class="course_sidebar p-4 bg-white shadow-sm rounded">
                            <h4 class="sidebar_title mb-4 pb-2 border-bottom" style="font-weight: 700;">Danh mục</h4>
                            <ul class="ols_cat_list list-unstyled">
                                <?php
                                $categories = get_terms(array(
                                    'taxonomy' => 'ols_course_category',
                                    'hide_empty' => false,
                                ));
                                if (!empty($categories) && !is_wp_error($categories)) :
                                    foreach ($categories as $cat) :
                                        ?>
                                        <li class="mb-2">
                                            <a href="<?php echo esc_url(get_term_link($cat)); ?>" 
                                               class="d-flex justify-content-between align-items-center p-2 rounded text-decoration-none"
                                               style="color:#555; transition: 0.3s;">
                                                <span><i class="ph ph-folder-open me-2"></i><?php echo esc_html($cat->name); ?></span>
                                                <small class="badge bg-light text-dark rounded-pill"><?php echo $cat->count; ?></small>
                                            </a>
                                        </li>
                                    <?php endforeach; 
                                endif; ?>
                                <li class="mt-3 pt-2 border-top text-center">
                                    <a href="<?php echo home_url('/danh-sach-khoa-hoc/'); ?>" class="btn btn-sm btn-outline-primary w-100">
                                        Xem tất cả khoá học
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-9 col-md-8 col-12">
                        <div class="row g-4">
                            <?php while ($query->have_posts()): $query->the_post(); 
                                $price = get_post_meta(get_the_ID(), '_ols_course_price', true);
                                $price_text = $price ? number_format($price, 0, '.', ',') . ' VNĐ' : 'Free';
                                $rating = floatval(get_post_meta(get_the_ID(), '_ols_course_rating', true) ?: 5);
                                $thumbnail = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'large') : get_template_directory_uri() . '/assets/images/courses/default.jpg';
                                
                                $terms = get_the_terms(get_the_ID(), 'ols_course_category');
                                $cat_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : '';
                                $cat_link = ($terms && !is_wp_error($terms)) ? get_term_link($terms[0]) : '#';
                            ?>
                            <div class="col-xl-4 col-lg-6 col-md-6 col-12 wow fadeInUp" data-wow-delay="0.3s">
                                <div class="course_item">
                                    <div class="course_img">
                                        <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                                        <?php if ($cat_name): ?>
                                            <a href="<?php echo esc_url($cat_link); ?>" class="category"><?php echo esc_html($cat_name); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="course_content">
                                        <div class="ctop_meta mb-2 overflow-hidden">
                                            <span class="course_rating float-start">
                                                <?php for ($i=1; $i<=5; $i++) echo ($i <= $rating) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>'; ?>
                                            </span>
                                            <span class="course_price float-end"><?php echo esc_html($price_text); ?></span>
                                        </div>
                                        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                        <a href="<?php the_permalink(); ?>" class="border_btn">Đăng ký</a>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>  
        </section>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Shortcode: [ols_related_courses limit="3"]
     * Hiển thị các khóa học liên quan dựa trên category
     */
    public static function render_related_courses($atts) {
        // 1. Lấy tham số shortcode
        $atts = shortcode_atts(array(
            'limit' => 3,
            'title' => 'Khóa học liên quan'
        ), $atts, 'ols_related_courses');

        // 2. Kiểm tra nếu không phải trang single course thì thoát
        if (!is_singular('ols_course')) {
            return '';
        }

        $current_course_id = get_the_ID();
        
        // 3. Lấy danh mục của khóa học hiện tại
        $terms = get_the_terms($current_course_id, 'ols_course_category');
        if (!$terms || is_wp_error($terms)) {
            return '';
        }

        $term_ids = wp_list_pluck($terms, 'term_id');

        // 4. Truy vấn các khóa học cùng danh mục
        $args = array(
            'post_type'      => 'ols_course',
            'posts_per_page' => $atts['limit'],
            'post__not_in'   => array($current_course_id),
            'tax_query'      => array(
                array(
                    'taxonomy' => 'ols_course_category',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ),
            ),
            'orderby'        => 'rand', // Hiển thị ngẫu nhiên cho đa dạng
        );

        $query = new WP_Query($args);

        if (!$query->have_posts()) {
            return '';
        }

        // 5. Render HTML
        ob_start();
        ?>
        <div class="ols-related-courses mt-5">
            <h3 class="mb-4"><?php echo esc_html($atts['title']); ?></h3>
            <div class="row">
                <?php while ($query->have_posts()) : $query->the_post(); 
                    $price = get_post_meta(get_the_ID(), '_ols_course_price', true);
                    $price_text = $price ? number_format_i18n($price) . ' VNĐ' : 'Miễn phí';
                    $rating = get_post_meta(get_the_ID(), '_ols_course_rating', true) ?: 5;
                ?>
                    <div class="col-md-4 mb-4">
                        <div class="course-card shadow-sm border-0 h-100 rounded overflow-hidden bg-white">
                            <div class="course-img-wrapper">
                                <a href="<?php the_permalink(); ?>">
                                    <?php if (has_post_thumbnail()): ?>
                                        <?php the_post_thumbnail('medium_large', ['class' => 'card-img-top', 'style' => 'height:200px; object-fit:cover;']); ?>
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/400x250" class="card-img-top" alt="Course">
                                    <?php endif; ?>
                                </a>
                            </div>
                            <div class="card-body p-3">
                                <h5 class="card-title h6 mb-2">
                                    <a href="<?php the_permalink(); ?>" class="text-dark text-decoration-none fw-bold">
                                        <?php the_title(); ?>
                                    </a>
                                </h5>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <span class="text-primary fw-bold"><?php echo $price_text; ?></span>
                                    <div class="small text-warning">
                                        <i class="bx bxs-star"></i> <?php echo number_format($rating, 1); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </div>

        <style>
            .course-card { transition: transform 0.3s ease; }
            .course-card:hover { transform: translateY(-5px); }
            .course-img-wrapper { position: relative; overflow: hidden; }
        </style>
        <?php
        return ob_get_clean();
    }

}