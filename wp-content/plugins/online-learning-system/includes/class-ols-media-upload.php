<?php
/**
 * File: includes/class-ols-media-upload.php
 * Support for uploading PDF, Word, Excel, Video files
 */

class OLS_Media_Upload {
    
    public function __construct() {
        // Allow upload file types
        add_filter('upload_mimes', array($this, 'allow_file_types'));
        
        // Increase upload size limit
        add_filter('upload_size_limit', array($this, 'increase_upload_limit'));
        
        // Add media library columns
        add_filter('manage_media_columns', array($this, 'add_media_columns'));
        add_action('manage_media_custom_column', array($this, 'display_media_columns'), 10, 2);
        
        // Enqueue media uploader scripts
        add_action('admin_enqueue_scripts', array($this, 'enqueue_media_scripts'));
        
        // Add upload info notice
        add_action('admin_notices', array($this, 'upload_info_notice'));
    }
    
    /**
     * Allow PDF, Word, Excel, Video file types
     */
    public function allow_file_types($mimes) {
        // Documents
        $mimes['pdf'] = 'application/pdf';
        $mimes['doc'] = 'application/msword';
        $mimes['docx'] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        $mimes['xls'] = 'application/vnd.ms-excel';
        $mimes['xlsx'] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $mimes['ppt'] = 'application/vnd.ms-powerpoint';
        $mimes['pptx'] = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
        
        // Videos
        $mimes['mp4'] = 'video/mp4';
        $mimes['webm'] = 'video/webm';
        $mimes['ogg'] = 'video/ogg';
        $mimes['mov'] = 'video/quicktime';
        $mimes['avi'] = 'video/x-msvideo';
        
        // Archives (optional)
        $mimes['zip'] = 'application/zip';
        $mimes['rar'] = 'application/x-rar-compressed';
        
        return $mimes;
    }
    
    /**
     * Increase upload size limit to 100MB
     */
    public function increase_upload_limit($limit) {
        // Only for admins
        if (current_user_can('manage_options')) {
            return 100 * 1024 * 1024; // 100MB
        }
        return $limit;
    }
    
    /**
     * Add file size column to media library
     */
    public function add_media_columns($columns) {
        $columns['filesize'] = 'Kích thước';
        $columns['dimensions'] = 'Loại file';
        return $columns;
    }
    
    /**
     * Display file size in media library
     */
    public function display_media_columns($column_name, $post_id) {
        if ($column_name == 'filesize') {
            $file = get_attached_file($post_id);
            if (file_exists($file)) {
                $filesize = filesize($file);
                echo $this->format_bytes($filesize);
            }
        }
        
        if ($column_name == 'dimensions') {
            $mime = get_post_mime_type($post_id);
            $type_labels = array(
                'application/pdf' => '📄 PDF',
                'application/msword' => '📝 Word',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '📝 Word',
                'application/vnd.ms-excel' => '📊 Excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '📊 Excel',
                'video/mp4' => '🎥 Video MP4',
                'video/webm' => '🎥 Video WebM',
            );
            
            echo $type_labels[$mime] ?? '📎 File';
        }
    }
    
    /**
     * Format bytes to human readable
     */
    private function format_bytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
    
    /**
     * Enqueue WordPress media scripts
     */
    public function enqueue_media_scripts($hook) {
        // Only on our plugin pages
        if (strpos($hook, 'ols-') !== false) {
            // Enqueue WordPress media scripts
            wp_enqueue_media();
            
            // Add custom styles
            wp_add_inline_style('wp-admin', '
                .ols-file-upload-zone {
                    border: 2px dashed #ccc;
                    border-radius: 8px;
                    padding: 30px;
                    text-align: center;
                    background: #f9f9f9;
                    cursor: pointer;
                    transition: all 0.3s;
                }
                .ols-file-upload-zone:hover {
                    border-color: #007bff;
                    background: #f0f8ff;
                }
                .ols-file-upload-zone.dragover {
                    border-color: #28a745;
                    background: #d4edda;
                }
            ');
        }
    }
    /**
     * Show upload info on content page
     */
    public function upload_info_notice() {
        $screen = get_current_screen();
        if ($screen && strpos($screen->id, 'ols-content') !== false) {
            $max_upload = wp_max_upload_size();
            ?>
            <div class="notice notice-info">
                <p>
                    <strong>ℹ️ Thông tin upload:</strong> 
                    Kích thước file tối đa: <strong><?php echo size_format($max_upload); ?></strong>
                    | Loại file hỗ trợ: PDF, Word, Excel, PowerPoint, Video (MP4, WebM)
                </p>
            </div>
            <?php
        }
    }
}

// Initialize
new OLS_Media_Upload();