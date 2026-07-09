<?php
/**
 * File: includes/class-ols-user-management.php
 * User registration and role management
 */

class OLS_User_Management {
    
    public function __construct() {
        // Hooks for registration
        add_action('user_register', array($this, 'setup_new_user'));
        add_action('init', array($this, 'register_custom_roles'));
        add_action('admin_menu', array($this, 'add_user_management_page'));
        
        // Custom registration form
        add_shortcode('ols_register', array($this, 'registration_form'));
        add_action('wp_ajax_nopriv_ols_register_user', array($this, 'ajax_register_user'));
        
        // Custom login form
        add_shortcode('ols_login', array($this, 'login_form'));
        
        // Profile management
        add_shortcode('ols_profile', array($this, 'profile_page'));
        add_action('wp_ajax_ols_update_profile', array($this, 'ajax_update_profile'));
    }
    
    /**
     * Register custom roles cho hệ thống
     */
    public function register_custom_roles() {
        // Check if roles already exist
        if (get_role('ols_student')) {
            return;
        }
        
        // Student Role (Default for new users)
        add_role('ols_student', 'Học viên', array(
            'read' => true,
            'ols_view_courses' => true,
            'ols_purchase_content' => true,
            'ols_manage_wallet' => true,
        ));
        
        // VIP Student Role
        add_role('ols_vip_student', 'Học viên VIP', array(
            'read' => true,
            'ols_view_courses' => true,
            'ols_purchase_content' => true,
            'ols_manage_wallet' => true,
            'ols_vip_discount' => true,
            'ols_priority_support' => true,
        ));
        
        // Instructor Role
        add_role('ols_instructor', 'Giảng viên', array(
            'read' => true,
            'edit_posts' => true,
            'delete_posts' => true,
            'publish_posts' => true,
            'upload_files' => true,
            'ols_manage_courses' => true,
            'ols_view_earnings' => true,
        ));
        
        // Add capabilities to Administrator
        $admin = get_role('administrator');
        if ($admin) {
            $admin->add_cap('ols_manage_all');
            $admin->add_cap('ols_manage_wallet');
            $admin->add_cap('ols_view_reports');
        }
    }
    
    /**
     * Setup mới cho user vừa đăng ký
     */
    public function setup_new_user($user_id) {
        // Set default role
        $user = new WP_User($user_id);
        $user->set_role('ols_student');
        
        // Create wallet for new user
        OLS_Database::get_user_wallet($user_id);
        
        // Set default meta
        update_user_meta($user_id, 'ols_registration_date', current_time('mysql'));
        update_user_meta($user_id, 'ols_membership_level', 'free');
        update_user_meta($user_id, 'ols_total_spent', 0);
        
        // Send welcome email
        $this->send_welcome_email($user_id);
    }
    
    /**
     * Send welcome email
     */
    private function send_welcome_email($user_id) {
        $user = get_userdata($user_id);
        $site_name = get_bloginfo('name');
        $login_url = wp_login_url();
        
        $subject = "Chào mừng đến với {$site_name}!";
        
        $message = "
        <html>
        <body>
            <h2>Xin chào {$user->display_name}!</h2>
            <p>Cảm ơn bạn đã đăng ký tài khoản tại {$site_name}.</p>
            
            <h3>Thông tin tài khoản:</h3>
            <ul>
                <li><strong>Username:</strong> {$user->user_login}</li>
                <li><strong>Email:</strong> {$user->user_email}</li>
                <li><strong>Role:</strong> Học viên</li>
            </ul>
            
            <p>Bạn có thể đăng nhập tại: <a href='{$login_url}'>{$login_url}</a></p>
            
            <h3>Bắt đầu học ngay:</h3>
            <ol>
                <li>Đăng nhập vào hệ thống</li>
                <li>Xem các khóa học có sẵn</li>
                <li>Preview các bài học miễn phí</li>
                <li>Nạp tiền vào ví để mua khóa học</li>
            </ol>
            
            <p>Chúc bạn học tập hiệu quả!</p>
            
            <p>---<br>
            {$site_name}<br>
            " . get_bloginfo('url') . "</p>
        </body>
        </html>
        ";
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        wp_mail($user->user_email, $subject, $message, $headers);
    }
    
