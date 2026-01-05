<?php
/**
 * File: templates/document-viewer.php
 * Document viewer template (PDF/Word)
 */

if (!defined('ABSPATH')) exit;

$user_balance = OLS_Wallet::get_balance($user_id);
$file_extension = pathinfo($content->file_url, PATHINFO_EXTENSION);
$is_pdf = strtolower($file_extension) === 'pdf';
?>

<div class="ols-document-container" data-content-id="<?php echo $content->id; ?>">
    <div class="ols-document-header">
        <h3><?php echo esc_html($content->title); ?></h3>
        <div class="ols-document-info">
            <span class="ols-doc-type"><?php echo strtoupper($file_extension); ?></span>
            <span class="ols-doc-price"><?php echo OLS_Wallet::format_currency($content->price); ?></span>
        </div>
    </div>
    
    <?php if (!$has_access): ?>
        <!-- Preview mode -->
        <div class="ols-preview-notice">
            <i class="dashicons dashicons-visibility"></i>
            <p>Bạn đang xem ở chế độ preview (trang đầu tiên). Mua để xem toàn bộ và tải xuống.</p>
        </div>
        
        <div class="ols-document-viewer">
            <?php if ($is_pdf): ?>
                <!-- PDF Preview - Chỉ hiển thị trang đầu -->
                <iframe src="<?php echo esc_url($content->file_url); ?>#page=1&view=FitH&toolbar=0&navpanes=0" 
                        class="ols-pdf-frame"
                        frameborder="0">
                </iframe>
                
                <div class="ols-preview-overlay">
                    <div class="ols-preview-message">
                        <i class="dashicons dashicons-lock"></i>
                        <h4>Preview giới hạn</h4>
                        <p>Chỉ hiển thị trang đầu tiên</p>
                    </div>
                </div>
            <?php else: ?>
                <!-- Word/Other documents preview -->
                <div class="ols-doc-preview">
                    <div class="ols-doc-icon">
                        <i class="dashicons dashicons-media-document"></i>
                    </div>
                    <p>Tài liệu: <strong><?php echo esc_html($content->title); ?></strong></p>
                    <p>Định dạng: <?php echo strtoupper($file_extension); ?></p>
                    <p class="ols-preview-note">
                        <i class="dashicons dashicons-info"></i>
                        Mua tài liệu để xem và tải xuống
                    </p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="ols-purchase-section">
            <div class="ols-user-balance">
                <span>Số dư ví của bạn:</span>
                <strong class="ols-balance-display"><?php echo OLS_Wallet::format_currency($user_balance); ?></strong>
            </div>
            
            <?php if ($user_balance >= $content->price): ?>
                <button class="ols-btn ols-btn-primary ols-purchase-btn" 
                        data-content-id="<?php echo $content->id; ?>"
                        data-price="<?php echo $content->price; ?>">
                    <i class="dashicons dashicons-cart"></i>
                    Mua ngay với <?php echo OLS_Wallet::format_currency($content->price); ?>
                </button>
                <p class="ols-purchase-note">
                    Sau khi mua, bạn có thể xem toàn bộ tài liệu và tải xuống
                </p>
            <?php else: ?>
                <div class="ols-alert ols-alert-danger">
                    <i class="dashicons dashicons-warning"></i>
                    Số dư không đủ. Vui lòng nạp thêm tiền vào ví.
                </div>
                <a href="<?php echo home_url('/vi-cua-toi'); ?>" class="ols-btn ols-btn-secondary">
                    Nạp tiền vào ví
                </a>
            <?php endif; ?>
        </div>
        
    <?php else: ?>
        <!-- Full access mode -->
        <div class="ols-access-notice ols-access-granted">
            <i class="dashicons dashicons-yes-alt"></i>
            <p>Bạn có quyền truy cập đầy đủ tài liệu này</p>
        </div>
        
        <div class="ols-document-viewer ols-full-access">
            <?php if ($is_pdf): ?>
                <iframe src="<?php echo esc_url($content->file_url); ?>" 
                        class="ols-pdf-frame-full"
                        frameborder="0">
                </iframe>
            <?php else: ?>
                <!-- Google Docs Viewer for Word/Excel/PowerPoint -->
                <iframe src="https://docs.google.com/viewer?url=<?php echo urlencode($content->file_url); ?>&embedded=true" 
                        class="ols-doc-frame"
                        frameborder="0">
                </iframe>
            <?php endif; ?>
        </div>
        
        <div class="ols-document-actions">
            <a href="<?php echo esc_url($content->file_url); ?>" 
               class="ols-btn ols-btn-primary" 
               download
               target="_blank">
                <i class="dashicons dashicons-download"></i>
                Tải xuống tài liệu
            </a>
            
            <a href="<?php echo esc_url($content->file_url); ?>" 
               class="ols-btn ols-btn-secondary" 
               target="_blank">
                <i class="dashicons dashicons-external"></i>
                Mở trong tab mới
            </a>
        </div>
    <?php endif; ?>
</div>

<style>
.ols-document-container {
    max-width: 1000px;
    margin: 20px auto;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
}

.ols-document-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ols-document-header h3 {
    margin: 0;
    font-size: 20px;
    flex: 1;
}

.ols-document-info {
    display: flex;
    gap: 15px;
    align-items: center;
}

.ols-doc-type {
    background: #6c757d;
    color: white;
    padding: 5px 12px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}

.ols-doc-price {
    font-weight: bold;
    color: #d63031;
    font-size: 18px;
}

.ols-document-viewer {
    position: relative;
    min-height: 600px;
    background: #f8f9fa;
}

.ols-pdf-frame,
.ols-pdf-frame-full,
.ols-doc-frame {
    width: 100%;
    height: 600px;
}

.ols-preview-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 50%;
    background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.9));
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding-bottom: 50px;
}

.ols-preview-message {
    text-align: center;
    color: white;
}

.ols-preview-message i {
    font-size: 48px;
    color: #ffc107;
}

.ols-preview-message h4 {
    margin: 10px 0;
    font-size: 24px;
}

.ols-doc-preview {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 400px;
    padding: 40px;
    text-align: center;
}

.ols-doc-icon i {
    font-size: 120px;
    color: #6c757d;
}

.ols-preview-note {
    background: #fff3cd;
    padding: 15px;
    border-radius: 5px;
    margin-top: 20px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.ols-document-actions {
    padding: 20px;
    display: flex;
    gap: 15px;
    justify-content: center;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
}

.ols-purchase-note {
    text-align: center;
    color: #666;
    font-size: 14px;
    margin-top: 10px;
}
</style>