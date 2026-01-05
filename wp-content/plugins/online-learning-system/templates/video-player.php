<?php
/**
 * File: templates/video-player.php
 * Video player template
 */

if (!defined('ABSPATH')) exit;

$user_balance = OLS_Wallet::get_balance($user_id);
$preview_duration = intval($content->preview_duration);
?>

<div class="ols-video-container" data-content-id="<?php echo $content->id; ?>">
    <div class="ols-video-header">
        <h3><?php echo esc_html($content->title); ?></h3>
        <div class="ols-video-price">
            <span class="ols-price-label">Giá:</span>
            <span class="ols-price-amount"><?php echo OLS_Wallet::format_currency($content->price); ?></span>
        </div>
    </div>
    
    <?php if (!$has_access): ?>
        <!-- Preview mode -->
        <div class="ols-preview-notice">
            <i class="dashicons dashicons-visibility"></i>
            <p>Bạn đang xem ở chế độ preview (<?php echo $preview_duration; ?> giây đầu tiên)</p>
        </div>
        
        <div class="ols-video-player">
            <video id="ols-video-<?php echo $content->id; ?>" 
                   class="ols-video-element" 
                   controls 
                   controlsList="nodownload"
                   oncontextmenu="return false;">
                <source src="<?php echo esc_url($content->video_url); ?>" type="video/mp4">
                Trình duyệt của bạn không hỗ trợ video.
            </video>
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
        
        <script>
        jQuery(document).ready(function($) {
            var video = document.getElementById('ols-video-<?php echo $content->id; ?>');
            var previewDuration = <?php echo $preview_duration; ?>;
            
            video.addEventListener('timeupdate', function() {
                if (this.currentTime >= previewDuration) {
                    this.currentTime = previewDuration;
                    this.pause();
                    
                    if (!this.dataset.showedAlert) {
                        alert('Thời gian preview đã hết. Vui lòng mua khóa học để xem toàn bộ nội dung.');
                        this.dataset.showedAlert = 'true';
                    }
                }
            });
        });
        </script>
        
    <?php else: ?>
        <!-- Full access mode -->
        <div class="ols-access-notice ols-access-granted">
            <i class="dashicons dashicons-yes-alt"></i>
            <p>Bạn có quyền truy cập đầy đủ nội dung này</p>
        </div>
        
        <div class="ols-video-player">
            <video id="ols-video-<?php echo $content->id; ?>" 
                   class="ols-video-element" 
                   controls>
                <source src="<?php echo esc_url($content->video_url); ?>" type="video/mp4">
                Trình duyệt của bạn không hỗ trợ video.
            </video>
        </div>
        
        <div class="ols-video-controls">
            <button class="ols-btn ols-btn-secondary" onclick="this.previousElementSibling.querySelector('video').currentTime = 0">
                <i class="dashicons dashicons-controls-skipback"></i> Xem lại từ đầu
            </button>
        </div>
    <?php endif; ?>
</div>

<style>
.ols-video-container {
    max-width: 800px;
    margin: 20px auto;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
}

.ols-video-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ols-video-header h3 {
    margin: 0;
    font-size: 20px;
}

.ols-video-price {
    background: #f0f0f0;
    padding: 8px 15px;
    border-radius: 5px;
}

.ols-price-amount {
    font-weight: bold;
    color: #d63031;
    font-size: 18px;
}

.ols-video-player {
    background: #000;
}

.ols-video-element {
    width: 100%;
    height: auto;
}

.ols-preview-notice,
.ols-access-notice {
    padding: 15px 20px;
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    display: flex;
    align-items: center;
    gap: 10px;
}

.ols-access-granted {
    background: #d4edda;
    border-left-color: #28a745;
}

.ols-purchase-section {
    padding: 20px;
    background: #f8f9fa;
}

.ols-user-balance {
    margin-bottom: 15px;
    font-size: 16px;
}

.ols-balance-display {
    color: #28a745;
    font-size: 18px;
}

.ols-video-controls {
    padding: 15px 20px;
}
</style>