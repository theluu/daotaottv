/**
 * File: assets/js/script.js
 * Main JavaScript for Online Learning System
 */

(function($) {
    'use strict';
    
    /**
     * Purchase content functionality
     */
    function initPurchaseButtons() {
        $('.ols-purchase-btn').on('click', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var contentId = $btn.data('content-id');
            var price = $btn.data('price');
            
            // Confirm purchase
            if (!confirm('Bạn có chắc muốn mua nội dung này với giá ' + formatCurrency(price) + '?')) {
                return;
            }
            
            // Disable button and show loading
            $btn.prop('disabled', true);
            var originalText = $btn.html();
            $btn.html('<span class="ols-loading"></span> Đang xử lý...');
            
            // Send AJAX request
            $.ajax({
                url: olsAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'ols_purchase_content',
                    nonce: olsAjax.nonce,
                    content_id: contentId
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        showNotification('Mua thành công! Trang sẽ tự động tải lại...', 'success');
                        
                        // Update balance display
                        updateBalanceDisplay(response.data.new_balance);
                        
                        // Reload page after 2 seconds
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        // Show error message
                        showNotification(response.data.message || 'Có lỗi xảy ra', 'error');
                        
                        // Re-enable button
                        $btn.prop('disabled', false);
                        $btn.html(originalText);
                    }
                },
                error: function() {
                    showNotification('Có lỗi kết nối. Vui lòng thử lại.', 'error');
                    $btn.prop('disabled', false);
                    $btn.html(originalText);
                }
            });
        });
    }
    
    /**
     * Check user access to content
     */
    function checkContentAccess(contentId, callback) {
        $.ajax({
            url: olsAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ols_check_access',
                nonce: olsAjax.nonce,
                content_id: contentId
            },
            success: function(response) {
                if (response.success && callback) {
                    callback(response.data.has_access);
                }
            }
        });
    }
    
    /**
     * Get current user balance
     */
    function getUserBalance(callback) {
        $.ajax({
            url: olsAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'ols_get_balance',
                nonce: olsAjax.nonce
            },
            success: function(response) {
                if (response.success && callback) {
                    callback(response.data.balance);
                }
            }
        });
    }
    
    /**
     * Update balance display
     */
    function updateBalanceDisplay(balance) {
        $('.ols-balance-amount, .ols-balance-display').text(formatCurrency(balance));
    }
    
    /**
     * Format currency
     */
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND',
            minimumFractionDigits: 0
        }).format(amount);
    }
    
    /**
     * Show notification
     */
    function showNotification(message, type) {
        type = type || 'info';
        
        // Remove existing notifications
        $('.ols-notification').remove();
        
        // Create notification element
        var $notification = $('<div>', {
            class: 'ols-notification ols-notification-' + type,
            html: '<div class="ols-notification-content">' +
                  '<span class="ols-notification-icon"></span>' +
                  '<span class="ols-notification-message">' + message + '</span>' +
                  '<button class="ols-notification-close">&times;</button>' +
                  '</div>'
        });
        
        // Add to page
        $('body').append($notification);
        
        // Show with animation
        setTimeout(function() {
            $notification.addClass('show');
        }, 10);
        
        // Auto hide after 5 seconds
        setTimeout(function() {
            hideNotification($notification);
        }, 5000);
        
        // Close button
        $notification.find('.ols-notification-close').on('click', function() {
            hideNotification($notification);
        });
    }
    
    /**
     * Hide notification
     */
    function hideNotification($notification) {
        $notification.removeClass('show');
        setTimeout(function() {
            $notification.remove();
        }, 300);
    }
    
    /**
     * Video player controls
     */
    function initVideoPlayer() {
        $('.ols-video-element').each(function() {
            var video = this;
            var $container = $(video).closest('.ols-video-container');
            var hasAccess = $container.find('.ols-access-granted').length > 0;
            
            if (!hasAccess) {
                // Disable right-click
                $(video).on('contextmenu', function(e) {
                    e.preventDefault();
                    return false;
                });
                
                // Disable download
                video.controlsList = 'nodownload';
                
                // Disable keyboard shortcuts for seeking
                $(video).on('keydown', function(e) {
                    // Prevent arrow keys and other seek shortcuts
                    if ([37, 38, 39, 40].indexOf(e.keyCode) > -1) {
                        e.preventDefault();
                    }
                });
            }
        });
    }
    
    /**
     * Document viewer controls
     */
    function initDocumentViewer() {
        // Disable right-click on document viewers in preview mode
        $('.ols-document-viewer:not(.ols-full-access)').on('contextmenu', function(e) {
            e.preventDefault();
            showNotification('Vui lòng mua tài liệu để tải xuống', 'warning');
            return false;
        });
    }
    
    /**
     * Auto-refresh balance
     */
    function autoRefreshBalance() {
        if ($('.ols-balance-display').length > 0) {
            setInterval(function() {
                getUserBalance(function(balance) {
                    updateBalanceDisplay(balance);
                });
            }, 30000); // Refresh every 30 seconds
        }
    }
    
    /**
     * Initialize tooltips
     */
    function initTooltips() {
        // Add tooltip functionality if needed
        $('[data-tooltip]').each(function() {
            $(this).attr('title', $(this).data('tooltip'));
        });
    }
    
    /**
     * Copy shortcode to clipboard
     */
    function initShortcodeCopy() {
        $('.ols-shortcode-copy').on('click', function() {
            var $input = $(this).siblings('input');
            $input.select();
            document.execCommand('copy');
            showNotification('Đã copy shortcode!', 'success');
        });
    }
    
    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        initPurchaseButtons();
        initVideoPlayer();
        initDocumentViewer();
        initTooltips();
        initShortcodeCopy();
        autoRefreshBalance();
        
        // Add notification styles if not exists
        if (!$('#ols-notification-styles').length) {
            $('<style id="ols-notification-styles">')
                .text(`
                    .ols-notification {
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        z-index: 999999;
                        min-width: 300px;
                        max-width: 500px;
                        opacity: 0;
                        transform: translateX(400px);
                        transition: all 0.3s ease;
                    }
                    
                    .ols-notification.show {
                        opacity: 1;
                        transform: translateX(0);
                    }
                    
                    .ols-notification-content {
                        background: white;
                        padding: 15px 20px;
                        border-radius: 8px;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        border-left: 4px solid #007bff;
                    }
                    
                    .ols-notification-success .ols-notification-content {
                        border-left-color: #28a745;
                    }
                    
                    .ols-notification-error .ols-notification-content {
                        border-left-color: #dc3545;
                    }
                    
                    .ols-notification-warning .ols-notification-content {
                        border-left-color: #ffc107;
                    }
                    
                    .ols-notification-icon::before {
                        content: "ℹ️";
                        font-size: 20px;
                    }
                    
                    .ols-notification-success .ols-notification-icon::before {
                        content: "✅";
                    }
                    
                    .ols-notification-error .ols-notification-icon::before {
                        content: "❌";
                    }
                    
                    .ols-notification-warning .ols-notification-icon::before {
                        content: "⚠️";
                    }
                    
                    .ols-notification-message {
                        flex: 1;
                        font-size: 14px;
                        color: #333;
                    }
                    
                    .ols-notification-close {
                        background: none;
                        border: none;
                        font-size: 24px;
                        color: #999;
                        cursor: pointer;
                        padding: 0;
                        width: 24px;
                        height: 24px;
                        line-height: 1;
                    }
                    
                    .ols-notification-close:hover {
                        color: #333;
                    }
                    
                    @media (max-width: 768px) {
                        .ols-notification {
                            left: 10px;
                            right: 10px;
                            min-width: auto;
                        }
                    }
                `)
                .appendTo('head');
        }
    });
    
    // Export functions for external use
    window.OLS = {
        checkAccess: checkContentAccess,
        getBalance: getUserBalance,
        updateBalance: updateBalanceDisplay,
        showNotification: showNotification,
        formatCurrency: formatCurrency
    };
    
})(jQuery);