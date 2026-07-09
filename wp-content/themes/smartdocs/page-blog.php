<?php
/*
Template Name: Danh Sách Blog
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

<section class="main_banner" style="background-image: url(/wp-content/themes/smartdocs/assets/images/bg/banner-bg.jpg);">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <h2><?php _e('Blog', 'textdomain'); ?></h2>
        <p><a href="<?php echo home_url(); ?>"><?php _e('Home', 'textdomain'); ?></a> <i class="ph ph-caret-right"></i> <?php _e('Blog', 'textdomain'); ?></p>
      </div>
    </div>
  </div>
</section>

<!-- Start Blog -->
<section class="blog section-padding">
  <div class="container">
    <div class="row g-4"> <!-- Sửa g4 → g-4 để đúng Bootstrap 5 -->

      <?php
      // Query các bài viết blog
      $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
      $args = array(
        'post_type'      => 'post',
        'posts_per_page' => 6, // 6 bài/trang như mẫu của bạn
        'paged'          => $paged,
        'post_status'    => 'publish'
      );
      $blog_query = new WP_Query($args);

      if ($blog_query->have_posts()) :
        $delay = 0.2;
        while ($blog_query->have_posts()) : $blog_query->the_post();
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
                <a href="<?php the_permalink(); ?>" class="blog_btn"><i class="ph ph-arrow-right"></i></a>
              </div>
            </div>
          </div><!-- End Col -->
          <?php
          $delay += 0.1; // Tăng delay cho hiệu ứng wow
          if ($delay > 0.5) $delay = 0.2; // Reset nếu cần
        endwhile;
        ?>

        <!-- Pagination -->
        <div class="col-12 text-center wow fadeInUp">
          <div class="post_pagination">
            <ul>
              <?php
              $big = 999999999; // Giá trị lớn để thay thế trong link
              echo paginate_links(array(
                'base'      => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
                'format'    => '?paged=%#%',
                'current'   => max(1, get_query_var('paged')),
                'total'     => $blog_query->max_num_pages,
                'prev_text' => '<i class="ph ph-arrow-left"></i>',
                'next_text' => '<i class="ph ph-arrow-right"></i>',
                'type'      => 'list',
                'end_size'  => 1,
                'mid_size'  => 2
              ));
              ?>
            </ul>
          </div>
        </div><!-- End Pagination -->

      <?php
      else : ?>
        <div class="col-12 text-center">
          <p><?php _e('Chưa có bài viết nào.', 'textdomain'); ?></p>
        </div>
      <?php endif;
      wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<!-- End Blog -->

<?php get_footer(); ?>