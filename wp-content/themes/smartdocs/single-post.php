<?php
/**
 * Single Post Template - Blog Details
 * File: single.php hoặc single-post.php
 */
get_header(); ?>

<?php while (have_posts()) : the_post(); ?>

<div id="popup_searchbox" class="popup_searchbox_wrapper">
  <div class="searchbox_drawer position-relative">
    <a href="#" class="popup_close"><i class="bx bx-x"></i></a>				
    <div class="popup_searchform text-center">
      <div class="col-lg-7 mx-auto">
        <form action="<?php echo home_url(); ?>" class="position-relative" method="get">
          <input type="text" name="s" placeholder="What are you looking For?" value="<?php echo get_search_query(); ?>">
          <button type="submit"><i class="ph ph-magnifying-glass"></i> Search</button>
        </form>
      </div>									
    </div>									
  </div>
</div>

<!-- Start Main Banner -->
<section class="main_banner" style="background-image: url(<?php echo get_template_directory_uri(); ?>/assets/images/bg/banner-bg.jpg);">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center">
                <h2><?php _e('Blog Details', 'textdomain'); ?></h2>
                <p>
                    <a href="<?php echo home_url(); ?>"><?php _e('Home', 'textdomain'); ?></a>
                    <i class="ph ph-caret-right"></i>
                    <?php _e('Blog Details', 'textdomain'); ?>
                </p>
            </div>
        </div>
    </div>
</section>
<!-- End Main Banner -->

