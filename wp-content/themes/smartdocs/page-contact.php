<?php
/*
Template Name: Liên Hệ Với Chúng Tôi
*/
get_header(); ?>

<div id="popup_searchbox" class="popup_searchbox_wrapper">
  <div class="searchbox_drawer position-relative">
    <a href="courses.html#" class="popup_close"><i class="bx bx-x"></i></a>				
    <div class="popup_searchform text-center">
      <div class="col-lg-7 mx-auto">
        <form action="courses.html#" class="position-relative" method="get">
          <input type="text" placeholder="What are you looking For?">
          <button type="submit"><i class="ph ph-magnifying-glass"></i> Search</button>
        </form>
      </div>									
    </div>									
  </div>
</div>
<section class="main_banner" style="background-image: url(/wp-content/themes/smartdocs/assets/images/bg/banner-bg.jpg);">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <h2>Liên Hệ</h2>
        <p><a href="/">Home</a> <i class="ph ph-caret-right"></i> Liên hệ</p>
      </div>
    </div>
  </div>
</section>
<!-- Start Contact Us -->
<section class="contact-us section-padding">
  <div class="container">
    <div class="row">
      <div class="col-xl-5 wow fadeInUp">
        <div class="section-title text-start">
          <h2>We're always excited to 
          hear <br>from you!</h2>
          <img src="<?php echo get_template_directory_uri(); ?>/assets/img/shapes/title.svg" alt="">
        </div>

        <div class="contact-info">
          <div class="contact-item">
            <div class="cont_icon">
              <i class="ph ph-map-pin"></i>
            </div>
            
            <div class="cont_content">
              <h4>Address</h4>
              <p>
                Studio 89D, Riley Ford, North Michael Harber <br> 
                District, CFTE A65
              </p>
            </div>
          </div>		
          
          <div class="contact-item">
            <div class="cont_icon">
              <i class="ph ph-envelope-simple"></i>
            </div>
            
            <div class="cont_content">
              <h4>Email Address </h4>
              <p>
                <a href="mailto:support@example.com">Support@example.com</a><br>
                <a href="mailto:info@example.com">Info@example.com</a>	
              </p>
            </div>
          </div>	

          <div class="contact-item">
            <div class="cont_icon">
              <i class="ph ph-phone-call"></i>
            </div>
            
            <div class="cont_content">
              <h4>Phone Number</h4>
              <p>
                <a href="tel:+9902145698745">+9902145698745</a><br>
                <a href="tel:+9902148746845">+9902148746845</a>	
              </p>
            </div>
          </div>
        </div>
      </div><!-- End Col -->	

      <div class="col-xl-7">
        <div class="contact-form">
          <div class="cf_title wow fadeInUp">
            <h4>Get in Touch</h4>
            <p>
              Fell free to contact with us, we don't span your email
            </p>
          </div>
          
          <form id="contact-form" class="wow fadeInUp">
            <div class="row g-4">
              <div class="col-md-6">
                <input type="text" name="name" placeholder="Full Name*" required>
              </div>
              
              <div class="col-md-6">
                <input type="email" name="email" placeholder="Email Address*" required>
              </div>

              <div class="col-md-12">
                <input type="text" name="subject" placeholder="Subject *" required>
              </div>

              <div class="col-12">
                <textarea placeholder="Your Message*" name="message" required></textarea>
              </div>				
            </div>
            <button type="submit" class="fbtn"> Send Message <i class="ph ph-arrow-right"></i></button>
          </form>
          <p class="form-message mt-4 text-start"></p>
        </div>
      </div><!-- End Col -->
    </div>
  </div>
</section>
<!-- End Contact -->

<!-- Start Google Map -->
<div class="google-map wow fadeInUp">
  <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d56332585.7385889!2d-165.03701744999995!3d30.485160200000006!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x876b83ef1307fa1f%3A0x322f09166dd3d8e0!2sGraduate%20School%20USA!5e0!3m2!1sen!2sbd!4v1739359335347!5m2!1sen!2sbd" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>			
</div>
<!-- End Google Map -->

<?php
// Load reCAPTCHA script if configured
$recaptcha_site_key = get_option('ols_recaptcha_site_key');
if (!empty($recaptcha_site_key)) {
    wp_enqueue_script('google-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . $recaptcha_site_key, array(), null, true);
}

// Enqueue contact form JS
wp_enqueue_script('ols-contact-form', OLS_PLUGIN_URL . 'assets/js/contact-form.js', array('jquery'), OLS_VERSION, true);
wp_localize_script('ols-contact-form', 'olsContactAjax', array(
    'ajaxurl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('ols_contact_nonce'),
    'recaptcha_site_key' => $recaptcha_site_key
));
?>

<?php get_footer(); ?>