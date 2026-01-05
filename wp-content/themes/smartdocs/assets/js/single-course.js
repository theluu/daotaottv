/**
 * File: JavaScript cho Single Course Page - Fixed Scroll
 * Loại bỏ giật lag khi scroll
 */

jQuery(document).ready(function($) {
    
    // ✅ XÓA smooth scroll CSS để tránh conflict
    $('html').css('scroll-behavior', 'auto');
    
    // Cache selectors
    var isScrolling = false;
    var isAnimating = false;
    
    /**
     * Smooth scroll helper (dùng requestAnimationFrame thay vì jQuery animate)
     */
    function smoothScrollTo(target, offset, callback) {
        if (isScrolling) return;
        
        offset = offset || 100;
        var targetPos = target - offset;
        var startPos = window.pageYOffset || document.documentElement.scrollTop;
        var distance = targetPos - startPos;
        var duration = 600;
        var start = null;
        
        isScrolling = true;
        
        function animation(currentTime) {
            if (start === null) start = currentTime;
            var timeElapsed = currentTime - start;
            var run = ease(timeElapsed, startPos, distance, duration);
            
            window.scrollTo(0, run);
            
            if (timeElapsed < duration) {
                requestAnimationFrame(animation);
            } else {
                window.scrollTo(0, targetPos);
                isScrolling = false;
                if (callback) callback();
            }
        }
        
        // Easing function
        function ease(t, b, c, d) {
            t /= d / 2;
            if (t < 1) return c / 2 * t * t + b;
            t--;
            return -c / 2 * (t * (t - 2) - 1) + b;
        }
        
        requestAnimationFrame(animation);
    }
    
    /**
     * Load inline content khi click vào curriculum item
     */
    $(document).on('click', '.cd_curriculum ul li a', function(e) {
        e.preventDefault();
        
        if (isAnimating) return false;
        
        var $link = $(this);
        var $li = $link.closest('li');
        var contentId = $li.data('content-id');
        
        if (!contentId) {
            console.error('Content ID not found');
            return false;
        }
        
        // Tìm hoặc tạo content viewer container
        var $contentViewer = $('.ols-curriculum-content-viewer');
        
        if ($contentViewer.length === 0) {
            $('.cd_curriculum').after('<div class="ols-curriculum-content-viewer mt-4"></div>');
            $contentViewer = $('.ols-curriculum-content-viewer');
        }
        
        // Highlight active item
        $('.cd_curriculum ul li').removeClass('active');
        $li.addClass('active');
        
        // Show loading immediately
        $contentViewer.html('<div class="ols-content-loading"><div class="ols-loading-spinner"></div><p>Đang tải nội dung...</p></div>');
        $contentViewer.css('display', 'block');
        
        // ✅ Smooth scroll bằng requestAnimationFrame
        smoothScrollTo($contentViewer.offset().top, 100);
        
        // Load content via AJAX
        $.ajax({
            url: olsAjax.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ols_render_inline_content',
                content_id: contentId
            },
            success: function(response) {
                if (response.success) {
                    // Simple fade with CSS
                    $contentViewer.css('opacity', '0');
                    setTimeout(function() {
                        $contentViewer.html(response.data.html);
                        $contentViewer.css('opacity', '1');
                    }, 200);
                } else {
                    $contentViewer.html('<div class="alert alert-danger"><i class="ph ph-warning-circle"></i> ' + (response.data.message || 'Có lỗi xảy ra') + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                $contentViewer.html('<div class="alert alert-danger"><i class="ph ph-warning-circle"></i> Có lỗi xảy ra. Vui lòng thử lại.</div>');
            }
        });
        
        return false;
    });
    
    /**
     * Purchase content button
     */
    $(document).on('click', '.ols-purchase-content-btn', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        
        if ($btn.prop('disabled')) return false;
        
        var contentId = $btn.data('content-id');
        var price = $btn.data('price');
        var title = $btn.data('title') || 'nội dung này';
        
        if (!confirm('Bạn có chắc muốn mua "' + title + '" với giá ' + formatCurrency(price) + '?')) {
            return false;
        }
        
        $btn.prop('disabled', true);
        var originalHtml = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Đang xử lý...');
        
        $.ajax({
            url: olsAjax.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ols_purchase_content',
                nonce: olsAjax.nonce,
                content_id: contentId
            },
            success: function(response) {
                if (response.success) {
                    showNotification('✅ Mua thành công! Đang tải nội dung...', 'success');
                    setTimeout(function() {
                        reloadContentAfterPurchase(contentId);
                    }, 800);
                } else {
                    showNotification('❌ ' + (response.data.message || 'Có lỗi xảy ra'), 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr, status, error) {
                console.error('Purchase Error:', status, error);
                showNotification('❌ Có lỗi xảy ra. Vui lòng thử lại.', 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
        
        return false;
    });
    
    /**
     * Reload content after successful purchase
     */
    function reloadContentAfterPurchase(contentId) {
        var $contentViewer = $('.ols-curriculum-content-viewer');
        
        $contentViewer.html('<div class="ols-content-loading"><div class="ols-loading-spinner"></div><p>Đang tải nội dung đầy đủ...</p></div>');
        
        $.ajax({
            url: olsAjax.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ols_render_inline_content',
                content_id: contentId
            },
            success: function(response) {
                if (response.success) {
                    $contentViewer.css('opacity', '0');
                    setTimeout(function() {
                        $contentViewer.html(response.data.html);
                        $contentViewer.css('opacity', '1');
                    }, 200);
                    
                    // Update curriculum item
                    var $li = $('.cd_curriculum ul li[data-content-id="' + contentId + '"]');
                    if ($li.length) {
                        $li.addClass('purchased');
                        
                        if ($li.find('.badge').length === 0) {
                            $li.find('a').append(' <span class="badge bg-success ms-2">Đã mua</span>');
                        }
                        
                        $li.find('.cbtn').removeClass('cbtn-preview').addClass('cbtn-view').text('View');
                        $li.find('.text-primary.fw-bold').fadeOut(300, function() {
                            $(this).remove();
                        });
                    }
                }
            }
        });
    }
    
    /**
     * Buy to unlock link
     */
    $(document).on('click', '.ols-buy-to-unlock', function(e) {
        e.preventDefault();
        
        var $this = $(this);
        var contentId = $this.data('content-id') || $this.closest('.ols-inline-viewer').data('content-id');
        
        if (!contentId) {
            var $btn = $('.ols-purchase-content-btn').first();
            if ($btn.length) {
                $btn.trigger('click');
            }
            return false;
        }
        
        var $btn = $('.ols-purchase-content-btn[data-content-id="' + contentId + '"]');
        
        if ($btn.length) {
            smoothScrollTo($btn.offset().top, 200, function() {
                $btn.trigger('click');
            });
        }
        
        return false;
    });
    
    /**
     * Format currency helper
     */
    function formatCurrency(amount) {
        if (typeof amount === 'string') {
            amount = parseFloat(amount);
        }
        
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }
    
    /**
     * Show notification
     */
    function showNotification(message, type) {
        type = type || 'info';
        
        $('.ols-notification').each(function() {
            $(this).css('opacity', '0');
            var $this = $(this);
            setTimeout(function() { $this.remove(); }, 300);
        });
        
        var iconMap = {
            'success': 'ph-check-circle',
            'error': 'ph-x-circle',
            'warning': 'ph-warning',
            'info': 'ph-info'
        };
        
        var icon = iconMap[type] || iconMap['info'];
        
        var $notification = $('<div>', {
            class: 'ols-notification ols-notification-' + type,
            html: '<div class="ols-notification-inner"><i class="ph ' + icon + '"></i><span>' + message + '</span></div>'
        });
        
        $('body').append($notification);
        
        setTimeout(function() {
            $notification.css('opacity', '1').css('transform', 'translateX(0)');
        }, 10);
        
        setTimeout(function() {
            $notification.css('opacity', '0').css('transform', 'translateX(400px)');
            setTimeout(function() {
                $notification.remove();
            }, 300);
        }, 5000);
        
        $notification.on('click', function() {
            $(this).css('opacity', '0').css('transform', 'translateX(400px)');
            setTimeout(function() {
                $notification.remove();
            }, 300);
        });
    }
    
    /**
     * Auto load first content
     */
    if ($('.cd_curriculum.ols-auto-load-first').length) {
        var $firstItem = $('.cd_curriculum ul li[data-content-id]').first();
        
        if ($firstItem.length) {
            setTimeout(function() {
                $firstItem.find('a').trigger('click');
            }, 800);
        }
    }
    
    /**
     * ✅ Smooth scroll cho anchor links (dùng native smooth scroll)
     */
    $(document).on('click', 'a[href^="#"]', function(e) {
        var $this = $(this);
        
        // Skip bootstrap toggles
        if ($this.attr('data-bs-toggle')) return;
        
        var target = $this.attr('href');
        
        if (target !== '#' && $(target).length) {
            e.preventDefault();
            smoothScrollTo($(target).offset().top, 80);
        }
    });
    
    /**
     * Add loading state to videos
     */
    $(document).on('loadstart', 'video', function() {
        var $video = $(this);
        var $container = $video.closest('.video-container');
        
        if (!$container.find('.video-loading').length) {
            $container.append('<div class="video-loading"><div class="ols-loading-spinner"></div></div>');
        }
    });
    
    $(document).on('canplay', 'video', function() {
        var $loading = $(this).closest('.video-container').find('.video-loading');
        $loading.css('opacity', '0');
        setTimeout(function() {
            $loading.remove();
        }, 200);
    });
    
    /**
     * ✅ Add optimized CSS
     */
    if (!$('#ols-smooth-styles').length) {
        $('<style id="ols-smooth-styles">')
            .text(`
                /* ✅ LOẠI BỎ smooth scroll CSS để tránh conflict */
                html {
                    scroll-behavior: auto !important;
                }
                
                /* Notification styles */
                .ols-notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 999999;
                    min-width: 320px;
                    max-width: 500px;
                    opacity: 0;
                    transform: translateX(400px);
                    transition: opacity 0.3s ease, transform 0.3s ease;
                    pointer-events: all;
                    cursor: pointer;
                }
                
                .ols-notification-inner {
                    background: white;
                    padding: 16px 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    border-left: 4px solid #667eea;
                }
                
                .ols-notification-inner i {
                    font-size: 24px;
                    flex-shrink: 0;
                }
                
                .ols-notification-success .ols-notification-inner {
                    border-left-color: #28a745;
                }
                
                .ols-notification-success i {
                    color: #28a745;
                }
                
                .ols-notification-error .ols-notification-inner {
                    border-left-color: #dc3545;
                }
                
                .ols-notification-error i {
                    color: #dc3545;
                }
                
                .ols-notification-warning .ols-notification-inner {
                    border-left-color: #ffc107;
                }
                
                .ols-notification-warning i {
                    color: #ffc107;
                }
                
                /* Active curriculum item */
                .cd_curriculum ul li.active {
                    background: linear-gradient(90deg, #f0f4ff 0%, transparent 100%);
                    border-left: 3px solid #667eea;
                    transition: background 0.2s ease;
                }
                
                .cd_curriculum ul li.active a {
                    color: #667eea;
                    font-weight: 600;
                }
                
                .cd_curriculum ul li.purchased a {
                    color: #28a745;
                }
                
                .cd_curriculum ul li {
                    transition: background 0.15s ease;
                }
                
                .cd_curriculum ul li:hover {
                    background: #f8f9fa;
                }
                
                /* Loading spinner */
                .ols-loading-spinner {
                    display: inline-block;
                    width: 20px;
                    height: 20px;
                    border: 3px solid rgba(102, 126, 234, 0.3);
                    border-top-color: #667eea;
                    border-radius: 50%;
                    animation: ols-spin 0.8s linear infinite;
                }
                
                @keyframes ols-spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                
                /* Video loading overlay */
                .video-loading {
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0, 0, 0, 0.7);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10;
                    opacity: 1;
                    transition: opacity 0.2s ease;
                }
                
                .video-loading .ols-loading-spinner {
                    width: 40px;
                    height: 40px;
                    border-width: 4px;
                    border-color: rgba(255, 255, 255, 0.3);
                    border-top-color: white;
                }
                
                /* Content viewer transition */
                .ols-curriculum-content-viewer {
                    opacity: 1;
                    transition: opacity 0.2s ease;
                }
                
                /* Mobile optimization */
                @media (max-width: 768px) {
                    .ols-notification {
                        left: 10px;
                        right: 10px;
                        min-width: auto;
                        max-width: none;
                    }
                }
                
                /* ✅ Reduce motion for accessibility */
                @media (prefers-reduced-motion: reduce) {
                    * {
                        animation-duration: 0.01ms !important;
                        transition-duration: 0.01ms !important;
                    }
                }
            `)
            .appendTo('head');
    }
});