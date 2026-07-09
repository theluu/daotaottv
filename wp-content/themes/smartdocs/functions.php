<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function smartdocs_enqueue_styles_and_scripts() {
    $theme_version = wp_get_theme()->get( 'Version' );

    /* =============== STYLES =============== */

    wp_enqueue_style( 'bootstrap', get_template_directory_uri() . '/assets/bootstrap/css/bootstrap.min.css', array(), $theme_version );

    wp_enqueue_style( 'google-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Lexend+Deca:wght@100..900&display=swap', array(), null );

    wp_enqueue_style( 'themify-icons', get_template_directory_uri() . '/assets/fonts/themify-icons.css', array(), $theme_version );

    wp_enqueue_style( 'line-awesome', get_template_directory_uri() . '/assets/css/line-awesome.css', array(), $theme_version );

    wp_enqueue_style( 'boxicons', 'https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css', array(), '2.1.4' );

    wp_enqueue_style( 'fontawesome', get_template_directory_uri() . '/assets/fonts/fontawesome/css/all.css', array(), $theme_version );

    wp_enqueue_style( 'owl-carousel', get_template_directory_uri() . '/assets/owlcarousel/css/owl.carousel.min.css', array(), $theme_version );
    wp_enqueue_style( 'owl-theme-default', get_template_directory_uri() . '/assets/owlcarousel/css/owl.theme.default.min.css', array('owl-carousel'), $theme_version );

    wp_enqueue_style( 'preloader', get_template_directory_uri() . '/assets/css/preloader.css', array(), $theme_version );

    wp_enqueue_style( 'meanmenu', get_template_directory_uri() . '/assets/css/meanmenu.css', array(), $theme_version );

    wp_enqueue_style( 'swiper-bundle', get_template_directory_uri() . '/assets/css/swiper-bundle.min.css', array(), $theme_version );

    wp_enqueue_style( 'modal-video', get_template_directory_uri() . '/assets/css/modal-video.min.css', array(), $theme_version );

    wp_enqueue_style( 'animate', get_template_directory_uri() . '/assets/css/animate.css', array(), $theme_version );

    wp_enqueue_style( 'slick', get_template_directory_uri() . '/assets/css/slick.css', array(), $theme_version );
    wp_enqueue_style( 'slick-theme', get_template_directory_uri() . '/assets/css/slick-theme.css', array('slick'), $theme_version );

    wp_enqueue_style( 'style', get_template_directory_uri() . '/assets/css/style.css', array(), $theme_version );

    wp_enqueue_style( 'responsive', get_template_directory_uri() . '/assets/css/responsive.css', array('style'), $theme_version );

    // Custom List CSS (from previous request)
    // wp_enqueue_style( 'custom-list-styles', get_template_directory_uri() . '/assets/css/list-styles.css', array('responsive'), '1.0' );

    /* =============== SCRIPTS =============== */

    // jQuery (WordPress includes it by default - use bundled version)
    wp_enqueue_script( 'jquery' );

    // Bootstrap Bundle (includes Popper)
    wp_enqueue_script( 'bootstrap-bundle', get_template_directory_uri() . '/assets/bootstrap/js/bootstrap.bundle.js', array('jquery'), $theme_version, true );

    // Mean Menu
    wp_enqueue_script( 'meanmenu', get_template_directory_uri() . '/assets/js/jquery.meanmenu.min.js', array('jquery'), $theme_version, true );

    // Modernizr
    wp_enqueue_script( 'modernizr', get_template_directory_uri() . '/assets/js/modernizr-2.8.3.min.js', array(), '2.8.3', true );

    // Owl Carousel
    wp_enqueue_script( 'owl-carousel', get_template_directory_uri() . '/assets/owlcarousel/js/owl.carousel.min.js', array('jquery'), $theme_version, true );

    // Swiper
    wp_enqueue_script( 'swiper', get_template_directory_uri() . '/assets/js/swiper-bundle.min.js', array('jquery'), $theme_version, true );

    // Phosphor Icons (loaded as script - unusual but as per your original)
    wp_enqueue_script( 'phosphor-icons', 'https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1', array(), '2.1.1', true );

    // Inview (waypoints alternative)
    wp_enqueue_script( 'inview', get_template_directory_uri() . '/assets/js/jquery.inview.min.js', array('jquery'), $theme_version, true );

    // Modal Video
    wp_enqueue_script( 'modal-video', get_template_directory_uri() . '/assets/js/jquery-modal-video.min.js', array('jquery'), $theme_version, true );

    // WOW.js
    wp_enqueue_script( 'wow', get_template_directory_uri() . '/assets/js/wow.js', array('jquery'), $theme_version, true );

    // Slick
    wp_enqueue_script( 'slick', get_template_directory_uri() . '/assets/js/slick.js', array('jquery'), $theme_version, true );

    // Scroll Top
    wp_enqueue_script( 'scroll-top', get_template_directory_uri() . '/assets/js/scroll-top.js', array('jquery'), $theme_version, true );

    // Newsletter
    wp_enqueue_script( 'newsletter', get_template_directory_uri() . '/assets/js/newsletter.js', array('jquery'), $theme_version, true );

    // Main Scripts
    wp_enqueue_script( 'scripts', get_template_directory_uri() . '/assets/js/scripts.js', array('jquery'), $theme_version, true );

    // Your Custom List JavaScript (loads last)
    // wp_enqueue_script( 'custom-list-js', get_template_directory_uri() . '/assets/js/list-custom.js', array('jquery'), '1.0', true );

    // Inline script: Initialize modal video (moved from footer to wp_add_inline_script)
    wp_add_inline_script( 'modal-video', 'jQuery(document).ready(function($){ $(".vid_btn").modalVideo(); });' );
    if (is_singular('ols_course')) {
        wp_enqueue_script('ols-single-course', 
            get_template_directory_uri() . '/assets/js/single-course.js', 
            array('jquery'), 
            '1.0.0', 
            true
        );
    }

}
add_action( 'wp_enqueue_scripts', 'smartdocs_enqueue_styles_and_scripts' );

