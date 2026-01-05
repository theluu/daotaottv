<?php
/**
 * File: includes/class-ols-admin.php
 * Admin pages and functionality
 */

class OLS_Admin {
    
    public static function add_menu_pages() {
        add_menu_page(
            'Online Learning',
            'Online Learning',
            'manage_options',
            'ols-dashboard',
            array(__CLASS__, 'dashboard_page'),
            'dashicons-book-alt',
            30
        );
        
        add_submenu_page(
            'ols-dashboard',
            'Quản lý ví',
            'Quản lý ví',
            'manage_options',
            'ols-wallets',
            array(__CLASS__, 'wallets_page')
        );
        
        add_submenu_page(
            'ols-dashboard',
            'Nội dung khóa học',
            'Nội dung khóa học',
            'manage_options',
            'ols-content',
            array(__CLASS__, 'content_page')
        );
        
        add_submenu_page(
            'ols-dashboard',
            'Giao dịch',
            'Giao dịch',
            'manage_options',
            'ols-transactions',
            array(__CLASS__, 'transactions_page')
        );
    }
    
    public static function dashboard_page() {
        global $wpdb;
        
        // Thống kê tổng quan
        $total_users = count_users();
        $wallet_table = $wpdb->prefix . 'ols_wallet';
        $trans_table = $wpdb->prefix . 'ols_transactions';
        
        $total_balance = $wpdb->get_var("SELECT SUM(balance) FROM $wallet_table");
        $total_revenue = $wpdb->get_var("SELECT SUM(amount) FROM $trans_table WHERE type = 'deduct'");
        $total_deposits = $wpdb->get_var("SELECT SUM(amount) FROM $trans_table WHERE type = 'deposit'");
        
        ?>
        <div class="wrap">
            <h1>Dashboard - Online Learning System</h1>
            
            <div class="ols-dashboard-stats">
                <div class="ols-stat-box">
                    <h3>Tổng người dùng</h3>
                    <p class="ols-stat-number"><?php echo $total_users['total_users']; ?></p>
                </div>
                
                <div class="ols-stat-box">
                    <h3>Tổng số dư ví</h3>
                    <p class="ols-stat-number"><?php echo OLS_Wallet::format_currency($total_balance); ?></p>
                </div>
                
                <div class="ols-stat-box">
                    <h3>Tổng doanh thu</h3>
                    <p class="ols-stat-number"><?php echo OLS_Wallet::format_currency($total_revenue); ?></p>
                </div>
                
                <div class="ols-stat-box">
                    <h3>Tổng nạp tiền</h3>
                    <p class="ols-stat-number"><?php echo OLS_Wallet::format_currency($total_deposits); ?></p>
                </div>
            </div>
        </div>
        
        <style>
            .ols-dashboard-stats {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
                margin-top: 20px;
            }
            .ols-stat-box {
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .ols-stat-box h3 {
                margin: 0 0 10px 0;
                font-size: 14px;
                color: #666;
            }
            .ols-stat-number {
                font-size: 24px;
                font-weight: bold;
                color: #2271b1;
                margin: 0;
            }
        </style>
        <?php
    }
    
    public static function wallets_page() {
        // Xử lý form nạp tiền
        if (isset($_POST['ols_add_funds']) && check_admin_referer('ols_add_funds')) {
            $user_id = intval($_POST['user_id']);
            $amount = floatval($_POST['amount']);
            $description = sanitize_text_field($_POST['description']);
            
            $result = OLS_Wallet::add_funds($user_id, $amount, $description);
            
            if (!is_wp_error($result)) {
                echo '<div class="notice notice-success"><p>Nạp tiền thành công!</p></div>';
                
                // Lấy thông tin user để gửi email
                $user = get_user_by('id', $user_id);
                if ($user) {
                    // Lấy số dư mới nhất sau khi nạp
                    $wallet = OLS_Database::get_user_wallet($user_id);
                    $new_balance = $wallet ? $wallet->balance : $amount;

                    $to = $user->user_email;
                    $subject = 'Ví của bạn đã được nạp tiền';

                    $message = sprintf(
                        "Xin chào %s,\n\n" .
                        "Admin đã nạp thành công <strong>%s</strong> vào ví của bạn.\n" .
                        "Ghi chú: %s\n\n" .
                        "Số dư ví hiện tại: <strong>%s</strong>\n\n" .
                        "Bạn có thể sử dụng số dư này để thanh toán các khóa học trên hệ thống.\n\n" .
                        "Trân trọng,\nHệ thống Online Learning",
                        esc_html($user->display_name),
                        OLS_Wallet::format_currency($amount),
                        esc_html($description),
                        OLS_Wallet::format_currency($new_balance)
                    );

                    // Gửi email dạng HTML để hiển thị đẹp hơn
                    $headers = array('Content-Type: text/html; charset=UTF-8');
                    $html_message = '<html><body style="font-family: Arial, sans-serif; line-height: 1.6;">';
                    $html_message .= nl2br($message);
                    $html_message .= '</body></html>';

                    wp_mail($to, $subject, $html_message, $headers);
                }
                
            } else {
                echo '<div class="notice notice-error"><p>' . $result->get_error_message() . '</p></div>';
            }
        }
        
        // Lấy danh sách users
        $users = get_users();
        
        ?>
        <div class="wrap">
            <h1>Quản lý Ví</h1>
            
            <div class="ols-wallet-form">
                <h2>Nạp tiền cho thành viên</h2>
                <form method="post">
                    <?php wp_nonce_field('ols_add_funds'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="user_id">Chọn thành viên:</label></th>
                            <td>
                                <select name="user_id" id="user_id" required>
                                    <option value="">-- Chọn thành viên --</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user->ID; ?>">
                                            <?php echo $user->display_name . ' (' . $user->user_email . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="amount">Số tiền (VNĐ):</label></th>
                            <td>
                                <input type="number" name="amount" id="amount" step="1000" min="1000" required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="description">Ghi chú:</label></th>
                            <td>
                                <input type="text" name="description" id="description" class="regular-text" 
                                       value="Admin nạp tiền vào ví">
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <input type="submit" name="ols_add_funds" class="button button-primary" value="Nạp tiền">
                    </p>
                </form>
            </div>
            
            <hr>
            
            <h2>Danh sách ví thành viên</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Thành viên</th>
                        <th>Email</th>
                        <th>Số dư</th>
                        <th>Cập nhật lần cuối</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): 
                        $wallet = OLS_Database::get_user_wallet($user->ID);
                    ?>
                        <tr>
                            <td><?php echo $user->display_name; ?></td>
                            <td><?php echo $user->user_email; ?></td>
                            <td><strong><?php echo OLS_Wallet::format_currency($wallet->balance); ?></strong></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($wallet->updated_at)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    public static function content_page() {
        include OLS_PLUGIN_DIR . 'templates/admin-content.php';
    }
    
    public static function transactions_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'ols_transactions';
        
        $transactions = $wpdb->get_results("
            SELECT t.*, u.display_name, u.user_email 
            FROM $table t
            LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
            ORDER BY t.created_at DESC
            LIMIT 100
        ");
        
        ?>
        <div class="wrap">
            <h1>Lịch sử giao dịch</h1>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Thành viên</th>
                        <th>Loại</th>
                        <th>Số tiền</th>
                        <th>Số dư trước</th>
                        <th>Số dư sau</th>
                        <th>Mô tả</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $trans): ?>
                        <tr>
                            <td><?php echo $trans->id; ?></td>
                            <td><?php echo $trans->display_name . '<br><small>' . $trans->user_email . '</small>'; ?></td>
                            <td>
                                <?php 
                                $badge_class = $trans->type == 'deposit' ? 'success' : 'warning';
                                echo '<span class="badge badge-' . $badge_class . '">' . 
                                     ($trans->type == 'deposit' ? 'Nạp tiền' : 'Thanh toán') . 
                                     '</span>';
                                ?>
                            </td>
                            <td>
                                <strong style="color: <?php echo $trans->type == 'deposit' ? 'green' : 'red'; ?>">
                                    <?php echo ($trans->type == 'deposit' ? '+' : '-') . 
                                               OLS_Wallet::format_currency(abs($trans->amount)); ?>
                                </strong>
                            </td>
                            <td><?php echo OLS_Wallet::format_currency($trans->balance_before); ?></td>
                            <td><?php echo OLS_Wallet::format_currency($trans->balance_after); ?></td>
                            <td><?php echo esc_html($trans->description); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($trans->created_at)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <style>
            .badge {
                display: inline-block;
                padding: 3px 8px;
                border-radius: 3px;
                font-size: 11px;
                font-weight: bold;
            }
            .badge-success {
                background: #46b450;
                color: white;
            }
            .badge-warning {
                background: #f56e28;
                color: white;
            }
        </style>
        <?php
    }
}