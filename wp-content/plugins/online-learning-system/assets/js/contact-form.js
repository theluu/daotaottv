jQuery(document).ready(function($) {
    const contactForm = $('#contact-form');
    const formMessage = $('.form-message');
    
    if (contactForm.length && typeof olsContactAjax !== 'undefined') {
        
        contactForm.on('submit', function(e) {
            e.preventDefault();
            
            // Disable submit button
            const submitBtn = contactForm.find('button[type="submit"]');
            const originalText = submitBtn.html();
            submitBtn.prop('disabled', true).html('<i class="ph ph-circle-notch spinning"></i> Đang gửi...');
            
            // Clear previous messages
            formMessage.removeClass('alert-success alert-danger').html('');
            
            // Get form data
            const formData = {
                action: 'ols_submit_contact',
                nonce: olsContactAjax.nonce,
                name: contactForm.find('input[name="name"]').val(),
                email: contactForm.find('input[name="email"]').val(),
                subject: contactForm.find('input[name="subject"]').val(),
                message: contactForm.find('textarea[name="message"]').val()
            };
            
            // If reCAPTCHA is enabled
            if (typeof grecaptcha !== 'undefined' && olsContactAjax.recaptcha_site_key) {
                grecaptcha.ready(function() {
                    grecaptcha.execute(olsContactAjax.recaptcha_site_key, {action: 'contact_form'})
                        .then(function(token) {
                            formData.recaptcha_token = token;
                            submitContactForm(formData, submitBtn, originalText);
                        })
                        .catch(function(error) {
                            console.error('reCAPTCHA error:', error);
                            submitContactForm(formData, submitBtn, originalText);
                        });
                });
            } else {
                submitContactForm(formData, submitBtn, originalText);
            }
        });
        
        function submitContactForm(formData, submitBtn, originalText) {
            $.ajax({
                url: olsContactAjax.ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        formMessage
                            .addClass('alert alert-success')
                            .html('<i class="ph ph-check-circle"></i> ' + response.data.message);
                        
                        // Reset form
                        contactForm[0].reset();
                        
                        // Scroll to message
                        $('html, body').animate({
                            scrollTop: formMessage.offset().top - 100
                        }, 500);
                    } else {
                        formMessage
                            .addClass('alert alert-danger')
                            .html('<i class="ph ph-warning-circle"></i> ' + response.data.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    formMessage
                        .addClass('alert alert-danger')
                        .html('<i class="ph ph-warning-circle"></i> Có lỗi xảy ra. Vui lòng thử lại sau.');
                },
                complete: function() {
                    // Re-enable submit button
                    submitBtn.prop('disabled', false).html(originalText);
                }
            });
        }
    }
});

// Add spinning animation for loading icon
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .spinning {
        animation: spin 1s linear infinite;
        display: inline-block;
    }
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 4px;
    }
    .alert-success {
        color: #155724;
        background-color: #d4edda;
        border-color: #c3e6cb;
    }
    .alert-danger {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }
    .alert i {
        margin-right: 5px;
    }
`;
document.head.appendChild(style);