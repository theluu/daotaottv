<?php
/**
 * File: includes/class-ols-content.php
 * Content management class
 * ✅ Bỏ preview theo giây cho video
 * ✅ 2 video đầu xem full miễn phí
 * ✅ Tài liệu vẫn preview trang 1
 * ✅ Hỗ trợ video từ Google Drive
 */

class OLS_Content {
    
    public function __construct() {
        add_action('wp_ajax_ols_purchase_content', array($this, 'ajax_purchase_content'));
        add_action('wp_ajax_ols_check_access', array($this, 'ajax_check_access'));
        add_action('wp_ajax_nopriv_ols_check_access', array($this, 'ajax_check_access'));

        add_shortcode('ols_video', array($this, 'video_shortcode'));
        add_shortcode('ols_document', array($this, 'document_shortcode'));

        add_action('wp_ajax_ols_load_content', array($this, 'ajax_load_content'));
        add_action('wp_ajax_ols_purchase_and_load', array($this, 'ajax_purchase_and_load'));
        add_action('wp_ajax_ols_render_inline_content', array($this, 'ajax_render_inline_content'));
        add_action('wp_ajax_nopriv_ols_render_inline_content', array($this, 'ajax_render_inline_content'));

        add_action('wp_head', function() {
            if (!is_singular('ols_course')) return;
            ?>
            <style>
            .ols-inline-viewer {
                margin: 20px 0;
            }
            
            .ols-message-box {
                text-align: center;
                padding: 60px 20px;
                background: #f8f9fa;
                border-radius: 12px;
            }
            
            .ols-message-box h4 {
                margin: 20px 0 10px;
                font-size: 24px;
                color: #333;
            }
            
            .pdf-preview-container {
                position: relative;
                overflow: hidden;
                border-radius: 8px;
            }
            
            .pdf-preview-overlay {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                height: 60%;
                background: linear-gradient(to bottom, transparent, rgba(0, 0, 0, 0.95));
                display: flex;
                align-items: center;
                justify-content: center;
                pointer-events: none;
            }
            
            .pdf-preview-overlay .overlay-message {
                text-align: center;
                color: white;
                pointer-events: all;
            }
            
            .document-preview-info {
                background: #f8f9fa;
                border-radius: 12px;
                min-height: 400px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            }
            
            .ols-buy-to-unlock {
                color: #667eea;
                text-decoration: underline;
                font-weight: 600;
            }
            
            .ols-buy-to-unlock:hover {
                color: #4338CA;
            }
            
            .ols-content-loading {
                text-align: center;
                padding: 40px;
                color: #666;
            }
            
            .ols-loading-spinner {
                display: inline-block;
                width: 40px;
                height: 40px;
                border: 4px solid #f3f3f3;
                border-top: 4px solid #667eea;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }
            
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .video-container {
                background: #000;
                border-radius: 8px;
                overflow: hidden;
                position: relative;
                padding-bottom: 56.25%; /* 16:9 aspect ratio */
                height: 0;
            }
            
            .video-container iframe,
            .video-container video {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
            }
            
            .pdf-full-container, .document-full-container {
                background: #000;
                border-radius: 8px;
                overflow: hidden;
            }
            
            .alert {
                padding: 12px 20px;
                border-radius: 6px;
                display: inline-flex;
                align-items: center;
                gap: 10px;
            }
            
            .alert-warning { background: #fff3cd; border: 1px solid #ffc107; color: #856404; }
            .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
            .alert-danger { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
            .alert-info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
            
            .cbtn-locked {
                background: #6c757d;
                color: white;
                cursor: not-allowed;
                opacity: 0.7;
            }
            </style>
            <?php
        }, 20);
        
        add_action('wp_ajax_ols_get_content', array($this, 'ajax_get_content'));
    }
    
    public static function get_content($content_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'ols_course_content';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $content_id
        ));
    }
    
    /**
     * ✅ Kiểm tra quyền truy cập
     * - Đã mua khóa học = xem tất cả
     * - Video index <= 2 = xem miễn phí
     * - Tài liệu = preview trang 1
     */
    public static function check_user_access($user_id, $content_id) {
        if (!$user_id) return false;
        
        global $wpdb;
        $content = self::get_content($content_id);
        if (!$content) return false;
        
        // Check: Đã mua nội dung cụ thể?
        $has_content_access = $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}ols_user_access 
             WHERE user_id = %d 
             AND content_id = %d 
             AND (expires_at IS NULL OR expires_at > NOW())",
            $user_id, $content_id
        ));
        
        if ($has_content_access) return true;
        
        // Check: Đã mua toàn bộ khóa học?
        $has_course_access = $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}ols_user_access 
             WHERE user_id = %d 
             AND course_id = %d 
             AND content_id IS NULL
             AND (expires_at IS NULL OR expires_at > NOW())",
            $user_id, $content->course_id
        ));
        
        return (bool) $has_course_access;
    }
    
    /**
     * ✅ Kiểm tra video có phải trong 2 video đầu không
     */
    private static function is_free_video($content_id) {
        global $wpdb;
        
        $content = self::get_content($content_id);
        if (!$content || $content->content_type !== 'video') {
            return false;
        }
        
        // Lấy tất cả video của khóa học, sắp xếp theo sort_order
        $videos = $wpdb->get_results($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}ols_course_content 
             WHERE course_id = %d AND content_type = 'video'
             ORDER BY sort_order ASC",
            $content->course_id
        ));
        
        // Tìm vị trí của video hiện tại
        $position = 0;
        foreach ($videos as $index => $video) {
            if ($video->id == $content_id) {
                $position = $index + 1; // Index bắt đầu từ 1
                break;
            }
        }
        
        // 2 video đầu tiên (position 1 và 2)
        return $position <= 2;
    }
    
    public static function grant_access($user_id, $content_id, $access_type = 'full', $expires_at = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'ols_user_access';
        
        return $wpdb->insert($table, array(
            'user_id' => $user_id,
            'content_id' => $content_id,
            'access_type' => $access_type,
            'expires_at' => $expires_at,
            'created_at' => current_time('mysql')
        ));
    }
    
    public static function purchase_content($user_id, $content_id) {
        $content = self::get_content($content_id);
        
        if (!$content) {
            return new WP_Error('invalid_content', 'Nội dung không tồn tại');
        }
        
        if (self::check_user_access($user_id, $content_id)) {
            return new WP_Error('already_purchased', 'Bạn đã mua nội dung này');
        }
        
        $price = floatval($content->price);
        $description = 'Mua nội dung: ' . $content->title;
        $result = OLS_Wallet::deduct_funds($user_id, $price, $description, $content->course_id);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        self::grant_access($user_id, $content_id);
        
        return array(
            'success' => true,
            'message' => 'Mua thành công',
            'new_balance' => $result['new_balance']
        );
    }
    
    public function ajax_purchase_content() {
        check_ajax_referer('ols_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Bạn cần đăng nhập'));
        }
        
        $user_id = get_current_user_id();
        $content_id = intval($_POST['content_id']);
        
        $result = self::purchase_content($user_id, $content_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success($result);
    }
    
    public function ajax_check_access() {
        check_ajax_referer('ols_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $content_id = intval($_POST['content_id']);
        
        $has_access = self::check_user_access($user_id, $content_id);
        
        wp_send_json_success(array('has_access' => $has_access));
    }

    public function ajax_render_inline_content() {
        $content_id = isset($_POST['content_id']) ? intval($_POST['content_id']) : 0;
        
        if (!$content_id) {
            wp_send_json_error(array('message' => 'Invalid content ID'));
        }
        
        $content = self::get_content($content_id);
        
        if (!$content) {
            wp_send_json_error(array('message' => 'Content not found'));
        }
        
        $user_id = get_current_user_id();
        $has_access = $user_id ? self::check_user_access($user_id, $content_id) : false;
        
        // ✅ Nếu chưa mua khóa học, check xem có phải 2 video đầu không
        $is_free_video = false;
        if (!$has_access && $content->content_type === 'video') {
            $is_free_video = self::is_free_video($content_id);
            if ($is_free_video) {
                $has_access = true; // Cho phép xem
            }
        }
        
        ob_start();
        $this->render_inline_content($content, $has_access, $user_id, $is_free_video);
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'html' => $html,
            'has_access' => $has_access,
            'content_type' => $content->content_type,
            'is_free_video' => $is_free_video
        ));
    }

    private function render_inline_content($content, $has_access, $user_id, $is_free_video = false) {
        $content_type = $content->content_type;
        ?>
        <div class="ols-inline-viewer" data-content-id="<?php echo $content->id; ?>">
            <?php if ($content_type === 'video'): ?>
                <?php $this->render_inline_video($content, $has_access, $user_id, $is_free_video); ?>
            <?php else: ?>
                <?php $this->render_inline_document($content, $has_access, $user_id); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * ✅ Render video - Hỗ trợ YouTube, Google Drive và video upload
     */
    private function render_inline_video($content, $has_access, $user_id, $is_free_video = false) {
        if (empty($content->video_url)) {
            echo '<div class="alert alert-danger">Link video chưa được thiết lập.</div>';
            return;
        }

        if (!$has_access) {
            // Không có quyền xem
            ?>
            <div class="ols-message-box">
                <i class="ph ph-lock" style="font-size: 64px; color: #6c757d;"></i>
                <h4>🔒 Video bị khóa</h4>
                <p>Bạn cần mua khóa học để xem video này.</p>
                <p class="text-muted">2 video đầu tiên miễn phí. Video này cần mua khóa học.</p>
            </div>
            <?php
            return;
        }

        // ✅ Có quyền xem - Hiển thị video FULL
        ?>
        <div class="ols-content-full">
            <?php if ($is_free_video): ?>
                <div class="alert alert-info mb-3">
                    <strong>🎁 Video miễn phí:</strong> Đây là 1 trong 2 video đầu tiên bạn được xem miễn phí
                </div>
            <?php else: ?>
                <div class="alert alert-success mb-3">
                    <strong>✅ Full Access:</strong> Bạn có quyền xem toàn bộ video
                </div>
            <?php endif; ?>
            
            <div class="video-container" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                <?php
                $video_url = $content->video_url;
                $youtube_id = $this->extract_youtube_id($video_url);
                $gdrive_id = $this->extract_google_drive_file_id($video_url);
                
                if ($youtube_id):
                    // YouTube video
                    ?>
                    <iframe src="https://www.youtube.com/embed/<?php echo esc_attr($youtube_id); ?>?rel=0&modestbranding=1"
                            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                    </iframe>
                <?php elseif ($gdrive_id): 
                    // Google Drive video
                    ?>
                    <iframe src="https://drive.google.com/file/d/<?php echo esc_attr($gdrive_id); ?>/preview"
                            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                    </iframe>
                <?php else: 
                    // Video upload trực tiếp (.mp4, .webm, etc.)
                    ?>
                    <video controls
                           controlsList="nodownload"
                           oncontextmenu="return false;"
                           style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: #000;">
                        <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                        <source src="<?php echo esc_url($video_url); ?>" type="video/webm">
                        Trình duyệt không hỗ trợ video.
                    </video>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Extract YouTube video ID from URL
     */
    private function extract_youtube_id($url) {
        $patterns = array(
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]+)/',
            '/youtu\.be\/([a-zA-Z0-9_-]+)/',
            '/youtube\.com\/v\/([a-zA-Z0-9_-]+)/',
        );
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        return false;
    }

    /**
     * ✅ Extract Google Drive file ID from URL
     * Hỗ trợ các định dạng:
     * - https://drive.google.com/file/d/FILE_ID/view
     * - https://drive.google.com/open?id=FILE_ID
     */
    private function extract_google_drive_file_id($url) {
        // Pattern cho /file/d/FILE_ID/
        if (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }
        
        // Pattern cho ?id=FILE_ID hoặc &id=FILE_ID
        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }
        
        return false;
    }

    /**
     * Render document - Preview giới hạn trang nhưng khung nhìn gọn gàng
     */
    private function render_inline_document($content, $has_access, $user_id) {
        $pdf_source = $content->pdf_source ?? 'upload';
        $pdf_url = '';
        $download_url = '';

        if ($pdf_source === 'gdrive' && !empty($content->gdrive_url)) {
            $file_id = $this->extract_google_drive_file_id($content->gdrive_url);
            if ($file_id) {
                $pdf_url = 'https://drive.google.com/file/d/' . $file_id . '/preview';
                //$download_url = 'https://drive.google.com/uc?export=download&id=' . $file_id;
            }
        } elseif (!empty($content->file_url)) {
            $pdf_url = $content->file_url;
            //$download_url = $content->file_url;
        }

        if (empty($pdf_url)) {
            echo '<div class="alert alert-danger">Không tìm thấy file PDF.</div>';
            return;
        }

        if (!$has_access) {
            // --- CHẾ ĐỘ PREVIEW ---
            // Chiều cao khung nhìn cố định (ví dụ 800px) để không làm hỏng layout trang web
            // Nhưng nội dung bên trong (iframe) sẽ cực dài để hiển thị được nhiều trang
            $viewer_height = '800px'; 
            $content_real_height = '11500px'; // Ước tính cho 10 trang
            ?>
            <div class="ols-content-preview">
                <div class="alert alert-warning mb-3">
                    <i class="ph ph-eye"></i> 
                    <strong>Xem thử miễn phí:</strong> Bạn có thể cuộn để xem 10 trang đầu.
                </div>
                
                <div class="pdf-preview-viewport" style="position: relative; height: <?php echo $viewer_height; ?>; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; background: #525659;">
                    
                    <div class="pdf-preview-content" style="height: <?php echo $content_real_height; ?>; position: relative;">
                        
                        <?php if ($pdf_source === 'gdrive'): ?>
                            <iframe src="<?php echo esc_url($pdf_url . '?embedded=true'); ?>"
                                    class="w-100 border-0"
                                    style="height: 100%; pointer-events: auto;" 
                                    frameborder="0">
                            </iframe>
                        <?php else: ?>
                            <iframe src="<?php echo esc_url($pdf_url); ?>#toolbar=0&navpanes=0&scrollbar=0&view=FitH"
                                    class="w-100 border-0"
                                    style="height: 100%;"
                                    frameborder="0">
                            </iframe>
                        <?php endif; ?>

                        <div class="pdf-preview-lock-overlay" 
                             style="position: absolute; bottom: 0; left: 0; right: 0; height: 1200px; background: linear-gradient(to bottom, transparent, #fff 40%, #fff 100%); display: flex; align-items: center; justify-content: center; z-index: 10;">
                            <div class="text-center p-4" style="background: white; border-radius: 12px; box-shadow: 0 -5px 20px rgba(0,0,0,0.1); width: 80%; max-width: 400px;">
                                <i class="ph ph-lock-key" style="font-size: 48px; color: #dc3545;"></i>
                                <h4 class="mt-3">Nội dung đã bị khóa</h4>
                                <p class="text-muted">Vui lòng mua khóa học để xem tiếp trang 11 và tải file.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        } else {
            // --- CHẾ ĐỘ FULL ACCESS ---
            ?>
            <div class="ols-content-full">
                <div class="alert alert-success mb-3">
                    <i class="ph ph-check-circle"></i> <strong>Full Access:</strong> Bạn có quyền xem toàn bộ tài liệu.
                </div>
                
                <div class="pdf-full-container" style="height: 800px; border: 1px solid #ddd; border-radius: 8px;">
                    <?php if ($pdf_source === 'gdrive'): ?>
                        <iframe src="<?php echo esc_url($pdf_url . '?embedded=true'); ?>"
                                class="w-100 h-100 border-0"
                                frameborder="0"
                                allowfullscreen>
                        </iframe>
                    <?php else: ?>
                        <iframe src="<?php echo esc_url($pdf_url); ?>"
                                class="w-100 h-100 border-0"
                                frameborder="0">
                        </iframe>
                    <?php endif; ?>
                </div>
                
                <?php if ($download_url): ?>
                <div class="mt-3 text-center">
                    <a href="<?php echo esc_url($download_url); ?>" class="blue_btn" download target="_blank">
                        <i class="ph ph-download"></i> Tải xuống PDF Full
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php
        }
    }
    public function ajax_get_content() {
        check_ajax_referer('wp_ajax');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Không có quyền'));
        }
        
        $content_id = intval($_POST['content_id']);
        
        global $wpdb;
        $table = $wpdb->prefix . 'ols_course_content';
        
        $content = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $content_id
        ), ARRAY_A);
        
        if (!$content) {
            wp_send_json_error(array('message' => 'Không tìm thấy nội dung'));
        }
        
        wp_send_json_success($content);
    }
}

new OLS_Content();