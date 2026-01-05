<?php
/**
 * File: templates/admin-content.php
 * Quản lý nội dung khóa học - Thêm / Sửa (Modal) / Xóa
 * ✅ Hỗ trợ PDF/Word: Upload + Google Drive (đã fix lỗi database & undefined property)
 */
if (!defined('ABSPATH')) exit;

global $wpdb;
$table = $wpdb->prefix . 'ols_course_content';

// === XỬ LÝ THÊM NỘI DUNG ===
if (isset($_POST['ols_add_content']) && check_admin_referer('ols_add_content')) {
    $data = array(
        'course_id'        => intval($_POST['course_id']),
        'title'            => sanitize_text_field($_POST['title']),
        'content_type'     => sanitize_text_field($_POST['content_type']),
        'pdf_source'       => sanitize_text_field($_POST['pdf_source'] ?? 'upload'),
        'preview_duration' => intval($_POST['preview_duration']),
        'price'            => floatval($_POST['price']),
        'sort_order'       => intval($_POST['sort_order'])
    );

    // Xử lý PDF/Word fields
    if (in_array($_POST['content_type'], ['pdf', 'word'])) {
        if ($_POST['pdf_source'] === 'upload') {
            $data['file_url'] = esc_url_raw($_POST['file_url']);
            $data['gdrive_url'] = '';
        } else {
            $data['file_url'] = '';
            $data['gdrive_url'] = esc_url_raw($_POST['gdrive_url']);
            if (!preg_match('/drive\.google\.com/', $data['gdrive_url'])) {
                echo '<div class="notice notice-error is-dismissible"><p>❌ Link Google Drive không hợp lệ!</p></div>';
                goto end_add;
            }
        }
    } else {
        $data['file_url'] = '';
        $data['gdrive_url'] = '';
    }

    // Video
    $data['video_url'] = ($_POST['content_type'] === 'video') ? esc_url_raw($_POST['video_url']) : '';

    $wpdb->insert($table, $data);
    echo '<div class="notice notice-success is-dismissible"><p>✅ Thêm nội dung thành công!</p></div>';
    end_add:;
}

// === XỬ LÝ CẬP NHẬT NỘI DUNG ===
if (isset($_POST['ols_update_content']) && isset($_POST['content_id'])) {
    $content_id = intval($_POST['content_id']);
    if (check_admin_referer('ols_update_content_' . $content_id)) {
        $data = array(
            'course_id'        => intval($_POST['course_id']),
            'title'            => sanitize_text_field($_POST['title']),
            'content_type'     => sanitize_text_field($_POST['content_type']),
            'pdf_source'       => sanitize_text_field($_POST['pdf_source'] ?? 'upload'),
            'preview_duration' => intval($_POST['preview_duration']),
            'price'            => floatval($_POST['price']),
            'sort_order'       => intval($_POST['sort_order'])
        );

        if (in_array($_POST['content_type'], ['pdf', 'word'])) {
            if ($_POST['pdf_source'] === 'upload') {
                $data['file_url'] = esc_url_raw($_POST['file_url']);
                $data['gdrive_url'] = '';
            } else {
                $data['file_url'] = '';
                $data['gdrive_url'] = esc_url_raw($_POST['gdrive_url']);
                if (!preg_match('/drive\.google\.com/', $data['gdrive_url'])) {
                    echo '<div class="notice notice-error is-dismissible"><p>❌ Link Google Drive không hợp lệ!</p></div>';
                    goto end_update;
                }
            }
        } else {
            $data['file_url'] = '';
            $data['gdrive_url'] = '';
        }

        $data['video_url'] = ($_POST['content_type'] === 'video') ? esc_url_raw($_POST['video_url']) : '';

        $wpdb->update($table, $data, array('id' => $content_id));
        echo '<div class="notice notice-success is-dismissible"><p>✅ Cập nhật nội dung thành công!</p></div>';
        end_update:;
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>❌ Lỗi bảo mật: Nonce không hợp lệ.</p></div>';
    }
}

// === XỬ LÝ XÓA NỘI DUNG ===
if (isset($_GET['delete']) && check_admin_referer('delete_content_' . $_GET['delete'])) {
    $wpdb->delete($table, array('id' => intval($_GET['delete'])));
    echo '<div class="notice notice-success is-dismissible"><p>✅ Đã xóa nội dung!</p></div>';
}

