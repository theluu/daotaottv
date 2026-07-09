<?php
/*
Template Name: Danh Sách Khoá Học
*/
get_header(); ?>

<?php
$ols_search_term = '';
if (isset($_GET['ols_search'])) {
    $ols_search_term = sanitize_text_field(wp_unslash($_GET['ols_search']));
} elseif (isset($_GET['s_search'])) {
    $ols_search_term = sanitize_text_field(wp_unslash($_GET['s_search']));
}
?>

<!-- Start Popup Search Box -->
<div id="popup_searchbox" class="popup_searchbox_wrapper">
  <div class="searchbox_drawer position-relative">
    <a href="#" class="popup_close"><i class="bx bx-x"></i></a>				
    <div class="popup_searchform text-center">
      <div class="col-lg-7 mx-auto">
        <form action="<?php echo home_url('/danh-sach-khoa-hoc/'); ?>" class="position-relative" method="get">
          <input name="ols_search" type="text" placeholder="Tìm khoá học" value="<?php echo esc_attr($ols_search_term); ?>">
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
        <h2>
            <?php 
            if (!empty($ols_search_term)) {
                echo 'Kết quả tìm kiếm: "' . esc_html($ols_search_term) . '"';
            } else {
                echo 'Courses';
            }
            ?>
        </h2>
        <p>
            <a href="<?php echo home_url(); ?>">Home</a> 
            <i class="ph ph-caret-right"></i> 
            <?php echo !empty($ols_search_term) ? 'Search Results' : 'Courses'; ?>
        </p>
      </div>
    </div>
  </div>
</section>  

<?php echo do_shortcode('[ols_courses posts_per_page="12"]'); ?>

<?php get_footer(); ?>
