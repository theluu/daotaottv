<?php
/*
 * Template cho trang 404 (Not Found)
 */
header("HTTP/1.1 404 Not Found");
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
        <h2>404 - Trang Không Tồn Tại</h2>
        <p><a href="/">Home</a> <i class="ph ph-caret-right"></i> 404</p>
      </div>
    </div>
  </div>
</section>

<!-- Start page_not_found -->
<section class="page_not_found section-padding">
  <div class="container">
    <div class="row">
      <div class="col-xl-7 mx-auto text-center wow fadeIn">	
        <h2>Page not found: /error</h2>
        <p>Please try searching for some other page.</p>
        <a href="/" class="blue_btn round_btn py40"><i class="fa-solid fa-house"></i> Back To Home</a>
      </div><!-- End Col -->			
    </div>
  </div>
</section>
<!-- End page_not_found -->

<?php get_footer(); ?>