<!-- START Blog Details -->
<section class="blog-details section-padding">			
    <div class="container">	
        <div class="row">
            <!-- Main Content -->
            <div class="col-xl-8 col-lg-8 col-md-12 col-12 wow fadeInUp">
                <div class="post-inner">

                    <!-- Featured Image -->
                    <div class="blog-image">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('large', ['alt' => get_the_title(), 'class' => 'img-fluid']); ?>
                        <?php else : ?>
                            <img src="<?php echo get_template_directory_uri(); ?>/assets/img/blog/full.jpg" alt="<?php the_title(); ?>" class="img-fluid">
                        <?php endif; ?>
                    </div>	

                    <!-- Entry Content -->
                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>

                    <!-- Post Navigation -->
                    <div class="post-nav pnavigation">
                        <?php
                        $prev_post = get_previous_post();
                        $next_post = get_next_post();
                        ?>
                        <?php if (!empty($prev_post)) : ?>
                            <a href="<?php echo get_permalink($prev_post->ID); ?>" class="prev-pro">
                                <?php _e('Previous Post', 'textdomain'); ?>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($next_post)) : ?>
                            <a href="<?php echo get_permalink($next_post->ID); ?>" class="next-pro">
                                <?php _e('Next Post', 'textdomain'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div><!-- End post-inner -->	

                <!-- Comments Section -->
                <?php if (comments_open() || get_comments_number()) : ?>
                    <div class="comments">
                        <h2 class="bdtitle">
                            <?php
                            $comments_number = get_comments_number();
                            if ($comments_number === 0) {
                                _e('No Comments', 'textdomain');
                            } elseif ($comments_number == 1) {
                                printf(__('Comment - %s', 'textdomain'), '1');
                            } else {
                                printf(__('Comments - %s', 'textdomain'), number_format_i18n($comments_number));
                            }
                            ?>
                        </h2>

                        <ul class="comment-list">
                            <?php
                            wp_list_comments(array(
                                'style'       => 'ul',
                                'callback'    => 'custom_blog_comment_callback',
                                'type'        => 'comment',
                                'avatar_size' => 70,
                            ));
                            ?>
                        </ul>

                        <!-- Comment Pagination nếu có nhiều trang -->
                        <?php if (get_comment_pages_count() > 1 && get_option('page_comments')) : ?>
                            <nav class="comment-navigation">
                                <div class="nav-previous"><?php previous_comments_link(__('← Older Comments', 'textdomain')); ?></div>
                                <div class="nav-next"><?php next_comments_link(__('Newer Comments →', 'textdomain')); ?></div>
                            </nav>
                        <?php endif; ?>

                        <!-- Comment Form -->
                        <div class="comment-form">
                            <h2 class="bdtitle"><?php _e('Comment', 'textdomain'); ?></h2>
                            <?php comment_form(array(
                                'title_reply'          => '',
                                'title_reply_to'       => __('Reply to %s', 'textdomain'),
                                'cancel_reply_link'    => __('Cancel Reply', 'textdomain'),
                                'label_submit'         => __('Comment', 'textdomain'),
                                'submit_button'        => '<input name="%1$s" type="submit" id="%2$s" class="%3$s" value="%4$s" />',
                                'comment_field'        => '
                                    <p>
                                        <label for="comment">' . __('Comment', 'textdomain') . '</label>
                                        <textarea id="comment" name="comment" class="form-control" rows="5" required></textarea>
                                    </p>',
                                'fields' => array(
                                    'author' => '
                                        <div class="d-flex name_email">
                                            <p>
                                                <label for="author">' . __('Write Full Name', 'textdomain') . '</label>
                                                <input id="author" name="author" type="text" class="form-control" required>
                                            </p>',
                                    'email'  => '
                                            <p>
                                                <label for="email">' . __('Email Address', 'textdomain') . '</label>
                                                <input id="email" name="email" type="email" class="form-control" required>
                                            </p>
                                        </div>',
                                    'url'    => '
                                        <p>
                                            <label for="url">' . __('Website', 'textdomain') . '</label>
                                            <input id="url" name="url" type="url" class="form-control">
                                        </p>',
                                ),
                                'comment_notes_before' => '',
                                'comment_notes_after'  => '',
                            )); ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div><!-- END Main Col -->	

            <!-- Sidebar -->
            <div class="col-xl-4 col-lg-4 col-12 sidebar-area">
                <!-- Search Widget -->
                <div class="widget search-widget wow fadeInUp">
                    <div class="search-form">
                        <form action="<?php echo home_url(); ?>" method="get">
                            <input type="text" name="s" class="search-control" placeholder="<?php _e('Search Query', 'textdomain'); ?>" value="<?php echo get_search_query(); ?>">
                            <button type="submit" class="search-btn">
                                <i class="ti-search"></i>
                            </button>
                        </form>					
                    </div>					
                </div>

                <!-- Category Widget -->
                <div class="widget category-widget wow fadeInUp">
                    <h3 class="widget-title"><?php _e('Category', 'textdomain'); ?></h3>
                    <ul>
                        <?php wp_list_categories(array('title_li' => '', 'show_count' => false)); ?>
                    </ul>
                </div>

                <!-- Popular Posts Widget -->
                <div class="widget popular-posts-widget wow fadeInUp">
                    <h3 class="widget-title"><?php _e('Popular Posts', 'textdomain'); ?></h3>
                    <ul>
                        <?php
                        $popular = new WP_Query(array(
                            'posts_per_page' => 3,
                            'meta_key'       => 'post_views_count',
                            'orderby'        => 'meta_value_num',
                            'order'          => 'DESC',
                            'ignore_sticky_posts' => true
                        ));
                        if (!$popular->have_posts()) {
                            $popular = new WP_Query(array('posts_per_page' => 3, 'orderby' => 'date', 'order' => 'DESC'));
                        }
                        while ($popular->have_posts()) : $popular->the_post();
                        ?>
                            <li>
                                <a href="<?php the_permalink(); ?>">
                                    <div class="float-start ppimage">
                                        <?php if (has_post_thumbnail()) : ?>
                                            <?php the_post_thumbnail('thumbnail', ['alt' => get_the_title()]); ?>
                                        <?php else : ?>
                                            <img src="<?php echo get_template_directory_uri(); ?>/assets/img/blog/1.jpg" alt="<?php the_title(); ?>">
                                        <?php endif; ?>
                                    </div>
                                    <div class="ppcontent">
                                        <h4><?php the_title(); ?></h4>
                                        <span><?php echo get_the_date('d M, Y'); ?></span>
                                    </div>
                                </a>
                            </li>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </ul>
                </div>

                <!-- Tags Widget -->
                <div class="widget popular-posts-widget wow fadeInUp">
                    <h3 class="widget-title"><?php _e('Tags', 'textdomain'); ?></h3>
                    <div class="tags_clouds">
                        <?php
                        $tags = get_tags(array('orderby' => 'count', 'order' => 'DESC', 'number' => 10));
                        if ($tags) :
                            foreach ($tags as $tag) :
                                echo '<a href="' . get_tag_link($tag) . '">' . esc_html($tag->name) . '</a> ';
                            endforeach;
                        endif;
                        ?>
                    </div>
                </div>
            </div><!-- End Sidebar Col -->			
        </div>
    </div>			
</section>
<!-- END Blog Details -->

<?php endwhile; ?>

<?php get_footer(); ?>

<?php
/**
 * Custom Comment Callback - GIỐNG HỆT HTML THIẾT KẾ CỦA BẠN
 */
function custom_blog_comment_callback($comment, $args, $depth) {
    ?>
    <li <?php comment_class('comment'); ?> id="comment-<?php comment_ID(); ?>">
        <div class="single-comment">
            <div class="float-start com-img">
                <?php echo get_avatar($comment, 70); ?>
                <h4><a href="<?php echo esc_url(comment_author_url()); ?>"><?php comment_author(); ?></a></h4>
                <span class="cdate"><?php echo get_comment_date('d M, Y'); ?></span>
                <?php 
                comment_reply_link(array_merge($args, array(
                    'depth'     => $depth,
                    'max_depth' => $args['max_depth'],
                    'reply_text' => '<i class="fa-solid fa-reply"></i>'
                )));
                ?>
            </div>
            <div class="com-content">
                <?php if ($comment->comment_approved == '0') : ?>
                    <em><?php _e('Your comment is awaiting moderation.', 'textdomain'); ?></em>
                <?php else : ?>
                    <p><?php comment_text(); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($comment->children) : ?>
            <ul class="children">
                <?php wp_list_comments(array(
                    'callback' => 'custom_blog_comment_callback',
                    'avatar_size' => 70,
                ), $comment->children); ?>
            </ul>
        <?php endif; ?>
    </li>
    <?php
}
?>