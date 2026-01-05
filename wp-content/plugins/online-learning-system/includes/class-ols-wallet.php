<?php
/**
 * File: includes/class-ols-wallet.php
 * Wallet management class
 * ✅ Đã sửa khớp với structure bảng wp_ols_user_access
 */

class OLS_Wallet {
    
    public function __construct() {
        add_action('wp_ajax_ols_get_balance', array($this, 'ajax_get_balance'));
        add_action('wp_ajax_ols_add_funds', array($this, 'ajax_add_funds'));
        add_action('wp_ajax_ols_purchase_course', array($this, 'ajax_purchase_course'));
        
        // Hook gửi email không đồng bộ
        add_action('ols_send_purchase_email', array($this, 'send_purchase_email'), 10, 4);
    }
    
    public static function get_balance($user_id) {
        $wallet = OLS_Database::get_user_wallet($user_id);
        return floatval($wallet->balance);
    }
    
    public static function add_funds($user_id, $amount, $description = 'Nạp tiền vào ví') {
        if ($amount <= 0) {
            return new WP_Error('invalid_amount', 'Số tiền không hợp lệ');
        }
        
        return OLS_Database::update_balance($user_id, $amount, 'deposit', $description);
    }
    
    public static function deduct_funds($user_id, $amount, $description = '', $course_id = null) {
        if ($amount <= 0) {
            return new WP_Error('invalid_amount', 'Số tiền không hợp lệ');
        }
        
        $balance = self::get_balance($user_id);
        if ($balance < $amount) {
            return new WP_Error('insufficient_funds', 'Số dư không đủ');
        }
        
        return OLS_Database::update_balance($user_id, -$amount, 'deduct', $description, $course_id);
    }
    
