<?php
/*
Template Name: Đăng Nhập
*/

// Nếu đã đăng nhập, chuyển hướng về trang chủ
if (is_user_logged_in()) {
    wp_redirect(home_url());
    exit;
}

get_header(); 
?>

<!-- Start Popup Search Box -->
<div id="popup_searchbox" class="popup_searchbox_wrapper">
  <div class="searchbox_drawer position-relative">
    <a href="#" class="popup_close"><i class="bx bx-x"></i></a>				
    <div class="popup_searchform text-center">
      <div class="col-lg-7 mx-auto">
        <form action="<?php echo home_url('/danh-sach-khoa-hoc/'); ?>" class="position-relative" method="get">
          <input name="ols_search" type="text" placeholder="Tìm khoá học" value="<?php echo isset($_GET['ols_search']) ? esc_attr($_GET['ols_search']) : ''; ?>">
          <button type="submit"><i class="ph ph-magnifying-glass"></i> Tìm kiếm</button>
        </form>
      </div>									
    </div>									
  </div>
</div>			
<!-- End Popup Search Box -->

<section class="main_banner" style="background-image: url(/wp-content/themes/smartdocs/assets/images/bg/banner-bg.jpg);">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <h2>Đăng Nhập</h2>
        <p><a href="<?php echo home_url('/'); ?>">Home</a> <i class="ph ph-caret-right"></i> Đăng Nhập</p>
      </div>
    </div>
  </div>
</section>

<section class="login_register section-padding">
  <div class="container">
    <div class="row">
      <div class="col-xl-6 mx-auto wow fadeIn">
        <div class="login">
          <h4 class="login_register_title">Bạn đã là thành viên? Đăng nhập</h4>

          <!-- Khu vực thông báo lỗi/thành công -->
          <div id="login-message"></div>

          <!-- Form đăng nhập -->
          <form id="custom-login-form" method="post">
            
            <!-- Username/Email -->
            <div class="form-group mb-4">
              <label for="user_login">
                <?php _e('Tên người dùng hoặc Email'); ?>
                <span class="text-danger">*</span>
              </label>
              <input 
                type="text" 
                name="log" 
                id="user_login" 
                class="form-control" 
                value="" 
                required 
                placeholder="Tên người dùng hoặc Email"
                autocomplete="username"
              >
            </div>

            <!-- Password -->
            <div class="form-group mb-4">
              <label for="user_pass">
                <?php _e('Password'); ?>
                <span class="text-danger">*</span>
              </label>
              <input 
                type="password" 
                name="pwd" 
                id="user_pass" 
                class="form-control" 
                required 
                placeholder="Enter Password"
                autocomplete="current-password"
              >
            </div>

            <!-- reCAPTCHA token (hidden) -->
            <input type="hidden" name="recaptcha_token" id="recaptcha_token" value="">
            
            <!-- WordPress security nonce -->
            <?php wp_nonce_field('ajax_login_nonce', 'security'); ?>

            <!-- Submit button -->
            <div class="form-group">
              <button type="submit" id="login-submit" class="blue_btn round_btn w-100">
                <?php _e('Đăng Nhập'); ?> <i class="ph ph-arrow-right"></i>
              </button>
            </div>
          </form>

          <!-- Links phụ -->
          <div class="text-center mt-4">
            <p>
              Chưa có tài khoản?
              <a href="<?php echo esc_url(home_url('/dang-ky')); ?>">Đăng ký ngay</a>
            </p>
            <p>
              <a href="<?php echo wp_lostpassword_url(); ?>">Quên mật khẩu?</a>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
// Load reCAPTCHA nếu có
$site_key = get_option('ols_recaptcha_site_key');
if ($site_key) :
?>
<script src="https://www.google.com/recaptcha/api.js?render=<?php echo esc_attr($site_key); ?>"></script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('custom-login-form');
    const messageDiv = document.getElementById('login-message');
    const submitBtn = document.getElementById('login-submit');
    const originalBtnText = submitBtn.innerHTML;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Disable button và hiện loading
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang đăng nhập...';
        
        // Xóa thông báo cũ
        messageDiv.innerHTML = '';

        <?php if ($site_key) : ?>
        // Nếu có reCAPTCHA, verify trước
        grecaptcha.ready(function() {
            grecaptcha.execute('<?php echo esc_js($site_key); ?>', {action: 'login'})
                .then(function(token) {
                    document.getElementById('recaptcha_token').value = token;
                    submitLogin();
                })
                .catch(function(error) {
                    console.error('reCAPTCHA error:', error);
                    submitLogin(); // Vẫn cho login nếu reCAPTCHA lỗi
                });
        });
        <?php else : ?>
        submitLogin();
        <?php endif; ?>

        function submitLogin() {
            const formData = new FormData(form);
            formData.append('action', 'custom_ajax_login');

            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Đăng nhập thành công
                    messageDiv.innerHTML = `
                        <div class="alert alert-success mb-4" role="alert">
                            <i class="ph ph-check-circle me-2"></i>
                            Đăng nhập thành công! Đang chuyển hướng...
                        </div>
                    `;
                    
                    // Chuyển hướng sau 1 giây
                    setTimeout(function() {
                        window.location.href = data.data.redirect || '<?php echo home_url(); ?>';
                    }, 1000);
                } else {
                    // Đăng nhập thất bại
                    messageDiv.innerHTML = `
                        <div class="alert alert-danger mb-4" role="alert">
                            <i class="ph ph-warning-circle me-2"></i>
                            ${data.data || 'Đăng nhập thất bại. Vui lòng kiểm tra lại thông tin.'}
                        </div>
                    `;
                    
                    // Reset button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                    
                    // Scroll to message
                    messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            })
            .catch(error => {
                console.error('Login error:', error);
                messageDiv.innerHTML = `
                    <div class="alert alert-danger mb-4" role="alert">
                        <i class="ph ph-warning-circle me-2"></i>
                        Lỗi kết nối. Vui lòng thử lại sau.
                    </div>
                `;
                
                // Reset button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            });
        }
    });
});
</script>

<?php get_footer(); ?>