    /**
     * Custom registration form shortcode
     */
    public function registration_form($atts) {
        // If user already logged in, redirect
        if (is_user_logged_in()) {
            return '<div class="ols-alert ols-alert-info">Bạn đã đăng nhập rồi!</div>';
        }
        
        $site_key = get_option('ols_recaptcha_site_key');
        
        ob_start();
        ?>
        <div class="ols-register-container">
            <div class="ols-register-form">
                <h2>Đăng ký tài khoản</h2>
                
                <form id="ols-register-form" method="post">
                    <div class="ols-form-group">
                        <label for="reg_username">Tên đăng nhập *</label>
                        <input type="text" 
                               id="reg_username" 
                               name="username" 
                               required 
                               pattern="[a-zA-Z0-9_]{4,20}"
                               title="4-20 ký tự, chỉ chữ cái, số và dấu gạch dưới">
                        <small>4-20 ký tự, không dấu, không khoảng trắng</small>
                    </div>
                    
                    <div class="ols-form-group">
                        <label for="reg_email">Email *</label>
                        <input type="email" id="reg_email" name="email" required>
                    </div>
                    
                    <div class="ols-form-group">
                        <label for="reg_password">Mật khẩu *</label>
                        <input type="password" 
                               id="reg_password" 
                               name="password" 
                               required 
                               minlength="6">
                        <small>Tối thiểu 6 ký tự</small>
                    </div>
                    
                    <div class="ols-form-group">
                        <label for="reg_password_confirm">Xác nhận mật khẩu *</label>
                        <input type="password" 
                               id="reg_password_confirm" 
                               name="password_confirm" 
                               required>
                    </div>
                    
                    <div class="ols-form-group">
                        <label for="reg_fullname">Họ và tên *</label>
                        <input type="text" id="reg_fullname" name="fullname" required>
                    </div>
                    
                    <div class="ols-form-group">
                        <label for="reg_phone">Số điện thoại *</label>
                        <input type="tel" 
                               id="reg_phone" 
                               name="phone" 
                               required
                               inputmode="numeric"
                               pattern="[0-9]{10,11}">
                        <small>10-11 chữ số</small>
                    </div>
                    
                    <div class="ols-form-group">
                        <label class="ols-checkbox-label">
                            <input type="checkbox" name="agree_terms" required>
                            Tôi đồng ý với <a href="/dieu-khoan" target="_blank">Điều khoản sử dụng</a>
                        </label>
                    </div>
                    
                    <div class="ols-form-group">
                        <button type="submit" class="ols-btn ols-btn-primary ols-btn-block">
                            Đăng ký
                        </button>
                    </div>
                    
                    <div id="ols-register-message"></div>
                </form>
                
                <div class="ols-form-footer">
                    <p>Đã có tài khoản? <a href="/dang-nhap">Đăng nhập ngay</a></p>
                </div>
            </div>
        </div>
        
        <style>
        .ols-register-container {
            max-width: 500px;
            margin: 40px auto;
        }
        
        .ols-register-form {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .ols-register-form h2 {
            margin-top: 0;
            margin-bottom: 30px;
            text-align: center;
            color: #333;
        }
        
        .ols-form-group {
            margin-bottom: 20px;
        }
        
        .ols-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        .ols-form-group input[type="text"],
        .ols-form-group input[type="email"],
        .ols-form-group input[type="password"],
        .ols-form-group input[type="tel"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .ols-form-group input:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .ols-form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 12px;
        }
        
        .ols-checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal !important;
        }
        
        .ols-checkbox-label input[type="checkbox"] {
            width: auto;
        }
        
        .ols-btn-block {
            width: 100%;
            justify-content: center;
        }
        
        .ols-form-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .ols-form-footer a {
            color: #007bff;
            text-decoration: none;
        }
        
        .ols-form-footer a:hover {
            text-decoration: underline;
        }
        </style>
        
        <?php if (!empty($site_key)) : ?>
        <script src="https://www.google.com/recaptcha/api.js?render=<?php echo esc_attr($site_key); ?>"></script>
        <?php endif; ?>
        
        <script>
        jQuery(document).ready(function($) {
            $('#ols-register-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $message = $('#ols-register-message');
                var $btn = $form.find('button[type="submit"]');
                
                // Validate password match
                var password = $('#reg_password').val();
                var confirm = $('#reg_password_confirm').val();
                
                if (password !== confirm) {
                    $message.html('<div class="ols-alert ols-alert-danger">Mật khẩu xác nhận không khớp!</div>');
                    return;
                }
                
                // Disable button
                $btn.prop('disabled', true).html('<span class="ols-loading"></span> Đang xử lý...');
                $message.html('');
                
                <?php if (!empty($site_key)) : ?>
                grecaptcha.ready(function() {
                    grecaptcha.execute('<?php echo esc_js($site_key); ?>', {action: 'register'}).then(function(token) {
                        submitForm(token);
                    });
                });
                <?php else : ?>
                submitForm('');
                <?php endif; ?>
                
                function submitForm(recaptchaToken) {
                    var ajaxData = {
                        action: 'ols_register_user',
                        nonce: olsAjax.nonce,
                        username: $('#reg_username').val(),
                        email: $('#reg_email').val(),
                        password: password,
                        fullname: $('#reg_fullname').val(),
                        phone: $('#reg_phone').val()
                    };
                    
                    <?php if (!empty($site_key)) : ?>
                    ajaxData.recaptcha_token = recaptchaToken;
                    <?php endif; ?>
                    
                    $.ajax({
                        url: olsAjax.ajaxurl,
                        type: 'POST',
                        data: ajaxData,
                        success: function(response) {
                            if (response.success) {
                                $message.html('<div class="ols-alert ols-alert-success">' + response.data.message + '</div>');
                                
                                setTimeout(function() {
                                    window.location.href = response.data.redirect;
                                }, 2000);
                            } else {
                                $message.html('<div class="ols-alert ols-alert-danger">' + response.data.message + '</div>');
                                $btn.prop('disabled', false).html('Đăng ký');
                            }
                        },
                        error: function() {
                            $message.html('<div class="ols-alert ols-alert-danger">Có lỗi xảy ra. Vui lòng thử lại.</div>');
                            $btn.prop('disabled', false).html('Đăng ký');
                        }
                    });
                }
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Handle AJAX registration
     */
    public function ajax_register_user() {
        check_ajax_referer('ols_nonce', 'nonce');
        
        // reCAPTCHA v3 verification
        $site_key   = get_option('ols_recaptcha_site_key');
        $secret_key = get_option('ols_recaptcha_secret_key');
        
        if (!empty($site_key) && !empty($secret_key) && !empty($_POST['recaptcha_token'])) {
            $token = sanitize_text_field($_POST['recaptcha_token']);
            
            $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
                'body' => array(
                    'secret'   => $secret_key,
                    'response' => $token,
                    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
                ),
                'timeout' => 15
            ));
            
            if (is_wp_error($response)) {
                error_log('Register reCAPTCHA request failed; continuing registration.');
                $response = null;
            }
            
            if ($response) {
                $body   = wp_remote_retrieve_body($response);
                $result = json_decode($body, true);
                
                if (empty($result['success']) || (isset($result['score']) && $result['score'] < 0.3) || (!empty($result['action']) && $result['action'] !== 'register')) {
                    error_log('Register reCAPTCHA soft-failed; continuing registration.');
                }
            }
        } elseif (!empty($site_key) && empty($_POST['recaptcha_token'])) {
            error_log('Register reCAPTCHA token missing; continuing registration.');
        }
        
        // Normal registration process
        $username = isset($_POST['username']) ? sanitize_user(wp_unslash($_POST['username'])) : '';
        $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
        $fullname = isset($_POST['fullname']) ? sanitize_text_field(wp_unslash($_POST['fullname'])) : '';
        $phone    = isset($_POST['phone']) ? preg_replace('/\D+/', '', wp_unslash($_POST['phone'])) : '';
        
        // Validate
        if (empty($username) || empty($email) || empty($password) || empty($fullname) || empty($phone)) {
            wp_send_json_error(array('message' => 'Vui lòng điền đầy đủ thông tin!'));
        }
        
        if (!preg_match('/^[0-9]{10,11}$/', $phone)) {
            wp_send_json_error(array('message' => 'Số điện thoại phải gồm 10-11 chữ số!'));
        }
        
        if (username_exists($username)) {
            wp_send_json_error(array('message' => 'Tên đăng nhập đã tồn tại!'));
        }
        
        if (email_exists($email)) {
            wp_send_json_error(array('message' => 'Email đã được sử dụng!'));
        }
        
        if (!is_email($email)) {
            wp_send_json_error(array('message' => 'Email không hợp lệ!'));
        }
        
        // Create user
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error(array('message' => $user_id->get_error_message()));
        }
        
        // Update user meta
        wp_update_user(array(
            'ID'           => $user_id,
            'display_name' => $fullname,
            'first_name'   => $fullname
        ));
        
        update_user_meta($user_id, 'billing_phone', $phone);
        update_user_meta($user_id, 'phone', $phone);
        
        // Auto login
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);
        
        wp_send_json_success(array(
            'message'  => 'Đăng ký thành công! Đang chuyển hướng...',
            'redirect' => home_url('/')
        ));
    }
    