add_action('wp_enqueue_scripts', function() {
    if (is_page('lien-he')) {
        $recaptcha_site_key = get_option('ols_recaptcha_site_key');

        if (!empty($recaptcha_site_key)) {
            wp_enqueue_script('google-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . $recaptcha_site_key, array(), null, true);
        }

        wp_enqueue_script('ols-contact-form', OLS_PLUGIN_URL . '/assets/js/contact-form.js', array('jquery'), OLS_VERSION, true);
        wp_localize_script('ols-contact-form', 'olsContactAjax', array(
            'ajaxurl'            => admin_url('admin-ajax.php'),
            'nonce'              => wp_create_nonce('ols_contact_nonce'),
            'recaptcha_site_key' => $recaptcha_site_key
        ));
    }
});

// Theme support
function smartdocs_setup() {
    // Title tag support
    add_theme_support('title-tag');
    
    // Featured image support
    add_theme_support('post-thumbnails');
    
    // Custom logo
    add_theme_support('custom-logo');
    
    // Navigation menus
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'your-theme'),
        'footer' => __('Footer Menu', 'your-theme'),
    ));
    
    // HTML5 support
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
    ));
}
add_action('after_setup_theme', 'smartdocs_setup');

// Widget areas
function smartdocs_widgets_init() {
    register_sidebar(array(
        'name'          => __('Sidebar', 'your-theme'),
        'id'            => 'sidebar-1',
        'description'   => __('Add widgets here.', 'your-theme'),
        'before_widget' => '<section class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ));
}
add_action('widgets_init', 'smartdocs_widgets_init');

// Auto-create "Courses" page with specific template
function auto_create_courses_page() {
    // Chỉ chạy một lần
    if (get_option('courses_page_created') === 'yes') {
        return;
    }

    // Kiểm tra xem page đã tồn tại chưa
    $existing_page = get_page_by_title('Danh Sách Khoá Học');
    if ($existing_page) {
        update_option('courses_page_created', 'yes');
        return;
    }

    // Tạo page mới
    $page_data = array(
        'post_title'   => 'Danh Sách Khoá Học',
        'post_name'    => 'danh-sach-khoa-hoc',
        'post_content' => '', // để trống vì dùng shortcode trong template
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'page_template'=> 'page-courses.php'
    );

    $page_id = wp_insert_post($page_data);

    if ($page_id && !is_wp_error($page_id)) {
        // Gán template cho page
        update_post_meta($page_id, '_wp_page_template', 'page-courses.php');
        
        // Đánh dấu đã tạo xong để không tạo lại
        update_option('courses_page_created', 'yes');
    }
}
// Chạy khi WordPress load
add_action('init', 'auto_create_courses_page');

// Auto-create "Đăng Ký" page
function auto_create_dangky_page() {
    // Chỉ chạy một lần
    if (get_option('ols_dangky_page_created') === 'yes') {
        return;
    }

    // Kiểm tra page đã tồn tại chưa
    $existing_page = get_page_by_title('Đăng Ký');

    if ($existing_page) {
        update_option('ols_dangky_page_created', 'yes');
        return;
    }

    // Dữ liệu page
    $page_data = array(
        'post_title'   => 'Đăng Ký',
        'post_name'    => 'dang-ky',
        'post_content' => '', // Để trống hoặc thêm form/shortcode sau
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    );

    $page_id = wp_insert_post($page_data);

    if ($page_id && !is_wp_error($page_id)) {
        // Gán custom template
        update_post_meta($page_id, '_wp_page_template', 'page-dang-ky.php');

        // Đánh dấu đã tạo
        update_option('ols_dangky_page_created', 'yes');
    }
}
add_action('init', 'auto_create_dangky_page');

// Auto-create "Ví Của Tôi" page with custom template
function auto_create_wallet_page() {
    // Chỉ chạy một lần duy nhất
    if (get_option('ols_wallet_page_created') === 'yes') {
        return;
    }

    // Kiểm tra xem page đã tồn tại chưa (theo title)
    $existing_page = get_page_by_title('Ví Của Tôi');

    if ($existing_page) {
        update_option('ols_wallet_page_created', 'yes');
        return;
    }

    // Dữ liệu page - KHÔNG dùng 'page_template' ở đây (WordPress không hỗ trợ)
    $page_data = array(
        'post_title'    => 'Ví Của Tôi',
        'post_name'     => 'vi-cua-toi',           // URL: yoursite.com/vi-cua-toi
        'post_content'  => '',         // Có thể thêm shortcode ví ở đây nếu muốn
        'post_status'   => 'publish',
        'post_type'     => 'page',
        'post_author'   => 1,                      // Gán cho admin
        'comment_status' => 'closed',              // Tắt comment (tùy chọn)
        'ping_status'   => 'closed'
    );

    $page_id = wp_insert_post($page_data);

    // Nếu tạo thành công → gán template và đánh dấu
    if ($page_id && !is_wp_error($page_id)) {
        // Cách đúng duy nhất để gán custom page template
        update_post_meta($page_id, '_wp_page_template', 'page-wallet.php');

        // Đánh dấu đã tạo để không chạy lại
        update_option('ols_wallet_page_created', 'yes');
    }
}

// Hook vào 'init' để chạy sớm
add_action('init', 'auto_create_wallet_page');

// Auto-create additional pages: Contact Us, About Us, Blog List, Login Form
function auto_create_additional_pages() {
    // Chỉ chạy một lần khi theme được activate
    if (get_option('ols_additional_pages_created') === 'yes') {
        return;
    }

    $pages = array(
        array(
            'title'     => 'Liên Hệ Với Chúng Tôi',
            'slug'      => 'lien-he',
            'template'  => 'page-contact.php',  // Template tùy chỉnh cho Contact
            'content'   => ''                   // Có thể thêm shortcode contact form nếu cần
        ),
        array(
            'title'     => 'Về Chúng Tôi',
            'slug'      => 've-chung-toi',
            'template'  => 'page-about.php',    // Template tùy chỉnh cho About
            'content'   => ''
        ),
        array(
            'title'     => 'Blog',
            'slug'      => 'blog',
            'template'  => 'page-blog.php',     // Template cho danh sách blog (home blog)
            'content'   => ''
        ),
        array(
            'title'     => 'Đăng Nhập',
            'slug'      => 'dang-nhap',
            'template'  => 'page-login.php',    // Template cho form login
            'content'   => ''
        )
    );

    foreach ($pages as $page) {
        $existing_page = get_page_by_title($page['title']);

        if (!$existing_page) {
            $page_data = array(
                'post_title'    => $page['title'],
                'post_name'     => $page['slug'],
                'post_content'  => $page['content'],
                'post_status'   => 'publish',
                'post_type'     => 'page',
                'post_author'   => 1,
                'comment_status'=> 'closed',
                'ping_status'   => 'closed'
            );

            $page_id = wp_insert_post($page_data);

            if ($page_id && !is_wp_error($page_id) && !empty($page['template'])) {
                update_post_meta($page_id, '_wp_page_template', $page['template']);
            }
        }
    }

    // Đánh dấu đã tạo xong
    update_option('ols_additional_pages_created', 'yes');

    // Thiết lập page Blog làm trang hiển thị bài viết (Posts page)
    $blog_page = get_page_by_title('Blog');
    if ($blog_page) {
        update_option('page_for_posts', $blog_page->ID);
    }
}

// Hook vào khi theme được switch/activate
add_action('after_switch_theme', 'auto_create_additional_pages');

add_action('admin_notices', function() {
    if (current_user_can('manage_options')) {
        $post_types = get_post_types(array('_builtin' => false), 'names');
        if (in_array('ols_contact', $post_types)) {
            echo '<div class="notice notice-success"><p>✅ Post type ols_contact đã đăng ký!</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>❌ Post type ols_contact CHƯA đăng ký!</p></div>';
        }
    }
});

// AJAX Login Handler
add_action('wp_ajax_nopriv_custom_ajax_login', 'custom_ajax_login');
function custom_ajax_login() {
    // Verify nonce
    check_ajax_referer('ajax_login_nonce', 'security');
    
    // Validate reCAPTCHA nếu có
    $recaptcha_token = isset($_POST['recaptcha_token']) ? $_POST['recaptcha_token'] : '';
    $secret_key = get_option('ols_recaptcha_secret_key');
    
    if ($secret_key && $recaptcha_token) {
        $verify = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'body' => [
                'secret' => $secret_key,
                'response' => $recaptcha_token
            ]
        ]);
        
        $verify_body = json_decode(wp_remote_retrieve_body($verify));
        if (!$verify_body || empty($verify_body->success) || (isset($verify_body->score) && $verify_body->score < 0.3)) {
            error_log('Login reCAPTCHA soft-failed; continuing login.');
        }
    }
    
    // Attempt login
    $creds = array(
        'user_login'    => isset($_POST['log']) ? sanitize_text_field(wp_unslash($_POST['log'])) : '',
        'user_password' => isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '',
        'remember'      => !empty($_POST['rememberme'])
    );

    if (empty($creds['user_login']) || empty($creds['user_password'])) {
        wp_send_json_error('Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.');
    }
    
    $user = wp_signon($creds, is_ssl());
    
    if (is_wp_error($user)) {
        wp_send_json_error($user->get_error_message());
    }
    
    wp_send_json_success([
        'redirect' => home_url()
    ]);
}

