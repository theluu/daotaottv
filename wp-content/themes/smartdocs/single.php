<?php var_dump('single-ols_course1.php'); ?>
<?php get_header(); ?>

<main class="site-main">
    <div class="container">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class(); ?>>
                <h1 class="post-title"><?php the_title(); ?></h1>
                
                <div class="post-meta">
                    <span class="post-date"><?php echo get_the_date(); ?></span>
                    <span class="post-author">By <?php the_author(); ?></span>
                    <span class="post-category"><?php the_category(', '); ?></span>
                </div>
                
                <?php if (has_post_thumbnail()) : ?>
                    <div class="post-thumbnail">
                        <?php the_post_thumbnail('large'); ?>
                    </div>
                <?php endif; ?>
                
                <div class="post-content">
                    <?php the_content(); ?>
                </div>
                
                <?php
                // Tags
                the_tags('<div class="post-tags">', ', ', '</div>');
                ?>
                
                <?php
                // Post navigation
                the_post_navigation(array(
                    'prev_text' => '&larr; %title',
                    'next_text' => '%title &rarr;',
                ));
                ?>
                
                <?php
                // Comments
                if (comments_open() || get_comments_number()) :
                    comments_template();
                endif;
                ?>
            </article>
        <?php endwhile; ?>
    </div>
</main>

<?php get_footer(); ?>