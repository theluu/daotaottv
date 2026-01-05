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
    }
    
    /**
     * Hiển thị ví của user hiện tại
     * [ols_wallet]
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
     * Shortcode hiển thị danh sách khóa học
     * [ols_courses posts_per_page="12" orderby="date" order="DESC"]
     */
    public static function courses_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 12,   // Mặc định 12 như mẫu
            'orderby'        => 'date',
            'order'          => 'DESC'
        ), $atts);

        $query = new WP_Query(array(
            'post_type'      => 'ols_course',
            'posts_per_page' => $atts['posts_per_page'],
            'orderby'        => $atts['orderby'],
            'order'          => $atts['order'],
            'paged'          => get_query_var('paged') ? get_query_var('paged') : 1
        ));

        if (!$query->have_posts()) {
            return '<p class="text-center">Chưa có khóa học nào.</p>';
        }

        // Đếm tổng số khóa học để hiển thị "Showing X Courses of Y result"
        $total_courses = $query->found_posts;
        $showing       = min($query->post_count, $total_courses);

        ob_start();
        ?>

        <section class="courses section-padding">
            <div class="container">
                <!-- Header: Showing + Search -->
                <div class="row align-items-center course_top mb-5">
                    <div class="col-md-6 col-12">
                        <p class="ccount_result">
                            Showing <?php echo $showing; ?> 
                            <span>Courses</span> 
                            of <?php echo $total_courses; ?> result
                        </p>
                    </div>

                    <div class="col-md-6 col-12 text-md-end">
                        <div class="csearch_form">
                            <form action="<?php echo esc_url(home_url('/')); ?>" method="get">
                                <input type="text" 
                                      name="s" 
                                      class="csearch_input" 
                                      placeholder="write topic and hit enter"
                                      value="<?php echo get_search_query(); ?>">
                                <input type="hidden" name="post_type" value="ols_course">
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Danh sách khóa học -->
                <div class="row gy-4">
                    <?php while ($query->have_posts()): $query->the_post(); 

                        // Lấy dữ liệu meta
                        $price  = get_post_meta(get_the_ID(), '_ols_course_price', true);
                        $price  = $price ? number_format_i18n($price) . ' VNĐ' : 'Free';

                        $rating = floatval(get_post_meta(get_the_ID(), '_ols_course_rating', true) ?: 5);
                        $topics = get_post_meta(get_the_ID(), '_ols_course_topics', true);
                        $hours  = get_post_meta(get_the_ID(), '_ols_course_hours', true);

                        // Lấy danh mục đầu tiên để làm badge
                        $terms = get_the_terms(get_the_ID(), 'ols_course_category');
                        $category_name = '';
                        $category_link = '#';
                        if ($terms && !is_wp_error($terms)) {
                            $first_term = $terms[0];
                            $category_name = $first_term->name;
                            $category_link = get_term_link($first_term);
                        }

                        // Thumbnail
                        $thumbnail = has_post_thumbnail() 
                            ? get_the_post_thumbnail_url(get_the_ID(), 'large') 
                            : 'https://via.placeholder.com/400x300'; // ảnh mặc định nếu cần
                    ?>

                        <div class="col-xl-4 col-md-6 col-12 wow fadeInUp" data-wow-delay="0.3s">
                            <div class="course_item">
                                <!-- Ảnh + Badge danh mục -->
                                <div class="course_img">
                                    <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                                    <?php if ($category_name): ?>
                                        <a href="<?php echo esc_url($category_link); ?>" class="category">
                                            <?php echo esc_html($category_name); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <!-- Nội dung -->
                                <div class="course_content">
                                    <!-- Rating + Giá -->
                                    <div class="ctop_meta overflow-hidden mb-2">
                                        <span class="course_rating float-start">
                                            <?php
                                            // Hiển thị sao đầy
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $rating) {
                                                    echo '<i class="fa-solid fa-star"></i>';
                                                } else {
                                                    echo '<i class="fa-regular fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </span>

                                        <span class="course_price float-end">
                                            <?php echo esc_html($price); ?>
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
                                            <?php echo $topics ? esc_html($topics) . ' Topics' : '—'; ?>
                                        </span>
                                        <span class="float-end">
                                            <i class="ph ph-clock"></i> 
                                            <?php echo $hours ? esc_html($hours) . ' Hours' : '—'; ?>
                                        </span>
                                    </div>

                                    <!-- Nút Enroll -->
                                    <a href="<?php the_permalink(); ?>" class="border_btn">
                                        Enroll Now
                                    </a>
                                </div>
                            </div>
                        </div>

                    <?php endwhile; ?>
                </div>

                <!-- Phân trang (nếu cần) -->
                <?php if ($query->max_num_pages > 1): ?>
                    <div class="row mt-5">
                        <div class="col-12 text-center">
                            <?php
                            echo paginate_links(array(
                                'total'   => $query->max_num_pages,
                                'current' => max(1, get_query_var('paged')),
                                'prev_text' => '&laquo;',
                                'next_text' => '&raquo;',
                            ));
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </section>

        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }
    
    /**
     * Hiển thị lịch sử giao dịch của user
     * [ols_transactions limit="20"]
     */
    public static function transactions_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<div class="ols-alert ols-alert-warning">Vui lòng đăng nhập để xem lịch sử giao dịch.</div>';
        }
        
        $atts = shortcode_atts(array(
            'limit' => 20
        ), $atts);
        
        $user_id = get_current_user_id();
        $transactions = OLS_Database::get_transactions($user_id, intval($atts['limit']));
        
        if (empty($transactions)) {
            return '<p>Bạn chưa có giao dịch nào.</p>';
        }
        
        ob_start();
        ?>
        <div class="ols-transactions-full">
            <h3>Lịch sử giao dịch</h3>
            <table class="ols-transactions-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Thời gian</th>
                        <th>Loại</th>
                        <th>Mô tả</th>
                        <th>Số tiền</th>
                        <th>Số dư sau GD</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $trans): ?>
                        <tr>
                            <td>#<?php echo $trans->id; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($trans->created_at)); ?></td>
                            <td>
                                <span class="ols-badge ols-badge-<?php echo $trans->type == 'deposit' ? 'success' : 'warning'; ?>">
                                    <?php echo $trans->type == 'deposit' ? 'Nạp tiền' : 'Thanh toán'; ?>
                                </span>
                            </td>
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
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode hiển thị 6 khóa học có rating cao nhất
     * [ols_popular_courses]
     */
    public static function popular_courses_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 6,
        ), $atts);

        // Query 6 khóa học có rating cao nhất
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

        <!-- Start Courses -->
        <section class="courses section-padding gray-bg">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8 wow fadeInUp" data-wow-delay="0.3s">
                        <div class="section-title mb-3 mb-lg-5 text-start">
                            <span class="bg-white">Courses</span>
                            <h2>Popular Courses</h2>
                            <img src="<?php echo get_template_directory_uri(); ?>/assets/images/shapes/title.svg" alt="">
                        </div>
                    </div><!-- End Col -->

                    <div class="col-lg-4 text-start mb-5 mb-lg-0 text-lg-end wow fadeInUp" data-wow-delay="0.3s">
                        <a href="<?php echo get_post_type_archive_link('ols_course'); ?>" class="blue_btn animated">
                            Learn More <i class="ph ph-arrow-right"></i>
                        </a>
                    </div><!-- End Col -->
                </div><!-- End Row -->

                <div class="row g-4">
                    <?php while ($query->have_posts()): $query->the_post(); 

                        // Lấy dữ liệu meta
                        $price  = get_post_meta(get_the_ID(), '_ols_course_price', true);
                        $price  = $price ? number_format_i18n($price) . ' VNĐ' : 'Free';

                        $rating = floatval(get_post_meta(get_the_ID(), '_ols_course_rating', true) ?: 5);
                        $topics = get_post_meta(get_the_ID(), '_ols_course_topics', true);
                        $hours  = get_post_meta(get_the_ID(), '_ols_course_hours', true);

                        // Lấy danh mục đầu tiên
                        $terms = get_the_terms(get_the_ID(), 'ols_course_category');
                        $category_name = 'Programming';
                        $category_link = '#';
                        if ($terms && !is_wp_error($terms)) {
                            $first_term = $terms[0];
                            $category_name = $first_term->name;
                            $category_link = get_term_link($first_term);
                        }

                        // Thumbnail
                        $thumbnail = has_post_thumbnail() 
                            ? get_the_post_thumbnail_url(get_the_ID(), 'large') 
                            : get_template_directory_uri() . '/assets/images/courses/default.jpg';
                    ?>

                    <div class="col-xl-4 col-md-6 col-12 wow fadeInUp" data-wow-delay="0.3s">
                        <div class="course_item">
                            <div class="course_img">
                                <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                                <a href="<?php echo esc_url($category_link); ?>" class="category">
                                    <?php echo esc_html($category_name); ?>
                                </a>
                            </div>

                            <div class="course_content">
                                <div class="ctop_meta overflow-hidden mb-2">
                                    <span class="course_rating float-start">
                                        <?php
                                        // Hiển thị sao
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $rating) {
                                                echo '<i class="fa-solid fa-star"></i>';
                                            } else {
                                                echo '<i class="fa-regular fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </span>

                                    <span class="course_price float-end">
                                        <?php echo esc_html($price); ?>
                                    </span>
                                </div>

                                <h2>
                                    <a href="<?php the_permalink(); ?>">
                                        <?php the_title(); ?>
                                    </a>
                                </h2>
                                
                                <div class="cmeta overflow-hidden mt-1 mb-3">
                                    <span class="float-start">
                                        <i class="ph ph-book"></i> 
                                        <?php echo $topics ? esc_html($topics) . ' Topics' : '14 Topics'; ?>
                                    </span>
                                    <span class="float-end">
                                        <i class="ph ph-clock"></i> 
                                        <?php echo $hours ? esc_html($hours) . ' Hours' : '8 Hours'; ?>
                                    </span>
                                </div>
                                
                                <a href="<?php the_permalink(); ?>" class="border_btn">Enroll Now</a>
                            </div>
                        </div>
                    </div><!-- End Col -->

                    <?php endwhile; ?>
                                    
                </div>
            </div>	
        </section>
        <!--End Courses -->

        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }

}