// === LẤY DANH SÁCH ===
$contents = $wpdb->get_results("
    SELECT c.*, p.post_title AS course_title
    FROM $table c
    LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
    ORDER BY c.course_id, c.sort_order ASC
");

$courses = get_posts(array(
    'post_type'      => 'ols_course',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC'
));
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-book-alt"></span>
        Quản lý Nội dung Khóa học
    </h1>

    <!-- Form Thêm mới -->
    <div class="ols-admin-form">
        <h2>➕ Thêm nội dung mới</h2>
        <form method="post" class="ols-content-form">
            <?php wp_nonce_field('ols_add_content'); ?>

            <table class="form-table">
                <tr>
                    <th><label for="course_id">Khóa học *</label></th>
                    <td>
                        <select name="course_id" id="course_id" required class="regular-text">
                            <option value="">-- Chọn khóa học --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo esc_attr($course->ID); ?>">
                                    <?php echo esc_html($course->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th><label for="title">Tiêu đề *</label></th>
                    <td><input type="text" name="title" id="title" class="regular-text" required></td>
                </tr>

                <tr>
                    <th><label for="content_type">Loại nội dung *</label></th>
                    <td>
                        <select name="content_type" id="content_type" required onchange="toggleContentFields(this.value)">
                            <option value="">-- Chọn loại --</option>
                            <option value="video">🎥 Video</option>
                            <option value="pdf">📄 PDF</option>
                            <option value="word">📝 Word Document</option>
                        </select>
                    </td>
                </tr>

                <!-- PDF/Word Source Options -->
                <tr class="pdf-source-field" style="display:none;">
                    <th><label>Nguồn tài liệu</label></th>
                    <td>
                        <label style="display:block;margin-bottom:8px;">
                            <input type="radio" name="pdf_source" value="upload" checked onchange="togglePdfFields('upload')"> 📎 Upload từ máy
                        </label>
                        <label style="display:block;">
                            <input type="radio" name="pdf_source" value="gdrive" onchange="togglePdfFields('gdrive')"> 🔗 Google Drive
                        </label>
                        <p class="description">Google Drive: Dán link chia sẻ công khai (Anyone with the link)</p>
                    </td>
                </tr>

                <tr class="video-field" style="display:none;">
                    <th><label for="video_url">URL Video</label></th>
                    <td>
                        <div style="display:flex;gap:10px;align-items:flex-start;">
                            <input type="text" name="video_url" id="video_url" class="large-text" placeholder="https://...">
                            <button type="button" class="button button-secondary" id="upload-video-btn">🎥 Tải lên</button>
                        </div>
                        <div id="video-preview" style="margin-top:10px;"></div>
                    </td>
                </tr>

                <tr class="video-field" style="display:none;">
                    <th><label for="preview_duration">Preview (giây)</label></th>
                    <td>
                        <input type="number" name="preview_duration" id="preview_duration" value="30" min="5">
                        <p class="description">Số giây xem miễn phí</p>
                    </td>
                </tr>

                <!-- Upload field -->
                <tr class="document-field upload-field" style="display:none;">
                    <th><label for="file_url">📎 Upload file</label></th>
                    <td>
                        <div style="display:flex;gap:10px;align-items:flex-start;">
                            <input type="text" name="file_url" id="file_url" class="large-text" placeholder="https://...">
                            <button type="button" class="button button-secondary" id="upload-file-btn">📎 Tải lên</button>
                        </div>
                        <div id="file-preview" style="margin-top:10px;"></div>
                        <p class="description">Hỗ trợ PDF, Word (.doc, .docx)</p>
                    </td>
                </tr>

                <!-- Google Drive field -->
                <tr class="document-field gdrive-field" style="display:none;">
                    <th><label for="gdrive_url">🔗 Google Drive Link</label></th>
                    <td>
                        <input type="url" name="gdrive_url" id="gdrive_url" class="large-text"
                               placeholder="https://drive.google.com/file/d/.../view?usp=sharing">
                        <p class="description">
                            Dán link <strong>chia sẻ công khai</strong> (Anyone with the link)
                        </p>
                        <div id="gdrive-preview" style="margin-top:10px;"></div>
                    </td>
                </tr>

                <tr>
                    <th><label for="price">Giá (VNĐ) *</label></th>
                    <td>
                        <input type="number" name="price" id="price" step="1000" min="0" required value="0">
                    </td>
                </tr>

                <tr>
                    <th><label for="sort_order">Thứ tự</label></th>
                    <td>
                        <input type="number" name="sort_order" id="sort_order" value="0">
                        <p class="description">Số nhỏ hơn hiển thị trước</p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="ols_add_content" class="button button-primary button-large" value="➕ Thêm nội dung">
            </p>
        </form>
    </div>

    <hr style="margin:40px 0;">

    <!-- Danh sách nội dung -->
    <h2>📚 Danh sách nội dung</h2>

    <?php if (empty($contents)): ?>
        <div class="notice notice-info"><p>Chưa có nội dung nào.</p></div>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Khóa học</th>
                    <th>Tiêu đề</th>
                    <th>Loại</th>
                    <th>Nguồn</th>
                    <th>Giá</th>
                    <th>Thứ tự</th>
                    <th>Shortcode</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $current_course_id = null;
                foreach ($contents as $content):
                    // Fix undefined property
                    $pdf_source = $content->pdf_source ?? 'upload';
                    $gdrive_url = $content->gdrive_url ?? '';

                    if ($current_course_id !== $content->course_id):
                        $current_course_id = $content->course_id;
                        ?>
                        <tr class="ols-course-separator">
                            <td colspan="9" style="background:#f0f0f0;font-weight:bold;padding:10px;">
                                📚 <?php echo esc_html($content->course_title ?: '(Khóa đã xóa)'); ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php
                    $source_icon = '';
                    $source_text = '';
                    $source_link = '';
                    if (in_array($content->content_type, ['pdf', 'word'])) {
                        if ($pdf_source === 'gdrive' && !empty($gdrive_url)) {
                            $source_icon = '🔗';
                            $source_text = 'Google Drive';
                            $source_link = esc_url($gdrive_url);
                        } elseif (!empty($content->file_url)) {
                            $source_icon = '📎';
                            $source_text = 'Upload';
                            $source_link = esc_url($content->file_url);
                        }
                    }
                    ?>

                    <tr>
                        <td><?php echo $content->id; ?></td>
                        <td><?php echo esc_html($content->course_title ?: '(Không có)'); ?></td>
                        <td><strong><?php echo esc_html($content->title); ?></strong></td>
                        <td>
                            <span class="ols-type-badge ols-type-<?php echo esc_attr($content->content_type); ?>">
                                <?php echo strtoupper($content->content_type); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($source_link): ?>
                                <a href="<?php echo $source_link; ?>" target="_blank"><?php echo $source_icon; ?> <?php echo $source_text; ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?php echo function_exists('OLS_Wallet') ? OLS_Wallet::format_currency($content->price) : number_format($content->price); ?></td>
                        <td><?php echo $content->sort_order; ?></td>
                        <td>
                            <input type="text" readonly onclick="this.select()" style="width:100%;font-size:11px;"
                                   value='<?php echo $content->content_type === 'video'
                                       ? '[ols_video id="' . $content->id . '"]'
                                       : '[ols_document id="' . $content->id . '"]'; ?>'>
                        </td>
                        <td>
                            <button type="button" class="button button-small button-primary ols-edit-btn"
                                data-id="<?php echo $content->id; ?>"
                                data-course="<?php echo esc_attr($content->course_id); ?>"
                                data-title="<?php echo esc_attr($content->title); ?>"
                                data-type="<?php echo esc_attr($content->content_type); ?>"
                                data-pdf-source="<?php echo esc_attr($pdf_source); ?>"
                                data-video="<?php echo esc_attr($content->video_url ?? ''); ?>"
                                data-file="<?php echo esc_attr($content->file_url ?? ''); ?>"
                                data-gdrive="<?php echo esc_attr($gdrive_url); ?>"
                                data-preview="<?php echo esc_attr($content->preview_duration ?? 30); ?>"
                                data-price="<?php echo esc_attr($content->price); ?>"
                                data-order="<?php echo esc_attr($content->sort_order); ?>"
                                data-nonce="<?php echo wp_create_nonce('ols_update_content_' . $content->id); ?>">
                                ✏️ Sửa
                            </button>
                            <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=ols-content&delete=' . $content->id), 'delete_content_' . $content->id); ?>"
                               class="button button-small button-link-delete"
                               onclick="return confirm('⚠️ Bạn chắc chắn muốn xóa?')">
                                🗑️ Xóa
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Modal Edit -->
<div id="ols-edit-modal" class="ols-modal" style="display:none;">
    <div class="ols-modal-content">
        <span class="ols-modal-close">&times;</span>
        <h2>✏️ Sửa nội dung</h2>
        <form method="post" id="ols-edit-form" action="">
            <input type="hidden" name="content_id" id="edit_content_id">

            <table class="form-table">
                <tr>
                    <th><label for="edit_course_id">Khóa học *</label></th>
                    <td>
                        <select name="course_id" id="edit_course_id" required class="regular-text">
                            <option value="">-- Chọn khóa học --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo esc_attr($course->ID); ?>">
                                    <?php echo esc_html($course->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_title">Tiêu đề *</label></th>
                    <td><input type="text" name="title" id="edit_title" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="edit_content_type">Loại nội dung *</label></th>
                    <td>
                        <select name="content_type" id="edit_content_type" required onchange="toggleEditFields(this.value)">
                            <option value="video">🎥 Video</option>
                            <option value="pdf">📄 PDF</option>
                            <option value="word">📝 Word</option>
                        </select>
                    </td>
                </tr>

                <tr class="edit-pdf-source-field" style="display:none;">
                    <th><label>Nguồn tài liệu</label></th>
                    <td>
                        <label style="display:block;margin-bottom:8px;">
                            <input type="radio" name="pdf_source" value="upload" checked onchange="toggleEditPdfFields('upload')"> 📎 Upload từ máy
                        </label>
                        <label style="display:block;">
                            <input type="radio" name="pdf_source" value="gdrive" onchange="toggleEditPdfFields('gdrive')"> 🔗 Google Drive
                        </label>
                    </td>
                </tr>

                <tr class="edit-video-field" style="display:none;">
                    <th><label for="edit_video_url">URL Video</label></th>
                    <td><input type="text" name="video_url" id="edit_video_url" class="large-text"></td>
                </tr>
                <tr class="edit-video-field" style="display:none;">
                    <th><label for="edit_preview_duration">Preview (giây)</label></th>
                    <td><input type="number" name="preview_duration" id="edit_preview_duration" value="30" min="5"></td>
                </tr>

                <tr class="edit-document-field edit-upload-field" style="display:none;">
                    <th><label for="edit_file_url">📎 Upload file</label></th>
                    <td><input type="text" name="file_url" id="edit_file_url" class="large-text"></td>
                </tr>

                <tr class="edit-document-field edit-gdrive-field" style="display:none;">
                    <th><label for="edit_gdrive_url">🔗 Google Drive Link</label></th>
                    <td>
                        <input type="url" name="gdrive_url" id="edit_gdrive_url" class="large-text">
                        <p class="description">Link chia sẻ công khai</p>
                    </td>
                </tr>

                <tr>
                    <th><label for="edit_price">Giá (VNĐ) *</label></th>
                    <td><input type="number" name="price" id="edit_price" step="1000" min="0" required></td>
                </tr>
                <tr>
                    <th><label for="edit_sort_order">Thứ tự</label></th>
                    <td><input type="number" name="sort_order" id="edit_sort_order" value="0"></td>
                </tr>
            </table>

            <div class="ols-modal-actions">
                <input type="submit" name="ols_update_content" class="button button-primary button-large" value="💾 Cập nhật">
                <button type="button" class="button ols-modal-cancel">❌ Hủy</button>
            </div>
        </form>
    </div>
</div>

<style>
.ols-admin-form {background:#fff;padding:20px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);margin:20px 0;}
.ols-type-badge {padding:6px 10px;border-radius:3px;color:#fff;font-weight:bold;font-size:11px;display:inline-block;}
.ols-type-video {background:#e74c3c;}
.ols-type-pdf {background:#3498db;}
.ols-type-word {background:#2ecc71;}
.ols-course-separator td {background:#f0f0f0 !important;font-weight:bold;padding:10px !important;}
.ols-modal {position:fixed;z-index:99999;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;}
.ols-modal-content {background:#fff;padding:30px;border-radius:8px;max-width:800px;width:90%;max-height:90vh;overflow-y:auto;position:relative;box-shadow:0 10px 40px rgba(0,0,0,.3);}
.ols-modal-close {position:absolute;right:15px;top:15px;font-size:28px;cursor:pointer;color:#999;line-height:1;}
.ols-modal-close:hover {color:#333;}
.ols-modal-actions {margin-top:20px;padding-top:20px;border-top:1px solid #f0f0f0;display:flex;gap:10px;justify-content:flex-end;}
.pdf-source-field label input[type="radio"] {margin-right:8px;transform:scale(1.2);}
</style>

<script>
jQuery(function($) {
    window.toggleContentFields = function(val) {
        $('.video-field').toggle(val === 'video');
        $('.document-field').toggle(val === 'pdf' || val === 'word');
        $('.pdf-source-field').toggle(val === 'pdf' || val === 'word');
        if (val === 'pdf' || val === 'word') {
            togglePdfFields($('input[name="pdf_source"]:checked').val() || 'upload');
        }
    };

    window.togglePdfFields = function(source) {
        $('.upload-field').toggle(source === 'upload');
        $('.gdrive-field').toggle(source === 'gdrive');
    };

    window.toggleEditFields = function(val) {
        $('.edit-video-field').toggle(val === 'video');
        $('.edit-document-field').toggle(val === 'pdf' || val === 'word');
        $('.edit-pdf-source-field').toggle(val === 'pdf' || val === 'word');
        if (val === 'pdf' || val === 'word') {
            toggleEditPdfFields('upload');
        }
    };

    window.toggleEditPdfFields = function(source) {
        $('.edit-upload-field').toggle(source === 'upload');
        $('.edit-gdrive-field').toggle(source === 'gdrive');
    };

    $('.ols-edit-btn').on('click', function() {
        const btn = $(this);

        $('#edit_content_id').val(btn.data('id'));
        $('#edit_course_id').val(btn.data('course'));
        $('#edit_title').val(btn.data('title'));
        $('#edit_content_type').val(btn.data('type'));
        $('#edit_video_url').val(btn.data('video'));
        $('#edit_file_url').val(btn.data('file'));
        $('#edit_gdrive_url').val(btn.data('gdrive'));
        $('#edit_preview_duration').val(btn.data('preview'));
        $('#edit_price').val(btn.data('price'));
        $('#edit_sort_order').val(btn.data('order'));

        // Set radio pdf_source
        $('input[name="pdf_source"][value="' + (btn.data('pdf-source') || 'upload') + '"]').prop('checked', true);

        let nonceInput = $('#ols-edit-form input[name="_wpnonce"]');
        if (nonceInput.length === 0) {
            $('#ols-edit-form').prepend('<input type="hidden" name="_wpnonce" value="' + btn.data('nonce') + '">');
        } else {
            nonceInput.val(btn.data('nonce'));
        }

        toggleEditFields(btn.data('type'));
        toggleEditPdfFields(btn.data('pdf-source') || 'upload');

        $('#ols-edit-modal').fadeIn();
    });

    $(document).on('click', '.ols-modal-close, .ols-modal-cancel, .ols-modal', function(e) {
        if ($(e.target).hasClass('ols-modal') || $(e.target).hasClass('ols-modal-cancel') || $(e.target).hasClass('ols-modal-close')) {
            $('#ols-edit-modal').fadeOut();
        }
    });

    // Media uploader - Video
    let videoUploader;
    $('#upload-video-btn').on('click', function(e) {
        e.preventDefault();
        if (videoUploader) { videoUploader.open(); return; }
        videoUploader = wp.media({
            title: 'Chọn hoặc tải lên video',
            button: { text: 'Chọn video này' },
            library: { type: 'video' },
            multiple: false
        }).on('select', function() {
            const att = videoUploader.state().get('selection').first().toJSON();
            $('#video_url').val(att.url);
            $('#video-preview').html('<p>✅ Video: ' + att.filename + '</p>');
        }).open();
    });

    // Media uploader - File
    let fileUploader;
    $('#upload-file-btn').on('click', function(e) {
        e.preventDefault();
        if (fileUploader) { fileUploader.open(); return; }
        fileUploader = wp.media({
            title: 'Chọn hoặc tải lên tài liệu',
            button: { text: 'Chọn file này' },
            library: { type: ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'] },
            multiple: false
        }).on('select', function() {
            const att = fileUploader.state().get('selection').first().toJSON();
            $('#file_url').val(att.url);
            $('#file-preview').html('<p>✅ File: ' + att.filename + ' (' + (att.filesizeInBytes / 1024 / 1024).toFixed(2) + ' MB)</p>');
        }).open();
    });

    // GDrive link validation
    $('#gdrive_url, #edit_gdrive_url').on('input', function() {
        const val = $(this).val();
        const preview = $(this).closest('td').find('[id*="gdrive-preview"], [id*="preview"]');
        if (val && val.includes('drive.google.com')) {
            preview.html('<span style="color:green;">✅ Link hợp lệ</span>');
        } else if (val) {
            preview.html('<span style="color:orange;">⚠️ Kiểm tra lại link chia sẻ</span>');
        } else {
            preview.html('');
        }
    });
});
</script>