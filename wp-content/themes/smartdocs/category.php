<?php
/**
 * The template for displaying Category pages
 * Path: /wp-content/themes/smartdocs/category.php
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
        <h2><?php printf( __( 'Category: %s', 'textdomain' ), single_cat_title( '', false ) ); ?></h2>
        <p>
            <a href="<?php echo home_url(); ?>"><?php _e('Home', 'textdomain'); ?></a> 
            <i class="ph ph-caret-right"></i> 
            <?php _e('Category', 'textdomain'); ?> 
            <i class="ph ph-caret-right"></i> 
            <?php single_cat_title(); ?>
        </p>
      </div>
    </div>
  </div>
</section>

<section class="blog section-padding">
  <div class="container">
    <div class="row g-4">

      <?php
      if (have_posts()) :
        $delay = 0.2;
        while (have_posts()) : the_post();
          $categories = get_the_category();
          $cat_name = !empty($categories) ? esc_html($categories[0]->name) : 'Uncategorized';
          $cat_link = !empty($categories) ? get_category_link($categories[0]->term_id) : '#';
          ?>
          <div class="col-lg-4 col-md-6 col-12 wow fadeInUp" data-wow-delay="<?php echo $delay; ?>s">
            <div class="blog-item">
              <div class="blog-image">
                <a href="<?php the_permalink(); ?>">
                  <?php if (has_post_thumbnail()) : ?>
                    <?php the_post_thumbnail('large', ['alt' => get_the_title()]); ?>
                  <?php else : ?>
                    <img src="<?php echo get_template_directory_uri(); ?>/assets/img/blog/1.jpg" alt="<?php the_title(); ?>">
                  <?php endif; ?>
                </a>
              </div>
              <div class="blog-content">
                <div class="bmeta">
                  <span class="meta_cat"><a href="<?php echo esc_url($cat_link); ?>"><?php echo $cat_name; ?></a></span>
                  <span><i class="ph ph-clock"></i> <?php echo get_the_date('d M, Y'); ?></span>
                </div>

                <h4 class="btitle"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h4>
                <p class="excerpt"><?php echo wp_trim_words(get_the_excerpt(), 15, '...'); ?></p>
                <a href="<?php the_permalink(); ?>" class="blog_btn"><i class="ph ph-arrow-right"></i></a>
              </div>
            </div>
          </div>
          <?php
          $delay += 0.1;
          if ($delay > 0.5) $delay = 0.2;
        endwhile;
        ?>

        <div class="col-12 text-center wow fadeInUp">
          <div class="post_pagination">
            <ul>
              <?php
              echo paginate_links(array(
                'prev_text' => '<i class="ph ph-arrow-left"></i>',
                'next_text' => '<i class="ph ph-arrow-right"></i>',
                'type'      => 'list',
                'end_size'  => 1,
                'mid_size'  => 2
              ));
              ?>
            </ul>
          </div>
        </div>

      <?php else : ?>
        <div class="col-12 text-center">
          <p><?php _e('Không tìm thấy bài viết nào trong chuyên mục này.', 'textdomain'); ?></p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</section>

<?php get_footer(); ?>