    /**
     * Custom login form
     */
    public function login_form() {
        if (is_user_logged_in()) {
            return '<div class="ols-alert ols-alert-info">Bạn đã đăng nhập rồi! <a href="' . wp_logout_url(home_url()) . '">Đăng xuất</a></div>';
        }
        
        ob_start();
        ?>
        <div class="ols-login-container">
            <?php wp_login_form(array(
                'echo'         => true,
                'redirect'     => home_url('/'),
                'label_username' => 'Tên đăng nhập hoặc Email',
                'label_password' => 'Mật khẩu',
                'label_remember' => 'Ghi nhớ đăng nhập',
                'label_log_in'   => 'Đăng nhập',
            )); ?>
            
            <div class="ols-login-footer">
                <p>
                    <a href="<?php echo wp_lostpassword_url(); ?>">Quên mật khẩu?</a> |
                    <a href="<?php echo home_url('/dang-ky'); ?>">Đăng ký tài khoản mới</a>
                </p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Profile page
     */
    public function profile_page() {
        if (!is_user_logged_in()) {
            return '<div class="ols-alert ols-alert-warning">Vui lòng <a href="' . wp_login_url() . '">đăng nhập</a> để xem profile.</div>';
        }
        
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        $wallet = OLS_Database::get_user_wallet($user_id);
        $total_spent = get_user_meta($user_id, 'ols_total_spent', true) ?: 0;
        
        ob_start();
        include OLS_PLUGIN_DIR . 'templates/user-profile.php';
        return ob_get_clean();
    }
    
    /**
     * Admin page for user management - Fixed 404 issue
     */
    public function add_user_management_page() {
        add_submenu_page(
            'users.php',                  // Parent: Built-in Users menu
            'Quản lý Học viên',           // Page title
            'Quản lý Học viên',           // Menu title
            'manage_options',             // Capability required
            'ols-users',                  // Menu slug
            array($this, 'users_management_page') // Callback function
        );
    }
    
    /**
     * Users management page content
     */
    public function users_management_page() {
        // Handle role change
        if (isset($_POST['ols_change_role']) && check_admin_referer('ols_change_role')) {
            $user_id  = intval($_POST['user_id']);
            $new_role = sanitize_text_field($_POST['new_role']);

            if ($user_id && in_array($new_role, ['ols_student', 'ols_vip_student', 'ols_instructor'])) {
                $user = new WP_User($user_id);
                $user->set_role($new_role);

                echo '<div class="notice notice-success is-dismissible"><p>Đã cập nhật vai trò cho người dùng thành công!</p></div>';
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>Lỗi: Vai trò không hợp lệ.</p></div>';
            }
        }

        // Get users
        $users = get_users(array(
            'orderby' => 'registered',
            'order'   => 'DESC',
            'number'  => 100 // Limit to avoid slow loading
        ));

        ?>
        <div class="wrap">
            <h1>Quản lý Học viên & Giảng viên</h1>

            <?php if (empty($users)) : ?>
                <p>Chưa có người dùng nào trong hệ thống.</p>
            <?php else : ?>
                <form method="post">
                    <?php wp_nonce_field('ols_change_role'); ?>
                    <table class="wp-list-table widefat fixed striped table-view-list users">
                        <thead>
                            <tr>
                                <th scope="col" class="manage-column column-cb">ID</th>
                                <th scope="col" class="manage-column">Tên đăng nhập</th>
                                <th scope="col" class="manage-column">Họ tên</th>
                                <th scope="col" class="manage-column">Email</th>
                                <th scope="col" class="manage-column">Số điện thoại</th>
                                <th scope="col" class="manage-column">Vai trò</th>
                                <th scope="col" class="manage-column">Ngày đăng ký</th>
                                <th scope="col" class="manage-column">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user) : 
                                $phone = get_user_meta($user->ID, 'billing_phone', true);
                                $registered = date_i18n('d/m/Y H:i', strtotime($user->user_registered));
                                $current_role = $user->roles ? $user->roles[0] : '';
                                $role_display = $current_role;
                                if ($current_role === 'ols_student') $role_display = 'Học viên';
                                if ($current_role === 'ols_vip_student') $role_display = 'Học viên VIP';
                                if ($current_role === 'ols_instructor') $role_display = 'Giảng viên';
                                if ($current_role === 'administrator') $role_display = 'Quản trị viên';
                            ?>
                                <tr>
                                    <td><?php echo esc_html($user->ID); ?></td>
                                    <td><strong><?php echo esc_html($user->user_login); ?></strong></td>
                                    <td><?php echo esc_html($user->display_name); ?></td>
                                    <td><?php echo esc_html($user->user_email); ?></td>
                                    <td><?php echo esc_html($phone ?: '-'); ?></td>
                                    <td><?php echo esc_html($role_display); ?></td>
                                    <td><?php echo esc_html($registered); ?></td>
                                    <td>
                                        <?php if (!user_can($user->ID, 'manage_options')) : // Không cho sửa admin ?>
                                        <select name="new_role" style="margin-right:8px;">
                                            <option value="ols_student" <?php selected($current_role, 'ols_student'); ?>>Học viên</option>
                                            <option value="ols_vip_student" <?php selected($current_role, 'ols_vip_student'); ?>>Học viên VIP</option>
                                            <option value="ols_instructor" <?php selected($current_role, 'ols_instructor'); ?>>Giảng viên</option>
                                        </select>
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr($user->ID); ?>">
                                        <button type="submit" name="ols_change_role" class="button button-primary">Cập nhật</button>
                                        <?php else : ?>
                                            <em>Quản trị viên</em>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
                
                <p><em>Chỉ hiển thị tối đa 100 người dùng gần đây nhất.</em></p>
            <?php endif; ?>
        </div>
        <?php
    }
}

// Initialize
new OLS_User_Management();
