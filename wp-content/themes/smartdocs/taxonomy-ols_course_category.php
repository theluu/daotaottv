<?php
/**
 * Template cho trang danh mục khóa học (Python, v.v.)
 */
get_header(); ?>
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
<section class="main_banner" style="background-image: url(<?php echo get_template_directory_uri(); ?>/assets/images/bg/banner-bg.jpg);">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <h2><?php single_term_title(); ?></h2>
        <p>
            <a href="<?php echo home_url(); ?>">Home</a> 
            <i class="ph ph-caret-right"></i> 
            <span>Courses</span>
        </p>
      </div>
    </div>
  </div>
</section>

<?php echo do_shortcode('[ols_courses]'); ?>

<?php get_footer(); ?>