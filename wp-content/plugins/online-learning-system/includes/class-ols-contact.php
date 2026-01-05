<?php
/**
 * Class OLS_Contact
 * Xử lý contact form và lưu vào custom post type
 */

if (!defined('ABSPATH')) {
    exit;
}

class OLS_Contact {
    
    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('wp_ajax_ols_submit_contact', array(__CLASS__, 'handle_contact_submission'));
        add_action('wp_ajax_nopriv_ols_submit_contact', array(__CLASS__, 'handle_contact_submission'));
        add_action('admin_menu', array(__CLASS__, 'add_menu_pages'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_filter('manage_ols_contact_posts_columns', array(__CLASS__, 'set_custom_columns'));
        add_action('manage_ols_contact_posts_custom_column', array(__CLASS__, 'custom_column_content'), 10, 2);
    }
    
    /**
     * Đăng ký Custom Post Type cho Contact
     */
    public static function register_post_type() {
        register_post_type('ols_contact', array(
            'labels' => array(
                'name' => 'Liên hệ',
                'singular_name' => 'Liên hệ',
                'add_new' => 'Thêm liên hệ',
                'add_new_item' => 'Thêm liên hệ mới',
                'edit_item' => 'Xem liên hệ',
                'view_item' => 'Xem liên hệ',
                'all_items' => 'Tất cả liên hệ',
                'search_items' => 'Tìm liên hệ',
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false, // Đổi thành false để không hiện menu riêng
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => false, // Không cho phép tạo thủ công
            ),
            'map_meta_cap' => true,
            'supports' => array('title'),
            'menu_icon' => 'dashicons-email',
        ));
    }
    
    /**
     * Thêm Meta Boxes để hiển thị thông tin contact
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'ols_contact_details',
            'Chi tiết liên hệ',
            array(__CLASS__, 'render_contact_details'),
            'ols_contact',
            'normal',
            'high'
        );
    }
    
    /**
     * Render nội dung Meta Box
     */
    public static function render_contact_details($post) {
        $name = get_post_meta($post->ID, '_contact_name', true);
        $email = get_post_meta($post->ID, '_contact_email', true);
        $subject = get_post_meta($post->ID, '_contact_subject', true);
        $message = get_post_meta($post->ID, '_contact_message', true);
        $ip = get_post_meta($post->ID, '_contact_ip', true);
        $user_agent = get_post_meta($post->ID, '_contact_user_agent', true);
        $status = get_post_meta($post->ID, '_contact_status', true) ?: 'new';
        
        ?>
        <table class="form-table">
            <tr>
                <th><strong>Họ tên:</strong></th>
                <td><?php echo esc_html($name); ?></td>
            </tr>
            <tr>
                <th><strong>Email:</strong></th>
                <td><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></td>
            </tr>
            <tr>
                <th><strong>Chủ đề:</strong></th>
                <td><?php echo esc_html($subject); ?></td>
            </tr>
            <tr>
                <th><strong>Nội dung:</strong></th>
                <td><?php echo nl2br(esc_html($message)); ?></td>
            </tr>
            <tr>
                <th><strong>IP Address:</strong></th>
                <td><?php echo esc_html($ip); ?></td>
            </tr>
            <tr>
                <th><strong>User Agent:</strong></th>
                <td><?php echo esc_html($user_agent); ?></td>
            </tr>
            <tr>
                <th><strong>Trạng thái:</strong></th>
                <td>
                    <select name="contact_status" id="contact_status">
                        <option value="new" <?php selected($status, 'new'); ?>>Mới</option>
                        <option value="read" <?php selected($status, 'read'); ?>>Đã đọc</option>
                        <option value="replied" <?php selected($status, 'replied'); ?>>Đã trả lời</option>
                        <option value="resolved" <?php selected($status, 'resolved'); ?>>Đã xử lý</option>
                    </select>
                </td>
            </tr>
        </table>
        
        <script>
        jQuery(document).ready(function($) {
            $('#contact_status').on('change', function() {
                var status = $(this).val();
                $.post(ajaxurl, {
                    action: 'ols_update_contact_status',
                    post_id: <?php echo $post->ID; ?>,
                    status: status,
                    nonce: '<?php echo wp_create_nonce('ols_contact_status'); ?>'
                }, function(response) {
                    if(response.success) {
                        alert('Đã cập nhật trạng thái!');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Xử lý submit form contact
     */
    public static function handle_contact_submission() {
        check_ajax_referer('ols_contact_nonce', 'nonce');
        
        // Validate reCAPTCHA
        $recaptcha_secret = get_option('ols_recaptcha_secret_key');
        $recaptcha_response = isset($_POST['recaptcha_token']) ? sanitize_text_field($_POST['recaptcha_token']) : '';
        
        if (!empty($recaptcha_secret) && !empty($recaptcha_response)) {
            $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
            $verify_response = wp_remote_post($verify_url, array(
                'body' => array(
                    'secret' => $recaptcha_secret,
                    'response' => $recaptcha_response,
                    'remoteip' => self::get_client_ip()
                )
            ));
            
            if (is_wp_error($verify_response)) {
                wp_send_json_error(array('message' => 'Lỗi kết nối reCAPTCHA'));
                return;
            }
            
            $verify_data = json_decode(wp_remote_retrieve_body($verify_response));
            
            if (!$verify_data->success || $verify_data->score < 0.5) {
                wp_send_json_error(array('message' => 'Xác thực reCAPTCHA thất bại. Vui lòng thử lại.'));
                return;
            }
        }
        
        // Validate input
        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $subject = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
        
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            wp_send_json_error(array('message' => 'Vui lòng điền đầy đủ thông tin'));
            return;
        }
        
        if (!is_email($email)) {
            wp_send_json_error(array('message' => 'Email không hợp lệ'));
            return;
        }
        
        // Tạo contact post
        $post_id = wp_insert_post(array(
            'post_type' => 'ols_contact',
            'post_title' => $name . ' - ' . $subject,
            'post_status' => 'publish',
            'post_author' => 0
        ));
        
        if (is_wp_error($post_id)) {
            wp_send_json_error(array('message' => 'Lỗi khi lưu thông tin'));
            return;
        }
        
        // Lưu meta data
        update_post_meta($post_id, '_contact_name', $name);
        update_post_meta($post_id, '_contact_email', $email);
        update_post_meta($post_id, '_contact_subject', $subject);
        update_post_meta($post_id, '_contact_message', $message);
        update_post_meta($post_id, '_contact_ip', self::get_client_ip());
        update_post_meta($post_id, '_contact_user_agent', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '');
        update_post_meta($post_id, '_contact_status', 'new');
        
        // Gửi email thông báo cho admin
        $admin_email = get_option('admin_email');
        $email_subject = '[Liên hệ mới] ' . $subject;
        $email_message = "Có liên hệ mới từ website:\n\n";
        $email_message .= "Họ tên: {$name}\n";
        $email_message .= "Email: {$email}\n";
        $email_message .= "Chủ đề: {$subject}\n";
        $email_message .= "Nội dung:\n{$message}\n\n";
        $email_message .= "Xem chi tiết: " . admin_url('post.php?post=' . $post_id . '&action=edit');
        
        wp_mail($admin_email, $email_subject, $email_message);
        
        wp_send_json_success(array('message' => 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm nhất.'));
    }
    
    /**
     * Lấy IP của client
     */
    private static function get_client_ip() {
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return sanitize_text_field($ip);
    }
    
    /**
     * Thêm menu vào OLS Dashboard
     */
    public static function add_menu_pages() {
        // Đảm bảo post type đã được đăng ký
        if (!post_type_exists('ols_contact')) {
            self::register_post_type();
        }
        
        // Menu Liên hệ
        add_submenu_page(
            'ols-dashboard',
            'Danh sách liên hệ',
            '📧 Liên hệ',
            'manage_options',
            'edit.php?post_type=ols_contact'
        );
        
        // Menu Cài đặt reCAPTCHA
        add_submenu_page(
            'ols-dashboard',
            'Cài đặt reCAPTCHA',
            '🔐 Cài đặt reCAPTCHA',
            'manage_options',
            'ols-recaptcha-settings',
            array(__CLASS__, 'render_settings_page')
        );
    }
    
    /**
     * Đăng ký settings
     */
    public static function register_settings() {
        register_setting('ols_recaptcha_settings', 'ols_recaptcha_site_key');
        register_setting('ols_recaptcha_settings', 'ols_recaptcha_secret_key');
    }
    
    /**
     * Render trang settings
     */
    public static function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>Cài đặt Google reCAPTCHA v3</h1>
            <p>Để sử dụng reCAPTCHA, bạn cần đăng ký tại <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA Admin</a> và chọn reCAPTCHA v3.</p>
            
            <form method="post" action="options.php">
                <?php settings_fields('ols_recaptcha_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="ols_recaptcha_site_key">Site Key</label>
                        </th>
                        <td>
                            <input type="text" id="ols_recaptcha_site_key" name="ols_recaptcha_site_key" 
                                   value="<?php echo esc_attr(get_option('ols_recaptcha_site_key')); ?>" 
                                   class="regular-text">
                            <p class="description">Nhập Site Key từ Google reCAPTCHA</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="ols_recaptcha_secret_key">Secret Key</label>
                        </th>
                        <td>
                            <input type="text" id="ols_recaptcha_secret_key" name="ols_recaptcha_secret_key" 
                                   value="<?php echo esc_attr(get_option('ols_recaptcha_secret_key')); ?>" 
                                   class="regular-text">
                            <p class="description">Nhập Secret Key từ Google reCAPTCHA</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Lưu cài đặt'); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Tùy chỉnh cột hiển thị trong danh sách
     */
    public static function set_custom_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = 'Tên & Chủ đề';
        $new_columns['email'] = 'Email';
        $new_columns['message'] = 'Tin nhắn';
        $new_columns['status'] = 'Trạng thái';
        $new_columns['ip'] = 'IP Address';
        $new_columns['date'] = 'Ngày gửi';
        
        return $new_columns;
    }
    
    /**
     * Hiển thị nội dung cột tùy chỉnh
     */
    public static function custom_column_content($column, $post_id) {
        switch ($column) {
            case 'email':
                $email = get_post_meta($post_id, '_contact_email', true);
                echo '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>';
                break;
                
            case 'message':
                $message = get_post_meta($post_id, '_contact_message', true);
                echo esc_html(wp_trim_words($message, 15, '...'));
                break;
                
            case 'status':
                $status = get_post_meta($post_id, '_contact_status', true) ?: 'new';
                $status_labels = array(
                    'new' => '<span style="color:#d63638;font-weight:bold;">● Mới</span>',
                    'read' => '<span style="color:#2271b1;font-weight:bold;">● Đã đọc</span>',
                    'replied' => '<span style="color:#00a32a;font-weight:bold;">● Đã trả lời</span>',
                    'resolved' => '<span style="color:#646970;font-weight:bold;">● Đã xử lý</span>',
                );
                echo $status_labels[$status];
                break;
                
            case 'ip':
                $ip = get_post_meta($post_id, '_contact_ip', true);
                echo esc_html($ip);
                break;
        }
    }
}

// Ajax handler cho update status
add_action('wp_ajax_ols_update_contact_status', function() {
    check_ajax_referer('ols_contact_status', 'nonce');
    
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
    
    if ($post_id && in_array($status, array('new', 'read', 'replied', 'resolved'))) {
        update_post_meta($post_id, '_contact_status', $status);
        wp_send_json_success();
    }
    
    wp_send_json_error();
});