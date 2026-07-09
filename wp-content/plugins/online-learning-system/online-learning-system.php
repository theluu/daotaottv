<?php
/*
Plugin Name: Online Learning System
Plugin URI: https://example.com
Description: Hệ thống học online với ví điện tử và preview nội dung
Version: 1.0.0
Author: Your Name
License: GPL v2 or later
*/

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('OLS_VERSION', '1.0.0');
define('OLS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('OLS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once OLS_PLUGIN_DIR . 'includes/class-ols-database.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-database-repair.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-wallet.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-content.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-admin.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-shortcodes.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-user-management.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-media-upload.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-template-loader.php';
require_once OLS_PLUGIN_DIR . 'includes/class-ols-contact.php'; // Thêm dòng này

class Online_Learning_System {
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_init', array($this, 'check_database'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }
    
    public function activate() {
        OLS_Database::create_tables();
        
        // Register post types before flushing
        $this->register_post_types();
        OLS_Contact::register_post_type();
        
        flush_rewrite_rules();
        set_transient('ols_activation_notice', true, 60);
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    public function check_database() {
        // Only check in admin area
        if (!is_admin()) {
            return;
        }
        
        global $wpdb;
        $wallet_table = $wpdb->prefix . 'ols_wallet';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$wallet_table'");
        
        if (!$table_exists) {
            set_transient('ols_database_error', true, 0);
        } else {
            delete_transient('ols_database_error');
        }
    }
    
    public function admin_notices() {
        // Activation notice
        if (get_transient('ols_activation_notice')) {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><strong>✅ Online Learning System đã được kích hoạt!</strong></p>
                <p>Database tables đã được tạo. <a href="<?php echo admin_url('admin.php?page=ols-dashboard'); ?>">Vào Dashboard</a></p>
            </div>
            <?php
            delete_transient('ols_activation_notice');
        }
        
        // Database error notice
        if (get_transient('ols_database_error')) {
            ?>
            <div class="notice notice-error">
                <p><strong>⚠️ Online Learning System: Lỗi Database!</strong></p>
                <p>Một số bảng database chưa được tạo. <a href="<?php echo admin_url('admin.php?page=ols-repair'); ?>" class="button button-primary">Sửa chữa ngay</a></p>
            </div>
            <?php
        }
    }
    
    public function init() {
        $this->register_post_types();
        OLS_Shortcodes::init();
        OLS_Contact::init(); // Khởi tạo Contact class
    }
    
    private function register_post_types() {
        // === ĐĂNG KÝ TAXONOMY - THÊM/SỬA PHẦN NÀY ===
        register_taxonomy('ols_course_category', 'ols_course', array(
            'labels' => array(
                'name'              => 'Danh mục khoá học',
                'singular_name'     => 'Danh mục',
                'search_items'      => 'Tìm danh mục',
                'all_items'         => 'Tất cả danh mục',
                'parent_item'       => 'Danh mục cha',
                'parent_item_colon' => 'Danh mục cha:',
                'edit_item'         => 'Sửa danh mục',
                'update_item'       => 'Cập nhật danh mục',
                'add_new_item'      => 'Thêm danh mục mới',
                'new_item_name'     => 'Tên danh mục mới',
                'menu_name'         => 'Danh mục khoá học',
            ),
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'course-category'),
            'show_in_rest'      => true,
            'show_in_quick_edit'=> true,
        ));

        register_post_type('ols_course', array(
            'labels' => array(
                'name' => 'Khóa học',
                'singular_name' => 'Khóa học',
                'add_new' => 'Thêm khóa học',
                'add_new_item' => 'Thêm khóa học mới',
                'edit_item' => 'Sửa khóa học',
                'view_item' => 'Xem khóa học',
            ),
            'public' => true,
            'has_archive' => true,
            'supports' => array('title', 'editor', 'thumbnail', 'page-attributes'),
            'menu_icon' => 'dashicons-welcome-learn-more',
        ));
    }
    
    public function add_admin_menu() {
        OLS_Admin::add_menu_pages();
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style('ols-style', OLS_PLUGIN_URL . 'assets/css/style.css', array(), OLS_VERSION);
        wp_enqueue_script('ols-script', OLS_PLUGIN_URL . 'assets/js/script.js', array('jquery'), OLS_VERSION, true);
        
        wp_localize_script('ols-script', 'olsAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ols_nonce')
        ));
    }
}

// Initialize plugin
function ols_init() {
    return Online_Learning_System::get_instance();
}
add_action('plugins_loaded', 'ols_init');

// === HOOKS NGOÀI CLASS ===
add_action('add_meta_boxes', 'ols_add_course_meta_boxes');
add_action('save_post_ols_course', 'ols_save_course_details');

// Hàm render meta box
function ols_render_course_details_meta_box($post) {
    $price  = get_post_meta($post->ID, '_ols_course_price', true);
    $rating = get_post_meta($post->ID, '_ols_course_rating', true) ?: 5;
    $topics = get_post_meta($post->ID, '_ols_course_topics', true);
    $hours  = get_post_meta($post->ID, '_ols_course_hours', true);

    wp_nonce_field('ols_save_course_details', 'ols_course_nonce');
    ?>
    <table class="form-table">
        <tr>
            <th><label for="ols_course_price">Giá khóa học (VNĐ)</label></th>
            <td><input type="number" id="ols_course_price" name="ols_course_price" value="<?php echo esc_attr($price); ?>" style="width:100%;"></td>
        </tr>
        <tr>
            <th><label for="ols_course_rating">Đánh giá (sao)</label></th>
            <td><input type="number" step="0.1" min="0" max="5" id="ols_course_rating" name="ols_course_rating" value="<?php echo esc_attr($rating); ?>" style="width:100%;"></td>
        </tr>
        <tr>
            <th><label for="ols_course_topics">Số lượng Topics</label></th>
            <td><input type="number" id="ols_course_topics" name="ols_course_topics" value="<?php echo esc_attr($topics); ?>" style="width:100%;"></td>
        </tr>
        <tr>
            <th><label for="ols_course_hours">Thời lượng (giờ)</label></th>
            <td><input type="number" id="ols_course_hours" name="ols_course_hours" value="<?php echo esc_attr($hours); ?>" style="width:100%;"></td>
        </tr>
    </table>
    <?php
}

// Hàm thêm meta box
function ols_add_course_meta_boxes() {
    add_meta_box(
        'ols_course_details',
        'Chi tiết khóa học',
        'ols_render_course_details_meta_box',
        'ols_course',
        'normal',
        'high'
    );
}

// Hàm lưu dữ liệu
function ols_save_course_details($post_id) {
    if (!isset($_POST['ols_course_nonce']) || !wp_verify_nonce($_POST['ols_course_nonce'], 'ols_save_course_details')) return;
    if (!current_user_can('edit_post', $post_id)) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    $fields = ['_ols_course_price', '_ols_course_rating', '_ols_course_topics', '_ols_course_hours'];
    foreach ($fields as $field) {
        $key = str_replace('_ols_course_', '', $field);
        if (isset($_POST['ols_course_' . $key])) {
            $value = sanitize_text_field($_POST['ols_course_' . $key]);
            update_post_meta($post_id, $field, $value);
        }
    }
}
