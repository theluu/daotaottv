<?php
/**
 * File: templates/admin-users.php
 * Admin users management page
 */

if (!defined('ABSPATH')) exit;
?>

<div class="wrap">
    <h1>Quản lý User</h1>
    
    <!-- User Statistics -->
    <div class="ols-admin-stats">
        <?php
        $users_count = count_users();
        $all_users = get_users();
        
        $students = 0;
        $vip_students = 0;
        $instructors = 0;
        
        foreach ($all_users as $u) {
            if (in_array('ols_student', $u->roles)) $students++;
            if (in_array('ols_vip_student', $u->roles)) $vip_students++;
            if (in_array('ols_instructor', $u->roles)) $instructors++;
        }
        ?>
        
        <div class="ols-stat-box">
            <h3>Tổng User</h3>
            <p class="ols-stat-number"><?php echo $users_count['total_users']; ?></p>
        </div>
        
        <div class="ols-stat-box">
            <h3>Học viên</h3>
            <p class="ols-stat-number"><?php echo $students; ?></p>
        </div>
        
        <div class="ols-stat-box">
            <h3>Học viên VIP</h3>
            <p class="ols-stat-number"><?php echo $vip_students; ?></p>
        </div>
        
        <div class="ols-stat-box">
            <h3>Giảng viên</h3>
            <p class="ols-stat-number"><?php echo $instructors; ?></p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="ols-users-filter">
        <form method="get">
            <input type="hidden" name="page" value="ols-users">
            
            <select name="filter_role" onchange="this.form.submit()">
                <option value="">Tất cả Role</option>
                <option value="ols_student" <?php selected($_GET['filter_role'] ?? '', 'ols_student'); ?>>Học viên</option>
                <option value="ols_vip_student" <?php selected($_GET['filter_role'] ?? '', 'ols_vip_student'); ?>>Học viên VIP</option>
                <option value="ols_instructor" <?php selected($_GET['filter_role'] ?? '', 'ols_instructor'); ?>>Giảng viên</option>
                <option value="administrator" <?php selected($_GET['filter_role'] ?? '', 'administrator'); ?>>Admin</option>
            </select>
            
            <input type="text" name="search_user" placeholder="Tìm theo tên hoặc email..." value="<?php echo esc_attr($_GET['search_user'] ?? ''); ?>">
            <button type="submit" class="button">Tìm kiếm</button>
        </form>
    </div>
    
    <!-- Users Table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 50px;">ID</th>
                <th style="width: 80px;">Avatar</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Username</th>
                <th style="width: 150px;">Role</th>
                <th style="width: 120px;">Số dư</th>
                <th style="width: 120px;">Tổng chi</th>
                <th style="width: 150px;">Ngày đăng ký</th>
                <th style="width: 150px;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Filter users
            $filter_role = $_GET['filter_role'] ?? '';
            $search = $_GET['search_user'] ?? '';
            
            foreach ($users as $user):
                // Apply filters
                if (!empty($filter_role) && !in_array($filter_role, $user->roles)) {
                    continue;
                }
                
                if (!empty($search)) {
                    $search_lower = strtolower($search);
                    if (
                        strpos(strtolower($user->display_name), $search_lower) === false &&
                        strpos(strtolower($user->user_email), $search_lower) === false &&
                        strpos(strtolower($user->user_login), $search_lower) === false
                    ) {
                        continue;
                    }
                }
                
                $wallet = OLS_Database::get_user_wallet($user->ID);
                $total_spent = get_user_meta($user->ID, 'ols_total_spent', true) ?: 0;
                $role = $user->roles[0] ?? 'subscriber';
                
                $role_labels = array(
                    'ols_student' => 'Học viên',
                    'ols_vip_student' => 'Học viên VIP',
                    'ols_instructor' => 'Giảng viên',
                    'administrator' => 'Admin'
                );
            ?>
                <tr>
                    <td><?php echo $user->ID; ?></td>
                    <td><?php echo get_avatar($user->ID, 50); ?></td>
                    <td><strong><?php echo esc_html($user->display_name); ?></strong></td>
                    <td><?php echo esc_html($user->user_email); ?></td>
                    <td><?php echo esc_html($user->user_login); ?></td>
                    <td>
                        <span class="ols-role-badge ols-role-<?php echo $role; ?>">
                            <?php echo $role_labels[$role] ?? $role; ?>
                        </span>
                    </td>
                    <td><strong><?php echo OLS_Wallet::format_currency($wallet->balance); ?></strong></td>
                    <td><?php echo OLS_Wallet::format_currency($total_spent); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($user->user_registered)); ?></td>
                    <td>
                        <button class="button button-small ols-change-role-btn" 
                                data-user-id="<?php echo $user->ID; ?>"
                                data-user-name="<?php echo esc_attr($user->display_name); ?>"
                                data-current-role="<?php echo $role; ?>">
                            Đổi Role
                        </button>
                        
                        <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->ID); ?>" 
                           class="button button-small">
                            Sửa
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Change Role -->
<div id="ols-change-role-modal" class="ols-modal" style="display: none;">
    <div class="ols-modal-content">
        <span class="ols-modal-close">&times;</span>
        <h2>Thay đổi Role</h2>
        
        <form method="post" id="ols-change-role-form">
            <?php wp_nonce_field('ols_change_role'); ?>
            <input type="hidden" name="user_id" id="modal-user-id">
            
            <p>User: <strong id="modal-user-name"></strong></p>
            <p>Role hiện tại: <span id="modal-current-role"></span></p>
            
            <div class="ols-form-group">
                <label for="new_role">Chọn Role mới:</label>
                <select name="new_role" id="new_role" required>
                    <option value="ols_student">Học viên</option>
                    <option value="ols_vip_student">Học viên VIP</option>
                    <option value="ols_instructor">Giảng viên</option>
                    <option value="administrator">Admin</option>
                </select>
            </div>
            
            <div class="ols-modal-actions">
                <button type="submit" name="ols_change_role" class="button button-primary">
                    Cập nhật Role
                </button>
                <button type="button" class="button ols-modal-cancel">Hủy</button>
            </div>
        </form>
    </div>