// 1. Redirect về trang chủ sau khi đăng nhập
add_filter('login_redirect', 'custom_login_redirect', 10, 3);
function custom_login_redirect($redirect_to, $request, $user) {
    if (isset($user->ID)) {
        return home_url('/');
    }
    return $redirect_to;
}

// 2. Redirect về trang chủ sau khi đăng xuất
add_filter('logout_redirect', 'custom_logout_redirect', 10, 3);
function custom_logout_redirect($redirect_to, $requested_redirect_to, $user) {
    return home_url('/');
}

// 1. Tạo menu trong Admin
add_action('admin_menu', 'smartdocs_html_settings_menu');
function smartdocs_html_settings_menu() {
    add_menu_page('HTML Custom Settings', 'HTML Settings', 'manage_options', 'html-settings', 'smartdocs_html_settings_page', 'dashicons-editor-code');
}

// 2. Giao diện trang nhập liệu
function smartdocs_html_settings_page() {
    if (isset($_POST['save_html'])) {
        update_option('custom_header_html', stripslashes($_POST['custom_header_html']));
        update_option('custom_footer_html', stripslashes($_POST['custom_footer_html']));
        echo '<div class="updated"><p>Đã lưu thay đổi!</p></div>';
    }

    $header_val = get_option('custom_header_html', '');
    $footer_val = get_option('custom_footer_html', '');
    ?>
    <div class="wrap">
        <h1>Nhập HTML cho Header & Footer</h1>
        <form method="post">
            <h3>Header HTML</h3>
            <textarea name="custom_header_html" rows="15" style="width:100%; font-family:monospace; background:#23282d; color:#fff; padding:15px;"><?php echo esc_textarea($header_val); ?></textarea>
            
            <h3>Footer HTML</h3>
            <textarea name="custom_footer_html" rows="15" style="width:100%; font-family:monospace; background:#23282d; color:#fff; padding:15px;"><?php echo esc_textarea($footer_val); ?></textarea>
            
            <p><input type="submit" name="save_html" class="button button-primary" value="Lưu cấu hình"></p>
        </form>
    </div>
    <?php
}

