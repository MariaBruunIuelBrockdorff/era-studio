<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
<section class="band pagehead"><div class="wrap">
  <div class="kicker"><a href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>">Journal</a></div>
  <h1><?php the_title(); ?></h1>
  <p class="muted"><?php echo esc_html(get_the_date()); ?></p>
</div></section>
<section class="band" style="padding-top:0"><div class="wrap prose">
  <?php if (has_post_thumbnail()) { echo '<figure class="ux-image">'; the_post_thumbnail('large'); echo '</figure>'; } ?>
  <?php the_content(); ?>
</div></section>
<?php endwhile; ?>
<?php get_footer();
