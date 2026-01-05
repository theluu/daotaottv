<?php
/**
 * File: includes/class-ols-database.php
 * Database management class
 */

class OLS_Database {
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Bảng ví điện tử
        $table_wallet = $wpdb->prefix . 'ols_wallet';
        $sql_wallet = "CREATE TABLE IF NOT EXISTS $table_wallet (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            balance decimal(10,2) NOT NULL DEFAULT 0.00,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset_collate;";
        
        // Bảng lịch sử giao dịch
        $table_transactions = $wpdb->prefix . 'ols_transactions';
        $sql_transactions = "CREATE TABLE IF NOT EXISTS $table_transactions (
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
        ) $charset_collate;";
        
        // Bảng nội dung khóa học
        $table_content = $wpdb->prefix . 'ols_course_content';
        $sql_content = "CREATE TABLE IF NOT EXISTS $table_content (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            course_id bigint(20) NOT NULL,
            title varchar(255) NOT NULL,
            content_type varchar(20) NOT NULL,        -- ví dụ: 'video', 'pdf'
            pdf_source varchar(20) DEFAULT 'upload',  -- NEW: 'upload' hoặc 'gdrive'
            file_url varchar(500),                    -- Dùng khi pdf_source = 'upload'
            gdrive_url varchar(500),                  -- Dùng khi pdf_source = 'gdrive' (link chia sẻ)
            video_url varchar(500),
            preview_duration int(11) DEFAULT 30,
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            sort_order int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY course_id (course_id),
            KEY content_type (content_type)
        ) $charset_collate;";
        
        // Bảng theo dõi quyền truy cập
        $table_access = $wpdb->prefix . 'ols_user_access';
        $sql_access = "CREATE TABLE IF NOT EXISTS $table_access (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            content_id bigint(20) NOT NULL,
            course_id bigint(20) NULL,
            access_type varchar(20) NOT NULL,
            expires_at datetime,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY content_id (content_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_wallet);
        dbDelta($sql_transactions);
        dbDelta($sql_content);
        dbDelta($sql_access);
    }
    
    // Trong class OLS_Database
    public static function update_balance($user_id, $amount, $type, $description = '', $course_id = null) {
        global $wpdb;
        
        $wallet = self::get_user_wallet($user_id);
        $old_balance = floatval($wallet->balance);
        $new_balance = $old_balance + $amount;
        
        if ($new_balance < 0) {
            return new WP_Error('insufficient_funds', 'Số dư không đủ');
        }
        
        // Cập nhật ví
        $wpdb->update(
            $wpdb->prefix . 'ols_wallet',
            array('balance' => $new_balance),
            array('user_id' => $user_id)
        );
        
        // Lưu lịch sử giao dịch
        $wpdb->insert(
            $wpdb->prefix . 'ols_transactions',
            array(
                'user_id' => $user_id,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $old_balance,
                'balance_after' => $new_balance,
                'description' => $description,
                'course_id' => $course_id
            )
        );
        
        return array(
            'success' => true,
            'old_balance' => $old_balance,
            'new_balance' => $new_balance
        );
    }

    public static function get_user_wallet($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ols_wallet';
        
        $wallet = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d",
            $user_id
        ));
        
        // Auto-create wallet if not exists
        if (!$wallet) {
            $wpdb->insert(
                $table,
                array(
                    'user_id' => $user_id,
                    'balance' => 0,
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%f', '%s')
            );
            
            $wallet = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_id = %d",
                $user_id
            ));
        }
        
        return $wallet;
    }
    
    public static function get_transactions($user_id, $limit = 20, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'ols_transactions';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $user_id, $limit, $offset
        ));
    }
}