    /**
     * AJAX Handler: Mua toàn bộ khóa học
     * ✅ Đã sửa khớp với cấu trúc bảng (dùng created_at thay vì purchased_at)
     */
    public function ajax_purchase_course() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ols_nonce')) {
            wp_send_json_error(array('message' => 'Xác thực không hợp lệ'));
            exit;
        }

        // Check user logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Vui lòng đăng nhập'));
            exit;
        }

        $user_id = get_current_user_id();
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;

        if (!$course_id) {
            wp_send_json_error(array('message' => 'ID khóa học không hợp lệ'));
            exit;
        }

        // Verify course exists
        $course = get_post($course_id);
        if (!$course || $course->post_type !== 'ols_course') {
            wp_send_json_error(array('message' => 'Khóa học không tồn tại'));
            exit;
        }

        // Get course price
        $price = intval(get_post_meta($course_id, '_ols_course_price', true));
        if ($price <= 0) {
            wp_send_json_error(array('message' => 'Khóa học này miễn phí hoặc giá không hợp lệ'));
            exit;
        }

        // Check balance
        $balance = self::get_balance($user_id);
        if ($balance < $price) {
            wp_send_json_error(array(
                'message' => sprintf(
                    'Số dư không đủ. Cần %s, bạn có %s',
                    number_format($price) . ' ₫',
                    number_format($balance) . ' ₫'
                )
            ));
            exit;
        }

        global $wpdb;
        $table_access = $wpdb->prefix . 'ols_user_access';

        // Check if already purchased
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_access} 
             WHERE user_id = %d AND course_id = %d AND content_id IS NULL",
            $user_id, $course_id
        ));

        if ($existing) {
            wp_send_json_error(array('message' => 'Bạn đã sở hữu khóa học này rồi'));
            exit;
        }

        // Disable error display to prevent HTML in JSON response
        @ini_set('display_errors', 0);

        try {
            // Deduct from wallet
            $description = 'Mua khóa học #' . $course_id . ': ' . get_the_title($course_id);
            $deduct_result = self::deduct_funds($user_id, $price, $description, $course_id);
            
            if (is_wp_error($deduct_result)) {
                wp_send_json_error(array('message' => $deduct_result->get_error_message()));
                exit;
            }

            // ✅ Grant access - Sử dụng cấu trúc bảng hiện có
            $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            $current_time = current_time('mysql');
            
            $inserted = $wpdb->insert(
                $table_access,
                array(
                    'user_id' => $user_id,
                    'course_id' => $course_id,
                    'content_id' => null,         // NULL = mua cả khóa học
                    'access_type' => 'full',
                    'expires_at' => $expires_at,
                    'created_at' => $current_time // ✅ Dùng created_at thay vì purchased_at
                ),
                array('%d', '%d', '%s', '%s', '%s', '%s') // ✅ 6 params cho 6 columns
            );

            if ($inserted === false) {
                // Rollback wallet if insert failed
                self::add_funds($user_id, $price, 'Hoàn tiền do lỗi cấp quyền: ' . $description);
                
                $error_msg = $wpdb->last_error ? $wpdb->last_error : 'Không rõ lỗi database';
                
                wp_send_json_error(array(
                    'message' => 'Không thể cấp quyền truy cập. Đã hoàn tiền vào ví.',
                    'db_error' => $error_msg
                ));
                exit;
            }

            // Get new balance
            $new_balance = self::get_balance($user_id);

            // Send email notification (non-blocking)
            if (function_exists('wp_schedule_single_event')) {
                wp_schedule_single_event(time() + 5, 'ols_send_purchase_email', array(
                    $user_id, $course_id, $price, $new_balance
                ));
            }

            wp_send_json_success(array(
                'message' => 'Mua khóa học thành công! Bạn có thể truy cập trong 30 ngày.',
                'new_balance' => $new_balance
            ));
            exit;

        } catch (Exception $e) {
            wp_send_json_error(array('message' => 'Lỗi: ' . $e->getMessage()));
            exit;
        }
    }
    
    /**
     * Gửi email thông báo mua khóa học thành công
     */
    public function send_purchase_email($user_id, $course_id, $price, $new_balance) {
        $user = get_userdata($user_id);
        if (!$user) return;
        
        $course_title = get_the_title($course_id);
        $course_url = get_permalink($course_id);
        
        $to = $user->user_email;
        $subject = '🎉 Mua khóa học thành công: ' . $course_title;
        
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
            <h2 style='color: #667eea;'>Chúc mừng bạn đã mua thành công!</h2>
            <p>Xin chào <strong>{$user->display_name}</strong>,</p>
            <p>Bạn đã mua thành công khóa học:</p>
            <h3 style='color: #333;'>📚 {$course_title}</h3>
            <p><strong>Giá:</strong> " . number_format($price) . " ₫</p>
            <p><strong>Thời gian truy cập:</strong> 30 ngày</p>
            <p><strong>Số dư ví hiện tại:</strong> " . number_format($new_balance) . " ₫</p>
            <p>Bây giờ bạn có thể truy cập đầy đủ toàn bộ nội dung khóa học.</p>
            <p style='margin-top: 30px;'>
                <a href='{$course_url}' 
                   style='background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>
                   📖 Bắt đầu học ngay
                </a>
            </p>
            <hr style='margin: 30px 0; border: none; border-top: 1px solid #eee;'>
            <p style='font-size: 12px; color: #999;'>
                Email này được gửi tự động từ hệ thống Online Learning System.
            </p>
        </body>
        </html>
        ";
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
        
        wp_mail($to, $subject, $message, $headers);
    }
    
    public function ajax_get_balance() {
        check_ajax_referer('ols_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Bạn cần đăng nhập'));
        }
        
        $user_id = get_current_user_id();
        $balance = self::get_balance($user_id);
        
        wp_send_json_success(array('balance' => $balance));
    }
    
    public function ajax_add_funds() {
        check_ajax_referer('ols_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Không có quyền'));
        }
        
        $user_id = intval($_POST['user_id']);
        $amount = floatval($_POST['amount']);
        $description = sanitize_text_field($_POST['description']);
        
        $result = self::add_funds($user_id, $amount, $description);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success($result);
    }
    
    public static function format_currency($amount) {
        return number_format($amount, 0, ',', '.') . ' VNĐ';
    }
}

new OLS_Wallet();