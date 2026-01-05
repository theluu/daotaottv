<?php
/*
Template Name: Danh Sách Khoá Học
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
        <h2>Đăng ký</h2>
        <p><a href="/">Home</a> <i class="ph ph-caret-right"></i> Đăng ký</p>
      </div>
    </div>
  </div>
</section>

<?php echo do_shortcode('[ols_register]'); ?>

<?php get_footer(); ?>