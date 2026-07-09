<?php
/**
 * File: includes/class-ols-wallet.php
 * Wallet management class
 */

class OLS_Wallet {
    
    public function __construct() {
        add_action('wp_ajax_ols_get_balance', array($this, 'ajax_get_balance'));
        add_action('wp_ajax_ols_add_funds', array($this, 'ajax_add_funds'));
        add_action('wp_ajax_ols_deduct_funds_admin', array($this, 'ajax_deduct_funds_admin'));
        add_action('wp_ajax_ols_purchase_course', array($this, 'ajax_purchase_course'));
        
        // Hook gửi email không đồng bộ
        add_action('ols_send_purchase_email', array($this, 'send_purchase_email'), 10, 4);
    }
    
    public static function get_balance($user_id) {
        $wallet = OLS_Database::get_user_wallet($user_id);
        return floatval($wallet ? $wallet->balance : 0);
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
            return new WP_Error('insufficient_funds', 'Số dư không đủ để thực hiện giao dịch này');
        }
        
        return OLS_Database::update_balance($user_id, -$amount, 'deduct', $description, $course_id);
    }

    /**
     * AJAX: Admin trừ tiền thành viên
     */
    public function ajax_deduct_funds_admin() {
        check_ajax_referer('ols_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Không có quyền'));
        }
        
        $user_id = intval($_POST['user_id']);
        $amount = floatval($_POST['amount']);
        $description = sanitize_text_field($_POST['description']);
        
        $result = self::deduct_funds($user_id, $amount, $description);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        wp_send_json_success(array('message' => 'Trừ tiền thành công'));
    }
    
    public function ajax_purchase_course() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ols_nonce')) {
            wp_send_json_error(array('message' => 'Xác thực không hợp lệ'));
            exit;
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Vui lòng đăng nhập'));
            exit;
        }

        $user_id = get_current_user_id();
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        $course = get_post($course_id);
        
        if (!$course || $course->post_type !== 'ols_course') {
            wp_send_json_error(array('message' => 'Khóa học không tồn tại'));
            exit;
        }

        $price = intval(get_post_meta($course_id, '_ols_course_price', true));
        $balance = self::get_balance($user_id);

        if ($balance < $price) {
            wp_send_json_error(array('message' => 'Số dư không đủ'));
            exit;
        }

        global $wpdb;
        $table_access = $wpdb->prefix . 'ols_user_access';
        $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table_access} WHERE user_id = %d AND course_id = %d AND content_id IS NULL", $user_id, $course_id));

        if ($existing) {
            wp_send_json_error(array('message' => 'Bạn đã sở hữu khóa học này'));
            exit;
        }

        try {
            $description = 'Mua khóa học #' . $course_id . ': ' . get_the_title($course_id);
            $deduct_result = self::deduct_funds($user_id, $price, $description, $course_id);
            
            if (is_wp_error($deduct_result)) {
                wp_send_json_error(array('message' => $deduct_result->get_error_message()));
                exit;
            }

            $inserted = $wpdb->insert($table_access, array(
                'user_id' => $user_id,
                'course_id' => $course_id,
                'content_id' => null,
                'access_type' => 'full',
                'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
                'created_at' => current_time('mysql')
            ), array('%d', '%d', '%s', '%s', '%s', '%s'));

            if ($inserted === false) {
                self::add_funds($user_id, $price, 'Hoàn tiền lỗi hệ thống');
                wp_send_json_error(array('message' => 'Lỗi cấp quyền truy cập'));
                exit;
            }

            $new_balance = self::get_balance($user_id);
            if (function_exists('wp_schedule_single_event')) {
                wp_schedule_single_event(time() + 5, 'ols_send_purchase_email', array($user_id, $course_id, $price, $new_balance));
            }

            wp_send_json_success(array('message' => 'Mua thành công!', 'new_balance' => $new_balance));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
        exit;
    }
    
    public function send_purchase_email($user_id, $course_id, $price, $new_balance) {
        $user = get_userdata($user_id);
        if (!$user) return;
        $course_title = get_the_title($course_id);
        $to = $user->user_email;
        $subject = '🎉 Mua khóa học thành công: ' . $course_title;
        $message = "<html><body><h2>Chúc mừng bạn!</h2><p>Bạn đã mua khóa học: <strong>$course_title</strong></p><p>Giá: " . number_format($price) . " ₫</p><p>Số dư còn lại: " . number_format($new_balance) . " ₫</p></body></html>";
        $headers = array('Content-Type: text/html; charset=UTF-8');
        wp_mail($to, $subject, $message, $headers);
    }
    
    public function ajax_get_balance() {
        check_ajax_referer('ols_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'Chưa đăng nhập'));
        wp_send_json_success(array('balance' => self::get_balance(get_current_user_id())));
    }
    
    public function ajax_add_funds() {
        check_ajax_referer('ols_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(array('message' => 'Không có quyền'));
        $result = self::add_funds(intval($_POST['user_id']), floatval($_POST['amount']), sanitize_text_field($_POST['description']));
        if (is_wp_error($result)) wp_send_json_error(array('message' => $result->get_error_message()));
        wp_send_json_success($result);
    }
    
    public static function format_currency($amount) {
        return number_format($amount, 0, ',', '.') . ' VNĐ';
    }
}
new OLS_Wallet();