add_action('admin_menu', 'daotaottv_theme_settings_menu');
function daotaottv_theme_settings_menu() {
    add_menu_page(
        'Daotaottv Settings',
        'Daotaottv Settings',
        'manage_options',
        'daotaottv-settings',
        'daotaottv_theme_settings_page',
        'dashicons-admin-customizer',
        62
    );
}

add_action('admin_enqueue_scripts', 'daotaottv_theme_settings_assets');
function daotaottv_theme_settings_assets($hook) {
    if ($hook !== 'toplevel_page_daotaottv-settings') {
        return;
    }

    wp_enqueue_media();
}

function daotaottv_theme_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (isset($_POST['daotaottv_save_settings'])) {
        check_admin_referer('daotaottv_save_settings');

        update_option('daotaottv_logo_text', sanitize_text_field(wp_unslash($_POST['daotaottv_logo_text'] ?? 'Daotaottv')));
        update_option('daotaottv_logo_image', esc_url_raw(wp_unslash($_POST['daotaottv_logo_image'] ?? '')));
        update_option('daotaottv_home_bg_1', esc_url_raw(wp_unslash($_POST['daotaottv_home_bg_1'] ?? '')));
        update_option('daotaottv_home_bg_2', esc_url_raw(wp_unslash($_POST['daotaottv_home_bg_2'] ?? '')));

        echo '<div class="updated"><p>Đã lưu cấu hình Daotaottv.</p></div>';
    }

    $logo_text = get_option('daotaottv_logo_text', 'Daotaottv');
    $logo_image = get_option('daotaottv_logo_image', '');
    $home_bg_1 = get_option('daotaottv_home_bg_1', '');
    $home_bg_2 = get_option('daotaottv_home_bg_2', '');
    ?>
    <div class="wrap">
        <h1>Daotaottv Settings</h1>
        <form method="post">
            <?php wp_nonce_field('daotaottv_save_settings'); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="daotaottv_logo_text">Logo text</label></th>
                    <td>
                        <input type="text" id="daotaottv_logo_text" name="daotaottv_logo_text" value="<?php echo esc_attr($logo_text); ?>" class="regular-text">
                        <p class="description">Chữ thay cho logo Edulink nếu chưa upload logo ảnh.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="daotaottv_logo_image">Logo image</label></th>
                    <td>
                        <input type="url" id="daotaottv_logo_image" name="daotaottv_logo_image" value="<?php echo esc_url($logo_image); ?>" class="regular-text daotaottv-image-url">
                        <button type="button" class="button daotaottv-select-image" data-target="daotaottv_logo_image">Chọn ảnh</button>
                        <p class="description">Upload/chọn ảnh logo. Để trống sẽ dùng Logo text.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="daotaottv_home_bg_1">Ảnh nền home slide 1</label></th>
                    <td>
                        <input type="url" id="daotaottv_home_bg_1" name="daotaottv_home_bg_1" value="<?php echo esc_url($home_bg_1); ?>" class="regular-text daotaottv-image-url">
                        <button type="button" class="button daotaottv-select-image" data-target="daotaottv_home_bg_1">Chọn ảnh</button>
                        <p class="description">Để trống sẽ dùng Featured image của trang Home, nếu chưa có thì dùng ảnh mặc định theme.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="daotaottv_home_bg_2">Ảnh nền home slide 2</label></th>
                    <td>
                        <input type="url" id="daotaottv_home_bg_2" name="daotaottv_home_bg_2" value="<?php echo esc_url($home_bg_2); ?>" class="regular-text daotaottv-image-url">
                        <button type="button" class="button daotaottv-select-image" data-target="daotaottv_home_bg_2">Chọn ảnh</button>
                        <p class="description">Để trống sẽ dùng ảnh mặc định theme.</p>
                    </td>
                </tr>
            </table>

            <p><input type="submit" name="daotaottv_save_settings" class="button button-primary" value="Lưu cấu hình"></p>
        </form>
    </div>

    <script>
    jQuery(function ($) {
        $('.daotaottv-select-image').on('click', function () {
            var target = $('#' + $(this).data('target'));
            var frame = wp.media({
                title: 'Chọn ảnh',
                button: { text: 'Dùng ảnh này' },
                multiple: false
            });

            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                target.val(attachment.url);
            });

            frame.open();
        });
    });
    </script>
    <?php
}

?>
