<?php
/**
 * File: includes/class-ols-admin.php
 * Admin pages and functionality
 */

class OLS_Admin {
    
    public static function add_menu_pages() {
        add_menu_page('Online Learning', 'Online Learning', 'manage_options', 'ols-dashboard', array(__CLASS__, 'dashboard_page'), 'dashicons-book-alt', 30);
        add_submenu_page('ols-dashboard', 'Quản lý ví', 'Quản lý ví', 'manage_options', 'ols-wallets', array(__CLASS__, 'wallets_page'));
        add_submenu_page('ols-dashboard', 'Nội dung khóa học', 'Nội dung khóa học', 'manage_options', 'ols-content', array(__CLASS__, 'content_page'));
        add_submenu_page('ols-dashboard', 'Giao dịch', 'Giao dịch', 'manage_options', 'ols-transactions', array(__CLASS__, 'transactions_page'));
    }
    
    // Hàm hỗ trợ format tiền tệ an toàn để tránh lỗi Fatal
    private static function safe_format($amount) {
        if (class_exists('OLS_Wallet') && method_exists('OLS_Wallet', 'format_currency')) {
            return OLS_Wallet::format_currency($amount);
        }
        return number_format($amount, 0, ',', '.') . ' VNĐ';
    }

    public static function dashboard_page() {
        global $wpdb;
        
        // Lấy tham số lọc từ URL
        $start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
        $end_date   = isset($_GET['end_date'])   ? sanitize_text_field($_GET['end_date'])   : '';
        
        $where_clause = "";
        if (!empty($start_date) && !empty($end_date)) {
            $where_clause = $wpdb->prepare(" AND created_at BETWEEN %s AND %s", $start_date . ' 00:00:00', $end_date . ' 23:59:59');
        }

        $total_users = count_users();
        $wallet_table = $wpdb->prefix . 'ols_wallet';
        $trans_table = $wpdb->prefix . 'ols_transactions';

        // Truy vấn dữ liệu
        $total_balance = $wpdb->get_var("SELECT SUM(balance) FROM $wallet_table");
        $total_revenue = $wpdb->get_var("SELECT SUM(amount) FROM $trans_table WHERE type = 'deduct' $where_clause");
        $total_deposits = $wpdb->get_var("SELECT SUM(amount) FROM $trans_table WHERE type = 'deposit' $where_clause");

        ?>
        <div class="wrap">
            <h1>Dashboard - Online Learning System</h1>

            <div style="background: #fff; padding: 15px; margin: 20px 0; border: 1px solid #ccd0d4; border-radius: 4px;">
                <form method="get" action="admin.php">
                    <input type="hidden" name="page" value="ols-dashboard">
                    <strong>Lọc theo ngày: </strong>
                    <input type="date" name="start_date" value="<?php echo esc_attr($start_date); ?>">
                    <span>đến</span>
                    <input type="date" name="end_date" value="<?php echo esc_attr($end_date); ?>">
                    
                    <input type="submit" class="button button-primary" value="Xem báo cáo">
                    <?php if($start_date): ?>
                        <a href="admin.php?page=ols-dashboard" class="button">Xem tất cả</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="ols-dashboard-stats">
                <div class="ols-stat-box">
                    <h3>Tổng người dùng</h3>
                    <p class="ols-stat-number"><?php echo $total_users['total_users']; ?></p>
                </div>
                <div class="ols-stat-box">
                    <h3>Số dư ví hiện có</h3>
                    <p class="ols-stat-number"><?php echo self::safe_format($total_balance); ?></p>
                </div>
                <div class="ols-stat-box">
                    <h3>Doanh thu <?php echo $start_date ? '(Kỳ lọc)' : '(Tổng)'; ?></h3>
                    <p class="ols-stat-number" style="color: #d63638;"><?php echo self::safe_format(abs($total_revenue)); ?></p>
                </div>
                <div class="ols-stat-box">
                    <h3>Tiền nạp <?php echo $start_date ? '(Kỳ lọc)' : '(Tổng)'; ?></h3>
                    <p class="ols-stat-number" style="color: #46b450;"><?php echo self::safe_format($total_deposits); ?></p>
                </div>
            </div>
        </div>

        <style>
            .ols-dashboard-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
            .ols-stat-box { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border: 1px solid #e5e5e5; }
            .ols-stat-number { font-size: 22px; font-weight: bold; color: #2271b1; margin: 10px 0 0; }
        </style>
        <?php
    }

    // Các trang khác giữ nguyên logic cũ nhưng bọc trong check an toàn
    public static function wallets_page() {
        if (isset($_POST['ols_wallet_action_submit']) && check_admin_referer('ols_admin_wallet_nonce')) {
            $user_id = intval($_POST['user_id']);
            $amount = floatval($_POST['amount']);
            $description = sanitize_text_field($_POST['description']);
            $type = $_POST['action_type'];
            
            if (class_exists('OLS_Wallet')) {
                $result = ($type === 'add') ? OLS_Wallet::add_funds($user_id, $amount, $description) : OLS_Wallet::deduct_funds($user_id, $amount, $description);
                
                if (!is_wp_error($result)) {
                    echo '<div class="notice notice-success is-dismissible"><p>Thao tác thành công!</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>' . $result->get_error_message() . '</p></div>';
                }
            }
        }
        
        $users = get_users();
        ?>
        <div class="wrap">
            <h1>Quản lý Ví</h1>
            <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-top:20px;">
                <form method="post">
                    <?php wp_nonce_field('ols_admin_wallet_nonce'); ?>
                    <input type="hidden" name="action_type" id="action_type" value="add">
                    <select name="user_id" required>
                        <option value="">-- Chọn thành viên --</option>
                        <?php foreach ($users as $u) echo "<option value='{$u->ID}'>{$u->display_name}</option>"; ?>
                    </select>
                    <input type="number" name="amount" placeholder="Số tiền" required>
                    <input type="text" name="description" placeholder="Ghi chú">
                    <input type="submit" name="ols_wallet_action_submit" class="button button-primary" value="Nạp tiền" onclick="document.getElementById('action_type').value='add';">
                    <input type="submit" name="ols_wallet_action_submit" class="button" value="Trừ tiền" onclick="document.getElementById('action_type').value='deduct'; return confirm('Chắc chắn trừ?');">
                </form>
            </div>
            <table class="wp-list-table widefat fixed striped" style="margin-top:20px;">
                <thead><tr><th>Thành viên</th><th>Số dư</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): 
                        $balance = (class_exists('OLS_Database')) ? OLS_Database::get_user_wallet($u->ID)->balance : 0;
                    ?>
                    <tr><td><?php echo $u->display_name; ?></td><td><?php echo self::safe_format($balance); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public static function content_page() { 
        if(file_exists(OLS_PLUGIN_DIR . 'templates/admin-content.php')) {
            include OLS_PLUGIN_DIR . 'templates/admin-content.php'; 
        }
    }

    public static function transactions_page() {
        global $wpdb;
        $transactions = $wpdb->get_results("SELECT t.*, u.display_name FROM {$wpdb->prefix}ols_transactions t LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID ORDER BY t.created_at DESC LIMIT 100");
        ?>
        <div class="wrap">
            <h1>Lịch sử giao dịch</h1>
            <table class="wp-list-table widefat fixed striped">
                <thead><tr><th>Thành viên</th><th>Loại</th><th>Số tiền</th><th>Thời gian</th></tr></thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?php echo $t->display_name; ?></td>
                        <td><?php echo $t->type; ?></td>
                        <td><?php echo self::safe_format($t->amount); ?></td>
                        <td><?php echo $t->created_at; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}