</div>

<style>
.ols-admin-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin: 20px 0;
}

.ols-users-filter {
    background: white;
    padding: 15px;
    margin: 20px 0;
    border-radius: 6px;
}

.ols-users-filter form {
    display: flex;
    gap: 10px;
    align-items: center;
}

.ols-users-filter select,
.ols-users-filter input[type="text"] {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.ols-users-filter input[type="text"] {
    flex: 1;
    max-width: 300px;
}

.ols-role-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
}

.ols-role-ols_student {
    background: #e3f2fd;
    color: #1976d2;
}

.ols-role-ols_vip_student {
    background: #fff3e0;
    color: #f57c00;
}

.ols-role-ols_instructor {
    background: #f3e5f5;
    color: #7b1fa2;
}

.ols-role-administrator {
    background: #ffebee;
    color: #c62828;
}

/* Modal Styles */
.ols-modal {
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.ols-modal-content {
    background: white;
    padding: 30px;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    position: relative;
}

.ols-modal-close {
    position: absolute;
    right: 15px;
    top: 15px;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #999;
}

.ols-modal-close:hover {
    color: #333;
}

.ols-modal h2 {
    margin-top: 0;
}

.ols-modal-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Open modal
    $('.ols-change-role-btn').on('click', function() {
        var userId = $(this).data('user-id');
        var userName = $(this).data('user-name');
        var currentRole = $(this).data('current-role');
        
        $('#modal-user-id').val(userId);
        $('#modal-user-name').text(userName);
        $('#modal-current-role').text(currentRole);
        $('#new_role').val(currentRole);
        
        $('#ols-change-role-modal').show();
    });
    
    // Close modal
    $('.ols-modal-close, .ols-modal-cancel').on('click', function() {
        $('#ols-change-role-modal').hide();
    });
    
    // Close on outside click
    $(window).on('click', function(e) {
        if ($(e.target).hasClass('ols-modal')) {
            $('.ols-modal').hide();
        }
    });
});
</script>