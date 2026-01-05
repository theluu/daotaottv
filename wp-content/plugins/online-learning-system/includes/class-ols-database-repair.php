<?php
/**
 * File: Tạo mới - includes/class-ols-database-repair.php
 * Database repair and diagnostic tool
 */

class OLS_Database_Repair {
    
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_repair_page'), 100);
        add_action('admin_post_ols_repair_database', array(__CLASS__, 'handle_repair'));
    }
    
    public static function add_repair_page() {
        add_submenu_page(
            'ols-dashboard',
            'Sửa chữa Database',
            '🔧 Sửa chữa DB',
            'manage_options',
            'ols-repair',
            array(__CLASS__, 'repair_page')
        );
    }
    
    public static function check_tables() {
        global $wpdb;
        
        $required_tables = array(
            'ols_wallet' => 'Bảng ví điện tử',
            'ols_transactions' => 'Bảng giao dịch',
            'ols_course_content' => 'Bảng nội dung khóa học',
            'ols_user_access' => 'Bảng quyền truy cập'
        );
        
        $status = array();
        
        foreach ($required_tables as $table => $description) {
            $full_table_name = $wpdb->prefix . $table;
            $exists = $wpdb->get_var("SHOW TABLES LIKE '$full_table_name'");
            
            $status[$table] = array(
                'name' => $full_table_name,
                'description' => $description,
                'exists' => !empty($exists),
                'rows' => 0
            );
            
            if (!empty($exists)) {
                $count = $wpdb->get_var("SELECT COUNT(*) FROM $full_table_name");
                $status[$table]['rows'] = intval($count);
            }
        }
        
        return $status;
    }
    
    public static function repair_page() {
        $tables_status = self::check_tables();
        $all_ok = true;
        
        foreach ($tables_status as $status) {
            if (!$status['exists']) {
                $all_ok = false;
                break;
            }
        }
        ?>
        <div class="wrap">
            <h1>🔧 Sửa chữa Database</h1>
            
            <?php if (isset($_GET['repaired'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong>✅ Database đã được sửa chữa thành công!</strong></p>
                    <p>Tất cả các bảng đã được tạo. Vui lòng <a href="<?php echo admin_url('admin.php?page=ols-dashboard'); ?>">quay lại Dashboard</a>.</p>
                </div>
            <?php endif; ?>
            
            <div class="ols-repair-container">
                <div class="ols-repair-header">
                    <?php if ($all_ok): ?>
                        <div class="ols-status-ok">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <h2>Database hoạt động bình thường</h2>
                            <p>Tất cả các bảng đều tồn tại và hoạt động tốt.</p>
                        </div>
                    <?php else: ?>
                        <div class="ols-status-error">
                            <span class="dashicons dashicons-warning"></span>
                            <h2>Phát hiện lỗi Database</h2>
                            <p>Một số bảng bị thiếu hoặc chưa được tạo. Click nút bên dưới để sửa chữa.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h3>Trạng thái các bảng:</h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Trạng thái</th>
                            <th>Tên bảng</th>
                            <th>Mô tả</th>
                            <th style="width: 100px;">Số dòng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tables_status as $table => $status): ?>
                            <tr>
                                <td style="text-align: center;">
                                    <?php if ($status['exists']): ?>
                                        <span class="dashicons dashicons-yes-alt" style="color: green; font-size: 24px;"></span>
                                    <?php else: ?>
                                        <span class="dashicons dashicons-dismiss" style="color: red; font-size: 24px;"></span>
                                    <?php endif; ?>
                                </td>
                                <td><code><?php echo $status['name']; ?></code></td>
                                <td><?php echo $status['description']; ?></td>
                                <td><?php echo $status['exists'] ? $status['rows'] : 'N/A'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (!$all_ok): ?>
                    <div class="ols-repair-actions">
                        <h3>🛠️ Hành động sửa chữa</h3>
                        <p>Click nút bên dưới để tạo lại các bảng bị thiếu:</p>
                        
                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                            <input type="hidden" name="action" value="ols_repair_database">
                            <?php wp_nonce_field('ols_repair_database'); ?>
                            
                            <button type="submit" class="button button-primary button-hero" onclick="return confirm('Bạn có chắc muốn tạo lại database tables?')">
                                <span class="dashicons dashicons-update"></span>
                                Sửa chữa Database ngay
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
                
                <div class="ols-repair-info">
                    <h3>ℹ️ Thông tin hệ thống</h3>
                    <ul>
                        <li><strong>WordPress Version:</strong> <?php echo get_bloginfo('version'); ?></li>
                        <li><strong>PHP Version:</strong> <?php echo PHP_VERSION; ?></li>
                        <li><strong>MySQL Version:</strong> <?php echo $GLOBALS['wpdb']->db_version(); ?></li>
                        <li><strong>Database Prefix:</strong> <code><?php echo $GLOBALS['wpdb']->prefix; ?></code></li>
                        <li><strong>Plugin Version:</strong> <?php echo OLS_VERSION; ?></li>
                        <li><strong>DB Version:</strong> <?php echo get_option('ols_db_version', 'Not set'); ?></li>
                    </ul>
                </div>
                
                <div class="ols-repair-manual">
                    <h3>🔧 Sửa chữa thủ công (nếu cần)</h3>
                    <p>Nếu nút "Sửa chữa Database" không hoạt động, bạn có thể chạy SQL này trong phpMyAdmin:</p>
                    
                    <textarea readonly style="width: 100%; height: 150px; font-family: monospace; font-size: 12px; padding: 10px;" onclick="this.select()">
<?php echo self::get_manual_sql(); ?>
                    </textarea>
                    
                    <p><small>Copy đoạn SQL trên và chạy trong phpMyAdmin của hosting.</small></p>
                </div>
            </div>
        </div>
        
        <style>
        .ols-repair-container {
            background: white;
            padding: 20px;
            margin-top: 20px;
        }
        
        .ols-repair-header {
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .ols-status-ok {
            background: #d4edda;
            color: #155724;
        }
        
        .ols-status-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .ols-status-ok .dashicons,
        .ols-status-error .dashicons {
            font-size: 64px;
            width: 64px;
            height: 64px;
        }
        
        .ols-repair-actions {
            background: #fff3cd;
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
        }
        
        .ols-repair-actions button {
            margin-top: 15px;
        }
        
        .ols-repair-info {
            background: #e7f3ff;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .ols-repair-info ul {
            list-style: none;
            padding: 0;
        }
        
        .ols-repair-info li {
            padding: 5px 0;
        }
        
        .ols-repair-manual {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        </style>
        <?php
    }
    
    public static function handle_repair() {
        check_admin_referer('ols_repair_database');
        
        if (!current_user_can('manage_options')) {
            wp_die('Không có quyền');
        }
        
        // Create tables
        OLS_Database::create_tables();
        
        // Redirect back with success message
        wp_redirect(admin_url('admin.php?page=ols-repair&repaired=1'));
        exit;
    }
    
    public static function get_manual_sql() {
        global $wpdb;
        $prefix = $wpdb->prefix;
        $charset = $wpdb->get_charset_collate();
        
        return "
-- Online Learning System Database Tables

CREATE TABLE IF NOT EXISTS {$prefix}ols_wallet (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    user_id bigint(20) NOT NULL,
    balance decimal(10,2) NOT NULL DEFAULT 0.00,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY user_id (user_id)
) {$charset};

CREATE TABLE IF NOT EXISTS {$prefix}ols_transactions (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    user_id bigint(20) NOT NULL,
    type varchar(20) NOT NULL,
    amount decimal(10,2) NOT NULL,
    balance_before decimal(10,2) NOT NULL,
    balance_after decimal(10,2) NOT NULL,
    description text,
    course_id bigint(20),
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY course_id (course_id)
) {$charset};

CREATE TABLE IF NOT EXISTS {$prefix}ols_course_content (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    course_id bigint(20) NOT NULL,
    title varchar(255) NOT NULL,
    content_type varchar(20) NOT NULL,
    file_url varchar(500),
    video_url varchar(500),
    preview_duration int(11) DEFAULT 30,
    price decimal(10,2) NOT NULL DEFAULT 0.00,
    sort_order int(11) DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY course_id (course_id)
) {$charset};

CREATE TABLE IF NOT EXISTS {$prefix}ols_user_access (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    user_id bigint(20) NOT NULL,
    content_id bigint(20) NOT NULL,
    access_type varchar(20) NOT NULL,
    expires_at datetime,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY content_id (content_id)
) {$charset};
";
    }
}

// Initialize
OLS_Database_Repair::init();